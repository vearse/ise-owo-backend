<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Models\AppSetting;

final class ShowcaseSettings
{
    public static function maxActive(): int
    {
        $n = AppSetting::getInt(
            AppSetting::KEY_SHOWCASE_MAX_ACTIVE,
            AppSetting::DEFAULT_SHOWCASE_MAX_ACTIVE,
        );

        return max(1, min(2, $n));
    }

    /** How long a published showcase stays Active before moving to portfolio. */
    public static function lifetimeHours(): int
    {
        $n = AppSetting::getInt(
            AppSetting::KEY_SHOWCASE_LIFETIME_HOURS,
            AppSetting::DEFAULT_SHOWCASE_LIFETIME_HOURS,
        );

        return max(1, min(720, $n));
    }
}
