<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans payment gateway
    |--------------------------------------------------------------------------
    |
    | Credentials can be managed from the admin "Pengaturan Sistem" page.
    | Runtime values are applied by SystemSettingService on boot.
    |
    */

    'enabled' => env('MIDTRANS_ENABLED', false),
    'environment' => env('MIDTRANS_ENVIRONMENT', 'sandbox'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),

];
