<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * User yang dipilih sebagai pemilik Sales pada survey harus role Sales
 * (sales atau sales-{PT}), bukan akun divisi lain.
 */
class SalesUser implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! User::find((int) $value)?->isSales()) {
            $fail(__('The selected user is not a sales user.'));
        }
    }
}
