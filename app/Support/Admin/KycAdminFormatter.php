<?php

declare(strict_types=1);

namespace App\Support\Admin;

use App\Models\UserKyc;
use App\Support\ApiUserFormatter;
use App\Support\Identity\NinGenderExtractor;
use Carbon\CarbonInterface;

final class KycAdminFormatter
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(UserKyc $kyc, bool $isSuperAdmin, bool $includeMaskedNin = false): array
    {
        $payload = [
            'nin_status' => $kyc->nin_status,
            'nin_verified' => (bool) $kyc->nin_verified,
            'nin_verified_at' => $kyc->nin_verified_at?->toIso8601String(),
            'nin_first_name' => $kyc->nin_first_name,
            'nin_last_name' => $kyc->nin_last_name,
            'nin_gender' => $kyc->nin_gender ?? NinGenderExtractor::fromProviderResponse($kyc->identity_provider_response),
            'nin_failure_reason' => $kyc->nin_failure_reason,
            'nin_admin_verification_detail' => $kyc->nin_admin_verification_detail,
            'nin_photo_url' => ApiUserFormatter::publicJobMediaUrl($kyc->nin_photo_url),
            'face_photo' => ApiUserFormatter::publicJobMediaUrl($kyc->face_photo),
            'face_verified' => (bool) $kyc->face_verified,
            'kyc_status' => $kyc->kyc_status,
            'kyc_approved_at' => $kyc->kyc_approved_at?->toIso8601String(),
            'kyc_rejection_reason' => $kyc->kyc_rejection_reason,
            'alt_id_type' => $kyc->alt_id_type,
            'alt_id_verified' => (bool) $kyc->alt_id_verified,
            'alt_id_masked' => self::maskSensitiveId($kyc->alt_id_number),
        ];

        if ($includeMaskedNin) {
            $payload['nin_masked'] = self::maskSensitiveId($kyc->nin);
        }

        self::appendBirthInfo($payload, $kyc->nin_date_of_birth, $isSuperAdmin);

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function appendBirthInfo(array &$payload, ?CarbonInterface $birthdate, bool $isSuperAdmin): void
    {
        if ($birthdate === null) {
            return;
        }

        $age = self::ageFromBirthdate($birthdate);
        if ($age !== null) {
            $payload['nin_age_band'] = self::ageBandLabel($age);
            // Exact age only for super admins — band protects user privacy for other operators.
            if ($isSuperAdmin) {
                $payload['nin_age'] = $age;
            }
        }

        if ($isSuperAdmin) {
            $payload['nin_date_of_birth'] = $birthdate->toDateString();
        }
    }

    public static function ageFromBirthdate(CarbonInterface $birthdate): ?int
    {
        $age = $birthdate->age;

        return $age >= 0 ? $age : null;
    }

    /**
     * Privacy-friendly age band: Early 20s (20–23), Mid 20s (24–27), Late 20s (28–29), etc.
     */
    public static function ageBandLabel(int $age): string
    {
        if ($age < 13) {
            return 'Under 13';
        }
        if ($age < 20) {
            $mod = $age - 10;
            if ($mod <= 3) {
                return 'Early teens';
            }
            if ($mod <= 7) {
                return 'Mid teens';
            }

            return 'Late teens';
        }
        if ($age >= 100) {
            return '100+';
        }

        $decade = intdiv($age, 10) * 10;
        $mod = $age % 10;
        $band = match (true) {
            $mod <= 3 => 'Early',
            $mod <= 7 => 'Mid',
            default => 'Late',
        };

        return "{$band} {$decade}s";
    }

    public static function maskSensitiveId(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $len = mb_strlen($value);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', $len - 4).mb_substr($value, -4);
    }
}
