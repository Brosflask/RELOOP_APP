<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A Ghana mobile number in any common format: 024 123 4567, +233 24 123 4567, 233241234567. */
class GhanaPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match('/^233[2-5][0-9]{8}$/', (string) User::normalisePhone((string) $value))) {
            $fail('Enter a Ghana mobile number, for example 024 123 4567.');
        }
    }
}
