<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Login / registration OTP lifetime (seconds)
    |--------------------------------------------------------------------------
    |
    | SMS copy and Cache expiry for verify-OTP / register use this TTL.
    | Default is 1200 (20 minutes). Override with OTP_LOGIN_TTL_SECONDS in .env.
    |
    */

    'login_ttl_seconds' => max(60, min(86400, (int) env('OTP_LOGIN_TTL_SECONDS', 1200))),

];
