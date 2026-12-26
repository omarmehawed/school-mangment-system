<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Adapters\ConfigurableOnlineGatewayAdapter;
use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PaymentWebhookController extends Controller
{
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

        // Guardrail #2: Fail closed when secret is missing or HMAC signature is invalid
        if (! $parsed['signature_valid']) {
            return response()->json(['error' => 'invalid_signature'], 401);
        }

        $externalEventId = $parsed['external_event_id'];
        if ($externalEventId !== null && $externalEventId !== '') {
            $alreadyProcessed = PaymentEvent::query()
                ->where('external_event_id', $externalEventId)
                ->exists();

            if ($alreadyProcessed) {
                return response()->json(['status' => 'duplicate_ignored', 'event_id' => $externalEventId]);
            }
        }

        $reference = (string) ($parsed['reference'] ?? '');
        $transaction = PaymentTransaction::query()
            ->where('reference', $reference)
            ->first();

        if ($transaction === null) {
            return response()->json(['error' => 'transaction_not_found'], 404);
        }

        DB::transaction(static function () use ($transaction, $gatewayModel, $parsed, $externalEventId): void {
            $attempt = PaymentAttempt::query()
                ->where('payment_transaction_id', $transaction->id)
                ->latest('id')
                ->first();

            $incomingStatus = strtolower((string) $parsed['status']);
            $isSuccess = in_array($incomingStatus, ['succeeded', 'paid', 'success', 'captured'], true);
            $isCancelled = in_array($incomingStatus, ['cancelled', 'canceled'], true);

            if ($isSuccess) {
                $transaction->update([
                    'status' => PaymentStatus::Succeeded,
                    'payment_channel' => $transaction->payment_channel ?: 'online_gateway',
                    'provider_reference' => $parsed['provider_reference'] ?? $transaction->provider_reference,
                    'confirmed_at' => now(),
                ]);
                $attempt?->update([
                    'status' => PaymentAttemptStatus::Completed,
                    'provider_reference' => $parsed['provider_reference'] ?? $attempt->provider_reference,
                    'failure_reason' => null,
                    'completed_at' => now(),
                ]);

                app(\App\Modules\Finance\Services\PaymentLedgerService::class)
                    ->autoAllocateAndCheckUnlock($transaction->fresh() ?? $transaction, (int) ($transaction->recorded_by ?? 1));
                app(\App\Modules\Finance\Services\FinancialDocumentPdfService::class)
                    ->issueReceipt($transaction->fresh() ?? $transaction, $transaction->recorded_by);
            } elseif ($isCancelled) {
                $transaction->update([
                    'status' => PaymentStatus::Cancelled,
                ]);
                $attempt?->update([
                    'status' => PaymentAttemptStatus::Failed,
                    'failure_reason' => $parsed['failure_reason'] ?? 'Cancelled by user.',
                    'completed_at' => now(),
                ]);
            } else {
                $transaction->update([
                    'status' => PaymentStatus::Failed,
                ]);
                $attempt?->update([
                    'status' => PaymentAttemptStatus::Failed,
                    'failure_reason' => $parsed['failure_reason'] ?? 'Payment declined by gateway.',
                    'completed_at' => now(),
                ]);
            }

            PaymentEvent::query()->create([
                'payment_transaction_id' => $transaction->id,
                'payment_attempt_id' => $attempt?->id,
                'gateway_code' => $gatewayModel->code,
                'event_type' => 'webhook.'.$incomingStatus,
                'external_event_id' => $externalEventId,
                'signature_verified' => true,
                'payload' => [
                    'status' => $incomingStatus,
                    'provider_reference' => $parsed['provider_reference'],
                    'failure_reason' => $parsed['failure_reason'],
                ],
                'processed_at' => now(),
            ]);
        });

        return response()->json(['status' => 'processed', 'reference' => $reference]);
    }
}
