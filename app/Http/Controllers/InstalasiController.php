<?php

namespace App\Http\Controllers;

use App\Models\DocumentCategory;
use App\Models\Instalasi;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Models\WorkType;
use App\Notifications\InstallationCompletedNotification;
use App\Rules\ActiveWorkType;
use App\Rules\EngineerUser;
use App\Rules\SecureFile;
use App\Services\AuditLogger;
use App\Services\DocumentRegistry;
use App\Support\PtAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InstalasiController extends Controller
{
    /**
     * Jenis file laporan instalasi yang diizinkan (PDF/DOC, maks 5 MB).
     */
    private const REPORT_RULES = [
        'nullable',
        'file',
        'mimes:pdf,doc,docx',
        'max:5120',
    ];

    private function reportSecureRule(): SecureFile
    {
        return new SecureFile(
            ['pdf', 'doc', 'docx'],
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ],
        );
    }

    public function index(Request $request)
    {
        // Menu daftar Instalasi engineer kini menyatu di papan Pekerjaan.
        $legacyStatus = (string) $request->query('status', '');

        return redirect()->route('teknisi.work.index', array_filter([
            'tab' => in_array($legacyStatus, ['completed', 'cancelled'], true) ? 'done' : 'active',
            'type' => 'installation',
        ]));
    }

    public function create(Request $request)
    {
        $projects = Project::with('customer:id,name')->orderBy('project_name')->limit(200)
            ->get(['id', 'project_name', 'customer_id', 'technical_field_id']);
        $selectedProject = $request->query('project_id');
        $presetWorkTypeId = $selectedProject
            ? Project::whereKey($selectedProject)->value('technical_field_id')
            : null;
        $technicians = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')->get(['id', 'name']);

        $workTypes = WorkType::active()->fields()->orderBy('name')->get(['id', 'name']);

        return view('teknisi.instalasis.create', compact('projects', 'selectedProject', 'presetWorkTypeId', 'technicians', 'workTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'work_type_id' => ['nullable', new ActiveWorkType],
            'location' => 'nullable|string|max:255',
            'technician_pic' => 'nullable|string|max:255',
            'technician_user_id' => ['nullable', 'exists:users,id', new EngineerUser],
            'schedule_date' => 'nullable|date',
            'job_status' => 'nullable|string|max:255',
            'report_file' => array_merge(self::REPORT_RULES, [$this->reportSecureRule()]),
            'status' => 'required|in:scheduled,on_progress,waiting,completed,cancelled',
        ]);

        $report = $request->file('report_file');
        unset($validated['report_file']);

        $technician = filled($validated['technician_user_id'] ?? null)
            ? User::find($validated['technician_user_id'])
            : auth()->user();

        if ($technician) {
            $validated['technician_user_id'] = $technician->id;
            $validated['technician_pic'] = $technician->name;
        }

        $project = Project::find($validated['project_id']);
        $validated['customer_id'] = $project?->customer_id;
        $validated['sales_user_id'] = $project?->sales_user_id;
        $validated['work_type_id'] ??= $project?->technical_field_id;

        // "Selesai secara teknis" wajib punya bukti: file laporan instalasi.
        // Tanpa itu Admin tidak bisa memeriksa kelengkapan sebelum membuat BAST.
        if ($validated['status'] === 'completed' && ! $report) {
            return back()->withInput()->withErrors([
                'report_file' => __('Upload the installation report before completing.'),
            ]);
        }

        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
            $validated['completed_by'] = auth()->id();
        }

        $reportFields = [];
        if ($report) {
            $newPath = $report->storeAs(
                'instalasis/reports',
                Str::uuid()->toString().'.'.strtolower($report->getClientOriginalExtension()),
                'private'
            );

            if (! $newPath) {
                return back()->withInput()
                    ->withErrors(['report_file' => __('Failed to store the report file. Please try again.')]);
            }

            $reportFields = [
                'report_file' => $newPath,
                'report_file_name' => SecureFile::sanitizeName($report->getClientOriginalName()),
            ];
        }

        $instalasi = Instalasi::create($validated + $reportFields);

        // Laporan instalasi ikut tercatat sebagai dokumen (tanpa menyalin file).
        if ($instalasi->report_file) {
            DocumentRegistry::sync($instalasi);
        }

        if ($instalasi->status === 'completed') {
            $this->notifyInstallationCompleted($instalasi);
        }

        return redirect()->route('teknisi.instalasis.index')
            ->with('success', __('Installation added successfully.'));
    }

    public function show(Instalasi $instalasi)
    {
        $this->guardRead($instalasi);

        $instalasi->load(['project.customer', 'customer', 'technician', 'technicalRequest.supportUsers', 'bastDocument', 'completedBy']);

        $canManageWork = $this->canManageWork($instalasi);

        return view('teknisi.instalasis.show', compact('instalasi', 'canManageWork'));
    }

    public function edit(Instalasi $instalasi)
    {
        $this->guardWork($instalasi);

        $projects = Project::with('customer:id,name')->orderBy('project_name')->limit(200)->get(['id', 'project_name', 'customer_id']);
        $technicians = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')->get(['id', 'name']);

        $workTypes = WorkType::selectable($instalasi->work_type_id)->fields()->orderBy('name')->get(['id', 'name']);

        return view('teknisi.instalasis.edit', compact('instalasi', 'projects', 'technicians', 'workTypes'));
    }

    public function update(Request $request, Instalasi $instalasi)
    {
        $this->guardWork($instalasi);

        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'work_type_id' => ['nullable', new ActiveWorkType($instalasi->work_type_id)],
            'location' => 'nullable|string|max:255',
            'technician_pic' => 'nullable|string|max:255',
            'technician_user_id' => ['nullable', 'exists:users,id', new EngineerUser],
            'schedule_date' => 'nullable|date',
            'job_status' => 'nullable|string|max:255',
            'report_file' => array_merge(self::REPORT_RULES, [$this->reportSecureRule()]),
            'status' => 'required|in:scheduled,on_progress,waiting,completed,cancelled',
        ]);

        $report = $request->file('report_file');
        unset($validated['report_file']);

        $technician = filled($validated['technician_user_id'] ?? null)
            ? User::find($validated['technician_user_id'])
            : null;

        if ($technician) {
            $validated['technician_pic'] = $technician->name;
        }

        $project = Project::find($validated['project_id']);
        $validated['customer_id'] = $project?->customer_id;
        $validated['sales_user_id'] = $project?->sales_user_id;

        $wasComplete = $instalasi->status === 'completed';

        if ($validated['status'] === 'completed'
            && ! $report
            && ! $instalasi->hasReport()) {
            return back()->withInput()->withErrors([
                'report_file' => __('Upload the installation report before completing.'),
            ]);
        }

        $validated['completed_at'] = $validated['status'] === 'completed'
            ? ($instalasi->completed_at ?? now())
            : null;
        $validated['completed_by'] = $validated['status'] === 'completed'
            ? ($instalasi->completed_by ?? auth()->id())
            : null;

        $oldPath = $instalasi->report_file;
        $reportFields = [];
        if ($report) {
            $newPath = $report->storeAs(
                'instalasis/reports',
                Str::uuid()->toString().'.'.strtolower($report->getClientOriginalExtension()),
                'private'
            );

            if (! $newPath) {
                return back()->withInput()
                    ->withErrors(['report_file' => __('Failed to store the report file. Please try again.')]);
            }

            $reportFields = [
                'report_file' => $newPath,
                'report_file_name' => SecureFile::sanitizeName($report->getClientOriginalName()),
            ];
        }

        $instalasi->update($validated + $reportFields);

        // Ganti laporan = dokumen yang sama diperbarui, bukan ditambah.
        DocumentRegistry::sync($instalasi);

        if (! $wasComplete && $instalasi->status === 'completed') {
            $this->notifyInstallationCompleted($instalasi->fresh());
        }

        // File lama dibersihkan hanya setelah DB sukses (urutan dijaga manual).
        if ($report && $oldPath && $oldPath !== ($reportFields['report_file'] ?? null)) {
            Storage::disk('private')->delete($oldPath);
        }

        return redirect()->route('teknisi.instalasis.show', $instalasi)
            ->with('success', __('Installation updated successfully.'));
    }

    /**
     * Simpan BAST instalasi (berlaku untuk project maupun non-project).
     * BAST wajib sebelum pekerjaan instalasi dianggap selesai.
     */
    public function updateBast(Request $request, Instalasi $instalasi)
    {
        $user = $request->user();
        abort_unless($user && $user->can('manage-admin'), 403);

        $validated = $request->validate([
            'bast_number' => 'nullable|string|max:100',
            'bast_date' => 'nullable|date',
            'bast_file' => [
                Rule::requiredIf(fn () => ! $instalasi->isBastReady()),
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
                new SecureFile(
                    ['pdf', 'doc', 'docx'],
                    [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ],
                ),
            ],
        ]);

        $file = $request->file('bast_file');
        unset($validated['bast_file']);

        $oldDocument = $instalasi->bastDocument;
        $oldBast = AuditLogger::snapshot($instalasi, [
            'bast_number',
            'bast_date',
            'bast_document_id',
            'bast_ready_at',
        ]);

        if ($file) {
            $path = $file->storeAs(
                'bast/instalasi-'.$instalasi->id,
                Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension() ?: 'pdf'),
                'private'
            );

            if (! $path) {
                return back()->withInput()->withErrors([
                    'bast_file' => __('Failed to store the BAST file. Please try again.'),
                ]);
            }

            $category = DocumentCategory::firstOrCreate(['name' => 'BAST']);
            $payload = [
                'project_id' => $instalasi->project_id,
                'customer_id' => $instalasi->customer_id ?? $instalasi->project?->customer_id,
                'doc_type' => 'bast',
                'document_category_id' => $category->id,
                'file_name' => SecureFile::sanitizeName($file->getClientOriginalName()),
                'file_path' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'uploaded_by' => $user->id,
            ];

            if ($oldDocument) {
                $oldPath = $oldDocument->file_path;
                $oldDocument->update($payload);
                $document = $oldDocument;
                if ($oldPath && $oldPath !== $path) {
                    Storage::disk('private')->delete($oldPath);
                }
            } else {
                $document = ProjectDocument::create($payload + [
                    'documentable_type' => Instalasi::class,
                    'documentable_id' => $instalasi->id,
                ]);
            }

            $validated['bast_document_id'] = $document->id;
        }

        $instalasi->update($validated);
        $instalasi->refresh();
        $instalasi->refreshBastReady();

        AuditLogger::log(
            'installation',
            'bast_updated',
            $instalasi,
            $oldBast,
            AuditLogger::snapshot($instalasi, [
                'bast_number',
                'bast_date',
                'bast_document_id',
                'bast_ready_at',
            ]),
            __('Installation BAST file updated'),
        );

        return back()->with('success', __('BAST file saved. The installation is ready for Finance.'));
    }

    public function destroy(Instalasi $instalasi)
    {
        $this->guardWork($instalasi);

        // Dokumen turunannya ikut dibersihkan supaya tidak menggantung.
        DocumentRegistry::forget($instalasi);

        $instalasi->delete();

        if ($instalasi->report_file) {
            Storage::disk('private')->delete($instalasi->report_file);
        }

        return redirect()->route('teknisi.instalasis.index')
            ->with('success', __('Installation deleted successfully.'));
    }

    /**
     * Opsi A: hanya engineer pemilik, support yang ditunjuk, Kepala Teknisi,
     * dan super-admin yang boleh mengubah instalasi.
     */
    private function canManageWork(Instalasi $instalasi): bool
    {
        $user = auth()->user();

        if (! $user?->can('manage-technician')) {
            return false;
        }

        if ($user->hasAnyRole(['lead-technician', 'super-admin'])) {
            return true;
        }

        if ((int) $instalasi->technician_user_id === (int) $user->id) {
            return true;
        }

        if ($instalasi->technicalRequest?->isAssignedTo($user)) {
            return true;
        }

        // Instalasi lama tanpa PIC tetap boleh dirapikan engineer.
        return blank($instalasi->technician_user_id)
            && ! $instalasi->technical_request_id;
    }

    private function guardWork(Instalasi $instalasi): void
    {
        abort_unless($this->canManageWork($instalasi), 403);
    }

    /**
     * Baca detail/laporan instalasi: teknisi & admin melihat semua; sales
     * hanya instalasi miliknya/satu PT (URL langsung tidak boleh bocor).
     */
    private function guardRead(Instalasi $instalasi): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 401);

        if (
            $user->can('view-technician')
            || $user->can('manage-technician')
            || $user->can('view-admin')
            || $user->can('manage-admin')
            || $user->can('manage-sales-leads')
            || $user->hasRole('ceo')
        ) {
            return;
        }

        abort_unless($this->salesCanView($user, $instalasi), 403);
    }

    private function salesCanView(User $user, Instalasi $instalasi): bool
    {
        if (! $user->can('view-sales') && ! $user->can('manage-sales')) {
            return false;
        }

        if ((int) $instalasi->sales_user_id === (int) $user->id) {
            return true;
        }

        if ((int) ($instalasi->project?->sales_user_id) === (int) $user->id) {
            return true;
        }

        $request = $instalasi->technicalRequest;
        if ($request && (
            (int) $request->requested_by === (int) $user->id
            || (int) $request->lead?->assigned_to === (int) $user->id
        )) {
            return true;
        }

        $pts = PtAccess::userPts($user);
        if ($pts === []) {
            return false;
        }

        $customer = $instalasi->customer ?? $instalasi->project?->customer;
        if (! $customer) {
            return false;
        }

        $pt = strtoupper(trim((string) $customer->pt_group));

        return $pt === '' || in_array($pt, $pts, true);
    }

    /**
     * Beri tahu Admin & Finance bahwa pekerjaan instalasi sudah selesai
     * secara teknis dan siap diperiksa untuk pembuatan BAST.
     */
    private function notifyInstallationCompleted(Instalasi $instalasi): void
    {
        $recipients = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'finance']))->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new InstallationCompletedNotification($instalasi));
        }
    }

    /**
     * Sajikan laporan instalasi secara aman dari disk privat (inline untuk
     * PDF/gambar, sisanya diunduh) — mengikuti pola laporan survey.
     */
    public function viewReport(Instalasi $instalasi)
    {
        $this->guardRead($instalasi);

        abort_if(! $instalasi->hasReport(), 404);

        abort_unless(Storage::disk('private')->exists($instalasi->report_file), 404);

        $path = $instalasi->report_file;
        $name = SecureFile::sanitizeName($this->reportFileName($instalasi));
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! in_array($extension, SecureFile::INLINE_EXTENSIONS, true)) {
            return Storage::disk('private')->download($path, $name, ['X-Content-Type-Options' => 'nosniff']);
        }

        return response()->file(Storage::disk('private')->path($path), [
            'Content-Type' => SecureFile::serverMime(Storage::disk('private')->path($path), $extension),
            'Content-Disposition' => 'inline; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Unduh laporan dengan nama file asli upload.
     */
    public function downloadReport(Instalasi $instalasi)
    {
        $this->guardRead($instalasi);

        abort_if(! $instalasi->hasReport(), 404);

        abort_unless(Storage::disk('private')->exists($instalasi->report_file), 404);

        return Storage::disk('private')->download(
            $instalasi->report_file,
            SecureFile::sanitizeName($this->reportFileName($instalasi)),
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    /**
     * Nama file unduhan: nama asli upload (sudah disanitasi), fallback generik.
     */
    private function reportFileName(Instalasi $instalasi): string
    {
        return $instalasi->report_file_name
            ?: 'laporan-instalasi.'.strtolower(pathinfo($instalasi->report_file, PATHINFO_EXTENSION));
    }
}
