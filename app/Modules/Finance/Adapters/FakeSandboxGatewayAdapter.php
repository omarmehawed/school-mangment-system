<?php

declare(strict_types=1);

namespace App\Modules\Finance\Adapters;

use App\Modules\Finance\Contracts\PaymentGatewayInterface;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Support\MoneyMath;

/**
 * In-app deterministic sandbox gateway adapter for Phase 17 testing & verification.
 *
 * Supported scenarios:
 * - success
 * - failure
 * - redirect_without_webhook
 * - delayed_webhook
 * - duplicate_webhook
 * - out_of_order_webhook
 * - amount_mismatch
 * - invalid_signature
 */
final class FakeSandboxGatewayAdapter implements PaymentGatewayInterface
{
    public const array SUPPORTED_SCENARIOS = [
        'success',
        'failure',
        'redirect_without_webhook',
        'delayed_webhook',
        'duplicate_webhook',
        'out_of_order_webhook',
        'amount_mismatch',
        'invalid_signature',
    ];

    public function code(): string
    {
        return 'fake_sandbox';
    }

    public function webhookSecret(): string
    {
        $configured = config('services.finance.fake_sandbox_secret');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $appKey = (string) config('app.key', 'school-finance-fake-sandbox-secret');

        return hash('sha256', 'fake_sandbox_webhook_secret:'.$appKey);
    }

    /**
     * Generates a deterministic HMAC-SHA256 signature for a webhook payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function signPayload(array $payload): string
    {
        $canonical = $this->canonicalJson($payload);

        return hash_hmac('sha256', $canonical, $this->webhookSecret());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload, ?string $signature): bool
    {
        if ($signature === null || $signature === '') {
            return false;
        }

        $expected = $this->signPayload($payload);

        return hash_equals($expected, $signature);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{
     *     provider_reference: string,
     *     checkout_url: ?string,
     *     status: string,
     *     metadata: array<string, mixed>
     * }
     */
    public function createPayment(PaymentTransaction $transaction, PaymentAttempt $attempt, array $context = []): array
    {
        $scenario = is_string($context['scenario'] ?? null) && in_array($context['scenario'], self::SUPPORTED_SCENARIOS, true)
            ? $context['scenario']
            : 'success';

        $providerRef = 'FSBX-'.$attempt->attempt_reference;
        $checkoutUrl = url('/finance/sandbox/redirect?reference='.urlencode($transaction->reference).'&scenario='.urlencode($scenario));

        return [
            'provider_reference' => $providerRef,
            'checkout_url' => $checkoutUrl,
            'status' => PaymentStatus::Processing->value,
            'metadata' => [
                'scenario' => $scenario,
                'provider_reference' => $providerRef,
                'attempt_reference' => $attempt->attempt_reference,
            ],
        ];
    }

    /**
     * Builds a signed (or intentionally unsigned for `invalid_signature`) simulated webhook payload.
     *
     * @return array{payload: array<string, mixed>, headers: array<string, string>}
     */
    public function buildSimulatedWebhook(PaymentTransaction $transaction, string $scenario, ?string $externalEventId = null): array
    {
        $eventId = $externalEventId ?? ('evt_'.$transaction->reference.'_'.$scenario.'_1');
        $amount = (string) $transaction->amount;
        $status = PaymentStatus::Succeeded->value;
        $failureReason = null;

        if ($scenario === 'failure') {
            $status = PaymentStatus::Failed->value;
            $failureReason = 'Simulated gateway decline';
        } elseif ($scenario === 'amount_mismatch') {
            $amount = MoneyMath::add($amount, '10.00');
        } elseif ($scenario === 'out_of_order_webhook') {
            $status = PaymentStatus::Processing->value;
        }

        $payload = [
            'event_id' => $eventId,
            'reference' => $transaction->reference,
            'provider_reference' => $transaction->provider_reference ?? ('FSBX-'.$transaction->reference),
            'status' => $status,
            'amount' => $amount,
            'currency' => $transaction->currency_code,
            'scenario' => $scenario,
            'failure_reason' => $failureReason,
        ];

        $signature = $scenario === 'invalid_signature'
            ? 'invalid_signature_'.substr(hash('sha256', $eventId), 0, 16)
            : $this->signPayload($payload);

        return [
            'payload' => $payload,
            'headers' => [
                'X-Sandbox-Signature' => $signature,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $headers
     * @return array{
     *     signature_valid: bool,
     *     external_event_id: ?string,
     *     reference: ?string,
     *     provider_reference: ?string,
     *     status: string,
     *     amount: ?string,
     *     currency: ?string,
     *     failure_reason: ?string,
     *     raw: array<string, mixed>
     * }
     */
    public function parseAndVerifyWebhook(array $payload, array $headers = []): array
    {
        $signature = null;
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === 'x-sandbox-signature') {
                $signature = is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
                break;
            }
        }

        $signatureValid = $this->verifySignature($payload, $signature);

        return [
            'signature_valid' => $signatureValid,
            'external_event_id' => is_string($payload['event_id'] ?? null) ? $payload['event_id'] : null,
            'reference' => is_string($payload['reference'] ?? null) ? $payload['reference'] : null,
            'provider_reference' => is_string($payload['provider_reference'] ?? null) ? $payload['provider_reference'] : null,
            'status' => is_string($payload['status'] ?? null) ? $payload['status'] : PaymentStatus::Failed->value,
            'amount' => isset($payload['amount']) && is_numeric($payload['amount']) ? MoneyMath::normalize((string) $payload['amount']) : null,
            'currency' => is_string($payload['currency'] ?? null) ? strtoupper($payload['currency']) : null,
            'failure_reason' => is_string($payload['failure_reason'] ?? null) ? $payload['failure_reason'] : null,
            'raw' => $payload,
        ];
    }

    /**
     * @return array{
     *     status: string,
     *     amount: ?string,
     *     currency: ?string,
     *     provider_reference: ?string,
     *     raw: array<string, mixed>
     * }
     */
    public function queryStatus(PaymentTransaction $transaction): array
    {
        $metadata = is_array($transaction->metadata) ? $transaction->metadata : [];
        $scenario = is_string($metadata['scenario'] ?? null) ? $metadata['scenario'] : 'success';

        $resolvedStatus = match ($scenario) {
            'failure' => PaymentStatus::Failed->value,
            'amount_mismatch' => PaymentStatus::Succeeded->value,
            'redirect_without_webhook', 'delayed_webhook', 'success', 'duplicate_webhook', 'out_of_order_webhook' => PaymentStatus::Succeeded->value,
            default => $transaction->status->value,
        };

        $resolvedAmount = $scenario === 'amount_mismatch'
            ? MoneyMath::add((string) $transaction->amount, '10.00')
            : (string) $transaction->amount;

        return [
            'status' => $resolvedStatus,
            'amount' => $resolvedAmount,
            'currency' => $transaction->currency_code,
            'provider_reference' => $transaction->provider_reference,
            'raw' => [
                'scenario' => $scenario,
                'queried_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * @return array{
     *     success: bool,
     *     gateway_refund_reference: ?string,
     *     status: string,
     *     failure_reason: ?string,
     *     raw: array<string, mixed>
     * }
     */
    public function refund(PaymentTransaction $transaction, Refund $refund): array
    {
        return [
            'success' => true,
            'gateway_refund_reference' => 'FSBX-RFD-'.$refund->refund_number,
            'status' => 'completed',
            'failure_reason' => null,
            'raw' => [
                'sandbox' => true,
                'transaction_reference' => $transaction->reference,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function canonicalJson(array $payload): string
    {
        ksort($payload);

        return (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
