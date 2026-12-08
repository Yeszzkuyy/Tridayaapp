<?php

namespace App\Http\Controllers;

use App\Models\LeadTask;
use Illuminate\Http\Request;

class InsideSalesRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = LeadTask::query()
            ->where('assigned_to', $user->id)
            ->with(['lead.customer', 'creator', 'proposal'])
            ->withCount(['items', 'attachments'])
            ->latest();

        if ($request->filled('status') && in_array($request->status, LeadTask::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->whereLike('title', "%{$search}%")
                    ->orWhereHas('lead.customer', fn ($customer) => $customer->whereLike('name', "%{$search}%"));
            });
        }

        $tasks = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => LeadTask::where('assigned_to', $user->id)->count(),
            'todo' => LeadTask::where('assigned_to', $user->id)->where('status', 'todo')->count(),
            'in_progress' => LeadTask::where('assigned_to', $user->id)->where('status', 'in_progress')->count(),
            'review' => LeadTask::where('assigned_to', $user->id)->where('status', 'review')->count(),
            'done' => LeadTask::where('assigned_to', $user->id)->where('status', 'done')->count(),
            'cancelled' => LeadTask::where('assigned_to', $user->id)->where('status', 'cancelled')->count(),
        ];

        return view('inside-sales.requests.index', compact('tasks', 'counts'));
    }
}
