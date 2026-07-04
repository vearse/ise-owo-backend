<?php

declare(strict_types=1);

namespace App\Services\Audit;

final class AuditRedactor
{
    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password',
        'pin',
        'pin_hash',
        'token',
        'otp',
        'reset_otp',
        'secret',
        'authorization',
        'remember_token',
    ];

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    public static function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $redacted = [];

        foreach ($values as $key => $value) {
            if (self::isSensitiveKey((string) $key)) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $nested */
                $nested = $value;
                $redacted[$key] = self::redact($nested) ?? [];

                continue;
            }

            $redacted[$key] = $value;
        }

        return $redacted;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($normalized === $sensitive || str_contains($normalized, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
