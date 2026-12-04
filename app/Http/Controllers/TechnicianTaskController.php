<?php

namespace App\Http\Controllers;

use App\Models\TechnicalRequest;
use App\Models\User;
use App\Services\Project\FieldJobWorkflowService;
use Illuminate\Http\Request;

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

        $legacyStatus = (string) $request->query('status', '');
        $tab = match ($legacyStatus) {
            'waiting_lead', 'accepted' => 'incoming',
            'completed', 'cancelled', 'done' => 'done',
            default => 'active',
        };

        return redirect()->route('teknisi.work.index', array_filter([
            'tab' => $tab,
            'q' => is_string($request->query('q')) ? $request->query('q') : null,
            'technician_id' => is_string($request->query('technician_id')) ? $request->query('technician_id') : null,
        ]));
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

        $technicalRequest->load(['lead.customer', 'requester', 'technician', 'supportUsers', 'project', 'survey', 'installation', 'schedules']);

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
