<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Models\ArtisanProfile;
use Carbon\Carbon;

/**
 * Persists {@see ArtisanProfile::$tier} from growth config rules (jobs, rating, certifications).
 */
final class ArtisanTierSyncService
{
    private const SENIOR_MIN_AGE = 27;

    public function __construct(
        private ArtisanGrowthProgressService $growthProgress,
    ) {}

    /**
     * Admin-only: promote Starter → Experience when veteran path qualifies.
     *
     * Eligible when either:
     * - 4+ verified service years and at least one admin-approved certification, or
     * - age above 27 with more than 4 verified service years (no certificate required).
     *
     * @return array{
     *     eligible: bool,
     *     years_experience: int,
     *     verified_certifications: int,
     *     user_age: int|null,
     *     promotion_path: string|null,
     *     message: string
     * }
     */
    public function evaluateStarterExperiencePromotion(ArtisanProfile $profile): array
    {
        $profile->refresh();
        $profile->loadMissing('user.kyc');
        $tier = strtolower((string) ($profile->tier ?? 'starter'));
        $payload = $this->growthProgress->buildPayload($profile);
        $verifiedYears = (int) ($payload['metrics']['verified_service_years_experience'] ?? 0);
        $yearsExperience = (int) ($payload['metrics']['years_experience'] ?? 0);
        $verifiedCerts = (int) ($payload['metrics']['verified_certifications_count'] ?? 0);
        $yearsRequired = (int) config('artisan_growth.experience.years_path', 4);
        $userAge = $this->resolveUserAge($profile);

        $base = [
            'years_experience' => $yearsExperience,
            'verified_certifications' => $verifiedCerts,
            'user_age' => $userAge,
            'promotion_path' => null,
        ];

        if ($tier !== 'starter') {
            return array_merge($base, [
                'eligible' => false,
                'message' => 'Recalculate tier only applies to Starter artisans (promotes to Experience when qualified).',
            ]);
        }

        if ($userAge !== null && $userAge > self::SENIOR_MIN_AGE && $yearsExperience > $yearsRequired) {
            return array_merge($base, [
                'eligible' => true,
                'promotion_path' => 'senior_experience',
                'message' => sprintf(
                    'Eligible for Experience tier (age %d with %d+ years experience; certificate not required).',
                    $userAge,
                    $yearsRequired + 1,
                ),
            ]);
        }

        if ($verifiedYears < $yearsRequired) {
            return array_merge($base, [
                'eligible' => false,
                'message' => sprintf(
                    'Certification path requires at least %d verified service years (currently %d). Senior path: age above %d with more than %d years experience (currently %d).',
                    $yearsRequired,
                    $verifiedYears,
                    self::SENIOR_MIN_AGE,
                    $yearsRequired,
                    $yearsExperience,
                ),
            ]);
        }

        if ($verifiedCerts < 1) {
            $seniorHint = $userAge !== null && $userAge <= self::SENIOR_MIN_AGE
                ? sprintf(' Or age above %d with more than %d years experience (currently age %d, %d years).', self::SENIOR_MIN_AGE, $yearsRequired, $userAge, $yearsExperience)
                : ($userAge === null
                    ? sprintf(' Or verified age above %d with more than %d years experience.', self::SENIOR_MIN_AGE, $yearsRequired)
                    : ($yearsExperience <= $yearsRequired
                        ? sprintf(' Senior path also requires more than %d years experience (currently %d).', $yearsRequired, $yearsExperience)
                        : ''));

            return array_merge($base, [
                'eligible' => false,
                'message' => 'Requires at least one admin-approved certification linked to a service.'.$seniorHint,
            ]);
        }

        return array_merge($base, [
            'eligible' => true,
            'promotion_path' => 'certification',
            'message' => 'Eligible for Experience tier (4+ verified service years and approved certification).',
        ]);
    }

    /**
     * Admin manual promotion Starter → Experience (certificate or senior experience path).
     *
     * @return array{profile: ArtisanProfile, previous_tier: string|null, new_tier: string, changed: bool, message: string}
     */
    public function adminPromoteStarterToExperience(ArtisanProfile $profile): array
    {
        $profile->refresh();
        $previous = $profile->tier !== null ? (string) $profile->tier : null;
        $evaluation = $this->evaluateStarterExperiencePromotion($profile);

        if (! $evaluation['eligible']) {
            return [
                'profile' => $profile,
                'previous_tier' => $previous,
                'new_tier' => strtolower((string) ($profile->tier ?? 'starter')),
                'changed' => false,
                'message' => $evaluation['message'],
            ];
        }

        $profile->forceFill(['tier' => 'experience'])->save();
        $profile->refresh();

        return [
            'profile' => $profile,
            'previous_tier' => $previous,
            'new_tier' => 'experience',
            'changed' => true,
            'message' => sprintf('Tier updated from %s to experience.', $previous ?? 'starter'),
        ];
    }

    /**
     * Recalculate tier from current profile metrics and save when changed.
     *
     * @return array{profile: ArtisanProfile, previous_tier: string|null, new_tier: string, changed: bool}
     */
    public function syncTierFromGrowthRules(ArtisanProfile $profile): array
    {
        $profile->refresh();
        $previous = $profile->tier !== null ? (string) $profile->tier : null;
        $previousNormalized = strtolower($previous ?? 'starter');

        $payload = $this->growthProgress->buildPayload($profile);
        $currentGrowthTier = (string) ($payload['progress']['current_tier'] ?? 'Starter');
        $dbTier = strtolower($currentGrowthTier);

        if (! in_array($dbTier, ['starter', 'experience', 'trusted', 'pro', 'elite'], true)) {
            $dbTier = 'starter';
        }

        // Experience is only reachable from Starter — never demote Trusted+ artisans to Experience.
        if ($dbTier === 'experience' && $this->tierRank($previousNormalized) > $this->tierRank('experience')) {
            $dbTier = $previousNormalized;
        }

        // Automatic sync only upgrades tier; metrics dips must not downgrade artisans.
        if ($this->tierRank($dbTier) < $this->tierRank($previousNormalized)) {
            $dbTier = $previousNormalized;
        }

        $changed = $previousNormalized !== $dbTier;
        if ($changed) {
            $profile->forceFill(['tier' => $dbTier])->save();
            $profile->refresh();
        }

        return [
            'profile' => $profile,
            'previous_tier' => $previous,
            'new_tier' => $dbTier,
            'changed' => $changed,
        ];
    }

    private function resolveUserAge(ArtisanProfile $profile): ?int
    {
        $kyc = $profile->user?->kyc;
        if ($kyc === null) {
            return null;
        }

        if ($kyc->nin_age !== null) {
            return (int) $kyc->nin_age;
        }

        if ($kyc->nin_date_of_birth !== null) {
            return Carbon::parse($kyc->nin_date_of_birth)->age;
        }

        return null;
    }

    private function tierRank(string $tier): int
    {
        return match (strtolower($tier)) {
            'elite' => 5,
            'pro' => 4,
            'trusted' => 3,
            'experience' => 2,
            default => 1,
        };
    }
}
