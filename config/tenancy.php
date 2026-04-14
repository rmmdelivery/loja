<?php

return [
    'domains' => [
        'production' => env('TENANCY_PRODUCTION_DOMAIN', 'ebdsystems.com'),
        'development' => env('TENANCY_DEVELOPMENT_DOMAIN', 'ebdsystems.lvh.me'),
    ],
    'schemes' => [
        'production' => env('TENANCY_PRODUCTION_SCHEME', 'https'),
        'development' => env('TENANCY_DEVELOPMENT_SCHEME', 'http'),
    ],
    'ports' => [
        'production' => env('TENANCY_PRODUCTION_PORT'),
        'development' => env('TENANCY_DEVELOPMENT_PORT'),
    ],
    'fallback' => [
        'organization_slug' => env('TENANCY_FALLBACK_ORGANIZATION_SLUG'),
        'unit_slug' => env('TENANCY_FALLBACK_UNIT_SLUG'),
    ],
];
