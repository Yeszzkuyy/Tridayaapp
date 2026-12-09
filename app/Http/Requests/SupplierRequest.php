<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi supplier dipakai bersama Admin (admin.suppliers.*) dan
 * Estimator (estimator.suppliers.*). Otorisasi tetap di route middleware:
 * manage-admin atau manage-suppliers.
 */
class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->can('manage-admin') || $user->can('manage-suppliers'));
    }

    public function rules(): array
    {
        $supplier = $this->route('supplier');

        return [
            'code' => [
                'nullable', 'string', 'max:50',
                Rule::unique('suppliers')->ignore($supplier),
            ],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('suppliers')->ignore($supplier),
            ],
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => __('A supplier with this name already exists.'),
            'code.unique' => __('A supplier with this code already exists.'),
        ];
    }
}
