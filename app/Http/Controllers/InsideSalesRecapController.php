<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;

class InsideSalesRecapController extends Controller
{
    public function quotations(Request $request)
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'company_code' => ['nullable', 'in:'.implode(',', Lead::PT_GROUPS)],
            'status' => ['nullable', 'in:'.implode(',', Proposal::STATUSES)],
            'sales_owner' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $query = Proposal::query()
            ->where('is_latest', true)
            ->with(['lead.customer', 'lead.assignee', 'leadTask', 'creator']);

        if (! empty($filters['date_from'])) {
            $query->whereDate('proposal_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('proposal_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['company_code'])) {
            $query->where('company_code', $filters['company_code']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['sales_owner'])) {
            $query->whereHas('lead', fn ($lead) => $lead->where('assigned_to', $filters['sales_owner']));
        }

        $summary = [
            'total' => (clone $query)->count(),
            'value' => (float) (clone $query)->sum('grand_total'),
            'draft' => (clone $query)->whereIn('status', ['draft', 'pending_technical', 'revision'])->count(),
            'ready' => (clone $query)->where('status', 'ready')->count(),
            'sent' => (clone $query)->whereIn('status', ['sent', 'viewed'])->count(),
            'won' => (clone $query)->where('status', 'accepted')->count(),
            'lost' => (clone $query)->whereIn('status', ['rejected', 'expired', 'cancelled'])->count(),
        ];

        $proposals = $query
            ->orderByDesc('proposal_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $salesOwners = User::query()
            ->whereHas('roles', fn ($role) => $role->whereIn('name', [
                'sales', 'sales-nti', 'sales-mgk', 'sales-tps', 'sales-wani',
            ]))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('inside-sales.quotations.recap', [
            'proposals' => $proposals,
            'summary' => $summary,
            'salesOwners' => $salesOwners,
            'filters' => $filters,
        ]);
    }
}
