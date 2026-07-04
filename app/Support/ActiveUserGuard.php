<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\ValidationException;

final class ActiveUserGuard
{
    public static function ensureCanAuthenticate(User $user): void
    {
        if ($user->is_active) {
            return;
        }

        throw ValidationException::withMessages([
            'phone' => ['This account has been suspended. Contact support if you believe this is a mistake.'],
        ]);
    }
}
