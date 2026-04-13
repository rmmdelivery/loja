<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pricing key identifier
    |--------------------------------------------------------------------------
    | Permite rotation: altere PRICING_KEY_ID e PRICING_SIGNING_SECRET sem
    | invalidar snapshots historicos (key_id fica gravado no snapshot).
    */
    'key_id' => env('PRICING_KEY_ID', 'v1'),

    /*
    |--------------------------------------------------------------------------
    | Signing secret para HMAC do PricingSnapshot
    |--------------------------------------------------------------------------
    | Padrao usa APP_KEY; defina PRICING_SIGNING_SECRET em producao.
    */
    'signing_secret' => env('PRICING_SIGNING_SECRET', env('APP_KEY', '')),
];
