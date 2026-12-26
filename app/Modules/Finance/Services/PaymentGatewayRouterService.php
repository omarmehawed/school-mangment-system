<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentGatewayCategoryRoute;

/**
 * Deterministic multi-gateway routing & online payment method policy engine.
 *
 * Resolution precedence:
 * 1. Gateway: Invoice `payment_gateway_id` override -> Category Route -> Default Active Online Gateway.
 * 2. Allowed Online Methods (`card_only` | `wallet_only` | `both`):
 *    Invoice `allowed_online_methods` override -> Category Route `allowed_online_methods` -> `both`.
 */
final class PaymentGatewayRouterService
{
    /**
     * @param  list<int>  $billableCategoryIds
     */
    public function resolveForCategoryIds(array $billableCategoryIds): ?PaymentGateway
    {
        return $this->resolvePolicyForCategoryIds($billableCategoryIds)['gateway'];
    }

    public function resolveForCharge(Charge $charge): ?PaymentGateway
    {
        $categoryId = $charge->billableItem?->billable_category_id;

        return $this->resolveForCategoryIds($categoryId !== null ? [(int) $categoryId] : []);
    }

    /**
     * Resolve both the target PaymentGateway and the allowed online method policy for an Invoice.
     *
     * @return array{gateway: ?PaymentGateway, allowed_online_methods: 'card_only'|'wallet_only'|'both'}
     */
    public function resolvePolicyForInvoice(?Invoice $invoice): array
    {
        if ($invoice === null) {
            return $this->resolvePolicyForCategoryIds([]);
        }

        $invoice->loadMissing('items.charge.billableItem');
        $categoryIds = $invoice->items
            ->map(static fn ($item): ?int => $item->charge?->billableItem?->billable_category_id !== null
                ? (int) $item->charge->billableItem->billable_category_id
                : null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $overrideGatewayId = $invoice->payment_gateway_id !== null ? (int) $invoice->payment_gateway_id : null;
        $overrideMethods = is_string($invoice->allowed_online_methods) && in_array($invoice->allowed_online_methods, ['card_only', 'wallet_only', 'both'], true)
            ? $invoice->allowed_online_methods
            : null;

        return $this->resolvePolicyForCategoryIds($categoryIds, $overrideGatewayId, $overrideMethods);
    }

    /**
     * @param  list<int>  $billableCategoryIds
     * @return array{gateway: ?PaymentGateway, allowed_online_methods: 'card_only'|'wallet_only'|'both'}
     */
    public function resolvePolicyForCategoryIds(
        array $billableCategoryIds,
        ?int $overrideGatewayId = null,
        ?string $overrideMethods = null,
    ): array {
        $uniqueCategoryIds = array_values(array_unique(array_filter($billableCategoryIds, static fn (int $id): bool => $id > 0)));
        $gateway = null;
        $policy = null;

        // 1. Invoice-level gateway override
        if ($overrideGatewayId !== null) {
            $candidate = PaymentGateway::query()
                ->where('id', $overrideGatewayId)
                ->where('provider_type', 'online')
                ->where('is_active', true)
                ->first();
            if ($candidate !== null) {
                $gateway = $candidate;
            }
        }

        // 2. Category route lookup (both gateway & policy)
        if ($uniqueCategoryIds !== []) {
            $routes = PaymentGatewayCategoryRoute::query()
                ->with('gateway')
                ->whereIn('billable_category_id', $uniqueCategoryIds)
                ->get();

            if ($gateway === null) {
                $activeGatewayIds = $routes
                    ->filter(static fn (PaymentGatewayCategoryRoute $r): bool => $r->gateway !== null && $r->gateway->provider_type === 'online' && $r->gateway->is_active)
                    ->pluck('payment_gateway_id')
                    ->unique()
                    ->values();

                if ($activeGatewayIds->count() === 1) {
                    $gateway = $routes->firstWhere('payment_gateway_id', (int) $activeGatewayIds->first())?->gateway;
                }
            }

            if ($overrideMethods === null && $routes->isNotEmpty()) {
                $distinctPolicies = $routes
                    ->pluck('allowed_online_methods')
                    ->filter(static fn ($p): bool => in_array($p, ['card_only', 'wallet_only', 'both'], true))
                    ->unique()
                    ->values();

                if ($distinctPolicies->count() === 1) {
                    $policy = (string) $distinctPolicies->first();
                }
            }
        }

        // 3. Fallback to default active online gateway
        if ($gateway === null) {
            $gateway = PaymentGateway::query()
                ->where('provider_type', 'online')
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();
        }

        /** @var 'card_only'|'wallet_only'|'both' $effectivePolicy */
        $effectivePolicy = $overrideMethods ?? $policy ?? 'both';

        // Respect gateway-level hard restriction if policy is 'both'
        if ($effectivePolicy === 'both' && $gateway !== null) {
            if ($gateway->allowed_methods === PaymentGateway::METHOD_CARD_ONLY) {
                $effectivePolicy = 'card_only';
            } elseif ($gateway->allowed_methods === PaymentGateway::METHOD_WALLET_ONLY) {
                $effectivePolicy = 'wallet_only';
            }
        }

        return [
            'gateway' => $gateway,
            'allowed_online_methods' => $effectivePolicy,
        ];
    }

    public static function isMethodAllowedByPolicy(string $method, string $policy): bool
    {
        return match ($policy) {
            'card_only' => $method === 'card',
            'wallet_only' => $method === 'wallet',
            default => in_array($method, ['card', 'wallet'], true),
        };
    }
}
