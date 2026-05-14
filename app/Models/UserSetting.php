<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'setting_key',
        'setting_value',
    ];

    protected $casts = [
        'setting_value' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get a specific setting for a user
     */
    public static function getUserSetting($userId, $settingKey, $default = null)
    {
        $setting = static::where('user_id', $userId)
            ->where('setting_key', $settingKey)
            ->first();

        return $setting ? $setting->setting_value : $default;
    }

    /**
     * Set a specific setting for a user
     */
    public static function setUserSetting($userId, $settingKey, $settingValue)
    {
        return static::updateOrCreate(
            [
                'user_id' => $userId,
                'setting_key' => $settingKey,
            ],
            [
                'setting_value' => $settingValue,
            ]
        );
    }

    public static function getDefaultNotificationSettings(): array
    {
        return [];
    }

    public static function getDefaultAppearanceSettings(): array
    {
        return [];
    }

    /**
     * @return array{choose_artisan: bool}
     */
    public static function getDefaultPreferencesSettings(): array
    {
        return [
            'choose_artisan' => false,
        ];
    }

    /**
     * Initialize default settings for a user if they don't exist
     * This can be called from profile endpoint or any common endpoint
     */
    public static function initializeUserDefaults($userId): bool
    {
        $notificationExists = static::where('user_id', $userId)
            ->where('setting_key', 'notifications')
            ->exists();

        if (! $notificationExists) {
            static::create([
                'user_id' => $userId,
                'setting_key' => 'notifications',
                'setting_value' => static::getDefaultNotificationSettings(),
            ]);
        }

        $appearanceExists = static::where('user_id', $userId)
            ->where('setting_key', 'appearance')
            ->exists();

        if (! $appearanceExists) {
            static::create([
                'user_id' => $userId,
                'setting_key' => 'appearance',
                'setting_value' => static::getDefaultAppearanceSettings(),
            ]);
        }

        $preferencesExists = static::where('user_id', $userId)
            ->where('setting_key', 'preferences')
            ->exists();

        if (! $preferencesExists) {
            static::create([
                'user_id' => $userId,
                'setting_key' => 'preferences',
                'setting_value' => static::getDefaultPreferencesSettings(),
            ]);
        }

        return true;
    }

    /**
     * Get user settings with automatic initialization
     * This ensures defaults are created and returned if they don't exist
     */
    public static function getUserSettingsWithDefaults($userId): array
    {
        static::initializeUserDefaults($userId);

        return static::where('user_id', $userId)->get()
            ->pluck('setting_value', 'setting_key')
            ->toArray();
    }

    /**
     * Deep-merge preferences without dropping unknown keys.
     *
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    public static function mergePreferences(int $userId, array $patch): array
    {
        static::initializeUserDefaults($userId);
        $current = (array) static::getUserSetting($userId, 'preferences', []);
        $merged = array_merge($current, $patch);
        static::setUserSetting($userId, 'preferences', $merged);

        return $merged;
    }
}
