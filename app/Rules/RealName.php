<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nama orang yang layak tampil di quotation, BAST, dan dokumen resmi.
 * Menolak nama akun seperti "engineer3dy 05" (angka, simbol, atau handle).
 */
class RealName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $name = trim((string) $value);

        if (mb_strlen($name) < 3) {
            $fail(__('The :attribute must be at least 3 characters.'));

            return;
        }

        if (! preg_match("/^[\p{L}\p{M}][\p{L}\p{M} .,'\-]*$/u", $name)) {
            $fail(__('Use a real person name: letters, spaces, dots, commas, apostrophes, or hyphens only.'));
        }
    }
}
