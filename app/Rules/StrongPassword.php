<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class StrongPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $s = (string) $value;
        if (strlen($s) < 8) {
            $fail('The :attribute must be at least 8 characters.');

            return;
        }
        if (! preg_match('/[A-Z]/', $s)) {
            $fail('The :attribute must contain at least one uppercase letter.');

            return;
        }
        if (! preg_match('/\d/', $s)) {
            $fail('The :attribute must contain at least one number.');
        }
    }
}
