<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use App\Models\UserSetting;

/**
 * Customer preference: minimum artisan tier for dispatch pool (selected tier and above).
 */
final class CustomerArtisanTierFilter
{
    /** Customer must complete more than this many jobs before configuring the filter. */
    public const MIN_COMPLETED_JOBS_TO_CONFIGURE = 5;

    /** @var list<string> */
    public const ALLOWED_MIN_TIERS = ['starter', 'experience', 'trusted'];

    public static function canConfigure(User $user): bool
    {
        $user->loadMissing('kyc');

        if (! ($user->kyc?->nin_verified ?? false)) {
            return false;
        }

        $completed = Job::query()
            ->where('customer_id', $user->id)
            ->where('status', JobStatus::Completed)
            ->count();

        return $completed > self::MIN_COMPLETED_JOBS_TO_CONFIGURE;
    }

    public static function tierRank(?string $tier): int
    {
        return match (strtolower(trim((string) $tier))) {
            'elite' => 5,
            'pro' => 4,
            'trusted' => 3,
            'experience' => 2,
            default => 1,
        };
    }

    public static function meetsMinimum(?string $artisanTier, string $minTier): bool
    {
        return self::tierRank($artisanTier) >= self::tierRank($minTier);
    }

    public static function effectiveMinTierForUser(User $user): string
    {
        if (! self::canConfigure($user)) {
            return 'starter';
        }

        $prefs = UserSetting::mergedPreferencesForUser((int) $user->id);
        $min = strtolower(trim((string) ($prefs['min_artisan_tier'] ?? 'starter')));

        if (! in_array($min, self::ALLOWED_MIN_TIERS, true)) {
            return 'starter';
        }

        return $min;
    }
}
