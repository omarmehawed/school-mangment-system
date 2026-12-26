<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\PaymentGateway;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamically syncs unlimited payment gateways from `config('finance.gateways')` (.env)
 * into `payment_gateways` using their exact configured names and drivers.
 * Zero hardcoded gateway brand names or fixed counts.
 */
final class EnvPaymentGatewaySyncService
{
    /**
     * @return Collection<int, PaymentGateway>
     */
    public function syncFromConfig(): Collection
    {
        if (! Schema::hasTable('payment_gateways')) {
            return collect();
        }

        /** @var array<string, array<string, mixed>> $configured */
        $configured = config('finance.gateways', []);
        if (! is_array($configured)) {
            $configured = [];
        }

        $synced = collect();
        $hasDefault = PaymentGateway::query()
            ->where('provider_type', 'online')
            ->where('is_default', true)
            ->exists();

        foreach ($configured as $key => $def) {
            if (! is_array($def)) {
                continue;
            }
            $code = strtolower(trim((string) ($def['key'] ?? $key)));
            if ($code === '') {
                continue;
            }

            $name = trim((string) ($def['name'] ?? ucwords(str_replace('_', ' ', $code))));
            $driver = trim((string) ($def['driver'] ?? 'generic_http'));
            $enabled = (bool) ($def['enabled'] ?? true);

            $existing = PaymentGateway::query()->where('code', $code)->first();
            $existingConfig = is_array($existing?->config) ? $existing->config : [];
            $mergedConfig = array_merge($existingConfig, [
                'driver' => $driver,
                'checkout_base_url' => (string) ($def['base_url'] ?? ($existingConfig['checkout_base_url'] ?? '')),
                'extra' => is_array($def['extra'] ?? null) ? $def['extra'] : [],
            ]);

            if ($existing === null) {
                $gw = PaymentGateway::query()->create([
                    'code' => $code,
                    'name_en' => $name,
                    'name_ar' => $name,
                    'provider_type' => 'online',
                    'is_active' => $enabled,
                    'is_default' => ! $hasDefault && $enabled,
                    'allowed_methods' => PaymentGateway::METHOD_CARD_AND_WALLET,
                    'config' => $mergedConfig,
                ]);
                if ($gw->is_default) {
                    $hasDefault = true;
                }
                $synced->push($gw);
            } else {
                $existing->update([
                    'name_en' => $name,
                    'name_ar' => $name,
                    'config' => $mergedConfig,
                ]);
                $synced->push($existing->fresh() ?? $existing);
            }
        }

        // Ensure the 2 offline school desk collection channels always exist
        foreach ([
            ['code' => 'school_cash', 'name_en' => 'Cash at School', 'name_ar' => 'نقدي في المدرسة', 'provider_type' => 'offline', 'is_active' => true, 'is_default' => false, 'allowed_methods' => PaymentGateway::METHOD_CARD_AND_WALLET],
            ['code' => 'school_pos_visa', 'name_en' => 'POS Visa at School', 'name_ar' => 'فيزا ماكينة POS بالمدرسة', 'provider_type' => 'offline', 'is_active' => true, 'is_default' => false, 'allowed_methods' => PaymentGateway::METHOD_CARD_ONLY],
        ] as $offline) {
            PaymentGateway::query()->firstOrCreate(['code' => $offline['code']], $offline);
        }

        return $synced;
    }

    /**
     * Return ONLY the online gateways currently declared in `config('finance.gateways')`.
     *
     * @return Collection<int, PaymentGateway>
     */
    public function configuredOnlineGateways(): Collection
    {
        $this->syncFromConfig();

        /** @var array<string, mixed> $configured */
        $configured = config('finance.gateways', []);
        $codes = array_values(array_map(static fn ($k): string => strtolower(trim((string) $k)), array_keys(is_array($configured) ? $configured : [])));

        if ($codes === []) {
            return collect();
        }

        return PaymentGateway::query()
            ->where('provider_type', 'online')
            ->whereIn('code', $codes)
            ->orderBy('id')
            ->get();
    }
}
