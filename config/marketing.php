<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Public launch datetime (app timezone)
    |--------------------------------------------------------------------------
    |
    | Used when COMING_SOON_MODE is "auto" to decide whether "/" shows the
    | coming-soon page vs the live Welcome screen.
    |
    */
    'launch_at' => env('MARKETING_LAUNCH_AT', '2026-06-01 00:00:00'),

    /*
    |--------------------------------------------------------------------------
    | Coming soon mode
    |--------------------------------------------------------------------------
    |
    | auto   — show coming soon while now() is strictly before launch_at.
    | always — always show coming soon on "/" (staging / manual hold).
    | never  — always show the live Welcome page (ignore launch_at).
    |
    */
    'coming_soon_mode' => env('COMING_SOON_MODE', 'auto'),

];
