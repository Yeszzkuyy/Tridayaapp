<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkType;
use App\Services\Technician\EngineerWorkBoard;
use Illuminate\Http\Request;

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

        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';

        $technicianFilter = $request->query('technician_id');
        $technicianFilter = is_string($technicianFilter) ? $technicianFilter : null;

        // Bidang teknis (master Work Type). "none" = pekerjaan lama tanpa bidang.
        $workTypeFilter = $request->query('work_type');
        $workTypeFilter = is_string($workTypeFilter)
            && ($workTypeFilter === 'none' || ctype_digit($workTypeFilter))
                ? $workTypeFilter
                : null;

        [$work, $counts, $usedWorkTypeIds] = app(EngineerWorkBoard::class)->page(
            $user,
            $tab,
            $scope,
            $projectScope,
            $type,
            $workTypeFilter,
            $technicianFilter,
            $search,
            self::PER_PAGE,
        );
        $work->appends($request->query());

        $canCoordinate = $user->hasAnyRole(['lead-technician', 'super-admin'])
            || $user->can('manage-sales-leads');

        $technicians = $canCoordinate
            ? User::whereHas('roles', fn ($query) => $query->whereIn('name', ['technician', 'lead-technician', 'prakerin-technician']))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        // Pilihan filter: bidang aktif + bidang nonaktif yang masih menempel
        // di pekerjaan lama, supaya data lama tetap bisa disaring.
        $workTypes = WorkType::query()
            ->fields()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $usedWorkTypeIds))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('teknisi.work.index', [
            'work' => $work,
            'tab' => $tab,
            'counts' => $counts,
            'total' => $counts['all'],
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

}
