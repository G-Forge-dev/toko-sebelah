<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Credentials
    |--------------------------------------------------------------------------
    |
    | The server key is only used to create Snap tokens on the server. The
    | client key is exposed to the browser through snap.js. The signature
    | secret key is used to verify payment notifications from Midtrans.
    |
    */

    'server_key' => env('MIDTRANS_SERVER_KEY'),

    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY'),

    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

];
