<?php

namespace App\Support\Sms;

final class SmsConfig
{
    public static function defaultProvider(): string
    {
        $provider = config('services.sms.default_provider', 'sendchamp');

        return is_string($provider) && $provider !== '' ? $provider : 'sendchamp';
    }

    /**
     * Whether outbound OTP SMS should be attempted for the active provider.
     */
    public static function isConfigured(): bool
    {
        return match (self::defaultProvider()) {
            'sendchamp' => self::hasNonEmptyConfig('services.sendchamp.api_key')
                && self::hasNonEmptyConfig('services.sendchamp.sender_name'),
            'termii' => self::hasNonEmptyConfig('services.termii.api_key')
                && self::hasNonEmptyConfig('services.termii.sender_id'),
            default => false,
        };
    }

    private static function hasNonEmptyConfig(string $key): bool
    {
        $value = config($key);

        return is_string($value) && trim($value) !== '';
    }
}
