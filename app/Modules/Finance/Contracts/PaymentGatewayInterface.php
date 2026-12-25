<?php

declare(strict_types=1);

namespace App\Modules\Finance\Contracts;

use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;

interface PaymentGatewayInterface
{
    public function code(): string;

    /**
     * Initiates a payment attempt with the gateway.
     *
     * @param  array<string, mixed>  $context
     * @return array{
     *     provider_reference: string,
     *     checkout_url: ?string,
     *     status: string,
     *     metadata: array<string, mixed>
     * }
     */
    public function createPayment(PaymentTransaction $transaction, PaymentAttempt $attempt, array $context = []): array;

    /**
     * Parses and cryptographically verifies an incoming gateway webhook.
     *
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
    public function parseAndVerifyWebhook(array $payload, array $headers = []): array;

    /**
     * Queries the gateway for the authoritative status of a transaction.
     *
     * @return array{
     *     status: string,
     *     amount: ?string,
     *     currency: ?string,
     *     provider_reference: ?string,
     *     raw: array<string, mixed>
     * }
     */
    public function queryStatus(PaymentTransaction $transaction): array;

    /**
     * Executes or records a refund against the gateway.
     *
     * @return array{
     *     success: bool,
     *     gateway_refund_reference: ?string,
     *     status: string,
     *     failure_reason: ?string,
     *     raw: array<string, mixed>
     * }
     */
    public function refund(PaymentTransaction $transaction, Refund $refund): array;
}
