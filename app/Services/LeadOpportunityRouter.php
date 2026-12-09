<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadTask;
use App\Models\User;
use App\Notifications\LeadTaskNotification;
use App\Notifications\NewLeadNotification;

/**
 * Mengarahkan lead berdasarkan kategori peluang.
 *
 * - Retail masuk jalur cepat Inside Sales: dibuatkan task quotation yang
 *   langsung muncul di antrean Inside Sales (menu Requests).
 * - Project tetap di Sales lapangan. Bila lead justru dipegang user Inside
 *   Sales saja, lead dikembalikan ke Sales agar tidak nyangkut.
 */
class LeadOpportunityRouter
{
    public function route(Lead $lead): void
    {
        $type = in_array($lead->opportunity_type, Lead::OPPORTUNITY_TYPES, true)
            ? $lead->opportunity_type
            : 'project';

        if ($type === 'retail') {
            $this->routeToInsideSales($lead);

            return;
        }

        $this->routeToFieldSales($lead);
    }

    private function routeToInsideSales(Lead $lead): void
    {
        $assignee = $lead->assignee;
        $insideSales = $assignee && $assignee->can('manage-inside-sales')
            ? $assignee
            : $this->leastBusyInsideSales();

        if (! $insideSales) {
            return;
        }

        $exists = LeadTask::query()
            ->where('lead_id', $lead->id)
            ->where('opportunity_type', 'retail')
            ->whereIn('status', LeadTask::OPEN_STATUSES)
            ->exists();

        if ($exists) {
            return;
        }

        $task = LeadTask::create([
            'lead_id' => $lead->id,
            'title' => __('Retail quotation follow-up - :customer', [
                'customer' => $lead->customer?->name ?: 'Lead #'.$lead->id,
            ]),
            'description' => $lead->kebutuhan,
            'opportunity_type' => 'retail',
            'assigned_to' => $insideSales->id,
            'priority' => 'medium',
            'status' => 'waiting_inside_sales',
            'created_by' => auth()->id() ?: $lead->assigned_to,
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => auth()->id(),
            'action' => 'task_created',
            'changes' => [
                'task' => $task->title,
                'routed_to' => 'inside-sales',
            ],
        ]);

        if ((int) $insideSales->id !== (int) auth()->id()) {
            try {
                $insideSales->notify(new LeadTaskNotification($task, 'created'));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    private function routeToFieldSales(Lead $lead): void
    {
        $assignee = $lead->assignee;

        if (! $assignee || ! $assignee->can('manage-inside-sales') || $assignee->can('manage-sales')) {
            return;
        }

        $sales = $this->leastBusySales();

        if (! $sales) {
            return;
        }

        $lead->forceFill([
            'assigned_to' => $sales->id,
            'assigned_by' => auth()->id(),
            'assigned_at' => now(),
            'assignment_overdue_notified_at' => null,
        ])->saveQuietly();

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => auth()->id(),
            'action' => 'assigned',
            'changes' => ['routed_to' => 'field-sales', 'assigned_to' => $sales->name],
        ]);

        try {
            $sales->notify(new NewLeadNotification($lead));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Pilih PIC Inside Sales dengan antrean paling sedikit (dipakai juga oleh form request). */
    public function leastBusyInsideSales(): ?User
    {
        $users = User::role('inside-sales')->orderBy('name')->get(['id', 'name']);

        if ($users->isEmpty()) {
            return null;
        }

        $counts = LeadTask::query()
            ->whereIn('assigned_to', $users->pluck('id'))
            ->whereIn('status', LeadTask::OPEN_STATUSES)
            ->selectRaw('assigned_to, count(*) as total')
            ->groupBy('assigned_to')
            ->pluck('total', 'assigned_to');

        return $users->sortBy(fn (User $user) => (int) ($counts[$user->id] ?? 0))->first();
    }

    private function leastBusySales(): ?User
    {
        $users = User::permission('manage-sales')->orderBy('name')->get(['id', 'name']);

        if ($users->isEmpty()) {
            return null;
        }

        $counts = Lead::query()
            ->whereIn('assigned_to', $users->pluck('id'))
            ->whereIn('status', ['cool', 'warm', 'hot'])
            ->selectRaw('assigned_to, count(*) as total')
            ->groupBy('assigned_to')
            ->pluck('total', 'assigned_to');

        return $users->sortBy(fn (User $user) => (int) ($counts[$user->id] ?? 0))->first();
    }
}
