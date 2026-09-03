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

    public const KEY_ARTISAN_BROWSE_CARD_SECTION_HEADER = 'artisan_browse_card_section_header';

    public const KEY_ARTISAN_BROWSE_CARD_HEADLINES = 'artisan_browse_card_headlines';

    public const KEY_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS = 'artisan_browse_card_headline_rotate_seconds';

    public const KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_2 = 'artisan_browse_card_promo_line_2';

    public const KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_3 = 'artisan_browse_card_promo_line_3';

    public const KEY_VIDEO_UPLOAD_MAX_BYTES = 'video_upload_max_bytes';

    public const DEFAULT_VIDEO_UPLOAD_MAX_BYTES = 104_857_600;

    public const KEY_SHOWCASE_MAX_ACTIVE = 'showcase_max_active';

    public const DEFAULT_SHOWCASE_MAX_ACTIVE = 1;

    public const KEY_SHOWCASE_LIFETIME_HOURS = 'showcase_lifetime_hours';

    public const DEFAULT_SHOWCASE_LIFETIME_HOURS = 72;

    /** When false, artisans cannot open or publish Showcase on mobile. */
    public const KEY_SHOWCASE_OPEN = 'showcase_open';

    public const DEFAULT_SHOWCASE_OPEN = true;

    /** Optional ISO-8601 datetime; Showcase stays closed until this time when set in the future. */
    public const KEY_SHOWCASE_OPENS_AT = 'showcase_opens_at';

    /** @var list<string> */
    public const DEFAULT_ARTISAN_BROWSE_CARD_HEADLINES = [
        'Need another service?',
        'Browse artisans on Ise Owo',
        'Book trusted pros near you',
    ];

    public const DEFAULT_ARTISAN_BROWSE_CARD_SECTION_HEADER = 'Check other artisan services';

    public const DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_2 = 'Refer your customer and earn ₦500';

    public const DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_3 = 'Switch to customer mode in one tap';

    public const DEFAULT_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS = 86_400;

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

    /**
     * @param  list<string>  $default
     * @return list<string>
     */
    public static function getJsonStringArray(string $key, array $default): array
    {
        $raw = self::getString($key, '');

        if ($raw === '') {
            return $default;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return $default;
        }

        $items = array_values(array_filter(
            array_map(static fn (mixed $item): string => trim((string) $item), $decoded),
            static fn (string $item): bool => $item !== '',
        ));

        return $items !== [] ? $items : $default;
    }

    /**
     * @param  list<string>  $values
     */
    public static function putJsonStringArray(string $key, array $values): void
    {
        $clean = array_values(array_filter(
            array_map(static fn (mixed $item): string => trim((string) $item), $values),
            static fn (string $item): bool => $item !== '',
        ));

        self::putString($key, json_encode($clean, JSON_THROW_ON_ERROR));
    }

    private static function cacheKey(string $key): string
    {
        return 'app_settings.'.$key;
    }
}
