<?php

declare(strict_types=1);

namespace App\Support\Auth;

use App\Models\User;
use App\Support\NigerianPhoneNormalizer;

/**
 * Allows designated review / QA accounts to sign in with password only
 * (no untrusted-device OTP or device_id requirement).
 */
final class AuthVerificationBypass
{
    /** @return list<int> */
    public static function bypassUserIds(): array
    {
        $raw = config('trusted_devices.bypass_otp_user_ids', [1]);

        return is_array($raw)
            ? array_values(array_filter(array_map(intval(...), $raw), static fn (int $id): bool => $id > 0))
            : [1];
    }

    /** @return list<string> */
    public static function bypassPhones(): array
    {
        $raw = config('trusted_devices.bypass_otp_phones', ['+2349079587368']);

        if (! is_array($raw)) {
            return ['+2349079587368'];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $phone): string => trim((string) $phone), $raw),
            static fn (string $phone): bool => $phone !== '',
        ));
    }

    public static function phoneIsBypass(?string $phone): bool
    {
        if ($phone === null || trim($phone) === '') {
            return false;
        }

        try {
            $normalized = NigerianPhoneNormalizer::normalize($phone);
        } catch (\Throwable) {
            return false;
        }

        foreach (self::bypassPhones() as $bypassPhone) {
            try {
                if (NigerianPhoneNormalizer::normalize($bypassPhone) === $normalized) {
                    return true;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return false;
    }

    public static function userIsBypass(User $user): bool
    {
        if (in_array((int) $user->id, self::bypassUserIds(), true)) {
            return true;
        }

        return self::phoneIsBypass($user->phone);
    }
}
