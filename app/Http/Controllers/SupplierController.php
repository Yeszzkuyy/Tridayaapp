<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Master pemasok pengadaan. Terpisah dari `partners` (relasi marketing).
 * Tulis: manage-admin (Admin/Purchasing) atau manage-suppliers (Estimator
 * lewat EstimatorSupplierController). Baca: view-supplier-pos|manage-admin.
 */
class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $suppliers = Supplier::query()
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->whereLike('name', "%{$request->q}%")
                    ->orWhereLike('code', "%{$request->q}%")
                    ->orWhereLike('contact_person', "%{$request->q}%");
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        return view('admin.suppliers.create');
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        Supplier::create($validated);

        return redirect()->route('admin.suppliers.index')->with('success', __('Supplier added successfully.'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.suppliers.edit', compact('supplier'));
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = (bool) ($validated['is_active'] ?? false);

        $supplier->update($validated);

        return redirect()->route('admin.suppliers.index')->with('success', __('Supplier updated successfully.'));
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        // Nonaktifkan, jangan hapus permanen: PO historis tetap terbaca.
        $supplier->update(['is_active' => false]);

        return redirect()->route('admin.suppliers.index')->with('success', __('Supplier deactivated.'));
    }
}
