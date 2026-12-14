<?php

namespace App\Http\Controllers;

use App\Models\LeadTask;
use Illuminate\Http\Request;

class InsideSalesRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $base = LeadTask::query();
        if (! $user->hasRole('super-admin')) {
            $base->where('assigned_to', $user->id);
        }

        $source = (string) $request->query('source', 'all');
        if (! in_array($source, ['all', 'marketing', 'sales'], true)) {
            $source = 'all';
        }

        // Jenis request: quotation (alur lama) atau dokumen.
        $jenis = (string) $request->query('jenis', 'all');
        if (! in_array($jenis, ['all', 'quotation', 'document'], true)) {
            $jenis = 'all';
        }

        $query = (clone $base)
            ->with(['lead.customer', 'lead.assignee', 'assignee', 'creator', 'proposal'])
            ->withCount(['items', 'attachments'])
            ->latest();

        if ($source === 'marketing') {
            $query->retailRequests();
        } elseif ($source === 'sales') {
            $query->salesRequests();
        }

        if ($jenis === 'document') {
            $query->where('request_type', LeadTask::REQUEST_TYPE_DOCUMENT);
        } elseif ($jenis === 'quotation') {
            $query->where('request_type', LeadTask::REQUEST_TYPE_QUOTATION);
        }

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
            'all' => (clone $base)->count(),
            'marketing' => (clone $base)->retailRequests()->count(),
            'sales' => (clone $base)->salesRequests()->count(),
            'quotation' => (clone $base)->where('request_type', LeadTask::REQUEST_TYPE_QUOTATION)->count(),
            'document' => (clone $base)->where('request_type', LeadTask::REQUEST_TYPE_DOCUMENT)->count(),
            'waiting_inside_sales' => (clone $base)->where('status', 'waiting_inside_sales')->count(),
            'todo' => (clone $base)->where('status', 'todo')->count(),
            'in_progress' => (clone $base)->where('status', 'in_progress')->count(),
            'quotation_ready' => (clone $base)->where('status', 'quotation_ready')->count(),
            'review' => (clone $base)->where('status', 'review')->count(),
            'done' => (clone $base)->where('status', 'done')->count(),
            'cancelled' => (clone $base)->where('status', 'cancelled')->count(),
        ];

        return view('inside-sales.requests.index', compact('tasks', 'counts', 'source', 'jenis'));
    }

    /** Detail request di workspace Inside Sales (notifikasi role-aware). */
    public function show(LeadTask $leadTask)
    {
        return app(LeadTaskController::class)->show($leadTask);
    }
}
