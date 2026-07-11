<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Tracks failed PIN / password attempts and locks after 5 failures.
 */
final class CredentialAttemptService
{
    public const MAX_ATTEMPTS = 5;

    public const WARN_AT_ATTEMPT = 3;

    public function isPinLocked(User $user): bool
    {
        return $user->pin_locked_at !== null;
    }

    public function isPasswordLocked(User $user): bool
    {
        return $user->password_locked_at !== null;
    }

    public function assertPinNotLocked(User $user): void
    {
        if ($this->isPinLocked($user)) {
            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'PIN is locked. Reset your PIN with an SMS code.',
                    [
                        'code' => 'pin_locked',
                        'pin_locked' => true,
                        'attempts_remaining' => 0,
                    ]
                )
            );
        }
    }

    public function assertPasswordNotLocked(User $user): void
    {
        if ($this->isPasswordLocked($user)) {
            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Password is locked. Reset your password to continue.',
                    [
                        'code' => 'password_locked',
                        'password_locked' => true,
                        'attempts_remaining' => 0,
                    ]
                )
            );
        }
    }

    public function recordPinFailure(User $user): void
    {
        $attempts = (int) $user->pin_failed_attempts + 1;
        $payload = ['pin_failed_attempts' => $attempts];
        if ($attempts >= self::MAX_ATTEMPTS) {
            $payload['pin_locked_at'] = now();
        }
        $user->forceFill($payload)->save();
        $user->refresh();

        $remaining = max(0, self::MAX_ATTEMPTS - $attempts);

        if ($attempts >= self::MAX_ATTEMPTS) {
            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Too many incorrect PIN attempts. Reset your PIN to continue.',
                    [
                        'code' => 'pin_locked',
                        'pin_locked' => true,
                        'attempts_remaining' => 0,
                    ]
                )
            );
        }

        $message = $attempts >= self::WARN_AT_ATTEMPT
            ? "Incorrect PIN. Only {$remaining} attempt".($remaining === 1 ? '' : 's').' left.'
            : 'Incorrect PIN.';

        throw new HttpResponseException(
            response()->unprocessableEntity(
                $message,
                [
                    'code' => 'pin_incorrect',
                    'attempts_remaining' => $remaining,
                    'pin' => [$message],
                ]
            )
        );
    }

    public function recordPasswordFailure(User $user): void
    {
        $attempts = (int) $user->password_failed_attempts + 1;
        $payload = ['password_failed_attempts' => $attempts];
        if ($attempts >= self::MAX_ATTEMPTS) {
            $payload['password_locked_at'] = now();
        }
        $user->forceFill($payload)->save();
        $user->refresh();

        $remaining = max(0, self::MAX_ATTEMPTS - $attempts);

        if ($attempts >= self::MAX_ATTEMPTS) {
            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Too many incorrect password attempts. Reset your password to continue.',
                    [
                        'code' => 'password_locked',
                        'password_locked' => true,
                        'attempts_remaining' => 0,
                    ]
                )
            );
        }

        $message = $attempts >= self::WARN_AT_ATTEMPT
            ? "Incorrect password. Only {$remaining} attempt".($remaining === 1 ? '' : 's').' left.'
            : 'Incorrect password.';

        throw new HttpResponseException(
            response()->unprocessableEntity(
                $message,
                [
                    'code' => 'password_incorrect',
                    'attempts_remaining' => $remaining,
                    'password' => [$message],
                ]
            )
        );
    }

    public function clearPinFailures(User $user): void
    {
        $user->forceFill([
            'pin_failed_attempts' => 0,
            'pin_locked_at' => null,
        ])->save();
    }

    public function clearPasswordFailures(User $user): void
    {
        $user->forceFill([
            'password_failed_attempts' => 0,
            'password_locked_at' => null,
        ])->save();
    }
}
