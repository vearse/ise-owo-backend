<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    use HasFactory;

    public const KEY_NOTIFICATIONS = 'notifications';

    public const KEY_PREFERENCES = 'preferences';

    public const KEY_ARTISAN_PREFERENCES = 'artisan_preferences';

    public const KEY_APPEARANCE = 'appearance';

    public const NOTIFICATION_JOB_LIFECYCLE = 'job_lifecycle';

    public const NOTIFICATION_QUOTES_OFFERS = 'quotes_offers';

    public const NOTIFICATION_REVIEWS = 'reviews';

    public const NOTIFICATION_PROMOS_REFERRALS = 'promos_referrals';

    public const NOTIFICATION_CHAT_MESSAGES = 'chat_messages';

    public const NOTIFICATION_PRE_BOOKING_MESSAGES = 'pre_booking_messages';

    public const NOTIFICATION_SHOWCASE = 'showcase';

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

    /**
     * Notification topic toggles (push + database together).
     *
     * Keys: {@see self::NOTIFICATION_JOB_LIFECYCLE}, {@see self::NOTIFICATION_QUOTES_OFFERS},
     * {@see self::NOTIFICATION_REVIEWS}, {@see self::NOTIFICATION_PROMOS_REFERRALS}
     *
     * @return array<string, bool>
     */
    public static function getDefaultNotificationSettings(): array
    {
        return [
            self::NOTIFICATION_JOB_LIFECYCLE => true,
            self::NOTIFICATION_QUOTES_OFFERS => true,
            self::NOTIFICATION_REVIEWS => true,
            self::NOTIFICATION_PROMOS_REFERRALS => true,
            self::NOTIFICATION_CHAT_MESSAGES => true,
            self::NOTIFICATION_PRE_BOOKING_MESSAGES => true,
            self::NOTIFICATION_SHOWCASE => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getDefaultAppearanceSettings(): array
    {
        return [];
    }

    /**
     * Customer / booking UX preferences.
     *
     * - choose_artisan: customer picks artisan vs auto
     * - reveal_phone_to_assigned_artisan: when false, assigned artisan sees masked customer phone in job API
     * - chat_only_contact: in-app chat enabled for active bookings (customer cannot disable yet)
     *
     * @return array{choose_artisan: bool, reveal_phone_to_assigned_artisan: bool, chat_only_contact: bool, browse_as_customer: bool, min_artisan_tier: string}
     */
    public static function getDefaultPreferencesSettings(): array
    {
        return [
            'choose_artisan' => false,
            'reveal_phone_to_assigned_artisan' => true,
            'chat_only_contact' => true,
            /** Mobile-only: artisans stay {@see UserType::Artisan}; this toggles customer tab shell. */
            'browse_as_customer' => false,
            /** Minimum artisan tier for dispatch (selected tier and above). */
            'min_artisan_tier' => 'starter',
        ];
    }

    /**
     * Artisan-only preferences (stored under {@see self::KEY_ARTISAN_PREFERENCES}).
     *
     * @return array{
     *     hidden_from_discovery: bool,
     *     highlight_same_day_service: bool,
     *     default_quote_template: string|null,
     *     show_starting_price_on_profile: bool,
     *     materials_default: string,
     *     prompt_review_request_after_job: bool
     * }
     */
    public static function getDefaultArtisanPreferencesSettings(): array
    {
        return [
            'hidden_from_discovery' => false,
            'highlight_same_day_service' => false,
            'default_quote_template' => null,
            'show_starting_price_on_profile' => true,
            'materials_default' => 'discuss',
            'prompt_review_request_after_job' => true,
        ];
    }

    /**
     * Merge defaults with stored notification settings; return whether $topic is enabled (default true if unknown key).
     */
    public static function notificationsTopicEnabled(int $userId, string $topic): bool
    {
        static::initializeUserDefaults($userId);
        $defaults = static::getDefaultNotificationSettings();
        $saved = static::getUserSetting($userId, self::KEY_NOTIFICATIONS, []);
        $merged = array_merge($defaults, is_array($saved) ? $saved : []);

        if (! array_key_exists($topic, $merged)) {
            return true;
        }

        return (bool) $merged[$topic];
    }

    /**
     * Initialize default settings for a user if they don't exist
     * This can be called from profile endpoint or any common endpoint
     */
    public static function initializeUserDefaults($userId): bool
    {
        foreach ([
            self::KEY_NOTIFICATIONS => static::getDefaultNotificationSettings(),
            self::KEY_APPEARANCE => static::getDefaultAppearanceSettings(),
            self::KEY_PREFERENCES => static::getDefaultPreferencesSettings(),
            self::KEY_ARTISAN_PREFERENCES => static::getDefaultArtisanPreferencesSettings(),
        ] as $key => $defaults) {
            $exists = static::where('user_id', $userId)
                ->where('setting_key', $key)
                ->exists();

            if (! $exists) {
                static::create([
                    'user_id' => $userId,
                    'setting_key' => $key,
                    'setting_value' => $defaults,
                ]);
            }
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
        $defaults = static::getDefaultPreferencesSettings();
        $current = (array) static::getUserSetting($userId, self::KEY_PREFERENCES, []);
        $merged = array_merge($defaults, $current, $patch);
        static::setUserSetting($userId, self::KEY_PREFERENCES, $merged);

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    public static function mergeNotificationSettings(int $userId, array $patch): array
    {
        static::initializeUserDefaults($userId);
        $defaults = static::getDefaultNotificationSettings();
        $current = (array) static::getUserSetting($userId, self::KEY_NOTIFICATIONS, []);
        $merged = array_merge($defaults, $current, $patch);
        static::setUserSetting($userId, self::KEY_NOTIFICATIONS, $merged);

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    public static function mergeArtisanPreferences(int $userId, array $patch): array
    {
        static::initializeUserDefaults($userId);
        $defaults = static::getDefaultArtisanPreferencesSettings();
        $current = (array) static::getUserSetting($userId, self::KEY_ARTISAN_PREFERENCES, []);
        $merged = array_merge($defaults, $current, $patch);
        static::setUserSetting($userId, self::KEY_ARTISAN_PREFERENCES, $merged);

        return $merged;
    }

    /**
     * @return array<string, mixed>
     */
    public static function mergedPreferencesForUser(int $userId): array
    {
        static::initializeUserDefaults($userId);
        $saved = static::getUserSetting($userId, self::KEY_PREFERENCES, []);

        return array_merge(static::getDefaultPreferencesSettings(), is_array($saved) ? $saved : []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function mergedNotificationSettingsForUser(int $userId): array
    {
        static::initializeUserDefaults($userId);
        $saved = static::getUserSetting($userId, self::KEY_NOTIFICATIONS, []);

        return array_merge(static::getDefaultNotificationSettings(), is_array($saved) ? $saved : []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function mergedArtisanPreferencesForUser(int $userId): array
    {
        static::initializeUserDefaults($userId);
        $saved = static::getUserSetting($userId, self::KEY_ARTISAN_PREFERENCES, []);

        return array_merge(static::getDefaultArtisanPreferencesSettings(), is_array($saved) ? $saved : []);
    }

    /**
     * User IDs (artisans) who opted out of marketplace discovery.
     *
     * @return list<int>
     */
    public static function userIdsHiddenFromDiscovery(): array
    {
        return static::query()
            ->where('setting_key', self::KEY_ARTISAN_PREFERENCES)
            ->get()
            ->filter(function ($row): bool {
                $v = $row->setting_value;

                return is_array($v) && (($v['hidden_from_discovery'] ?? false) === true);
            })
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }
}
