<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * User yang dipilih untuk PIC/support engineer harus memegang role teknisi.
 */
class EngineerUser implements ValidationRule
{
    public function __construct(
        private readonly string $messageKey = 'The selected PIC is not an engineer.'
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! User::find((int) $value)?->isTechnician()) {
            $fail(__($this->messageKey));
        }
    }
}
