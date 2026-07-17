<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Admin session idle timeout (minutes)
    |--------------------------------------------------------------------------
    |
    | After this period without mouse/keyboard activity the panel signs the
    | admin out automatically. Set ADMIN_IDLE_MINUTES=0 to disable client-side
    | idle logout (server session lifetime still applies).
    |
    */
    'idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 150),

    /*
    | Minutes before idle logout to show a warning banner.
    */
    'idle_warning_minutes' => (int) env('ADMIN_IDLE_WARNING_MINUTES', 2),

];
