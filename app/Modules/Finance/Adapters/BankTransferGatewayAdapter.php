<?php

declare(strict_types=1);

namespace App\Modules\Finance\Adapters;

use App\Modules\Finance\Contracts\PaymentGatewayInterface;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;

final class BankTransferGatewayAdapter implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'bank_transfer';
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
        $bankRef = is_string($context['external_bank_reference'] ?? null) && $context['external_bank_reference'] !== ''
            ? $context['external_bank_reference']
            : 'BANK-'.$transaction->reference;

        return [
            'provider_reference' => $bankRef,
            'checkout_url' => null,
            'status' => PaymentStatus::Pending->value,
            'metadata' => [
                'channel' => 'bank_transfer',
                'attempt_reference' => $attempt->attempt_reference,
                'external_bank_reference' => $bankRef,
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
        return [
            'signature_valid' => false,
            'external_event_id' => null,
            'reference' => null,
            'provider_reference' => null,
            'status' => PaymentStatus::Failed->value,
            'amount' => null,
            'currency' => null,
            'failure_reason' => 'Bank transfer adapter requires manual treasury verification.',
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
        return [
            'status' => $transaction->status->value,
            'amount' => (string) $transaction->amount,
            'currency' => $transaction->currency_code,
            'provider_reference' => $transaction->provider_reference ?? $transaction->external_bank_reference,
            'raw' => [
                'source' => 'bank_transfer_local',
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
            'gateway_refund_reference' => 'BANK-RFD-'.$refund->refund_number,
            'status' => 'completed',
            'failure_reason' => null,
            'raw' => [
                'channel' => 'bank_transfer',
                'transaction_reference' => $transaction->reference,
            ],
        ];
    }
}
