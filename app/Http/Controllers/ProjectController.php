<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus as ProjectStatusEnum;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;
use App\Models\WorkType;
use App\Rules\ActiveWorkType;
use App\Services\Project\ProjectCreationService;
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
        $canReadTechnician = $user->can('view-technician');
        $isManager = $user->can('manage-sales-leads');
        $isAdmin = $user->can('manage-admin') || $user->can('view-admin');
        $isLeadTech = $user->hasRole('lead-technician');
        $canSeeAll = $isTech || $canReadTechnician || $isManager || $isAdmin;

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

        return view('projects.index', compact(
            'projects', 'totalProjects', 'activeProjects', 'statusBadgeColors',
            'statuses', 'statusFilter', 'tab', 'isTech', 'isManager', 'isLeadTech',
            'canReadTechnician'
        ));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Project::class);

        $user = auth()->user();
        $isLeadEngineer = $user->hasRole('lead-technician') || $user->hasRole('super-admin');
        $leadId = $request->query('lead_id');
        $customerId = $request->query('customer_id');
        $lead = null;
        $customer = null;

        if ($customerId) {
            $customer = Customer::withTrashed()->findOrFail($customerId);

            if ($customer->trashed() || $customer->isArchived()) {
                return redirect()->route('projects.index')
                    ->with('error', __('Customer ini sedang diarsipkan atau dihapus, jadi belum bisa dibuatkan project.'));
            }
        }

        if ($leadId) {
            $lead = Lead::with(['customer', 'proposals.items'])->findOrFail($leadId);
            abort_unless(
                $isLeadEngineer || (int) $lead->assigned_to === (int) $user->id,
                403
            );
            $customer = $lead->customer;

            // Customer yang diarsipkan/dihapus tidak boleh menerima project baru.
            if (! $lead->customer || $lead->customer->isArchived() || $lead->customer->trashed()) {
                return redirect()->route('projects.index')
                    ->with('error', __('Customer lead ini sedang diarsipkan atau dihapus, jadi belum bisa dibuatkan project.'));
            }

            if ($lead->status === 'lost') {
                return redirect()->route('leads.show', $lead)
                    ->with('error', __('Lead ini sudah Lost, jadi tidak bisa dibuatkan project.'));
            }

            $existing = Project::withTrashed()->where('lead_id', $lead->id)->first();
            if ($existing?->trashed()) {
                return redirect()->route('projects.index')
                    ->with('error', __('Project untuk lead ini ada di Trash. Pulihkan project tersebut terlebih dahulu.'));
            }
            if ($existing) {
                return redirect()->route('projects.show', $existing)
                    ->with('error', __('Lead ini sudah punya project. Buka project yang ada, jangan buat baru.'));
            }

            // Sales hanya boleh membuat project setelah quotation accepted
            // dan PO customer verified. Lead Engineer boleh draft.
            if (! $isLeadEngineer) {
                $proposal = $lead->proposals->where('status', 'accepted')->sortByDesc('id')->first();
                if (! $proposal) {
                    return redirect()->route('leads.show', $lead)
                        ->with('error', __('Belum ada quotation accepted untuk lead ini.'));
                }
                if (! $proposal->isPoVerified() || $proposal->isPoReturned()) {
                    return redirect()->route('sales.proposals.show', $proposal)
                        ->with('error', __('PO customer harus verified sebelum membuat project.'));
                }
            }
        }

        $leads = Lead::with(['customer', 'proposals.items'])
            ->whereHas('customer', fn ($query) => $query
                ->whereNull('customers.archived_at')
                ->whereNull('customers.deleted_at'))
            ->whereDoesntHave('project')
            ->where('status', '!=', 'lost')
            ->when($customer, fn ($query) => $query->where('customer_id', $customer->id))
            ->when(! $isLeadEngineer, fn ($query) => $query->where('assigned_to', $user->id))
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->filter(function (Lead $candidate) use ($isLeadEngineer) {
                if ($isLeadEngineer) {
                    return true;
                }

                $proposal = $candidate->proposals->where('status', 'accepted')->sortByDesc('id')->first();

                return $proposal
                    && $proposal->isPoVerified()
                    && ! $proposal->isPoReturned()
                    && filled($proposal->po_document_path)
                    && filled($proposal->po_number)
                    && filled($proposal->payment_scheme);
            });

        $leadOptions = $leads->mapWithKeys(fn (Lead $item) => [
            $item->id => ($item->customer?->name ?? __('Lead').' #'.$item->id)
                .' — '.\App\Models\Lead::salesStatusLabel($item->status),
        ])->all();

        // "Jenis Pekerjaan" hanya tahapan; bidang teknis punya dropdown sendiri.
        $workTypes = WorkType::active()->stages()->orderBy('name')->get();
        $technicalFields = WorkType::active()->fields()->orderBy('name')->get(['id', 'name']);
        $technicians = User::whereHas('roles', fn ($query) => $query->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('projects.create', compact('lead', 'customer', 'leadOptions', 'workTypes', 'technicalFields', 'technicians'));
    }

    public function store(Request $request, ProjectCreationService $creation)
    {
        $this->authorize('create', Project::class);

        $validated = $request->validate([
            'lead_id' => ['required', 'exists:leads,id'],
            'project_name' => ['required', 'string', 'max:150'],
            'work_type_id' => ['required', new ActiveWorkType],
            'technical_field_id' => [
                'nullable',
                new ActiveWorkType,
                Rule::exists('work_types', 'id')->where(fn ($query) => $query->where('category', WorkType::CATEGORY_FIELD)),
            ],
            'teknisi_user_id' => [
                'nullable',
                'exists:users,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && ! User::find($value)?->hasAnyRole(['technician', 'lead-technician', 'prakerin-technician'])) {
                        $fail(__('The selected PIC is not an engineer.'));
                    }
                },
            ],
            'support_user_ids' => 'nullable|array',
            'support_user_ids.*' => 'exists:users,id',
            'notes' => 'nullable|string|max:2000',
        ]);

        $lead = Lead::with(['customer', 'proposals.items'])->findOrFail($validated['lead_id']);
        $user = $request->user();
        $isLeadEngineer = $user->hasRole('lead-technician') || $user->hasRole('super-admin');

        abort_unless(
            $isLeadEngineer || (int) $lead->assigned_to === (int) $user->id,
            403
        );

        $proposal = $isLeadEngineer
            ? null
            : $lead->proposals->where('status', 'accepted')->sortByDesc('id')->first();

        $project = $creation->createFromLead($lead, $user, $validated, $proposal);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', __('Project berhasil disimpan.'));
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);

        $project->load([
            'customer',
            'workType',
            'technicalField',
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
        $workTypes = WorkType::selectable($project->work_type_id)
            ->stages($project->work_type_id)
            ->orderBy('name')
            ->get();
        $technicalFields = WorkType::selectable($project->technical_field_id)->fields()->orderBy('name')->get(['id', 'name']);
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

        return view('projects.edit', compact('project', 'customers', 'workTypes', 'technicalFields', 'statuses', 'technicians'));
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
