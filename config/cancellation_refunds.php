<?php

return [

    'cancel_notice_hours' => (int) env('CANCEL_NOTICE_HOURS', 6),

    'booking_fee_percent' => (float) env('CANCEL_BOOKING_FEE_PERCENT', env('PAYMENT_BOOKING_FEE_PERCENT', 2.5)),

    'late_cancel_artisan_comp_percent' => (float) env('CANCEL_LATE_ARTISAN_COMP_PERCENT', 5.0),

    'post_arrival_penalty_percent' => (float) env('CANCEL_POST_ARRIVAL_PENALTY_PERCENT', 15.0),

    'no_show_platform_credit_kobo' => (int) env('CANCEL_NO_SHOW_PLATFORM_CREDIT_KOBO', 50000),

    'strike_suspension_hours_min' => (int) env('STRIKE_SUSPENSION_HOURS_MIN', 4),

    'strike_suspension_hours_max' => (int) env('STRIKE_SUSPENSION_HOURS_MAX', 6),

    'strike_suspension_hours_default' => (int) env('STRIKE_SUSPENSION_HOURS_DEFAULT', 5),

    'strike_threshold_warn' => (int) env('STRIKE_THRESHOLD_WARN', 1),

    'strike_decay_days' => (int) env('STRIKE_DECAY_DAYS', 90),

    'dispute_fee_kobo' => (int) env('DISPUTE_FEE_KOBO', 0),

    'recurring_fee_percent' => (float) env('RECURRING_FEE_PERCENT', 2.0),

];
