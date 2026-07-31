<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HMAC key for hashing platform device IDs before storage.
    |--------------------------------------------------------------------------
    */
    'hmac_key' => env('TRUSTED_DEVICE_HMAC_KEY', env('APP_KEY')),

    'max_devices_per_user' => (int) env('TRUSTED_DEVICES_MAX_PER_USER', 10),

    /*
    | 0 = disabled. Set to e.g. 90 to expire inactive trusted devices.
    */
    'inactivity_expiry_days' => (int) env('TRUSTED_DEVICES_INACTIVITY_DAYS', 0),

    'login_challenge_ttl_seconds' => (int) env('TRUSTED_DEVICES_LOGIN_CHALLENGE_TTL', 300),

    /*
    | When true, reject login/register if device_id is missing. Off by default
    | so older app versions keep working (they always take the OTP login path).
    */
    'require_device_id' => (bool) env('TRUSTED_DEVICES_REQUIRE_DEVICE_ID', false),

    /*
    | Password login: skip untrusted-device OTP for review / QA accounts.
    | Also skips device_id requirement when TRUSTED_DEVICES_REQUIRE_DEVICE_ID=true.
    */
    'bypass_otp_user_ids' => array_values(array_filter(array_map(
        static fn (string $id): int => (int) trim($id),
        explode(',', (string) env('AUTH_BYPASS_OTP_USER_IDS', '1')),
    ), static fn (int $id): bool => $id > 0)),

    'bypass_otp_phones' => array_values(array_filter(array_map(
        static fn (string $phone): string => trim($phone),
        explode(',', (string) env('AUTH_BYPASS_OTP_PHONES', '+2349079587368')),
    ), static fn (string $phone): bool => $phone !== '')),

];
