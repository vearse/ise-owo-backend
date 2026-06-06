<?php

namespace App\Support\Identity;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

final class NinVerificationUserMessage
{
    private const string DEFAULT_FAILURE = 'We could not verify your NIN. Check the number and try again, or contact support if the problem continues.';

    private const string DEFAULT_PENDING = 'NIN verification is temporarily unavailable. Please try again shortly.';

    /**
     * @param  array<string, mixed>|null  $json
     */
    public static function failure(?array $json, ?string $rawFallback = null): string
    {
        $candidate = self::extractCandidate($json, $rawFallback);
        if ($candidate === null) {
            return self::DEFAULT_FAILURE;
        }

        return self::sanitize($candidate) ?? self::DEFAULT_FAILURE;
    }

    public static function pendingUnavailable(): string
    {
        return self::DEFAULT_PENDING;
    }

    public static function nameMismatch(): string
    {
        return 'The name on your profile does not match your NIN record. Update your profile name to match your NIN, then try again.';
    }

    public static function verified(): string
    {
        return 'NIN verified successfully.';
    }

    /**
     * @param  array<string, mixed>|null  $json
     */
    private static function extractCandidate(?array $json, ?string $rawFallback): ?string
    {
        if (is_array($json)) {
            foreach (['detail', 'message', 'error', 'description', 'response_message'] as $key) {
                $value = Arr::get($json, $key);
                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }

        $raw = trim((string) ($rawFallback ?? ''));
        if ($raw === '' || str_starts_with($raw, '{') || str_starts_with($raw, '[')) {
            return null;
        }

        return $raw;
    }

    private static function sanitize(string $message): ?string
    {
        $normalized = Str::lower(trim($message));
        if ($normalized === '') {
            return null;
        }

        if (Str::contains($normalized, ['not found', 'no record', 'invalid nin', 'invalid number', 'does not exist'])) {
            return 'This NIN was not found. Confirm the 11-digit number and try again.';
        }

        if (Str::contains($normalized, ['name mismatch', 'name does not match'])) {
            return self::nameMismatch();
        }

        if (Str::contains($normalized, ['timeout', 'timed out', 'connection', 'network', 'unavailable', 'service down'])) {
            return 'Verification is temporarily unavailable. Please try again in a few minutes.';
        }

        if (Str::contains($normalized, ['unauthorized', 'forbidden', 'api key', 'authentication', 'invalid token'])) {
            return self::DEFAULT_PENDING;
        }

        if (Str::contains($normalized, ['rate limit', 'too many'])) {
            return 'Too many verification attempts. Please wait a moment and try again.';
        }

        if (mb_strlen($message) > 160 || Str::contains($message, ['stack trace', 'exception', 'sqlstate'])) {
            return null;
        }

        return rtrim($message, '.').'.';
    }
}
