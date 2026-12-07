<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus as ProjectStatusEnum;
use App\Models\AccountManager;
use App\Models\Customer;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\SizingProject;
use App\Models\User;
use App\Models\WorkType;
use App\Rules\ActiveCustomer;
use App\Rules\ActiveWorkType;
use App\Services\Project\ProjectService;
use App\Services\Project\ProjectWorkflowService;
use App\Services\Technician\EngineerWorkBoard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    protected $projectService;

    public function __construct(ProjectService $projectService)
    {
        $this->projectService = $projectService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Project::class);

        $user = auth()->user();
        $isTech = $user->can('manage-technician');
        $isManager = $user->can('manage-sales-leads');
        $isAdmin = $user->can('manage-admin') || $user->can('view-admin');
        $isLeadTech = $user->hasRole('lead-technician');
        $canSeeAll = $isTech || $isManager || $isAdmin;

        // Tab: all (teknisi/manager), assigned (PIC teknisi), sales (sales PIC),
        // unassigned (lead engineer/manager).
        $tab = (string) $request->get('tab', 'all');
        if (! $canSeeAll) {
            $tab = 'sales';
        } elseif (! in_array($tab, ['all', 'assigned', 'sales', 'unassigned'], true)) {
            $tab = 'all';
        }
        if ($tab === 'unassigned' && ! ($isLeadTech || $isManager)) {
            $tab = 'all';
        }

        $query = Project::with(['customer', 'workType', 'status', 'engineer', 'supportUsers'])->latest();

        if ($tab === 'assigned') {
            $query->where(function ($query) use ($user) {
                $query->where('teknisi_user_id', $user->id)
                    ->orWhereHas('supportUsers', fn ($support) => $support->where('users.id', $user->id));
            });
        } elseif ($tab === 'unassigned') {
            $query->whereNull('teknisi_user_id');
        } elseif ($tab === 'sales') {
            $query->where('sales_user_id', $user->id);
        }

        $statusFilter = $request->integer('status') ?: null;
        if ($statusFilter) {
            $query->where('project_status_id', $statusFilter);
        }

        // Paginasi di SQL supaya perubahan status tidak membuat project "menghilang" dari daftar
        $projects = $query->paginate(15)->withQueryString();

        // Statistik mengikuti cakupan user: Sales hanya project miliknya.
        $statsQuery = $canSeeAll
            ? Project::query()
            : Project::where('sales_user_id', $user->id);

        $totalProjects = (clone $statsQuery)->count();

        // Total project aktif (hitung di SQL, bukan di koleksi)
        $activeProjects = (clone $statsQuery)->whereHas('status', fn ($q) => $q->whereIn('name', [
            ProjectStatusEnum::Open->value,
            ProjectStatusEnum::OnProgress->value,
        ]))->count();

        $statusBadgeColors = ProjectStatus::BADGE_COLORS;
        $statuses = ProjectStatus::orderBy('sort_order')->get();

        $sizingCount = $user->can('view-technician')
            ? SizingProject::count()
            : 0;

        return view('projects.index', compact(
            'projects', 'totalProjects', 'activeProjects', 'statusBadgeColors',
            'statuses', 'statusFilter', 'tab', 'isTech', 'isManager', 'isLeadTech',
            'sizingCount'
        ));
    }

    public function create(Request $request)
    {
        $customerId = $request->query('customer_id');

        if (! $customerId) {
            return redirect()->route('customers.index')
                ->with('error', __('Please select a customer first.'));
        }

        $customer = Customer::findOrFail($customerId);

        abort_if($customer->isArchived(), 403, __('Archived customers are read-only.'));

        // Project manual khusus teknisi (sales lewat Convert to Project).
        abort_unless(auth()->user()->can('create', Project::class), 403);
        $workTypes = WorkType::active()->orderBy('name')->get();
        $technicalFields = WorkType::active()->fields()->orderBy('name')->get(['id', 'name']);
        $accountManagers = AccountManager::all();
        $statuses = ProjectStatus::orderBy('sort_order')->get();
        $technicians = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('projects.create', compact('customer', 'workTypes', 'technicalFields', 'accountManagers', 'statuses', 'technicians'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create', Project::class), 403);

        $validated = $request->validate([
            'customer_id' => ['required', new ActiveCustomer],
            'name' => 'required|string|max:255',
            'work_type_id' => ['required', new ActiveWorkType],
            'technical_field_id' => [
                'nullable',
                new ActiveWorkType,
                Rule::exists('work_types', 'id')->where(fn ($query) => $query->where('category', WorkType::CATEGORY_FIELD)),
            ],
            'account_manager_id' => 'nullable|exists:account_managers,id',
            'teknisi_user_id' => 'nullable|exists:users,id',
            'pic_engineer' => 'nullable|string|max:255',
            'support_user_ids' => 'nullable|array',
            'support_user_ids.*' => 'exists:users,id',
            'support_technicians' => 'nullable|array',
            'support_technicians.*' => 'string|max:255',
            'project_status_id' => 'nullable|exists:project_statuses,id',
            'requires_survey' => 'nullable|boolean',
            'requires_sizing' => 'nullable|boolean',
            'requires_installation' => 'nullable|boolean',
            'requires_delivery' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);

        foreach (['requires_survey', 'requires_sizing', 'requires_installation', 'requires_delivery'] as $flag) {
            if ($request->has($flag)) {
                $validated[$flag] = $request->boolean($flag);
            }
        }

        $project = $this->projectService->create($validated);

        return redirect()
            ->route('customers.show', $project->customer_id)
            ->with('success', __('Project added successfully.'));
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);

        $project->load([
            'customer',
            'workType',
            'technicalField',
            'accountManager',
            'tasks',
            'documents',
            'supports',
            'supportUsers',
            'activities',
            'engineer',
        ]);

        $user = auth()->user();
        $works = app(EngineerWorkBoard::class)->rowsForProject($user, $project->id);
        $canOpenWorkDetail = $user->can('view-technician') || $user->can('manage-technician');
        $canAddWork = $user->canAny([
            'view-technician',
            'manage-technician',
            'manage-sales',
            'manage-inside-sales',
        ]);

        $workflow = app(ProjectWorkflowService::class)->evaluate($project);

        return view('projects.show', compact('project', 'workflow', 'works', 'canOpenWorkDetail', 'canAddWork'));
    }

    public function edit(Project $project)
    {
        $this->authorize('update', $project);

        $customers = Customer::selectable($project->customer_id)->get();
        $workTypes = WorkType::selectable($project->work_type_id)->orderBy('name')->get();
        $technicalFields = WorkType::selectable($project->technical_field_id)->fields()->orderBy('name')->get(['id', 'name']);
        $accountManagers = AccountManager::all();
        $statuses = ProjectStatus::query()
            ->where(function ($query) use ($project) {
                $query->whereIn('name', ProjectWorkflowService::MANUAL_STATUSES)
                    ->orWhere('id', $project->project_status_id);
            })
            ->orderBy('sort_order')
            ->get();
        $technicians = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('projects.edit', compact('project', 'customers', 'workTypes', 'technicalFields', 'accountManagers', 'statuses', 'technicians'));
    }

    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'project_name' => 'required|string|max:255',
            'work_type_id' => ['required', new ActiveWorkType($project->work_type_id)],
            'technical_field_id' => [
                'nullable',
                new ActiveWorkType($project->technical_field_id),
                Rule::exists('work_types', 'id')->where(fn ($query) => $query->where('category', WorkType::CATEGORY_FIELD)),
            ],
            'account_manager_id' => 'nullable|exists:account_managers,id',
            'teknisi_user_id' => 'nullable|exists:users,id',
            'pic_engineer' => 'nullable|string|max:255',
            'support_user_ids' => 'nullable|array',
            'support_user_ids.*' => 'exists:users,id',
            'support_technicians' => 'nullable|array',
            'support_technicians.*' => 'string|max:255',
            'project_status_id' => [
                'nullable',
                'exists:project_statuses,id',
                function (string $attribute, $value, \Closure $fail) use ($project) {
                    if ($value === null || (int) $value === (int) $project->project_status_id) {
                        return;
                    }

                    $allowed = ProjectStatus::whereIn('name', ProjectWorkflowService::MANUAL_STATUSES)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    if (! in_array((int) $value, $allowed, true)) {
                        $fail(__('Project status is controlled by the workflow. Only Hold, Cancelled, Warranty, or Maintenance can be set manually.'));
                    }
                },
            ],
            'requires_survey' => 'nullable|boolean',
            'requires_sizing' => 'nullable|boolean',
            'requires_installation' => 'nullable|boolean',
            'requires_delivery' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);

        foreach (['requires_survey', 'requires_sizing', 'requires_installation', 'requires_delivery'] as $flag) {
            if ($request->has($flag)) {
                $validated[$flag] = $request->boolean($flag);
            }
        }

        $this->projectService->update($project, $validated);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', __('Project updated successfully.'));
    }

    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', __('Project deleted successfully.'));
    }
}
