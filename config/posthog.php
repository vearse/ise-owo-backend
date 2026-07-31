<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | PostHog project API key (public — safe for browser SDK)
    |--------------------------------------------------------------------------
    |
    | Shared to the React/Inertia frontend on public pages only (see PostHogWebConfig).
    | Analytics is disabled on staging and when this key is empty. Never shared on /admin.
    |
    */
    'key' => env('POSTHOG_KEY'),

    /*
    |--------------------------------------------------------------------------
    | PostHog ingest host
    |--------------------------------------------------------------------------
    */
    'host' => rtrim((string) env('POSTHOG_HOST', 'https://us.i.posthog.com'), '/'),

];
