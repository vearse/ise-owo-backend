<?php

return [

    'default_driver' => env('PAYMENT_DEFAULT_DRIVER', 'paystack'),

    'customer_booking_fee_percent' => (float) env('PAYMENT_BOOKING_FEE_PERCENT', 3),

    'recurring_booking_fee_percent' => (float) env('PAYMENT_RECURRING_BOOKING_FEE_PERCENT', 2.5),

    'top_up_fee_percent' => (float) env('PAYMENT_TOP_UP_FEE_PERCENT', 1.5),

    'escrow_deposit_percent' => (float) env('PAYMENT_ESCROW_DEPOSIT_PERCENT', 0.0),

    'escrow_auto_release_hours' => (int) env('PAYMENT_ESCROW_AUTO_RELEASE_HOURS', 6),

    'artisan_platform_fee_percent' => (float) env('PAYMENT_ARTISAN_PLATFORM_FEE_PERCENT', 5.75),

    'withdrawal_fee_kobo' => (int) env('PAYMENT_WITHDRAWAL_FEE_KOBO', 10000),

    'top_up_callback_url' => env(
        'PAYMENT_TOP_UP_CALLBACK_URL',
        'https://iseowoapp.com/wallet/top-up/callback'
    ),

    'min_top_up_kobo' => (int) env('PAYMENT_MIN_TOP_UP_KOBO', 50000),

    'max_top_up_kobo' => (int) env('PAYMENT_MAX_TOP_UP_KOBO', 500000000),

    'fee_config_version' => env('PAYMENT_FEE_CONFIG_VERSION', 'v1'),

    'earning_maturation_days' => (int) env('PAYMENT_EARNING_MATURATION_DAYS', 3),

    'earning_maturation_hours' => env('PAYMENT_EARNING_MATURATION_HOURS') !== null
        ? (int) env('PAYMENT_EARNING_MATURATION_HOURS')
        : 1,

    'payout_instant_fee_percent' => (float) env('PAYMENT_PAYOUT_INSTANT_FEE_PERCENT', 5.75),

    'payout_standard_fee_percent' => (float) env('PAYMENT_PAYOUT_STANDARD_FEE_PERCENT', 5.5),

    'payout_standard_delay_days' => (int) env('PAYMENT_PAYOUT_STANDARD_DELAY_DAYS', 5),

    'payout_min_kobo' => (int) env('PAYMENT_PAYOUT_MIN_KOBO', 100000),

    'customer_free_booking_fees' => (int) env('PAYMENT_CUSTOMER_FREE_BOOKING_FEES', 2),

    'artisan_free_withdrawals' => (int) env('PAYMENT_ARTISAN_FREE_WITHDRAWALS', 1),

    /** First N customers / artisans (by account id) receive one extra free booking fee or withdrawal. */
    'early_customer_promo_limit' => (int) env('PAYMENT_EARLY_CUSTOMER_PROMO_LIMIT', 100),

    'early_artisan_promo_limit' => (int) env('PAYMENT_EARLY_ARTISAN_PROMO_LIMIT', 100),

    'early_promo_extra_allowance' => (int) env('PAYMENT_EARLY_PROMO_EXTRA', 1),

    'low_wallet_balance_kobo' => (int) env('PAYMENT_LOW_WALLET_BALANCE_KOBO', 500000),

    'webhook_tolerance_seconds' => (int) env('PAYMENT_WEBHOOK_TOLERANCE_SECONDS', 300),

    'reconciliation_lookback_hours' => (int) env('PAYMENT_RECONCILIATION_LOOKBACK_HOURS', 48),

    'fraud_velocity_threshold_kobo' => (int) env('PAYMENT_FRAUD_VELOCITY_THRESHOLD_KOBO', 50000000),

];
