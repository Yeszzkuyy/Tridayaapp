<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LocksLeadLink;
use App\Http\Controllers\Concerns\RespondsAjax;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Poc;
use App\Support\PtAccess;
use Illuminate\Http\Request;

class PocController extends Controller
{
    use LocksLeadLink, RespondsAjax;

    public function index(Request $request)
    {
        $query = Poc::with(['customer', 'creator', 'lead']);

        if ($request->filled('search')) {
            $query->whereHas('customer', fn ($q) => $q->whereLike('name', $request->search));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->lead_id);
        }

        $this->scopeToOwnLeads($query);

        $pocs = $query->latest('scheduled_date')->paginate(15)->withQueryString();
        $customers = Customer::orderBy('name')->get(['id', 'name']);

        return $this->ajaxPartial($request, 'sales.pocs._table', compact('pocs'), 'sales.pocs.index');
    }

    public function create(Request $request)
    {
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $preselectedCustomerId = $request->query('customer_id');
        $preselectedLeadId = $request->query('lead_id');
        $leads = $this->leadOptions($preselectedCustomerId ? (int) $preselectedCustomerId : null);
        if ($preselectedLeadId && ($lead = Lead::with('customer')->find($preselectedLeadId))) {
            $preselectedCustomerId = $lead->customer_id;
        }

        return view('sales.pocs.create', compact('customers', 'preselectedCustomerId', 'leads', 'preselectedLeadId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'lead_id' => 'nullable|exists:leads,id',
            'type' => 'required|in:'.implode(',', Poc::TYPES),
            'scheduled_date' => 'nullable|date',
            'location' => 'nullable|string|max:500',
            'result_notes' => 'nullable|string',
        ]);

        $this->lockLeadLink($validated);

        if (! empty($validated['lead_id'])) {
            $validated['customer_id'] = Lead::find($validated['lead_id'])->customer_id;
        }

        $validated['status'] = 'scheduled';
        $validated['created_by'] = auth()->id();
        $poc = Poc::create($validated);

        if ($poc->lead_id) {
            LeadActivity::create([
                'lead_id' => $poc->lead_id,
                'user_id' => auth()->id(),
                'action' => 'poc_created',
            ]);
        }

        return $this->ajaxOrRedirect($request, 'sales.pocs.index',
            __('POC/Demo scheduled successfully.'), ['redirect' => route('sales.pocs.index')]);
    }

    public function show(Poc $poc)
    {
        $this->authorizeView($poc);
        $poc->load(['customer', 'creator', 'lead.customer']);

        return view('sales.pocs.show', compact('poc'));
    }

    public function edit(Poc $poc)
    {
        $this->authorizeView($poc);
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $leads = $this->leadOptions($poc->customer_id);

        return view('sales.pocs.edit', compact('poc', 'customers', 'leads'));
    }

    /**
     * Read-side object authorization: creator, owner of the related lead, or
     * management. Mirrors update()/destroy() and SalesMeetingController.
     */
    private function authorizeView(Poc $poc): void
    {
        $user = auth()->user();

        if ($user->hasRole('super-admin') || $user->can('manage-sales-leads')) {
            return;
        }

        // Data lama bisa tanpa created_by dan tanpa lead; jangan kunci.
        if ($poc->created_by === null && $poc->lead_id === null) {
            return;
        }

        $owner = ($poc->created_by !== null && (int) $poc->created_by === (int) $user->id)
            || ($poc->lead?->assigned_to !== null && (int) $poc->lead->assigned_to === (int) $user->id);

        abort_unless($owner, 403);
    }

    public function update(Request $request, Poc $poc)
    {
        // Ownership check: hanya pembuat record yang boleh mengubah. Super Admin bypass.
        if (! auth()->user()->hasRole('super-admin')) {
            abort_unless($poc->created_by !== null && (int) $poc->created_by === (int) auth()->id(), 403);
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'lead_id' => 'nullable|exists:leads,id',
            'type' => 'required|in:'.implode(',', Poc::TYPES),
            'scheduled_date' => 'nullable|date',
            'location' => 'nullable|string|max:500',
            'status' => 'required|in:'.implode(',', Poc::STATUSES),
            'result_notes' => 'nullable|string',
        ]);

        $this->lockLeadLink($validated);

        if (! empty($validated['lead_id'])) {
            $validated['customer_id'] = Lead::find($validated['lead_id'])->customer_id;
        }

        $poc->update($validated);

        return $this->ajaxOrRedirect($request, 'sales.pocs.index',
            __('POC/Demo updated successfully.'), ['redirect' => route('sales.pocs.index')]);
    }

    public function destroy(Request $request, Poc $poc)
    {
        // Ownership check: hanya pembuat record yang boleh menghapus. Super Admin bypass.
        if (! auth()->user()->hasRole('super-admin')) {
            abort_unless($poc->created_by !== null && (int) $poc->created_by === (int) auth()->id(), 403);
        }

        $poc->delete();

        return $this->ajaxOrRedirect($request, 'sales.pocs.index', __('POC/Demo deleted successfully.'));
    }

    private function leadOptions(?int $customerId = null)
    {
        $query = Lead::with('customer')->latest()->limit(100);
        if (auth()->user()?->hasRole('sales') && ! auth()->user()?->can('manage-marketing')) {
            $query->where('assigned_to', auth()->id());
        }
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        return $query->get(['id', 'customer_id', 'status', 'assigned_to']);
    }

    /**
     * Sales biasa hanya melihat POC/demo dari lead miliknya
     * (atau yang ia buat sendiri untuk data tanpa lead_id).
     */
    private function scopeToOwnLeads($query): void
    {
        $user = auth()->user();
        // Sales-<PT> holders must be scoped like plain sales.
        if (! $user || ! PtAccess::isSalesLike($user)) {
            return;
        }
        if ($user->can('manage-marketing') || $user->can('manage-sales-leads')) {
            return;
        }

        $userId = $user->id;
        $query->where(function ($q) use ($userId) {
            $q->whereHas('lead', fn ($l) => $l->where('assigned_to', $userId))
                ->orWhere(fn ($w) => $w->whereNull('lead_id')->where('created_by', $userId));
        });
    }
}
