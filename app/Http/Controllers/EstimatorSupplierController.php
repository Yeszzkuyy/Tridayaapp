<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;

/**
 * Kelola master supplier dari menu Estimator (Estimator -> Suppliers),
 * supaya estimator tidak menunggu Admin saat butuh pemasok baru.
 * Route: permission manage-suppliers (estimator) atau manage-admin.
 * Data yang dipakai sama dengan Admin; modul procurement (PO/invoice/
 * pembayaran supplier) tetap hanya di menu Admin.
 */
class EstimatorSupplierController extends Controller
{
    public function create(): View
    {
        return view('estimator.suppliers.create');
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        Supplier::create($validated);

        return redirect()->route('estimator.suppliers')->with('success', __('Supplier added successfully.'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('estimator.suppliers.edit', compact('supplier'));
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = (bool) ($validated['is_active'] ?? false);

        $supplier->update($validated);

        return redirect()->route('estimator.suppliers')->with('success', __('Supplier updated successfully.'));
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        // Nonaktifkan, jangan hapus permanen: PO historis tetap terbaca.
        $supplier->update(['is_active' => false]);

        return redirect()->route('estimator.suppliers')->with('success', __('Supplier deactivated.'));
    }
}
