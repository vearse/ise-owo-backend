<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    public const KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD = 'customer_booking_kyc_job_threshold';

    public const KEY_CODE_OF_CONDUCT_REQUIRED_ACCEPTANCES = 'code_of_conduct_required_acceptances';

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

    public static function putInt(string $key, int $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
        Cache::forget(self::cacheKey($key));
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
