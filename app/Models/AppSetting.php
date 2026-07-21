<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    public const KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD = 'customer_booking_kyc_job_threshold';

    public const KEY_CHAT_OPEN_AT_JOB_STATUS = 'chat_open_at_job_status';

    public const KEY_CODE_OF_CONDUCT_REQUIRED_ACCEPTANCES = 'code_of_conduct_required_acceptances';

    public const KEY_FEES_FREE_UNTIL = 'fees_free_until';

    public const KEY_PRE_BOOKING_INACTIVITY_HOURS = 'pre_booking_inactivity_hours';

    public const KEY_PRE_BOOKING_EXPIRY_NUDGE_HOURS = 'pre_booking_expiry_nudge_hours';

    public const KEY_RECURRING_BILLING_WEEKLY_DAY = 'recurring_billing_weekly_day';

    public const KEY_RECURRING_BILLING_MONTHLY_DAY = 'recurring_billing_monthly_day';

    public const KEY_MOBILE_LATEST_VERSION = 'mobile_latest_version';

    public const KEY_MOBILE_REQUIRE_LATEST = 'mobile_require_latest';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getInt(string $key, int $default): int
    {
        $cacheKey = self::cacheKey($key);

        $raw = Cache::remember($cacheKey, 86_400, function () use ($key): ?string {
            $row = static::query()->where('key', $key)->first();

            return $row?->value;
        });

        if ($raw === null || $raw === '') {
            return $default;
        }

        if (is_numeric($raw)) {
            $n = (int) $raw;

            return max(0, $n);
        }

        return $default;
    }

    public static function getString(string $key, string $default): string
    {
        $cacheKey = self::cacheKey($key);

        $raw = Cache::remember($cacheKey, 86_400, function () use ($key): ?string {
            $row = static::query()->where('key', $key)->first();

            return $row?->value;
        });

        if ($raw === null || $raw === '') {
            return $default;
        }

        return $raw;
    }

    public static function putString(string $key, string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
        Cache::forget(self::cacheKey($key));
    }

    public static function putInt(string $key, int $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
        Cache::forget(self::cacheKey($key));
    }

    public static function putBool(string $key, bool $value): void
    {
        static::putString($key, $value ? '1' : '0');
    }

    public static function getBool(string $key, bool $default): bool
    {
        $cacheKey = self::cacheKey($key);

        $raw = Cache::remember($cacheKey, 86_400, function () use ($key): ?string {
            $row = static::query()->where('key', $key)->first();

            return $row?->value;
        });

        if ($raw === null || $raw === '') {
            return $default;
        }

        return self::truthy($raw);
    }

    public static function truthy(string $raw): bool
    {
        return in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
    }

    public static function forgetCacheForKey(string $key): void
    {
        Cache::forget(self::cacheKey($key));
    }

    private static function cacheKey(string $key): string
    {
        return 'app_settings.'.$key;
    }
}
