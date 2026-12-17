<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\SizingProject;
use App\Models\User;
use App\Rules\EngineerUser;
use App\Rules\SecureFile;
use App\Services\DocumentRegistry;
use App\Services\ViconRoomPlanner;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SizingProjectController extends Controller
{
    /**
     * Batas unggah lampiran hasil sizing (sama dengan dokumen lain).
     */
    private function attachmentRules(): array
    {
        return ['file', 'max:20480', SecureFile::documents()];
    }

    /** Engineer yang bisa dipilih sebagai PIC sizing. */
    private function technicians()
    {
        return User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function index(Request $request)
    {
        $type = (string) $request->query('type', 'electric');
        if (! array_key_exists($type, SizingProject::SIZING_TYPES)) {
            $type = 'electric';
        }

        $query = SizingProject::with('project.customer')
            ->where('sizing_type', $type)
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $sizings = $query->paginate(15)->withQueryString();
        $projects = Project::with('customer:id,name')->orderBy('project_name')->limit(200)->get(['id', 'project_name', 'customer_id']);
        $typeCounts = SizingProject::query()
            ->selectRaw('sizing_type, count(*) as total')
            ->groupBy('sizing_type')
            ->pluck('total', 'sizing_type');

        return view('teknisi.sizing-projects.index', compact('sizings', 'projects', 'type', 'typeCounts'));
    }

    /**
     * Wizard Simulasi Sizing (mis. PLTS). Read-only untuk role teknisi;
     * penyimpanan hasil dijaga di storeSimulation.
     */
    public function simulation(Request $request)
    {
        $projects = Project::with('customer:id,name')
            ->orderBy('project_name')
            ->limit(200)
            ->get(['id', 'project_name', 'customer_id']);

        return view('teknisi.sizing-projects.simulasi', compact('projects'));
    }

    /**
     * Wizard configurator ruang Video Conference (brand-neutral).
     */
    public function vicon(Request $request)
    {
        $projects = Project::with('customer:id,name')
            ->orderBy('project_name')
            ->limit(200)
            ->get(['id', 'project_name', 'customer_id']);

        return view('teknisi.sizing-projects.vicon', compact('projects'));
    }

    /**
     * Hitung rekomendasi ruang tanpa menyimpan (dipakai wizard lewat AJAX).
     */
    public function viconPreview(Request $request)
    {
        $validated = $request->validate(ViconRoomPlanner::rules());

        return response()->json(app(ViconRoomPlanner::class)->plan($validated));
    }

    /**
     * Simpan hasil configurator sebagai Sizing Video Conference.
     */
    public function storeVicon(Request $request)
    {
        $validated = $request->validate(array_merge(
            ['project_id' => 'required|exists:projects,id'],
            ViconRoomPlanner::rules()
        ));

        $plan = app(ViconRoomPlanner::class)->plan($validated);

        $sizingProject = SizingProject::create([
            'project_id' => $validated['project_id'],
            'technician_user_id' => auth()->id(),
            'status' => 'draft',
            'sizing_type' => 'video_conference',
            'simulation_type' => 'vicon',
            'simulation_data' => $plan,
            'recommendation' => $plan['summary'],
            'specifications' => $plan['specs'],
            'quantity' => $plan['room']['seats'],
        ]);

        return redirect()->route('teknisi.sizing-projects.show', $sizingProject)
            ->with('success', __('Video conference room configuration saved successfully.'));
    }

    /**
     * Simpan hasil simulasi menjadi satu baris Sizing Project.
     */
    public function storeSimulation(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'simulation_type' => 'required|string|max:50',
            'simulation_data' => ['required', function (string $attribute, mixed $value, \Closure $fail) {
                if (is_array($value)) {
                    return;
                }

                if (! is_string($value) || ! is_array(json_decode($value, true))) {
                    $fail(__('The simulation data is invalid.'));
                }
            }],
        ]);

        $data = is_array($validated['simulation_data'])
            ? $validated['simulation_data']
            : json_decode($validated['simulation_data'], true);

        $sizingProject = SizingProject::create([
            'project_id' => $validated['project_id'],
            'technician_user_id' => auth()->id(),
            'status' => 'draft',
            'sizing_type' => 'electric',
            'simulation_type' => $validated['simulation_type'],
            'simulation_data' => $data,
            'recommendation' => $data['summary'] ?? null,
            'specifications' => $data['specs'] ?? null,
            'quantity' => (int) ($data['panel_count'] ?? 0),
        ]);

        return redirect()->route('teknisi.sizing-projects.show', $sizingProject)
            ->with('success', __('Sizing simulation saved successfully.'));
    }

    public function create(Request $request)
    {
        $projects = Project::with('customer:id,name')->orderBy('project_name')->limit(200)->get(['id', 'project_name', 'customer_id']);
        $selectedProject = $request->query('project_id');
        $technicians = $this->technicians();

        $type = (string) $request->query('sizing_type', 'electric');
        if (! array_key_exists($type, SizingProject::SIZING_TYPES)) {
            $type = 'electric';
        }

        return view('teknisi.sizing-projects.create', compact('projects', 'selectedProject', 'technicians', 'type'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'sizing_type' => 'sometimes|in:electric,video_conference',
            'technician_user_id' => ['nullable', 'exists:users,id', new EngineerUser],
            'sales_pic' => 'nullable|string|max:255',
            'customer_needs' => 'nullable|string',
            'recommendation' => 'nullable|string',
            'specifications' => 'nullable|string',
            'quantity' => 'nullable|integer|min:0',
            'topology' => 'nullable|string',
            'technical_notes' => 'nullable|string',
            'status' => 'required|in:draft,in_progress,waiting_approval,completed',
            'attachments' => 'nullable|array|max:10',
            'attachments.*' => $this->attachmentRules(),
        ]);

        $files = $request->file('attachments', []);
        unset($validated['attachments']);

        if ($validated['status'] === 'completed' && ! $files) {
            return back()->withInput()->withErrors([
                'attachments' => __('Upload the sizing result before completing.'),
            ]);
        }

        $validated['technician_user_id'] = $validated['technician_user_id'] ?? auth()->id();
        $validated['sizing_type'] = $validated['sizing_type'] ?? 'electric';

        $sizingProject = SizingProject::create($validated);

        if ($files) {
            $this->storeAttachments($sizingProject, $files);
        }

        return redirect()->route('teknisi.sizing-projects.index', ['type' => $sizingProject->sizing_type])
            ->with('success', __('Sizing project added successfully.'));
    }

    public function show(SizingProject $sizingProject)
    {
        $sizingProject->load(['project.customer', 'documents']);
        $canManageWork = $sizingProject->canBeManagedBy(auth()->user());

        return view('teknisi.sizing-projects.show', compact('sizingProject', 'canManageWork'));
    }

    public function edit(SizingProject $sizingProject)
    {
        $this->guardWork($sizingProject);

        $projects = Project::with('customer:id,name')->orderBy('project_name')->limit(200)->get(['id', 'project_name', 'customer_id']);
        $technicians = $this->technicians();

        return view('teknisi.sizing-projects.edit', compact('sizingProject', 'projects', 'technicians'));
    }

    public function update(Request $request, SizingProject $sizingProject)
    {
        $this->guardWork($sizingProject);

        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'sizing_type' => 'sometimes|in:electric,video_conference',
            'technician_user_id' => ['nullable', 'exists:users,id', new EngineerUser],
            'sales_pic' => 'nullable|string|max:255',
            'customer_needs' => 'nullable|string',
            'recommendation' => 'nullable|string',
            'specifications' => 'nullable|string',
            'quantity' => 'nullable|integer|min:0',
            'topology' => 'nullable|string',
            'technical_notes' => 'nullable|string',
            'status' => 'required|in:draft,in_progress,waiting_approval,completed',
            'attachments' => 'nullable|array|max:10',
            'attachments.*' => $this->attachmentRules(),
            'remove_attachments' => 'nullable|array',
            'remove_attachments.*' => 'string|max:255',
        ]);

        $files = $request->file('attachments', []);
        $remove = (array) ($validated['remove_attachments'] ?? []);
        unset($validated['attachments'], $validated['remove_attachments']);

        $remainingAttachments = collect($sizingProject->attachments ?? [])
            ->map(fn ($attachment) => is_array($attachment)
                ? ($attachment['file_path'] ?? $attachment['path'] ?? null)
                : $attachment)
            ->filter()
            ->reject(fn ($path) => in_array($path, $remove, true))
            ->count();

        $hasAttachmentAfterSave = count($files) > 0 || $remainingAttachments > 0;

        if ($validated['status'] === 'completed' && ! $hasAttachmentAfterSave) {
            return back()->withInput()->withErrors([
                'attachments' => __('Upload the sizing result before completing.'),
            ]);
        }

        $sizingProject->update($validated);

        if ($remove) {
            $this->removeAttachments($sizingProject, $remove);
        }

        if ($files) {
            $this->storeAttachments($sizingProject, $files);
        }

        return redirect()->route('teknisi.sizing-projects.show', $sizingProject)
            ->with('success', __('Sizing project updated successfully.'));
    }

    public function destroy(SizingProject $sizingProject)
    {
        $this->guardWork($sizingProject);

        // Dokumen turunannya ikut dibersihkan supaya tidak menggantung.
        DocumentRegistry::forget($sizingProject);

        foreach ($sizingProject->attachments ?? [] as $attachment) {
            $path = is_array($attachment) ? ($attachment['file_path'] ?? null) : $attachment;
            if ($path) {
                Storage::disk('private')->delete($path);
            }
        }

        $sizingProject->delete();

        return redirect()->route('teknisi.sizing-projects.index')
            ->with('success', __('Sizing project deleted successfully.'));
    }

    private function guardWork(SizingProject $sizingProject): void
    {
        abort_unless($sizingProject->canBeManagedBy(auth()->user()), 403);
    }

    /**
     * Simpan lampiran baru ke disk privat + daftar dokumen.
     *
     * @param  array<int, UploadedFile>  $files
     */
    private function storeAttachments(SizingProject $sizingProject, array $files): void
    {
        $stored = $sizingProject->attachments ?? [];

        foreach ($files as $file) {
            $path = $file->storeAs(
                'sizings/'.$sizingProject->id.'/files',
                Str::uuid()->toString().'.'.strtolower($file->guessExtension() ?: 'dat'),
                'private'
            );

            if (! $path) {
                continue;
            }

            $stored[] = [
                'file_path' => $path,
                'file_name' => SecureFile::sanitizeName($file->getClientOriginalName()),
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            ];
        }

        $sizingProject->attachments = $stored;
        $sizingProject->save();

        // Satu file = satu dokumen: ikut tampil di semua menu dokumen.
        DocumentRegistry::sync($sizingProject);
    }

    /**
     * Buang lampiran yang dicentang untuk dihapus (file + daftar dokumen).
     */
    private function removeAttachments(SizingProject $sizingProject, array $remove): void
    {
        $keep = [];

        foreach ($sizingProject->attachments ?? [] as $attachment) {
            $path = is_array($attachment) ? ($attachment['file_path'] ?? null) : $attachment;

            if ($path && in_array($path, $remove, true)) {
                Storage::disk('private')->delete($path);

                continue;
            }

            $keep[] = $attachment;
        }

        $sizingProject->attachments = $keep;
        $sizingProject->save();

        DocumentRegistry::sync($sizingProject);
    }
}
