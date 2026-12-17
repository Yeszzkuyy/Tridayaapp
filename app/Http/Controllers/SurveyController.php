<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Project;
use App\Models\Survey;
use App\Models\User;
use App\Models\WorkType;
use App\Notifications\SurveyCreatedNotification;
use App\Notifications\SurveyReportUploadedNotification;
use App\Rules\ActiveCustomer;
use App\Rules\ActiveWorkType;
use App\Rules\EngineerUser;
use App\Rules\SalesUser;
use App\Rules\SecureFile;
use App\Services\DocumentRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SurveyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Menu daftar Survey engineer kini menyatu di papan Pekerjaan.
        // Sales tetap memakai daftar ini (read-only miliknya sendiri).
        if ($user?->can('view-technician')) {
            $legacyStatus = (string) $request->query('status', '');

            return redirect()->route('teknisi.work.index', array_filter([
                'tab' => in_array($legacyStatus, ['completed', 'cancelled'], true) ? 'done' : 'active',
                'type' => 'survey',
                'q' => is_string($request->query('q')) ? $request->query('q') : null,
            ]));
        }

        $query = Survey::with(['customer:id,name', 'sales:id,name', 'project:id,project_name'])->latest();

        // Sales (tanpa izin teknisi) hanya melihat survey miliknya (read-only).
        // Pemilik langsung lewat surveys.sales_user_id; fallback data lama
        // lewat project.sales_user_id.
        if (! $user?->can('view-technician')) {
            abort_unless($this->isSalesRole($user), 403);
            $query->where(function ($q) use ($user) {
                $q->where('sales_user_id', $user->id)
                    ->orWhereHas('project', fn ($p) => $p->where('sales_user_id', $user->id));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('sales_user_id')) {
            $query->where('sales_user_id', $request->sales_user_id);
        }
        if ($request->filled('q')) {
            $query->where('title', 'like', '%'.$request->q.'%');
        }

        $surveys = $query->paginate(15)->withQueryString();
        $salesUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'sales')->orWhere('name', 'like', 'sales-%'))
            ->orderBy('name')->limit(200)->get(['id', 'name']);

        return view('teknisi.surveys.index', compact('surveys', 'salesUsers'));
    }

    public function create(Request $request)
    {
        // Dari timeline project: bawa project + customer-nya otomatis, dan
        // bidang teknis project ikut terpilih sebagai nilai awal.
        $presetProjectId = $request->query('project_id');
        $presetProject = $presetProjectId
            ? Project::select('id', 'customer_id', 'technical_field_id')->find($presetProjectId)
            : null;
        $presetCustomerId = $request->query('customer_id') ?? $presetProject?->customer_id;
        $presetWorkTypeId = $presetProject?->technical_field_id;

        $projects = Project::with('customer:id,name')->orderBy('project_name')->limit(200)
            ->get(['id', 'project_name', 'customer_id', 'technical_field_id']);
        $customers = Customer::active()->orderBy('name')->limit(200)->get(['id', 'name']);
        $salesUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'sales')->orWhere('name', 'like', 'sales-%'))
            ->orderBy('name')->limit(200)->get(['id', 'name']);
        $technicians = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')->get(['id', 'name']);

        $workTypes = WorkType::active()->fields()->orderBy('name')->get(['id', 'name']);

        return view('teknisi.surveys.create', compact('projects', 'customers', 'salesUsers', 'technicians', 'presetProjectId', 'presetCustomerId', 'presetWorkTypeId', 'workTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'customer_id' => ['nullable', new ActiveCustomer],
            'project_id' => 'nullable|exists:projects,id',
            'work_type_id' => ['nullable', new ActiveWorkType],
            'sales_user_id' => ['required', 'exists:users,id', new SalesUser],
            'technician_user_id' => ['nullable', 'exists:users,id', new EngineerUser],
            'survey_date' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'pic' => 'nullable|string|max:255',
            'survey_data' => 'nullable|string',
            // Laporan boleh menyusul — survey bisa dijadwalkan dulu.
            'report' => ['nullable', 'file', 'max:5120', SecureFile::documents()],
        ]);

        $this->alignProjectCustomer($validated);

        $file = $request->file('report');

        // Konsistensi data: laporan baru boleh menutup survey (completed)
        // bila rumahnya sudah jelas (customer atau project) — supaya survey
        // tidak "hilang" dari timeline.
        if ($file && blank($validated['customer_id'] ?? null) && blank($validated['project_id'] ?? null)) {
            return back()->withInput()
                ->withErrors(['customer_id' => __('Select a customer before attaching a report.')]);
        }

        try {
            $technicianId = $validated['technician_user_id'] ?? auth()->id();
            $technician = $technicianId ? User::find($technicianId) : null;

            $survey = Survey::create([
                'title' => $validated['title'],
                'customer_id' => $validated['customer_id'] ?? null,
                'project_id' => $validated['project_id'] ?? null,
                'work_type_id' => $validated['work_type_id']
                    ?? (filled($validated['project_id'] ?? null)
                        ? Project::find($validated['project_id'])?->technical_field_id
                        : null),
                'sales_user_id' => $validated['sales_user_id'],
                'technician_user_id' => $technician?->id,
                'survey_date' => $validated['survey_date'] ?? null,
                'location' => $validated['location'] ?? null,
                'pic' => $validated['pic'] ?? $technician?->name,
                'survey_data' => $validated['survey_data'] ?? null,
                // Tanpa laporan = masih rencana; dengan laporan = selesai.
                'status' => $file ? Survey::STATUS_COMPLETED : 'scheduled',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->withErrors(['report' => __('Failed to create the survey. Please try again.')]);
        }

        // Laporan menyusul nanti juga bisa — baru kirim notifikasi + simpan
        // file bila memang dilampirkan sekarang.
        if (! $file) {
            $survey->sales?->notify(new SurveyCreatedNotification($survey));

            return redirect()->route('teknisi.surveys.show', $survey)
                ->with('success', __('Survey added successfully.'));
        }

        // Nama file dibuat server-side; ekstensi dari MIME (bukan nama user),
        // dan jenis file sudah diverifikasi SecureFile::documents().
        $extension = strtolower($file->guessExtension() ?? '');
        if (! in_array($extension, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'zip', 'rar', 'txt', 'csv'], true)) {
            $extension = 'dat';
        }

        $path = $file->storeAs(
            'surveys/'.$survey->id.'/reports',
            Str::uuid()->toString().'.'.$extension,
            'private'
        );

        if (! $path) {
            // File gagal disimpan: survey tidak jadi dibuat.
            $survey->delete();

            return back()->withInput()
                ->withErrors(['report' => __('Failed to store the report file. Please try again.')]);
        }

        try {
            $survey->update([
                'report_file' => $path,
                'report_file_name' => SecureFile::sanitizeName($file->getClientOriginalName()),
                'status' => Survey::STATUS_COMPLETED,
            ]);

            // Laporan survey ikut tercatat sebagai dokumen customer/project
            // (satu file, satu baris dokumen — tidak disalin).
            DocumentRegistry::sync($survey);
        } catch (\Throwable $e) {
            // DB gagal: hapus file dan survey agar tidak ada data menggantung.
            DocumentRegistry::forget($survey);
            Storage::disk('private')->delete($path);
            $survey->delete();
            report($e);

            return back()->withInput()
                ->withErrors(['report' => __('Failed to save the report. Please try again.')]);
        }

        $survey->sales?->notify(new SurveyReportUploadedNotification($survey));

        return redirect()->route('teknisi.surveys.show', $survey)
            ->with('success', __('Survey added successfully.'));
    }

    public function show(Request $request, Survey $survey)
    {
        $this->guardRead($request->user(), $survey);

        $survey->load(['customer:id,name', 'sales:id,name', 'project:id,project_name', 'technicalRequest.supportUsers']);

        $canManageWork = $this->canManageWork($survey);

        return view('teknisi.surveys.show', compact('survey', 'canManageWork'));
    }

    public function edit(Survey $survey)
    {
        $this->guardWork($survey);

        $projects = Project::with('customer:id,name')->orderBy('project_name')->limit(200)->get(['id', 'project_name', 'customer_id']);
        $customers = Customer::selectable($survey->customer_id)->orderBy('name')->limit(200)->get(['id', 'name']);
        $salesUsers = User::whereHas('roles', fn ($q) => $q->where('name', 'sales')->orWhere('name', 'like', 'sales-%'))
            ->orderBy('name')->limit(200)->get(['id', 'name']);
        $technicians = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
            ->orderBy('name')->get(['id', 'name']);

        $workTypes = WorkType::selectable($survey->work_type_id)->fields()->orderBy('name')->get(['id', 'name']);

        return view('teknisi.surveys.edit', compact('survey', 'projects', 'customers', 'salesUsers', 'technicians', 'workTypes'));
    }

    public function update(Request $request, Survey $survey)
    {
        $this->guardWork($survey);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'customer_id' => ['nullable', new ActiveCustomer($survey->customer_id)],
            'project_id' => 'nullable|exists:projects,id',
            'work_type_id' => ['nullable', new ActiveWorkType($survey->work_type_id)],
            'sales_user_id' => ['required', 'exists:users,id', new SalesUser],
            'technician_user_id' => ['nullable', 'exists:users,id', new EngineerUser],
            'sales_request' => 'nullable|string',
            'survey_date' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'pic' => 'nullable|string|max:255',
            'survey_data' => 'nullable|string',
            'survey_report' => 'nullable|string',
            'status' => 'required|in:draft,scheduled,on_survey,completed',
            'notes' => 'nullable|string',
        ]);

        $this->alignProjectCustomer($validated, $survey);

        $becomingComplete = ($validated['status'] ?? null) === Survey::STATUS_COMPLETED
            && $survey->status !== Survey::STATUS_COMPLETED;

        if ($becomingComplete && ! $survey->hasReport()) {
            return back()->withInput()->withErrors([
                'status' => __('Upload the survey report before completing this survey.'),
            ]);
        }

        $technician = filled($validated['technician_user_id'] ?? null)
            ? User::find($validated['technician_user_id'])
            : null;

        if ($technician) {
            $validated['pic'] = $technician->name;
        }

        $survey->update($validated);

        if ($survey->hasReport()) {
            DocumentRegistry::sync($survey);
        }

        return redirect()->route('teknisi.surveys.show', $survey)
            ->with('success', __('Survey updated successfully.'));
    }

    public function destroy(Survey $survey)
    {
        $this->guardWork($survey);

        // Dokumen turunannya ikut dibersihkan supaya tidak menggantung
        // di menu dokumen lain.
        DocumentRegistry::forget($survey);

        $survey->delete();

        return redirect()->route('teknisi.surveys.index')
            ->with('success', __('Survey deleted successfully.'));
    }

    /**
     * Unggah (atau ganti) laporan survey dalam format PDF.
     *
     * Mutasi tetap di belakang permission manage-technician (sama dengan aksi
     * tulis survey lain), dan diperiksa ulang di sini sebagai pertahanan backend —
     * bukan hanya menyembunyikan tombol di frontend.
     */
    public function uploadReport(Request $request, Survey $survey)
    {
        abort_unless($request->user()?->can('manage-technician'), 403);
        $this->guardWork($survey);

        // Konsistensi data: laporan baru menutup survey bila rumahnya sudah jelas
        // (punya customer atau project) — supaya survey tidak "hilang" dari
        // timeline. Survey lama yang nempel project tetap bisa ganti laporan.
        if (blank($survey->customer_id) && blank($survey->project_id)) {
            return back()->withInput()
                ->withErrors(['report' => __('Fill in the survey customer (via Edit) before uploading a report.')]);
        }

        $request->validate([
            'report' => [
                'required',
                'file',
                'max:5120',
                new SecureFile(
                    ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
                    [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ]
                ),
            ],
            'report_survey_id' => 'nullable|integer',
        ]);

        $file = $request->file('report');
        $oldPath = $survey->report_file;

        // Nama file dibuat server-side (uuid); ekstensi diverifikasi SecureFile::documents().
        $extension = strtolower($file->guessExtension() ?? '');
        if (! in_array($extension, ['pdf', 'doc', 'docx', 'xls', 'xlsx'], true)) {
            $extension = 'dat';
        }

        $newPath = $file->storeAs(
            'surveys/'.$survey->id.'/reports',
            Str::uuid()->toString().'.'.$extension,
            'private'
        );

        if (! $newPath) {
            return back()->withInput()
                ->withErrors(['report' => __('Failed to store the report file. Please try again.')]);
        }

        try {
            DB::transaction(function () use ($survey, $newPath, $file) {
                $survey->update([
                    'report_file' => $newPath,
                    'report_file_name' => SecureFile::sanitizeName($file->getClientOriginalName()),
                    'status' => Survey::STATUS_COMPLETED,
                ]);

                // Ganti laporan = dokumen yang sama diperbarui, bukan dobel.
                DocumentRegistry::sync($survey);
            });
        } catch (\Throwable $e) {
            // DB gagal: file baru dibuang, laporan lama tetap utuh,
            // status survey tidak berubah.
            Storage::disk('private')->delete($newPath);
            report($e);

            return back()->withInput()
                ->withErrors(['report' => __('Failed to save the report. Please try again.')]);
        }

        // Baru setelah DB sukses, file lama (jika ada) dibersihkan.
        // Transaksi DB tidak mencakup filesystem, jadi urutannya dijaga manual.
        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('private')->delete($oldPath);
        }

        $survey->sales?->notify(new SurveyReportUploadedNotification($survey));

        return redirect()->route('teknisi.surveys.index')
            ->with('success', __('Survey report uploaded successfully.'));
    }

    /**
     * Sajikan laporan secara aman dari disk privat.
     * Keputusan inline berdasarkan MIME/ekstensi file yang tersimpan:
     * PDF & gambar tampil inline (viewer browser), dokumen lain diunduh.
     */
    public function viewReport(Request $request, Survey $survey)
    {
        $this->guardRead($request->user(), $survey);

        abort_if(! $survey->hasReport(), 404);

        abort_unless(Storage::disk('private')->exists($survey->report_file), 404);

        $path = $survey->report_file;
        $name = SecureFile::sanitizeName($this->reportFileName($survey));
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
    public function downloadReport(Request $request, Survey $survey)
    {
        $this->guardRead($request->user(), $survey);

        abort_if(! $survey->hasReport(), 404);

        abort_unless(Storage::disk('private')->exists($survey->report_file), 404);

        return Storage::disk('private')->download(
            $survey->report_file,
            SecureFile::sanitizeName($this->reportFileName($survey)),
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    /**
     * Nama file unduhan: pakai nama asli upload (tersimpan aman & disanitasi);
     * fallback ke nama generik bila kolom lama kosong.
     */
    private function reportFileName(Survey $survey): string
    {
        if ($survey->report_file_name) {
            return $survey->report_file_name;
        }

        $extension = strtolower(pathinfo((string) $survey->report_file, PATHINFO_EXTENSION)) ?: 'pdf';

        return 'Survey-Report-'.$survey->id.'.'.$extension;
    }

    /**
     * Izin baca survey.
     * Pemegang izin teknisi: penuh. Sales (sales/sales-{pt}): hanya survey
     * miliknya (surveys.sales_user_id = user), dengan fallback data lama
     * lewat project pemiliknya. Read-only.
     */
    /**
     * Opsi A: hanya engineer pemilik, support yang ditunjuk, Kepala Teknisi,
     * dan super-admin yang boleh mengubah survey/isi laporan.
     */
    private function canManageWork(Survey $survey): bool
    {
        $user = auth()->user();

        if (! $user?->can('manage-technician')) {
            return false;
        }

        if ($user->hasAnyRole(['lead-technician', 'super-admin'])) {
            return true;
        }

        if ((int) $survey->technician_user_id === (int) $user->id) {
            return true;
        }

        if ($survey->technicalRequest?->isAssignedTo($user)) {
            return true;
        }

        // Survey lama tanpa PIC tetap boleh dirapikan engineer.
        return blank($survey->technician_user_id)
            && ! $survey->technical_request_id;
    }

    private function guardWork(Survey $survey): void
    {
        abort_unless($this->canManageWork($survey), 403);
    }

    private function guardRead(?User $user, Survey $survey): void
    {
        abort_unless($user !== null, 401);

        if (
            $user->can('view-technician')
            || $user->can('manage-technician')
            || $user->can('manage-admin')
            || $user->can('manage-sales-leads')
            || $user->hasRole('ceo')
        ) {
            return;
        }

        $owns = (int) $survey->sales_user_id === (int) $user->id
            || (int) $survey->project?->sales_user_id === (int) $user->id;

        abort_unless($this->isSalesRole($user) && $owns, 403);
    }

    /**
     * Project dan customer survey harus sekeluarga. Bila customer kosong
     * tetapi project dipilih, customer mengikuti project.
     */
    private function alignProjectCustomer(array &$validated, ?Survey $survey = null): void
    {
        $projectId = array_key_exists('project_id', $validated)
            ? $validated['project_id']
            : $survey?->project_id;

        if (blank($projectId)) {
            return;
        }

        $project = Project::find($projectId);
        if (! $project) {
            return;
        }

        $customerId = array_key_exists('customer_id', $validated)
            ? $validated['customer_id']
            : $survey?->customer_id;

        if (filled($customerId) && (int) $customerId !== (int) $project->customer_id) {
            throw ValidationException::withMessages([
                'project_id' => __('The selected project does not belong to this customer.'),
            ]);
        }

        if (blank($customerId)) {
            $validated['customer_id'] = $project->customer_id;
        }
    }

    /**
     * Apakah user berrole sales atau sales-{pt}.
     */
    private function isSalesRole(?User $user): bool
    {
        return $user?->isSales() ?? false;
    }
}
