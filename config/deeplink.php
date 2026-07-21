<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Universal / app link hosts (HTTPS)
    |--------------------------------------------------------------------------
    |
    | Comma-separated in DEEPLINK_HOSTS. Must match APP_URL host in production.
    |
    */
    'hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DEEPLINK_HOSTS', 'iseowoapp.com,www.iseowoapp.com')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | iOS — Apple App Site Association
    |--------------------------------------------------------------------------
    |
    | Team ID + bundle IDs (production + optional beta). Example team: ABCDE12345
    |
    */
    'ios_team_id' => env('DEEPLINK_IOS_TEAM_ID', ''),

    'ios_app_ids' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'DEEPLINK_IOS_APP_IDS',
            'com.iseowoapp.mobile,com.iseowoapp.mobile.beta',
        )),
    ))),

    /** Paths served by apple-app-site-association (wildcard suffix * supported). */
    'ios_universal_link_paths' => [
        '/artisan/*',
        '/wallet/top-up/callback',
        '/wallet/top-up/callback/*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Android — Digital Asset Links (SHA-256 cert fingerprints)
    |--------------------------------------------------------------------------
    |
    | Production release keystore fingerprint(s), colon-separated hex.
    | Get from: eas credentials / Play Console / keytool -list -v
    |
    */
    'android_packages' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'DEEPLINK_ANDROID_PACKAGES',
            'com.iseowoapp.mobile,com.iseowoapp.mobile.beta',
        )),
    ))),

    'android_sha256_cert_fingerprints' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DEEPLINK_ANDROID_SHA256_FINGERPRINTS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Custom URL schemes (fallback when universal link not verified)
    |--------------------------------------------------------------------------
    */
    'custom_schemes' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DEEPLINK_CUSTOM_SCHEMES', 'iseowomobile,iseowomobile-beta')),
    ))),

    'play_store_url' => env(
        'MARKETING_PLAY_STORE_URL',
        'https://play.google.com/store/apps/details?id=com.iseowoapp.mobile',
    ),

    'app_store_url' => env('MARKETING_APP_STORE_URL', ''),

];
