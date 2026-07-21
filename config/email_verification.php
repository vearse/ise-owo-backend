<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;

return [
    'ttl_seconds' => (int) env('EMAIL_VERIFICATION_OTP_TTL_SECONDS', 600),
    'cooldown_seconds' => (int) env('EMAIL_VERIFICATION_OTP_COOLDOWN_SECONDS', 60),
    'max_sends_per_burst' => (int) env('EMAIL_VERIFICATION_OTP_MAX_SENDS', 4),
    'lockout_minutes' => (int) env('EMAIL_VERIFICATION_OTP_LOCKOUT_MINUTES', 30),
    'max_verify_attempts' => (int) env('EMAIL_VERIFICATION_OTP_MAX_ATTEMPTS', 5),
];
