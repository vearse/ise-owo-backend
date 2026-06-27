<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class AdminEmailDomain implements ValidationRule
{
    private const DOMAIN = '@iseowoapp.com';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = strtolower(trim((string) $value));

        if (! str_ends_with($email, self::DOMAIN)) {
            $fail('Admin email must end with @iseowoapp.com.');
        }
    }
}
