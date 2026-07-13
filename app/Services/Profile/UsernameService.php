<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class UsernameService
{
    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 30;

    /** @var list<string> */
    private const RESERVED = [
        'admin',
        'administrator',
        'artisan',
        'customer',
        'help',
        'iseowo',
        'ise_owo',
        'marketplace',
        'moderator',
        'official',
        'root',
        'support',
        'system',
        'user',
    ];

    public static function normalize(string $username): string
    {
        return strtolower(trim($username));
    }

    public static function formatError(string $username): ?string
    {
        $raw = trim($username);
        if ($raw === '') {
            return 'Username is required.';
        }

        if (mb_strlen($raw) < self::MIN_LENGTH) {
            return 'Username must be at least '.self::MIN_LENGTH.' characters.';
        }

        if (mb_strlen($raw) > self::MAX_LENGTH) {
            return 'Username must be at most '.self::MAX_LENGTH.' characters.';
        }

        if (! preg_match('/^[a-zA-Z0-9](?:[a-zA-Z0-9._]*[a-zA-Z0-9])?$/', $raw)) {
            return 'Use letters, numbers, periods, and underscores. It cannot start or end with a period.';
        }

        if (str_contains($raw, '..')) {
            return 'Username cannot contain consecutive periods.';
        }

        $normalized = self::normalize($raw);
        if (in_array($normalized, self::RESERVED, true)) {
            return 'This username is not available.';
        }

        return null;
    }

    /**
     * @return array{available: bool, username: string, reason?: string}
     */
    public function checkAvailability(string $username, ?User $except = null): array
    {
        $normalized = self::normalize($username);
        $formatError = self::formatError($username);
        if ($formatError !== null) {
            return [
                'available' => false,
                'username' => $normalized,
                'reason' => $formatError,
            ];
        }

        $query = User::query()->whereRaw('LOWER(username) = ?', [$normalized]);
        if ($except !== null) {
            $query->whereKeyNot($except->id);
        }

        if ($query->exists()) {
            return [
                'available' => false,
                'username' => $normalized,
                'reason' => 'This username is already taken.',
            ];
        }

        return [
            'available' => true,
            'username' => $normalized,
        ];
    }

    public function canChangeUsername(User $user): bool
    {
        if ($user->username_updated_at === null) {
            return true;
        }

        return Carbon::parse($user->username_updated_at)->addDays(3)->isPast();
    }

    public function nextChangeAllowedAt(User $user): ?Carbon
    {
        if ($user->username_updated_at === null) {
            return null;
        }

        $next = Carbon::parse($user->username_updated_at)->addDays(3);
        if ($next->isPast()) {
            return null;
        }

        return $next;
    }

    /**
     * @throws ValidationException
     */
    public function applyChange(User $user, string $username): void
    {
        $normalized = self::normalize($username);
        $current = $user->username !== null ? self::normalize((string) $user->username) : null;

        if ($current === $normalized) {
            return;
        }

        if (! $this->canChangeUsername($user)) {
            $next = $this->nextChangeAllowedAt($user);
            throw ValidationException::withMessages([
                'username' => [
                    'You can change your username again on '.$next?->timezone(config('app.timezone'))->format('j M Y, g:i A').'.',
                ],
            ]);
        }

        $check = $this->checkAvailability($username, $user);
        if (! $check['available']) {
            throw ValidationException::withMessages([
                'username' => [$check['reason'] ?? 'This username is not available.'],
            ]);
        }

        $user->forceFill([
            'username' => $normalized,
            'username_updated_at' => now(),
        ]);
    }

    /**
     * @return array{can_change_username: bool, username_change_allowed_at: string|null}
     */
    public static function changeMeta(User $user): array
    {
        $service = new self;

        return [
            'can_change_username' => $service->canChangeUsername($user),
            'username_change_allowed_at' => $service->nextChangeAllowedAt($user)?->toIso8601String(),
        ];
    }
}
