<?php

return [
    // Credenciais OAuth
    'client_id' => env('MERCADO_PAGO_CLIENT_ID', ''),
    'client_secret' => env('MERCADO_PAGO_CLIENT_SECRET', ''),
    'public_key' => env('MERCADO_PAGO_PUBLIC_KEY', ''),

    // Token fixo da API (fase 1 / sandbox)
    'access_token' => env('MERCADO_PAGO_ACCESS_TOKEN', ''),

    // URLs
    'oauth_url' => 'https://auth.mercadopago.com/authorization',
    'api_url' => 'https://api.mercadopago.com',
    'sandbox_url' => 'https://sandbox.mercadopago.com',

    // URLs de callback/webhook
    'webhook_path' => '/webhooks/mercado-pago',
    'webhook_url' => env('MERCADO_PAGO_WEBHOOK_URL', ''),
    'webhook_secret' => env('MERCADO_PAGO_WEBHOOK_SECRET', ''),
    'oauth_callback_path' => '/admin/mercado-pago/callback',
    'redirect_uri' => env('MERCADO_PAGO_REDIRECT_URI', ''),
    'oauth_scopes' => env('MERCADO_PAGO_OAUTH_SCOPES', 'read write offline_access'),

    // Modo: sandbox ou production
    'mode' => env('MERCADO_PAGO_MODE', 'sandbox'),

    // Configurações de pagamento
    'pix' => [
        'expires_in' => 900, // segundos (15 minutos)
    ],

    // Controle temporário do fluxo de cartão (Checkout Pro)
    'card_checkout_enabled' => env('MERCADO_PAGO_CARD_CHECKOUT_ENABLED', true),

    // Comissão da plataforma (em porcentagem)
    'platform_commission' => env('MERCADO_PAGO_PLATFORM_COMMISSION', 2.0),

    // Quando falso, o checkout exige conta conectada na organização/filial correta.
    'allow_environment_fallback' => env('MERCADO_PAGO_ALLOW_ENV_FALLBACK', false),

    // Categorias de negócio (obrigatório no OAuth)
    'category' => 'food_delivery', // ou 'food' para pizzarias
];
