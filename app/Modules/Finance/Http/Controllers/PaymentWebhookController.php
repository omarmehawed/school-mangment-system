<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Adapters\ConfigurableOnlineGatewayAdapter;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Services\PaymentLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * P0-8: Thin webhook receiver. Verifies gateway availability and HMAC signature,
 * then delegates all locking, deduplication, state transitions, and ledger updates
 * to PaymentLedgerService::applyGatewayEvent().
 */
final class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentLedgerService $ledgerService,
    ) {}

    public function handle(Request $request, string $gateway): JsonResponse
    {
        $gatewayModel = PaymentGateway::query()
            ->where('code', $gateway)
            ->where('provider_type', 'online')
            ->first();

        if ($gatewayModel === null || ! $gatewayModel->is_active) {
            return response()->json(['error' => 'gateway_unavailable'], 403);
        }

        $adapter = new ConfigurableOnlineGatewayAdapter($gatewayModel);
        $headers = collect($request->headers->all())
            ->map(static fn (array $v): string => (string) ($v[0] ?? ''))
            ->all();

        $parsed = $adapter->parseAndVerifyWebhook($request->all(), $headers);

        // Fail closed when secret is missing or HMAC signature is invalid.
        if (! $parsed['signature_valid']) {
            return response()->json(['error' => 'invalid_signature'], 401);
        }

        $outcome = $this->ledgerService->applyGatewayEvent($gatewayModel, $parsed);
        $httpStatus = $outcome['http_status'];
        unset($outcome['http_status']);

        return response()->json($outcome, $httpStatus);
    }
}
