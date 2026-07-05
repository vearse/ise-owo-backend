<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;

return [
    'ttl_seconds' => (int) env('EMAIL_VERIFICATION_OTP_TTL_SECONDS', 900),
    'cooldown_seconds' => (int) env('EMAIL_VERIFICATION_OTP_COOLDOWN_SECONDS', 90),
    'max_sends_per_burst' => (int) env('EMAIL_VERIFICATION_OTP_MAX_SENDS', 3),
    'lockout_minutes' => (int) env('EMAIL_VERIFICATION_OTP_LOCKOUT_MINUTES', 60),
    'max_verify_attempts' => (int) env('EMAIL_VERIFICATION_OTP_MAX_ATTEMPTS', 5),
];
