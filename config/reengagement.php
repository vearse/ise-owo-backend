<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Scheduled dispatch (paused by default)
    |--------------------------------------------------------------------------
    |
    | When false, `reengagement:dispatch` is not run from the Laravel scheduler.
    | You can still run the command manually: php artisan reengagement:dispatch
    |
    */
    'enabled' => env('REENGAGEMENT_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Re-engagement send interval
    |--------------------------------------------------------------------------
    |
    | Notifications are sent when the user has been inactive for at least
    | intervalDays(send_count) and that many days have passed since the last
    | re-engagement notification.
    |
    | interval = base_interval_days + floor(send_count / interval_step_every_n_sends)
    |
    | Example (base 2, step every 3): sends 0–2 → 2 days, 3–5 → 3 days, 6–8 → 4 days.
    |
    */
    'base_interval_days' => 2,

    'interval_step_every_n_sends' => 3,

    /*
    |--------------------------------------------------------------------------
    | Maximum sends per inactivity cycle (resets when user opens the app)
    |--------------------------------------------------------------------------
    */
    'max_send_count' => 30,

    /*
    |--------------------------------------------------------------------------
    | Message tiers (used for copy lookup; mapped from send count)
    |--------------------------------------------------------------------------
    |
    | Send count 1–2 → tier 3, 3–5 → tier 7, 6–9 → tier 14, 10+ → tier 30.
    | Customer acquisition tiers (3, 7) are skipped when the customer has a
    | completed booking — win-back tier 14 copy is used instead.
    |
    */
    'customer_acquisition_tiers' => [3, 7],

    'messages' => [
        3 => [
            'customer' => 'A clean home is just a tap away. See what artisans are available near you.',
            'artisan' => 'New job requests may be waiting. Check your dashboard.',
        ],
        7 => [
            'customer' => 'Need a hand around the house? Verified artisans are ready to help.',
            'artisan' => 'Customers are searching for your skills. Stay visible on Ise Owo.',
        ],
        14 => [
            'both' => "It's been a while. Come see what's new on Ise Owo.",
        ],
        30 => [
            'both' => 'We miss you. Come back and see what skilled hands can do for you.',
        ],
    ],

    'titles' => [
        3 => [
            'customer' => 'Artisans near you',
            'artisan' => 'Jobs may be waiting',
        ],
        7 => [
            'customer' => 'Need a hand?',
            'artisan' => 'Stay visible',
        ],
        14 => [
            'both' => 'See what\'s new',
        ],
        30 => [
            'both' => 'We miss you',
        ],
    ],

];
