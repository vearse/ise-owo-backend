<?php

declare(strict_types=1);

return [

    /**
     * Minimum seconds between OTP / password-reset SMS for the same phone (same purpose).
     */
    'cooldown_seconds' => (int) env('OTP_SMS_COOLDOWN_SECONDS', 90),

    /**
     * Max SMS per burst before lockout (initial send + resends). Default 3 = 1 initial + 2 resends.
     */
    'max_sends_per_burst' => (int) env('OTP_SMS_MAX_SENDS_PER_BURST', 3),

    /**
     * After max sends, block further SMS for this many minutes (per phone + purpose).
     */
    'lockout_minutes' => (int) env('OTP_SMS_LOCKOUT_MINUTES', 60),

];
