<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platform fee (percent of job gross)
    |--------------------------------------------------------------------------
    |
    | Applied when a job is marked completed. Artisan net = gross − fee.
    |
    */
    'platform_fee_percent' => (float) env('MARKETPLACE_PLATFORM_FEE_PERCENT', 5.5),

];
