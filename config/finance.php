<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Finance & Unlimited .env-Driven Dynamic Payment Gateways
|--------------------------------------------------------------------------
| Parses PAYMENT_GATEWAYS (comma-separated keys) at config-build time
| (100% config:cache-safe, supports 1, 5, 10, 20+ gateways with zero
| hardcoded brand names or fixed limits).
*/
$rawKeys = (string) env('PAYMENT_GATEWAYS', 'gateway_1');
$gatewayKeys = array_values(array_filter(array_map(
    static fn (string $k): string => strtolower(trim($k)),
    explode(',', $rawKeys),
), static fn (string $k): bool => $k !== ''));

$dynamicGateways = [];
foreach ($gatewayKeys as $key) {
    $upper = strtoupper(preg_replace('/[^a-zA-Z0-9_]/', '_', $key) ?? $key);
    $prefix = "PAYMENT_GATEWAY_{$upper}_";

    $extraRaw = env("{$prefix}EXTRA_JSON");
    $extra = [];
    if (is_string($extraRaw) && trim($extraRaw) !== '') {
        $decoded = json_decode($extraRaw, true);
        if (is_array($decoded)) {
            $extra = $decoded;
        }
    }

    $dynamicGateways[$key] = [
        'key' => $key,
        'enabled' => filter_var(env("{$prefix}ENABLED", true), FILTER_VALIDATE_BOOLEAN),
        'name' => (string) env("{$prefix}NAME", ucwords(str_replace('_', ' ', $key))),
        'driver' => (string) env("{$prefix}DRIVER", 'generic_http'),
        'base_url' => (string) env("{$prefix}BASE_URL", ''),
        'api_key' => (string) env("{$prefix}API_KEY", ''),
        'secret_key' => (string) env("{$prefix}SECRET_KEY", ''),
        'public_key' => (string) env("{$prefix}PUBLIC_KEY", ''),
        'merchant_id' => (string) env("{$prefix}MERCHANT_ID", ''),
        'webhook_secret' => (string) env("{$prefix}WEBHOOK_SECRET", ''),
        'card_integration_id' => (string) env("{$prefix}CARD_INTEGRATION_ID", ''),
        'wallet_integration_id' => (string) env("{$prefix}WALLET_INTEGRATION_ID", ''),
        'extra' => $extra,
    ];
}

return [
    'default_currency' => env('FINANCE_DEFAULT_CURRENCY', 'EGP'),
    'gateways' => $dynamicGateways,
];
