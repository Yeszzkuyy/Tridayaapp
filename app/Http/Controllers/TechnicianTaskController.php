<?php

namespace App\Http\Controllers;

use App\Models\TechnicalRequest;
use App\Models\User;
use App\Services\Project\FieldJobWorkflowService;
use App\Services\Technician\EngineerWorkBoard;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Tugas engineer kini menyatu di papan "Pekerjaan" (EngineerWorkController).
 * Rute lama tetap hidup sebagai pengalihan supaya tautan lama dan notifikasi
 * tidak patah. Detail tugas tetap di sini karena memakai halaman request.
 */
class TechnicianTaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user?->hasRole('super-admin')
                || $user?->hasRole('lead-technician')
                || $user?->hasRole('technician')
                || $user?->can('manage-technician'),
            403
        );

        // Tugas Saya hanya menampilkan pekerjaan yang memang terhubung ke
        // user ini. Data seluruh engineer tetap ada di menu Work.
        $rows = app(EngineerWorkBoard::class)->rows($user)
            ->where('is_mine', true)
            ->values();

        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $upcoming = $rows->where('stage', 'active')->filter(
            fn (array $row) => $this->isUpcoming($row['date'] ?? null, $today)
        );
        $active = $rows->where('stage', 'active')->reject(
            fn (array $row) => $this->isUpcoming($row['date'] ?? null, $today)
        );
        $new = $rows->where('stage', 'incoming');
        $done = $rows->where('stage', 'done')->sortByDesc(
            fn (array $row) => $row['sort_at']?->timestamp ?? 0
        );

        $buckets = [
            'new' => $this->sortByDate($new)->values(),
            'active' => $this->sortByDate($active)->values(),
            'upcoming' => $this->sortByDate($upcoming)->values(),
            'done' => $done->take(20)->values(),
        ];

        $counts = [
            'new' => $new->count(),
            'active' => $active->count(),
            'upcoming' => $upcoming->count(),
            'done' => $done->count(),
        ];

        $tab = (string) $request->query('tab', '');
        if (! in_array($tab, ['new', 'active', 'upcoming', 'done'], true)) {
            $tab = $counts['new'] > 0
                ? 'new'
                : ($counts['active'] > 0
                    ? 'active'
                    : ($counts['upcoming'] > 0 ? 'upcoming' : 'new'));
        }

        return view('teknisi.tasks.index', [
            'items' => $buckets[$tab],
            'tab' => $tab,
            'counts' => $counts,
        ]);
    }

    /**
     * Tugas aktif dengan tanggal setelah hari ini masuk kelompok Akan Datang.
     */
    private function isUpcoming(mixed $date, Carbon $today): bool
    {
        if (blank($date)) {
            return false;
        }

        $value = $date instanceof \DateTimeInterface
            ? Carbon::instance($date)
            : Carbon::parse($date);

        return $value->copy()->startOfDay()->greaterThan($today);
    }

    /** @param \Illuminate\Support\Collection<int, array<string, mixed>> $rows */
    private function sortByDate($rows)
    {
        return $rows->sortBy(fn (array $row) => $this->dateTimestamp($row['date'] ?? null));
    }

    private function dateTimestamp(mixed $date): int
    {
        if (blank($date)) {
            return PHP_INT_MAX;
        }

        return $date instanceof \DateTimeInterface
            ? $date->getTimestamp()
            : Carbon::parse($date)->getTimestamp();
    }

    public function show(TechnicalRequest $technicalRequest)
    {
        $user = auth()->user();
        $canViewAllTasks = $user?->hasRole('super-admin') ?? false;
        $canCoordinate = $canViewAllTasks || ($user?->hasRole('lead-technician') ?? false);

        abort_unless(
            $user && (
                $canCoordinate
                || $technicalRequest->isAssignedTo($user)
                || (int) $technicalRequest->requested_by === (int) $user->id
                || $this->isTechnicalStaff($user)
            ),
            403
        );

        // 'estimate' sudah punya alur Request Harga sendiri.
        abort_if($technicalRequest->request_type === 'estimate', 404);

        $technicalRequest->load(['lead.customer', 'requester', 'technician', 'supportUsers', 'project', 'survey', 'installation', 'schedules', 'progressFiles.uploader']);

        $technicians = $canCoordinate
            ? User::role('technician')->orderBy('name')->get(['id', 'name'])
            : collect();

        $fromTasks = true;

        // Engineer lain boleh melihat, tetapi hanya engineer utama, support,
        // requester, dan koordinator yang boleh mengubah pekerjaan.
        $readOnly = ! (
            $canCoordinate
            || $technicalRequest->isAssignedTo($user)
            || (int) $technicalRequest->requested_by === (int) $user->id
        );

        $workflow = app(FieldJobWorkflowService::class)->evaluate($technicalRequest);

        return view('sales.technical-requests.show', compact('technicalRequest', 'technicians', 'fromTasks', 'readOnly', 'workflow'));
    }

    private function isTechnicalStaff(User $user): bool
    {
        return $user->hasAnyRole(['technician', 'lead-technician', 'prakerin-technician', 'super-admin'])
            || $user->can('manage-technician');
    }
}
