<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Project;
use App\Models\TechnicianSchedule;
use App\Models\User;
use App\Rules\ActiveCustomer;
use App\Services\TechnicianScheduleService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class TechnicianScheduleController extends Controller
{
    public function __construct(
        protected TechnicianScheduleService $schedules
    ) {}

    public function events(Request $request)
    {
        $schedules = $this->schedulesForRange(
            $request->query('start'),
            $request->query('end'),
            $request->query('search'),
        );

        return response()->json($schedules->map(fn ($s) => [
            'id' => $s->id,
            'title' => $s->title,
            'description' => $s->description,
            'location' => $s->location,
            'project_id' => $s->project_id,
            'customer_id' => $s->customer_id,
            'technician_user_id' => $s->technician_user_id,
            'technician_ids' => $s->technicianList()->pluck('id'),
            'technicians' => $s->technicianList()->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values(),
            'support_technician_ids' => $s->technicianList()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => $id === (int) $s->technician_user_id)
                ->values(),
            'support_technicians' => $s->technicianList()
                ->filter(fn ($t) => (int) $t->id !== (int) $s->technician_user_id)
                ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])
                ->values(),
            'reminder_minutes' => $s->reminder_minutes,
            'reminder_value' => $s->reminder_value,
            'start' => $s->start_at->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i:s'),
            'end' => $s->end_at->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i:s'),
            'status' => $s->status,
            'technician' => $s->technicianList()->pluck('name')->implode(', '),
            'project' => $s->project?->project_name,
            'customer' => $s->displayCustomer()?->name,
        ]));
    }

    public function jadwal(Request $request)
    {
        $backToTasks = in_array($request->query('from'), ['tasks', 'work'], true);
        $embedUrl = config('services.google-calendar.embed_url');

        $initialDate = $request->query('date');
        if (! is_string($initialDate) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $initialDate)) {
            $initialDate = null;
        } else {
            try {
                $initialDate = Carbon::createFromFormat('Y-m-d', $initialDate, 'Asia/Jakarta')->toDateString();
            } catch (\Throwable) {
                $initialDate = null;
            }
        }
        $initialDate ??= Carbon::today('Asia/Jakarta')->toDateString();
        $openScheduleId = $request->integer('open') ?: null;

        $schedules = TechnicianSchedule::with(['customer', 'project.customer', 'technician', 'technicians'])
            ->where(function ($q) use ($initialDate, $openScheduleId) {
                $q->whereDate('start_at', $initialDate);
                if ($openScheduleId) {
                    $q->orWhere('id', $openScheduleId);
                }
            })
            ->orderBy('start_at')
            ->get()
            ->map(function (TechnicianSchedule $s) {
                $supportIds = $s->technicianList()
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->reject(fn (int $id) => $id === (int) $s->technician_user_id)
                    ->values()
                    ->all();
                $technicianName = $s->technicianList()->pluck('name')->implode(', ');
                $customerName = $s->displayCustomer()?->name;

                return [
                    'id' => $s->id,
                    'title' => $s->title,
                    'start' => $s->start_at->toIso8601String(),
                    'end' => ($s->end_at ?? $s->start_at)->toIso8601String(),
                    'date' => $s->start_at->toDateString(),
                    'time' => $s->start_at->format('H:i').' - '.($s->end_at ?? $s->start_at)->format('H:i'),
                    'status_label' => __(TechnicianSchedule::STATUSES[$s->status] ?? ucfirst(str_replace('_', ' ', (string) $s->status))),
                    'customer_name' => $customerName,
                    'project_name' => $s->project?->project_name,
                    'technician_name' => $technicianName,
                    'extendedProps' => [
                        'id' => $s->id,
                        'project_id' => $s->project_id,
                        'technician_user_id' => $s->technician_user_id,
                        'location' => $s->location,
                        'description' => $s->description,
                        'status' => $s->status,
                        'reminder_minutes' => $s->reminder_minutes,
                        'reminder_value' => $s->reminder_value,
                        'sync_status' => $s->getAttribute('google_sync_status') ?? 'not_connected',
                        'customer' => $customerName,
                        'technician' => $technicianName,
                        'support_technician_ids' => $supportIds,
                    ],
                ];
            })
            ->values();

        $canManage = (bool) auth()->user()?->can('manage-technician');
        $projects = $canManage
            ? Project::with('customer:id,name')->whereNotNull('project_name')->orderBy('project_name')->get(['id', 'project_name', 'customer_id'])
            : collect();
        $technicians = $canManage
            ? User::whereHas('roles', fn ($q) => $q->whereIn('name', User::TECHNICIAN_ROLES))->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        return view('teknisi.jadwal', compact(
            'backToTasks',
            'embedUrl',
            'initialDate',
            'openScheduleId',
            'schedules',
            'canManage',
            'projects',
            'technicians',
        ));
    }

    /**
     * JSON feed untuk kalender: jadwal per hari (`?date=`) atau rentang
     * (`?start=&end=`). Format mirip sales.schedules.api + info teknisi.
     */
    public function getSchedulesApi(Request $request)
    {
        $query = TechnicianSchedule::with(['project.customer', 'customer', 'technician', 'technicians', 'owner']);

        if ($request->filled('start') && $request->filled('end')) {
            try {
                $start = Carbon::createFromFormat('Y-m-d', substr($request->query('start'), 0, 10))->toDateString();
                $end = Carbon::createFromFormat('Y-m-d', substr($request->query('end'), 0, 10))->toDateString();
            } catch (\Throwable) {
                return response()->json(['message' => __('Invalid date range.')], 422);
            }
            $query->whereDate('start_at', '<=', $end)
                ->whereDate('end_at', '>=', $start);
        } else {
            $date = $request->query('date', today()->toDateString());
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', substr($date, 0, 10))->toDateString();
            } catch (\Throwable) {
                return response()->json(['message' => __('Invalid date.')], 422);
            }
            $query->whereDate('start_at', '<=', $parsed)
                ->whereDate('end_at', '>=', $parsed);
        }

        if ($request->filled('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->whereLike('title', $s)
                    ->orWhereLike('location', $s)
                    ->orWhereHas('project', fn ($p) => $p->whereLike('project_name', $s))
                    ->orWhereHas('technician', fn ($t) => $t->whereLike('name', $s))
                    ->orWhereHas('technicians', fn ($t) => $t->whereLike('name', $s));
            });
        }

        $schedules = $query->orderBy('start_at')->get()->map(fn (TechnicianSchedule $s) => [
            'id' => $s->id,
            'title' => $s->title,
            'description' => $s->description,
            'location' => $s->location,
            'date' => $s->start_at->toDateString(),
            'start_time' => $s->start_at->format('H:i'),
            'end_time' => ($s->end_at && ! $s->end_at->eq($s->start_at)) ? $s->end_at->format('H:i') : null,
            'status' => $s->status,
            'technician' => $s->technicianList()->pluck('name')->implode(', '),
            'customer_id' => $s->customer_id,
            'technician_user_id' => $s->technician_user_id,
            'technician_ids' => $s->technicianList()->pluck('id'),
            'technicians' => $s->technicianList()->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values(),
            'support_technician_ids' => $s->technicianList()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => $id === (int) $s->technician_user_id)
                ->values(),
            'support_technicians' => $s->technicianList()
                ->filter(fn ($t) => (int) $t->id !== (int) $s->technician_user_id)
                ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])
                ->values(),
            'reminder_minutes' => $s->reminder_minutes,
            'reminder_value' => $s->reminder_value,
            'project' => $s->project?->project_name,
            'customer' => $s->displayCustomer()?->name,
            'creator' => $s->owner?->name,
            'creator_avatar' => $s->owner?->avatar ? asset('storage/'.$s->owner->avatar) : null,
            'url' => $s->project_id ? route('projects.show', $s->project_id) : route('teknisi.jadwal'),
        ]);

        return response()->json($schedules);
    }

    public function store(Request $request)
    {
        $data = $this->validateSchedule($request);

        $this->schedules->createSchedule(auth()->user(), $data);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('Schedule created successfully.')]);
        }

        return back()->with('success', __('Schedule created successfully.'));
    }

    public function update(Request $request, TechnicianSchedule $schedule)
    {
        // Jajaran teknisi (manage-technician) boleh merevisi jadwal tim —
        // konsisten dengan tombol Edit yang tampil untuk semua teknisi dan
        // dengan store() yang tidak membatasi pembuat. Cek ini jaring
        // pengaman bila suatu saat akses route diperlonggar.
        if ($schedule->user_id !== auth()->id() && ! auth()->user()->can('manage-technician')) {
            Log::warning('Edit jadwal teknisi ditolak (tanpa izin).', [
                'schedule_id' => $schedule->id,
                'owner_id' => $schedule->user_id,
                'user_id' => auth()->id(),
            ]);

            return $this->denyResponse($request, __('You do not have permission to edit this schedule.'));
        }

        $data = $this->validateSchedule($request, $schedule);
        $this->schedules->updateSchedule($schedule, $data);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('Jadwal berhasil diupdate.')]);
        }

        return back()->with('success', __('Jadwal berhasil diupdate.'));
    }

    public function destroy(Request $request, TechnicianSchedule $schedule)
    {
        if ($schedule->user_id !== auth()->id() && ! auth()->user()->can('manage-admin')) {
            abort(403);
        }

        $this->schedules->deleteSchedule($schedule);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('Schedule deleted successfully.')]);
        }

        return back()->with('success', __('Schedule deleted successfully.'));
    }

    private function schedulesForRange(?string $start, ?string $end, $search = null)
    {
        return TechnicianSchedule::with(['project.customer', 'customer', 'technician', 'technicians'])
            ->when($start && $end, function ($q) use ($start, $end) {
                $q->where('start_at', '<', $end)->where('end_at', '>', $start);
            })
            ->when($search, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->whereLike('title', $s)
                    ->orWhereLike('location', $s)
                    ->orWhereHas('project', fn ($q) => $q->whereLike('project_name', $s))
                    ->orWhereHas('technician', fn ($q) => $q->whereLike('name', $s))
                    ->orWhereHas('technicians', fn ($q) => $q->whereLike('name', $s));
            }))
            ->orderBy('start_at')
            ->get();
    }

    private function validateSchedule(Request $request, ?TechnicianSchedule $schedule = null): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'project_id' => 'nullable|exists:projects,id',
            'customer_id' => ['nullable', new ActiveCustomer($schedule?->customer_id)],
            'technician_ids' => 'nullable|array',
            'technician_ids.*' => [
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! User::find($value)?->isTechnician()) {
                        $fail(__('The selected user is not a technician.'));
                    }
                },
            ],
            // Engineer pendukung pada form baru (utama tetap technician_user_id).
            'support_technician_ids' => 'nullable|array',
            'support_technician_ids.*' => [
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! User::find($value)?->isTechnician()) {
                        $fail(__('The selected support engineer is not a technician.'));
                    }
                },
            ],
            // Kolom lama tetap diterima sebagai fallback (kompatibilitas
            // mundur — data/pemanggil lama tidak boleh rusak). Form baru
            // wajib memilih engineer utama; pemanggil lama yang hanya
            // mengirim technician_ids tetap dianggap valid.
            'technician_user_id' => [
                Rule::requiredIf(fn () => blank($request->input('technician_user_id'))
                    && blank($request->input('technician_ids'))),
                'nullable',
                'exists:users,id',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && ! User::find($value)?->isTechnician()) {
                        $fail(__('The selected user is not a technician.'));
                    }
                },
            ],
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'status' => 'required|in:'.implode(',', array_keys(TechnicianSchedule::STATUSES)),
            'reminder_minutes' => ['nullable', Rule::in(TechnicianSchedule::REMINDER_VALUES)],
        ], [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'reminder_minutes.in' => 'Pilih salah satu opsi pengingat yang tersedia.',
        ]);

        // Form mengirim "morning_of_event" / "30" / dst. Kolom database
        // bertipe integer: "morning_of_event" disimpan sebagai 0 (penanda),
        // dan nilai kosong menjadi null (tanpa pengingat). Bila pemanggil
        // tidak mengirim field ini, nilai lama tidak diubah.
        if (array_key_exists('reminder_minutes', $validated)) {
            $validated['reminder_minutes'] = TechnicianSchedule::normalizeReminderValue(
                $validated['reminder_minutes']
            );
        }

        // Teknisi bisa lebih dari satu (survey/instalasi berangkat tim).
        // Form baru memisahkan engineer utama (technician_user_id) dan
        // support (support_technician_ids); keduanya digabung ke pivot.
        // Teknisi pertama juga disalin ke kolom lama technician_user_id
        // sebagai jaring pengaman kompatibilitas (data lama tetap terbaca).
        $supportProvided = array_key_exists('support_technician_ids', $validated);
        $supportIds = array_values(array_unique(array_map('intval', $validated['support_technician_ids'] ?? [])));
        unset($validated['support_technician_ids']);

        if ($supportProvided) {
            $mainId = filled($validated['technician_user_id'] ?? null)
                ? (int) $validated['technician_user_id']
                : null;

            $supportIds = array_values(array_filter(
                $supportIds,
                fn (int $id) => $id !== $mainId
            ));

            $technicianIds = $mainId
                ? array_values(array_unique(array_merge([$mainId], $supportIds)))
                : $supportIds;
        } else {
            $technicianIds = array_values(array_unique(array_map('intval', $validated['technician_ids'] ?? [])));
            if ($technicianIds === [] && filled($validated['technician_user_id'] ?? null)) {
                $technicianIds = [(int) $validated['technician_user_id']];
            }
        }

        $validated['technician_ids'] = $technicianIds;
        $validated['technician_user_id'] = $technicianIds[0] ?? null;

        // Customer: bila project dipilih, ikuti customer project (sumber
        // kebenaran). Jadwal non-project memakai customer yang dipilih
        // langsung dari daftar customer. Bila kolom belum dimigrasikan,
        // jangan kirim customer_id agar penyimpanan jadwal tidak gagal.
        if (Schema::hasColumn('technician_schedules', 'customer_id')) {
            if (filled($validated['project_id'] ?? null)) {
                $projectCustomerId = Project::whereKey($validated['project_id'])->value('customer_id');
                if ($projectCustomerId) {
                    $validated['customer_id'] = $projectCustomerId;
                }
            }
        } else {
            unset($validated['customer_id']);
        }

        $tz = config('app.timezone');
        $validated['start_at'] = Carbon::parse(
            $validated['date'].' '.$validated['start_time'],
            $tz
        )->setTimezone(config('app.timezone'));

        // End time opsional: bila kosong, samakan dengan jam mulai (kolom
        // end_at not-null) dan disembunyikan di tampilan.
        $endTime = $validated['end_time'] ?? null;
        $validated['end_at'] = $endTime
            ? Carbon::parse($validated['date'].' '.$endTime, $tz)->setTimezone(config('app.timezone'))
            : $validated['start_at'];

        unset($validated['date'], $validated['start_time'], $validated['end_time']);

        return $validated;
    }

    /**
     * Respons penolakan yang jelas: JSON untuk AJAX (frontend menampilkan
     * pesannya apa adanya), redirect + error untuk request biasa.
     */
    private function denyResponse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 403);
        }

        return back()->withErrors([$message]);
    }

}
