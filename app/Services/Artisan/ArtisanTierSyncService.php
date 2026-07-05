<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Models\ArtisanProfile;

/**
 * Persists {@see ArtisanProfile::$tier} from growth config rules (jobs, rating, certifications).
 */
final class ArtisanTierSyncService
{
    public function __construct(
        private ArtisanGrowthProgressService $growthProgress,
    ) {}

    /**
     * Admin-only: promote Starter → Experience when veteran path qualifies (4+ years + verified cert).
     *
     * @return array{
     *     eligible: bool,
     *     years_experience: int,
     *     verified_certifications: int,
     *     message: string
     * }
     */
    public function evaluateStarterExperiencePromotion(ArtisanProfile $profile): array
    {
        $profile->refresh();
        $tier = strtolower((string) ($profile->tier ?? 'starter'));
        $payload = $this->growthProgress->buildPayload($profile);
        $years = (int) ($payload['metrics']['verified_service_years_experience'] ?? 0);
        $verifiedCerts = (int) ($payload['metrics']['verified_certifications_count'] ?? 0);
        $yearsRequired = (int) config('artisan_growth.experience.years_path', 4);

        if ($tier !== 'starter') {
            return [
                'eligible' => false,
                'years_experience' => $years,
                'verified_certifications' => $verifiedCerts,
                'message' => 'Recalculate tier only applies to Starter artisans (promotes to Experience when qualified).',
            ];
        }

        if ($years < $yearsRequired) {
            return [
                'eligible' => false,
                'years_experience' => $years,
                'verified_certifications' => $verifiedCerts,
                'message' => "Requires a service with at least {$yearsRequired} years experience and an admin-approved certification for that service (currently {$years} verified service years).",
            ];
        }

        if ($verifiedCerts < 1) {
            return [
                'eligible' => false,
                'years_experience' => $years,
                'verified_certifications' => $verifiedCerts,
                'message' => 'Requires at least one admin-approved certification linked to a service.',
            ];
        }

        return [
            'eligible' => true,
            'years_experience' => $years,
            'verified_certifications' => $verifiedCerts,
            'message' => 'Eligible for Experience tier (4+ verified service years and approved certification).',
        ];
    }

    /**
     * Admin manual promotion Starter → Experience (veteran certificate path only).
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
