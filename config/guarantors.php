<?php

declare(strict_types=1);

return [
    'min_required' => (int) env('GUARANTORS_MIN_REQUIRED', 2),
    'max_allowed' => (int) env('GUARANTORS_MAX_ALLOWED', 3),
    'self_confirm_enabled' => filter_var(
        env('GUARANTORS_SELF_CONFIRM_ENABLED', false),
        FILTER_VALIDATE_BOOLEAN,
    ),
    'token_ttl_hours' => (int) env('GUARANTORS_TOKEN_TTL_HOURS', 148),
    'reminder_after_hours' => (int) env('GUARANTORS_REMINDER_AFTER_HOURS', 48),
];
