<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Support\Facades\DB;

/**
 * Phase 12 (R-1): Extracted gateway webhook/callback event processor.
 * Preserves all P0-8 guarantees:
 * 1. Idempotency via (gateway_code, external_event_id) under transaction lock
 * 2. Gateway match check
 * 3. Terminal state protection (never downgrade Succeeded / Refunded / PartiallyRefunded)
 * 4. Exact amount and currency verification (mismatch routes to UnderReview)
 * 5. Append-only PaymentEvent logging
 */
final class GatewayEventProcessor
{
    /**
     * @param  array<string, mixed>  $parsed
     * @param  callable(PaymentTransaction): void  $onSucceeded
     * @return array{http_status: int, status: string, reference?: string, event_id?: string|null}
     */
    public function process(PaymentGateway $gateway, array $parsed, callable $onSucceeded): array
    {
        $reference = (string) ($parsed['reference'] ?? '');
        $externalEventId = isset($parsed['external_event_id']) && $parsed['external_event_id'] !== ''
            ? (string) $parsed['external_event_id']
            : null;

        $txLookup = PaymentTransaction::query()->where('reference', $reference)->first(['id']);
        if ($txLookup === null) {
            return ['http_status' => 404, 'status' => 'transaction_not_found'];
        }

        return DB::transaction(static function () use ($txLookup, $gateway, $parsed, $reference, $externalEventId, $onSucceeded): array {
            /** @var PaymentTransaction $lockedTx */
            $lockedTx = PaymentTransaction::query()->whereKey($txLookup->id)->lockForUpdate()->firstOrFail();

            if ($externalEventId !== null) {
                $alreadyProcessed = PaymentEvent::query()
                    ->where('gateway_code', $gateway->code)
                    ->where('external_event_id', $externalEventId)
                    ->exists();

                if ($alreadyProcessed) {
                    return [
                        'http_status' => 200,
                        'status' => 'duplicate_ignored',
                        'event_id' => $externalEventId,
                    ];
                }
            }

            if (strtolower((string) $lockedTx->gateway_code) !== strtolower((string) $gateway->code)) {
                return [
                    'http_status' => 422,
                    'status' => 'gateway_mismatch',
                    'reference' => $reference,
                ];
            }

            /** @var PaymentAttempt|null $attempt */
            $attempt = PaymentAttempt::query()
                ->where('payment_transaction_id', $lockedTx->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $fromStatus = $lockedTx->status->value;
            $incomingStatus = strtolower((string) ($parsed['status'] ?? 'pending'));
            $isSuccess = in_array($incomingStatus, ['succeeded', 'paid', 'success', 'captured'], true);
            $isCancelled = in_array($incomingStatus, ['cancelled', 'canceled'], true);

            if (in_array($lockedTx->status, [
                PaymentStatus::Succeeded,
                PaymentStatus::Refunded,
                PaymentStatus::PartiallyRefunded,
            ], true)) {
                PaymentEvent::query()->create([
                    'payment_transaction_id' => $lockedTx->id,
                    'payment_attempt_id' => $attempt?->id,
                    'gateway_code' => $gateway->code,
                    'event_type' => 'webhook.stale_ignored',
                    'from_status' => $fromStatus,
                    'to_status' => $fromStatus,
                    'source' => 'webhook',
                    'external_event_id' => $externalEventId,
                    'signature_verified' => true,
                    'reason' => "Ignored late [{$incomingStatus}] event for terminal transaction [{$fromStatus}].",
                    'payload_snapshot' => [
                        'status' => $incomingStatus,
                        'provider_reference' => $parsed['provider_reference'] ?? null,
                        'amount' => $parsed['amount'] ?? null,
                        'currency' => $parsed['currency'] ?? null,
                    ],
                    'occurred_at' => now(),
                    'processed_at' => now(),
                ]);

                return [
                    'http_status' => 200,
                    'status' => 'stale_ignored',
                    'reference' => $reference,
                ];
            }

            $amountMismatch = isset($parsed['amount']) && $parsed['amount'] !== ''
                && MoneyMath::cmp(MoneyMath::normalize((string) $parsed['amount']), (string) $lockedTx->amount) !== 0;

            $currencyMismatch = isset($parsed['currency']) && $parsed['currency'] !== ''
                && strtoupper((string) $parsed['currency']) !== strtoupper((string) $lockedTx->currency_code);

            if ($isSuccess && ($amountMismatch || $currencyMismatch)) {
                $reason = $amountMismatch ? 'amount_mismatch' : 'currency_mismatch';
                $lockedTx->update([
                    'status' => PaymentStatus::UnderReview,
                    'under_review_reason' => $reason,
                    'provider_reference' => $parsed['provider_reference'] ?? $lockedTx->provider_reference,
                ]);

                PaymentEvent::query()->create([
                    'payment_transaction_id' => $lockedTx->id,
                    'payment_attempt_id' => $attempt?->id,
                    'gateway_code' => $gateway->code,
                    'event_type' => 'webhook.'.$reason,
                    'from_status' => $fromStatus,
                    'to_status' => PaymentStatus::UnderReview->value,
                    'source' => 'webhook',
                    'external_event_id' => $externalEventId,
                    'signature_verified' => true,
                    'reason' => "Routed to UnderReview due to {$reason}.",
                    'payload_snapshot' => [
                        'status' => $incomingStatus,
                        'expected_amount' => (string) $lockedTx->amount,
                        'received_amount' => $parsed['amount'] ?? null,
                        'expected_currency' => $lockedTx->currency_code,
                        'received_currency' => $parsed['currency'] ?? null,
                        'provider_reference' => $parsed['provider_reference'] ?? null,
                    ],
                    'occurred_at' => now(),
                    'processed_at' => now(),
                ]);

                return [
                    'http_status' => 200,
                    'status' => 'under_review',
                    'reference' => $reference,
                ];
            }

            if ($isSuccess) {
                $lockedTx->update([
                    'status' => PaymentStatus::Succeeded,
                    'payment_channel' => $lockedTx->payment_channel ?: 'online_gateway',
                    'provider_reference' => $parsed['provider_reference'] ?? $lockedTx->provider_reference,
                    'confirmed_at' => now(),
                ]);
                $attempt?->update([
                    'status' => PaymentAttemptStatus::Completed,
                    'provider_reference' => $parsed['provider_reference'] ?? $attempt->provider_reference,
                    'failure_reason' => null,
                    'completed_at' => now(),
                ]);

                $freshTx = $lockedTx->fresh() ?? $lockedTx;
                $onSucceeded($freshTx);
                app(FinancialDocumentPdfService::class)->issueReceipt($freshTx, $freshTx->recorded_by);
            } elseif ($isCancelled) {
                $lockedTx->update(['status' => PaymentStatus::Cancelled]);
                $attempt?->update([
                    'status' => PaymentAttemptStatus::Failed,
                    'failure_reason' => $parsed['failure_reason'] ?? 'Cancelled by user.',
                    'completed_at' => now(),
                ]);
            } else {
                $lockedTx->update(['status' => PaymentStatus::Failed]);
                $attempt?->update([
                    'status' => PaymentAttemptStatus::Failed,
                    'failure_reason' => $parsed['failure_reason'] ?? 'Payment declined by gateway.',
                    'completed_at' => now(),
                ]);
            }

            PaymentEvent::query()->create([
                'payment_transaction_id' => $lockedTx->id,
                'payment_attempt_id' => $attempt?->id,
                'gateway_code' => $gateway->code,
                'event_type' => 'webhook.'.$incomingStatus,
                'from_status' => $fromStatus,
                'to_status' => $lockedTx->status->value,
                'source' => 'webhook',
                'external_event_id' => $externalEventId,
                'signature_verified' => true,
                'reason' => $parsed['failure_reason'] ?? null,
                'payload_snapshot' => [
                    'status' => $incomingStatus,
                    'provider_reference' => $parsed['provider_reference'] ?? null,
                    'amount' => $parsed['amount'] ?? null,
                    'currency' => $parsed['currency'] ?? null,
                ],
                'occurred_at' => now(),
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 200,
                'status' => 'processed',
                'reference' => $reference,
            ];
        });
    }
}
