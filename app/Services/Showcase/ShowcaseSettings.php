<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Models\AppSetting;
use Carbon\CarbonImmutable;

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

    /**
     * Whether artisans may use Showcase on mobile (create / hub entry).
     * Closed when the admin toggle is off, or a future opens_at is still pending.
     */
    public static function isOpen(): bool
    {
        $enabled = AppSetting::getBool(
            AppSetting::KEY_SHOWCASE_OPEN,
            AppSetting::DEFAULT_SHOWCASE_OPEN,
        );

        if (! $enabled) {
            return false;
        }

        $opensAt = self::opensAt();
        if ($opensAt !== null && CarbonImmutable::now()->lt($opensAt)) {
            return false;
        }

        return true;
    }

    public static function opensAt(): ?CarbonImmutable
    {
        $raw = trim(AppSetting::getString(AppSetting::KEY_SHOWCASE_OPENS_AT, ''));
        if ($raw === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function opensAtIso(): ?string
    {
        return self::opensAt()?->toIso8601String();
    }
}
