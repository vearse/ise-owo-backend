<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Expo access token (optional, recommended for production)
    |--------------------------------------------------------------------------
    |
    | Create at https://expo.dev/accounts/[account]/settings/access-tokens
    |
    */
    'access_token' => env('EXPO_ACCESS_TOKEN'),

    'push_api_url' => env('EXPO_PUSH_API_URL', 'https://exp.host/--/api/v2/push/send'),
];
