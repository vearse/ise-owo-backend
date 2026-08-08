<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Video CDN driver
    |--------------------------------------------------------------------------
    |
    | Supported: bunny, null (tests / disabled)
    |
    */
    'driver' => env('VIDEO_CDN_DRIVER', 'bunny'),

    /** Default max upload size when admin setting is unset (100 MB). */
    'default_max_bytes' => 104_857_600,

    /** Default max clip duration for showcase-style uploads (seconds). */
    'default_max_duration_seconds' => 60,

    'allowed_mime' => [
        'video/mp4',
        'video/quicktime',
        'video/x-m4v',
    ],

    'contexts' => [
        'artisan_showcase_video' => [
            'max_duration_seconds' => 60,
            'collection_id' => env('BUNNY_STREAM_COLLECTION_SHOWCASE'),
        ],
    ],

    'bunny' => [
        'library_id' => env('BUNNY_STREAM_LIBRARY_ID'),
        'api_key' => env('BUNNY_STREAM_API_KEY'),
        'cdn_hostname' => rtrim((string) env('BUNNY_STREAM_CDN_HOSTNAME', ''), '/'),
        'tus_endpoint' => env('BUNNY_STREAM_TUS_ENDPOINT', 'https://video.bunnycdn.com/tusupload'),
        'api_base' => env('BUNNY_STREAM_API_BASE', 'https://video.bunnycdn.com'),
        'webhook_secret' => env('BUNNY_STREAM_WEBHOOK_SECRET'),
        'signature_ttl_seconds' => max(3600, (int) env('BUNNY_STREAM_TUS_EXPIRES_SECONDS', 3600)),
        /** Pull-zone token auth key. Off by default — set only when CDN Token Authentication is enabled. */
        'cdn_token_key' => trim((string) env('BUNNY_STREAM_CDN_TOKEN_KEY', '')),
        'cdn_token_ttl_seconds' => max(3600, (int) env('BUNNY_STREAM_CDN_TOKEN_TTL_SECONDS', 86_400)),
    ],

];
