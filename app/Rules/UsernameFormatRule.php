<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Profile\UsernameService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UsernameFormatRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Enter a valid username.');

            return;
        }

        $error = UsernameService::formatError($value);
        if ($error !== null) {
            $fail($error);
        }
    }
}
