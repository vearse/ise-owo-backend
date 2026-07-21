<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Mobile app version policy
    |--------------------------------------------------------------------------
    |
    | latest_version — semver published to app stores; admin AppSetting can override.
    | require_latest — when true, clients below latest_version see an update prompt.
    |
    */
    'latest_version' => env('MOBILE_APP_LATEST_VERSION', '1.0.0'),

    'require_latest' => filter_var(
        env('MOBILE_APP_REQUIRE_LATEST', false),
        FILTER_VALIDATE_BOOL,
    ),

];
