<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'termii' => [
        'api_key' => env('TERMII_API_KEY'),
        /** Registered alphanumeric sender on your Termii application (required for /api/sms/send). */
        'sender_id' => env('TERMII_SENDER_ID'),
        'base_url' => env('TERMII_BASE_URL', 'https://api.ng.termii.com/api'),
        'timeout_ms' => (int) env('TERMII_TIMEOUT_MS', 30000),
    ],

    'qoreid' => [
        'base_url' => env('QOREID_BASE_URL', 'https://api.qoreid.com'),
        'token' => env('QOREID_TOKEN'),
        'app_id' => env('QOREID_APP_ID'),
    ],

    'cloudinary' => [
        'cloud' => env('CLOUDINARY_CLOUD_NAME'),
        'key' => env('CLOUDINARY_API_KEY'),
        'secret' => env('CLOUDINARY_API_SECRET'),
        'folder' => env('CLOUDINARY_FOLDER', 'ise-owo/certifications'),
    ],

    'paystack' => [
        'secret' => env('PAYSTACK_SECRET_KEY'),
    ],

    'dojah' => [
        'base_url' => rtrim((string) env('DOJAH_BASE_URL', 'https://api.dojah.io'), '/'),
        'app_id' => env('DOJAH_APP_ID'),
        'secret' => env('DOJAH_SECRET'),
    ],

    /*
    | Optional: server-side geocoding when users save State + LGA + street only.
    | Coordinates are stored for dispatch/maps but hidden from API responses.
    */
    'google_maps' => [
        'geocoding_api_key' => env('GOOGLE_MAPS_GEOCODING_API_KEY'),
    ],

    'admin' => [
        'default_password' => env('ADMIN_DEFAULT_PASSWORD'),
    ],

];
