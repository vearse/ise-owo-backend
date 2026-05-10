<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identity verification provider (NIN, etc.)
    |--------------------------------------------------------------------------
    |
    | Supported: "qoreid", "dojah", "null" (stores pending / no external call).
    |
    */
    'driver' => env('IDENTITY_VERIFICATION_DRIVER', 'qoreid'),

    /*
    |--------------------------------------------------------------------------
    | Address verification provider
    |--------------------------------------------------------------------------
    |
    | Supported: "dojah", "null". Defaults to "null"; set to "dojah" when Dojah keys are configured.
    |
    */
    'address_driver' => env('IDENTITY_ADDRESS_VERIFICATION_DRIVER', 'null'),

];
