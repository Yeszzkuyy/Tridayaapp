<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkType;
use App\Services\Technician\EngineerWorkBoard;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Pekerjaan Engineer: satu papan kerja untuk permintaan Sales, survey,
 * instalasi, dan request harga. Jadwal manual hanya ada di kalender Schedule.
 * Tiga tahap: Masuk, Dikerjakan, Selesai.
 */
class EngineerWorkController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user->can('view-technician') || $user->can('manage-technician'),
            403
        );

        $tab = $request->query('tab');
        $tab = is_string($tab) && in_array($tab, EngineerWorkBoard::STAGES, true) ? $tab : 'all';

        $scope = $request->query('scope') === 'mine' ? 'mine' : 'all';

        // Keterikatan ke project: semua tugas, hanya yang punya project,
        // atau hanya yang berdiri sendiri.
        $projectScope = $request->query('project_scope');
        $projectScope = in_array($projectScope, ['project', 'non_project'], true) ? $projectScope : 'all';

        $type = $request->query('type');
        $type = is_string($type) && in_array($type, EngineerWorkBoard::SOURCES, true) ? $type : null;

        $search = trim((string) $request->query('q', ''));

        $technicianFilter = $request->query('technician_id');
        $technicianFilter = is_string($technicianFilter) ? $technicianFilter : null;

        // Bidang teknis (master Work Type). "none" = pekerjaan lama tanpa bidang.
        $workTypeFilter = $request->query('work_type');
        $workTypeFilter = is_string($workTypeFilter)
            && ($workTypeFilter === 'none' || ctype_digit($workTypeFilter))
                ? $workTypeFilter
                : null;

        $rows = app(EngineerWorkBoard::class)->rows($user)
            ->when($scope === 'mine', fn (Collection $rows) => $rows->where('is_mine', true))
            ->when($type !== null, fn (Collection $rows) => $rows->where('source', $type))
            ->when($projectScope !== 'all', fn (Collection $rows) => $rows->filter(
                fn (array $row) => $projectScope === 'project'
                    ? ! empty($row['project_id'])
                    : empty($row['project_id'])
            ))
            ->when($workTypeFilter !== null, function (Collection $rows) use ($workTypeFilter) {
                if ($workTypeFilter === 'none') {
                    return $rows->filter(fn (array $row) => empty($row['work_type_id']));
                }

                return $rows->filter(
                    fn (array $row) => (int) ($row['work_type_id'] ?? 0) === (int) $workTypeFilter
                );
            })
            ->when($search !== '', fn (Collection $rows) => $rows->filter(
                fn (array $row) => $this->matchesSearch($row, $search)
            ))
            ->when($technicianFilter !== null && $technicianFilter !== '', function (Collection $rows) use ($technicianFilter) {
                if ($technicianFilter === 'unassigned') {
                    return $rows->filter(fn (array $row) => empty($row['technician_ids']));
                }

                if (ctype_digit($technicianFilter)) {
                    $id = (int) $technicianFilter;

                    return $rows->filter(fn (array $row) => in_array($id, $row['technician_ids'] ?? [], true));
                }

                return $rows;
            });

        $counts = [
            'all' => $rows->count(),
            'incoming' => $rows->where('stage', 'incoming')->count(),
            'active' => $rows->where('stage', 'active')->count(),
            'done' => $rows->where('stage', 'done')->count(),
        ];

        $items = $tab === 'all'
            ? $this->sortAll($rows)->values()
            : $this->sortForTab($rows->where('stage', $tab), $tab)->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $work = new LengthAwarePaginator(
            $items->forPage($page, self::PER_PAGE)->values(),
            $items->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $canCoordinate = $user->hasAnyRole(['lead-technician', 'super-admin'])
            || $user->can('manage-sales-leads');

        $technicians = $canCoordinate
            ? User::whereHas('roles', fn ($query) => $query->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        // Pilihan filter: bidang aktif + bidang nonaktif yang masih menempel
        // di pekerjaan lama, supaya data lama tetap bisa disaring.
        $usedWorkTypeIds = $rows->pluck('work_type_id')->filter()->unique()->values();

        $workTypes = WorkType::query()
            ->fields()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $usedWorkTypeIds))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('teknisi.work.index', [
            'work' => $work,
            'tab' => $tab,
            'counts' => $counts,
            'total' => $rows->count(),
            'scope' => $scope,
            'projectScope' => $projectScope,
            'type' => $type,
            'workTypeFilter' => $workTypeFilter,
            'workTypes' => $workTypes,
            'search' => $search,
            'technicianFilter' => $technicianFilter,
            'technicians' => $technicians,
            'canCoordinate' => $canCoordinate,
        ]);
    }

    /** @param Collection<int, array<string, mixed>> $rows */
    private function sortAll(Collection $rows): Collection
    {
        $order = ['incoming' => 0, 'active' => 1, 'done' => 2];

        return $rows->sortBy([
            fn (array $a, array $b) => ($order[$a['stage']] ?? 9) <=> ($order[$b['stage']] ?? 9),
            fn (array $a, array $b) => $this->dateValue($a) <=> $this->dateValue($b),
            fn (array $a, array $b) => ($b['sort_at']?->timestamp ?? 0) <=> ($a['sort_at']?->timestamp ?? 0),
        ]);
    }

    /** @param Collection<int, array<string, mixed>> $rows */
    private function sortForTab(Collection $rows, string $tab): Collection
    {
        if ($tab === 'active') {
            return $rows->sortBy([
                fn (array $a, array $b) => $this->dateValue($a) <=> $this->dateValue($b),
                fn (array $a, array $b) => ($b['sort_at']?->timestamp ?? 0) <=> ($a['sort_at']?->timestamp ?? 0),
            ]);
        }

        return $rows->sortByDesc(fn (array $row) => $row['sort_at']?->timestamp ?? 0);
    }

    private function dateValue(array $row): int
    {
        if ($row['date'] instanceof \DateTimeInterface) {
            return $row['date']->getTimestamp();
        }

        return PHP_INT_MAX;
    }

    private function matchesSearch(array $row, string $search): bool
    {
        $needle = mb_strtolower($search);

        foreach (['title', 'customer', 'project', 'work_type_name', 'location', 'technician_names', 'type_label'] as $field) {
            $value = $row[$field] ?? null;

            if (is_string($value) && $value !== '' && str_contains(mb_strtolower($value), $needle)) {
                return true;
            }
        }

        return false;
    }
}
