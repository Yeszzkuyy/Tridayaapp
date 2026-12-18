<?php

namespace App\Http\Controllers;

use App\Models\InsideSalesTodo;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Support\SparklineBuilder;
use Illuminate\Http\Request;

class InsideSalesController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        $taskBase = LeadTask::query()->where('assigned_to', $user->id);

        $tasks = (clone $taskBase)
            ->where('status', '!=', 'cancelled')
            ->with(['lead.customer', 'lead.assignee', 'assignedTo', 'creator', 'proposal'])
            ->withCount('items')
            ->latest()
            ->limit(10)
            ->get();

        $proposalBase = Proposal::query()
            ->where('is_latest', true)
            ->whereHas('leadTask', fn ($task) => $task->where('assigned_to', $user->id));

        $kpi = [
            'open' => (clone $taskBase)->whereIn('status', ['todo', 'waiting_inside_sales'])->count(),
            'in_progress' => (clone $taskBase)->where('status', 'in_progress')->count(),
            'quotation_ready' => (clone $proposalBase)->count(),
            'done' => (clone $taskBase)->where('status', 'done')->count(),
            'draft' => (clone $proposalBase)->whereIn('status', ['draft', 'pending_technical', 'revision'])->count(),
            'ready' => (clone $proposalBase)->where('status', 'ready')->count(),
            'sent' => (clone $proposalBase)->whereIn('status', ['sent', 'viewed'])->count(),
            'won' => (clone $proposalBase)->where('status', 'accepted')->count(),
        ];

        $todos = InsideSalesTodo::query()
            ->where('user_id', $user->id)
            ->pending()
            ->get();

        $todoCounts = [
            'pending' => $todos->count(),
            'today' => $todos->filter->isDueToday()->count(),
            'overdue' => $todos->filter->isOverdue()->count(),
        ];

        $spark = [
            'open' => SparklineBuilder::monthlyCounts((clone $taskBase)->where('status', 'todo'), 'created_at'),
            'draft' => SparklineBuilder::monthlyCounts((clone $proposalBase)->whereIn('status', ['draft', 'pending_technical', 'revision']), 'created_at'),
            'ready' => SparklineBuilder::monthlyCounts((clone $proposalBase)->where('status', 'ready'), 'created_at'),
            'sent' => SparklineBuilder::monthlyCounts((clone $proposalBase)->whereIn('status', ['sent', 'viewed']), 'created_at'),
            'won' => SparklineBuilder::monthlyCounts((clone $proposalBase)->where('status', 'accepted'), 'created_at'),
        ];

        return view('inside-sales.dashboard', [
            'tasks' => $tasks,
            'kpi' => $kpi,
            'spark' => $spark,
            'todos' => $todos->take(6),
            'todoCounts' => $todoCounts,
        ]);
    }
}
