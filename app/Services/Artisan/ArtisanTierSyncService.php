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
     * Recalculate tier from current profile metrics and save when changed.
     *
     * @return array{profile: ArtisanProfile, previous_tier: string|null, new_tier: string, changed: bool}
     */
    public function syncTierFromGrowthRules(ArtisanProfile $profile): array
    {
        $profile->refresh();
        $previous = $profile->tier !== null ? (string) $profile->tier : null;

        $payload = $this->growthProgress->buildPayload($profile);
        $currentGrowthTier = (string) ($payload['progress']['current_tier'] ?? 'Starter');
        $dbTier = strtolower($currentGrowthTier);

        if (! in_array($dbTier, ['starter', 'experience', 'trusted', 'pro', 'elite'], true)) {
            $dbTier = 'starter';
        }

        $changed = $previous !== $dbTier;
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
}
