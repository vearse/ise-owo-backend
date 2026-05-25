<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

final class MarketingComingSoon
{
    public static function shouldShow(): bool
    {
        $mode = strtolower(trim((string) config('marketing.coming_soon_mode', 'auto')));

        return match ($mode) {
            'never' => false,
            'always' => true,
            'auto' => self::beforeLaunch(),
            default => self::fallbackUnknownMode($mode),
        };
    }

    private static function fallbackUnknownMode(string $mode): bool
    {
        Log::warning('Invalid COMING_SOON_MODE; falling back to auto.', ['mode' => $mode]);

        return self::beforeLaunch();
    }

    public static function launchAt(): Carbon
    {
        $raw = (string) config('marketing.launch_at');
        $tz = (string) config('app.timezone', 'UTC');

        return Carbon::parse($raw, $tz);
    }

    private static function beforeLaunch(): bool
    {
        return now()->timezone(config('app.timezone', 'UTC'))->lt(self::launchAt());
    }
}
