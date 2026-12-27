<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\PaymentGateway;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamically synchronizes `payment_gateways` strictly from `config('finance.gateways')` (.env).
 *
 * - Supports unlimited online gateways (1, 5, 10, 20+ — any key/name/driver in PAYMENT_GATEWAYS).
 * - Ensures the 2 school desk channels (`school_cash`, `school_pos_visa`) exist.
 * - Deactivates/purges any legacy online gateway rows not present in the active `.env` list
 *   so zero hardcoded brand names ever appear in dropdowns or the Gateways page.
 */
final class EnvPaymentGatewaySyncService
{
    /**
     * @return Collection<int, PaymentGateway>
     */
    public function sync(bool $purgeLegacyOnline = true): Collection
    {
        if (! Schema::hasTable('payment_gateways')) {
            return collect();
        }

        // 1. Always ensure the 2 offline school desk collection channels exist
        $offlineDefaults = [
            [
                'code' => 'school_cash',
                'name_en' => 'Cash at School',
                'name_ar' => 'نقدي (كاش) بالمدرسة',
                'provider_type' => 'offline',
                'is_active' => true,
                'is_default' => false,
                'allowed_methods' => PaymentGateway::METHOD_CARD_AND_WALLET,
            ],
            [
                'code' => 'school_pos_visa',
                'name_en' => 'POS Visa at School',
                'name_ar' => 'فيزا ماكينة POS بالمدرسة',
                'provider_type' => 'offline',
                'is_active' => true,
                'is_default' => false,
                'allowed_methods' => PaymentGateway::METHOD_CARD_ONLY,
            ],
        ];

        foreach ($offlineDefaults as $row) {
            PaymentGateway::query()->firstOrCreate(['code' => $row['code']], $row);
        }

        // 2. Dynamically upsert every online gateway configured in `config('finance.gateways')`
        /** @var array<string, array<string, mixed>> $configured */
        $configured = config('finance.gateways', []);
        if (! is_array($configured)) {
            $configured = [];
        }

        $activeCodes = [];
        $hasDefault = false;

        foreach ($configured as $rawKey => $def) {
            $code = strtolower(trim((string) ($def['key'] ?? $rawKey)));
            if ($code === '' || in_array($code, ['school_cash', 'school_pos_visa'], true)) {
                continue;
            }

            $activeCodes[] = $code;
            $enabled = (bool) ($def['enabled'] ?? true);
            $name = trim((string) ($def['name'] ?? $code));
            $driver = trim((string) ($def['driver'] ?? 'generic_http'));
            $isDefault = $enabled && ! $hasDefault && (bool) ($def['is_default'] ?? false);
            if ($isDefault) {
                $hasDefault = true;
            }

            $existing = PaymentGateway::query()->where('code', $code)->first();
            $configPayload = array_merge(
                is_array($existing?->config) ? $existing->config : [],
                [
                    'driver' => $driver,
                    'checkout_base_url' => $def['base_url'] ?? null,
                    'extra' => is_array($def['extra'] ?? null) ? $def['extra'] : [],
                ],
            );

            if ($existing === null) {
                PaymentGateway::query()->create([
                    'code' => $code,
                    'name_en' => $name,
                    'name_ar' => $name,
                    'provider_type' => 'online',
                    'is_active' => $enabled,
                    'is_default' => $isDefault,
                    'allowed_methods' => PaymentGateway::METHOD_CARD_AND_WALLET,
                    'config' => $configPayload,
                ]);
            } else {
                $existing->update([
                    'name_en' => $name,
                    'name_ar' => $name,
                    'provider_type' => 'online',
                    'config' => $configPayload,
                ]);
            }
        }

        // 3. Deactivate or remove legacy online gateways not defined in `.env`
        if ($purgeLegacyOnline) {
            $legacyOnline = PaymentGateway::query()
                ->where('provider_type', 'online')
                ->when($activeCodes !== [], static fn ($q) => $q->whereNotIn('code', $activeCodes))
                ->get();

            foreach ($legacyOnline as $legacy) {
                $hasAttempts = \App\Modules\Finance\Models\PaymentAttempt::query()
                    ->where('payment_gateway_id', $legacy->id)
                    ->exists();
                if ($hasAttempts) {
                    $legacy->update(['is_active' => false, 'is_default' => false]);
                } else {
                    $legacy->delete();
                }
            }
        }

        return PaymentGateway::query()
            ->where(static function ($q) use ($activeCodes): void {
                $q->where('provider_type', 'offline')
                    ->orWhere(static fn ($oq) => $oq->where('provider_type', 'online')->whereIn('code', $activeCodes));
            })
            ->orderBy('provider_type')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    /**
     * Return ONLY the dynamic `.env`-defined online gateways.
     *
     * @return Collection<int, PaymentGateway>
     */
    public function onlineGateways(): Collection
    {
        return $this->sync(true)->where('provider_type', 'online')->values();
    }
}
