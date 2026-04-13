<?php

return [
    'domains' => [
        'production' => env('TENANCY_PRODUCTION_DOMAIN', 'ebdsystem.com.br'),
        'development' => env('TENANCY_DEVELOPMENT_DOMAIN', 'edbsystem.lvh.me'),
    ],
    'schemes' => [
        'production' => env('TENANCY_PRODUCTION_SCHEME', 'https'),
        'development' => env('TENANCY_DEVELOPMENT_SCHEME', 'http'),
    ],
    'ports' => [
        'production' => env('TENANCY_PRODUCTION_PORT'),
        'development' => env('TENANCY_DEVELOPMENT_PORT'),
    ],
];
