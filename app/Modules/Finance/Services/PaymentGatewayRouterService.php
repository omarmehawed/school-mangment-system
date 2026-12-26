<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentGatewayCategoryRoute;

/**
 * Deterministic multi-gateway routing engine.
 *
 * - Maps BillableCategory -> PaymentGateway.
 * - Guardrail #3 (Mixed-Category Invoice Rule):
 *   If all categories resolve to one active online gateway, uses that gateway.
 *   If an invoice mixes categories mapped to different gateways (or none are mapped),
 *   deterministically falls back to the school's default active online gateway.
 */
final class PaymentGatewayRouterService
{
    /**
     * @param  list<int>  $billableCategoryIds
     */
    public function resolveForCategoryIds(array $billableCategoryIds): ?PaymentGateway
    {
        $uniqueCategoryIds = array_values(array_unique(array_filter($billableCategoryIds, static fn (int $id): bool => $id > 0)));

        if ($uniqueCategoryIds !== []) {
            $mappedGatewayIds = PaymentGatewayCategoryRoute::query()
                ->whereIn('billable_category_id', $uniqueCategoryIds)
                ->whereHas('gateway', static fn ($q) => $q->where('provider_type', 'online')->where('is_active', true))
                ->pluck('payment_gateway_id')
                ->unique()
                ->values();

            // Deterministic: use the mapped gateway when all matched categories agree on 1 active online gateway
            if ($mappedGatewayIds->count() === 1) {
                return PaymentGateway::query()->find((int) $mappedGatewayIds->first());
            }
        }

        // Fallback to the configured default active online gateway, or any active online gateway
        return PaymentGateway::query()
            ->where('provider_type', 'online')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    public function resolveForCharge(Charge $charge): ?PaymentGateway
    {
        $categoryId = $charge->billableItem?->billable_category_id;

        return $this->resolveForCategoryIds($categoryId !== null ? [(int) $categoryId] : []);
    }
}
