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
    'launch_at' => env('MARKETING_LAUNCH_AT', '2026-05-24 00:00:00'),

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

    /*
    |--------------------------------------------------------------------------
    | Public marketing contact & links (shared with Inertia public pages)
    |--------------------------------------------------------------------------
    */
    'contact_email' => env('MARKETING_CONTACT_EMAIL', 'support@iseowoapp.com'),

    'contact_phone' => env('MARKETING_CONTACT_PHONE', '+2348056657860'),

    'contact_whatsapp_url' => env(
        'MARKETING_CONTACT_WHATSAPP_URL',
        'https://wa.me/2348056657860',
    ),

    'contact_address' => [
        'line1' => env('MARKETING_CONTACT_ADDRESS_LINE1', 'Message us directly on WhatsApp'),
        'line2' => env('MARKETING_CONTACT_ADDRESS_LINE2', '08056657860'),
        'line3' => env('MARKETING_CONTACT_ADDRESS_LINE3', ''),
    ],

    'whatsapp_group_url' => env(
        'MARKETING_WHATSAPP_GROUP_URL',
        'https://chat.whatsapp.com/F6orWl2rQLXDYXeUh3p7QK',
    ),

    'app_store_url' => env('MARKETING_APP_STORE_URL', '#'),

    'play_store_url' => env(
        'MARKETING_PLAY_STORE_URL',
        'https://play.google.com/store/apps/details?id=com.iseowoapp.mobile',
    ),

    /*
    |--------------------------------------------------------------------------
    | Explainer video embed URLs (landing / marketing pages)
    |--------------------------------------------------------------------------
    |
    | Full embed URLs (YouTube nocookie or Vimeo player). Leave empty to hide
    | the player and show a “coming soon” placeholder instead.
    |
    */
    'customer_explainer_video_url' => env(
        'MARKETING_CUSTOMER_EXPLAINER_VIDEO_URL',
        'https://www.youtube-nocookie.com/embed/q_mGJMULnzc?rel=0&modestbranding=1',
    ),

    'artisan_explainer_video_url' => env(
        'MARKETING_ARTISAN_EXPLAINER_VIDEO_URL',
        'https://www.youtube-nocookie.com/embed/2hRYxyO3RkY?rel=0&modestbranding=1',
    ),

    'account_deletion_support_email' => env(
        'ACCOUNT_DELETION_SUPPORT_EMAIL',
        'support@iseowoapp.com',
    ),

];
