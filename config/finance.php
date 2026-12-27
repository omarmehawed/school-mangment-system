<?php

declare(strict_types=1);

$gatewayKeys = array_values(array_filter(
    array_map(
        static fn (string $key): string => strtolower(trim($key)),
        explode(',', (string) env('PAYMENT_GATEWAYS', 'gateway_1')),
    ),
    static fn (string $key): bool => $key !== '',
));

$dynamicGateways = [];
foreach ($gatewayKeys as $index => $key) {
    $prefix = 'PAYMENT_GATEWAY_'.strtoupper($key).'_';
    $rawExtra = env($prefix.'EXTRA_JSON');
    $extra = is_string($rawExtra) && trim($rawExtra) !== '' ? (json_decode($rawExtra, true) ?: []) : [];

    $dynamicGateways[$key] = [
        'key' => $key,
        'enabled' => filter_var(env($prefix.'ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'is_default' => $index === 0,
        'name' => (string) env($prefix.'NAME', 'Online Gateway '.($index + 1)),
        'driver' => (string) env($prefix.'DRIVER', 'generic_http'),
        'base_url' => env($prefix.'BASE_URL'),
        'api_key' => env($prefix.'API_KEY'),
        'secret_key' => env($prefix.'SECRET_KEY'),
        'public_key' => env($prefix.'PUBLIC_KEY'),
        'merchant_id' => env($prefix.'MERCHANT_ID'),
        'merchant_code' => env($prefix.'MERCHANT_ID'),
        'hmac_secret' => env($prefix.'WEBHOOK_SECRET'),
        'webhook_secret' => env($prefix.'WEBHOOK_SECRET'),
        'card_integration_id' => env($prefix.'CARD_INTEGRATION_ID'),
        'wallet_integration_id' => env($prefix.'WALLET_INTEGRATION_ID'),
        'extra' => is_array($extra) ? $extra : [],
    ];
}

return [
    'default_currency' => env('FINANCE_DEFAULT_CURRENCY', 'EGP'),

    /*
    |--------------------------------------------------------------------------
    | Unlimited Dynamic .env-Driven Payment Gateways
    |--------------------------------------------------------------------------
    | Define any number of gateways in PAYMENT_GATEWAYS (comma-separated keys).
    | No gateway brands or counts are hardcoded anywhere in the application.
    */
    'gateways' => $dynamicGateways,
];
