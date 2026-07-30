<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Admin session idle timeout (minutes)
    |--------------------------------------------------------------------------
    |
    | After this period without mouse/keyboard activity the panel signs the
    | admin out automatically. Set ADMIN_IDLE_MINUTES=0 to disable client-side
    | idle logout (server session lifetime still applies).
    |
    */
    'idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 150),

    /*
    | Minutes before idle logout to show a warning banner.
    */
    'idle_warning_minutes' => (int) env('ADMIN_IDLE_WARNING_MINUTES', 2),

    /*
    |--------------------------------------------------------------------------
    | Admin login email OTP
    |--------------------------------------------------------------------------
    |
    | When true, admins must enter a one-time code sent to their email after
    | password sign-in. Set ADMIN_LOGIN_OTP_REQUIRED=true in production when
    | you want step-up verification on the panel.
    |
    */
    'login_otp_required' => (bool) env('ADMIN_LOGIN_OTP_REQUIRED', false),

    'login_otp_ttl_seconds' => (int) env('ADMIN_LOGIN_OTP_TTL_SECONDS', 900),

    'login_otp_cooldown_seconds' => (int) env('ADMIN_LOGIN_OTP_COOLDOWN_SECONDS', 90),

    'login_otp_max_sends_per_burst' => (int) env('ADMIN_LOGIN_OTP_MAX_SENDS', 3),

    'login_otp_lockout_minutes' => (int) env('ADMIN_LOGIN_OTP_LOCKOUT_MINUTES', 60),

    'login_otp_max_verify_attempts' => (int) env('ADMIN_LOGIN_OTP_MAX_ATTEMPTS', 5),

    /*
    | Days to skip OTP on a browser when the admin checks "Remember this device".
    */
    'login_otp_trusted_device_days' => (int) env('ADMIN_LOGIN_OTP_TRUSTED_DEVICE_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Admin dashboard auto-refresh (seconds)
    |--------------------------------------------------------------------------
    |
    | How often the dashboard polls for updated metrics in the background.
    | Set ADMIN_DASHBOARD_REFRESH_SECONDS=0 to disable client-side polling.
    |
    */
    'dashboard_refresh_seconds' => max(0, (int) env('ADMIN_DASHBOARD_REFRESH_SECONDS', 180)),

];
