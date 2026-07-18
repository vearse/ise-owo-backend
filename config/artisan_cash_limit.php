<?php

return [
    'max_unsettled_cash_jobs' => (int) env('ARTISAN_CASH_LIMIT_MAX', 3),
    'settlement_discount_percent' => (float) env('ARTISAN_CASH_SETTLEMENT_DISCOUNT', 5),
    'settlement_discount_hours' => (int) env('ARTISAN_CASH_SETTLEMENT_DISCOUNT_HOURS', 72),
    'warn_threshold' => (int) env('ARTISAN_CASH_LIMIT_WARN', 2),
    'mode' => env('ARTISAN_CASH_LIMIT_MODE', 'warn_only'), // warn_only | enforce
    'enforce_after' => env('ARTISAN_CASH_LIMIT_ENFORCE_AFTER'), // ISO date, optional rollout gate
];
