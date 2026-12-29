<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Adapters\PaymentGatewayManager;
use App\Modules\Finance\Core\GatewayEventProcessor;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Events\ChargeRefunded;
use App\Modules\Finance\Events\PaymentSucceeded;
use App\Modules\Finance\Exceptions\AllocationMismatchException;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Models\PaymentAllocation;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\ReconciliationItem;
use App\Modules\Finance\Models\ReconciliationRun;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\Students\Models\StudentGuardian;
use App\Notifications\SystemInAppNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PaymentLedgerService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly FinanceBillingService $billingService,
    ) {}

    /**
     * P0-8: Single authoritative ledger processor for verified online gateway webhook events.
     *
     * Enforces under InnoDB row locks:
     * 1. Gateway match (event gateway === transaction.gateway_code)
     * 2. Event deduplication (gateway_code + external_event_id)
     * 3. Terminal state protection (late failed/cancelled/pending cannot downgrade Succeeded/Refunded)
     * 4. Exact amount and currency verification (mismatch routes to UnderReview, never Succeeded)
     * 5. Append-only PaymentEvent logging aligned with the payment_events schema
     *
     * @param  array<string, mixed>  $parsed
     * @return array{http_status: int, status: string, reference?: string, event_id?: string|null}
     */
    public function applyGatewayEvent(PaymentGateway $gateway, array $parsed): array
    {
        return app(GatewayEventProcessor::class)->process(
            $gateway,
            $parsed,
            fn (PaymentTransaction $freshTx) => $this->autoAllocateAndCheckUnlock($freshTx, $freshTx->recorded_by),
        );
    }

    /**
     * Records a manual cash or bank transfer payment.
     *
     * @param  array{
     *     branch_id: int,
     *     student_financial_account_id?: ?int,
     *     guardian_id?: ?int,
     *     payment_method_id: int,
     *     cash_drawer_session_id?: ?int,
     *     amount: string,
     *     currency_code?: string,
     *     external_bank_reference?: ?string,
     *     idempotency_key?: ?string,
     *     metadata?: array<string, mixed>
     * }  $data
     */
    public function recordManualPayment(array $data, int $recordedBy): PaymentTransaction
    {
        $amount = MoneyMath::normalize($data['amount']);
        if (! MoneyMath::isPositive($amount)) {
            throw new \InvalidArgumentException('Payment amount must be positive.');
        }

        if (isset($data['idempotency_key']) && $data['idempotency_key'] !== '') {
            $existing = PaymentTransaction::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $method = PaymentMethod::query()->findOrFail($data['payment_method_id']);
        $drawerSessionId = $data['cash_drawer_session_id'] ?? null;

        if ($method->requires_cash_drawer && $drawerSessionId !== null) {
            $drawer = CashDrawerSession::query()->findOrFail($drawerSessionId);
            if ($drawer->status !== CashDrawerStatus::Open) {
                throw new \RuntimeException('Cash drawer session must be open to record cash payments.');
            }
        }

        return DB::transaction(function () use ($data, $method, $amount, $drawerSessionId, $recordedBy): PaymentTransaction {
            $requiresVerification = (bool) $method->requires_verification;
            $status = $requiresVerification ? PaymentStatus::Pending : PaymentStatus::Succeeded;

            $reference = $this->nextReference('PAY');
            $transaction = PaymentTransaction::query()->create([
                'reference' => $reference,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'branch_id' => $data['branch_id'],
                'student_financial_account_id' => $data['student_financial_account_id'] ?? null,
                'guardian_id' => $data['guardian_id'] ?? null,
                'payment_method_id' => $method->id,
                'cash_drawer_session_id' => $drawerSessionId,
                'gateway_code' => $method->gateway_driver,
                'payment_channel' => $data['payment_channel'] ?? ($method->requires_cash_drawer ? 'cash_at_school' : $method->code),
                'provider_reference' => $data['pos_reference_number'] ?? $data['external_bank_reference'] ?? ($method->gateway_driver.'-'.$reference),
                'amount' => $amount,
                'allocated_amount' => '0.00',
                'refunded_amount' => '0.00',
                'currency_code' => strtoupper($data['currency_code'] ?? FinanceCurrency::defaultCode()),
                'status' => $status,
                'verification_source' => $requiresVerification ? 'none' : 'manual_cashier',
                'external_bank_reference' => $data['external_bank_reference'] ?? $data['pos_reference_number'] ?? null,
                'pos_receipt_path' => $data['pos_receipt_path'] ?? null,
                'pos_reference_number' => $data['pos_reference_number'] ?? null,
                'confirmed_at' => $requiresVerification ? null : now(),
                'recorded_by' => $recordedBy,
                'verified_by' => $requiresVerification ? null : $recordedBy,
                'verified_at' => $requiresVerification ? null : now(),
                'metadata' => $data['metadata'] ?? [],
            ]);

            $this->logEvent(
                $transaction,
                'manual_payment_recorded',
                null,
                $status->value,
                'manual_cashier',
                null,
                $recordedBy,
                null,
                ['payment_method_code' => $method->code]
            );

            if ($status === PaymentStatus::Succeeded) {
                $this->incrementCashDrawerIfOpen($transaction);
                PaymentSucceeded::dispatch($transaction);
            }

            return $transaction;
        });
    }

    /**
     * Separate verification step for manual cash/bank payments.
     */
    public function verifyManualPayment(
        PaymentTransaction $transaction,
        int $verifiedBy,
        bool $approve = true,
        ?string $reason = null,
    ): PaymentTransaction {
        if (! in_array($transaction->status, [PaymentStatus::Pending, PaymentStatus::UnderReview], true)) {
            throw new \RuntimeException('Only pending or under-review transactions can be verified.');
        }

        return DB::transaction(function () use ($transaction, $verifiedBy, $approve, $reason): PaymentTransaction {
            $fromStatus = $transaction->status->value;
            $toStatus = $approve ? PaymentStatus::Succeeded : PaymentStatus::Failed;

            $transaction->status = $toStatus;
            $transaction->verified_by = $verifiedBy;
            $transaction->verified_at = Carbon::now();
            $transaction->verification_source = 'manual_treasury';
            if ($approve) {
                $transaction->confirmed_at = Carbon::now();
                $transaction->under_review_reason = null;
            } else {
                $transaction->under_review_reason = $reason;
            }
            $transaction->save();

            $this->logEvent(
                $transaction,
                $approve ? 'manual_verification_approved' : 'manual_verification_rejected',
                $fromStatus,
                $toStatus->value,
                'manual_treasury',
                null,
                $verifiedBy,
                $reason
            );

            if ($approve) {
                $this->incrementCashDrawerIfOpen($transaction);
                PaymentSucceeded::dispatch($transaction);
            }

            return $transaction->fresh() ?? $transaction;
        });
    }

    /**
     * Initiates a gateway payment attempt (e.g., FakeSandboxGatewayAdapter).
     *
     * @param  array{
     *     branch_id: int,
     *     student_financial_account_id?: ?int,
     *     guardian_id?: ?int,
     *     payment_method_id: int,
     *     amount: string,
     *     currency_code?: string,
     *     scenario?: string,
     *     idempotency_key?: ?string
     * }  $data
     * @return array{transaction: PaymentTransaction, attempt: PaymentAttempt, checkout: array<string, mixed>}
     */
    public function initiateGatewayPayment(array $data, ?int $initiatedBy = null): array
    {
        $amount = MoneyMath::normalize($data['amount']);
        if (! MoneyMath::isPositive($amount)) {
            throw new \InvalidArgumentException('Payment amount must be positive.');
        }

        $method = PaymentMethod::query()->findOrFail($data['payment_method_id']);
        $adapter = $this->gateways->driver($method->gateway_driver);

        return DB::transaction(function () use ($data, $method, $adapter, $amount, $initiatedBy): array {
            $reference = $this->nextReference('PAY');
            $scenario = is_string($data['scenario'] ?? null) ? $data['scenario'] : 'success';

            $transaction = PaymentTransaction::query()->create([
                'reference' => $reference,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'branch_id' => $data['branch_id'],
                'student_financial_account_id' => $data['student_financial_account_id'] ?? null,
                'guardian_id' => $data['guardian_id'] ?? null,
                'payment_method_id' => $method->id,
                'gateway_code' => $adapter->code(),
                'amount' => $amount,
                'allocated_amount' => '0.00',
                'refunded_amount' => '0.00',
                'currency_code' => strtoupper($data['currency_code'] ?? FinanceCurrency::defaultCode()),
                'status' => PaymentStatus::Pending,
                'verification_source' => 'none',
                'expires_at' => now()->addMinutes(30),
                'recorded_by' => $initiatedBy,
                'metadata' => ['scenario' => $scenario],
            ]);

            $attempt = PaymentAttempt::query()->create([
                'attempt_reference' => 'ATT-'.Str::upper(Str::random(10)),
                'payment_transaction_id' => $transaction->id,
                'attempt_number' => 1,
                'gateway_code' => $adapter->code(),
                'idempotency_key' => 'att_'.$transaction->reference.'_1',
                'status' => PaymentAttemptStatus::Initiated,
                'initiated_at' => now(),
            ]);

            $checkout = $adapter->createPayment($transaction, $attempt, ['scenario' => $scenario]);

            $attempt->provider_reference = $checkout['provider_reference'];
            $attempt->checkout_url = $checkout['checkout_url'];
            $attempt->safe_metadata = $checkout['metadata'];
            $attempt->save();

            $transaction->provider_reference = $checkout['provider_reference'];
            $transaction->status = PaymentStatus::Processing;
            $transaction->save();

            $this->logEvent(
                $transaction,
                'gateway_payment_initiated',
                PaymentStatus::Pending->value,
                PaymentStatus::Processing->value,
                'gateway_initiate',
                null,
                $initiatedBy,
                null,
                $checkout['metadata']
            );

            return [
                'transaction' => $transaction,
                'attempt' => $attempt,
                'checkout' => $checkout,
            ];
        });
    }

    /**
     * Handles browser redirect return from a gateway.
     * SECURITY RULE: Redirect NEVER marks a payment transaction as `succeeded`.
     *
     * @param  array<string, mixed>  $params
     */
    public function handleRedirectReturn(string $reference, array $params = []): PaymentTransaction
    {
        $transaction = PaymentTransaction::query()->where('reference', $reference)->firstOrFail();

        $latestAttempt = $transaction->attempts()->latest('id')->first();
        if ($latestAttempt !== null && $latestAttempt->status === PaymentAttemptStatus::Initiated) {
            $latestAttempt->status = PaymentAttemptStatus::Redirected;
            $latestAttempt->save();
        }

        $this->logEvent(
            $transaction,
            'gateway_redirect_returned',
            $transaction->status->value,
            $transaction->status->value,
            'browser_redirect',
            null,
            null,
            'Redirect received; awaiting signed webhook or reconciliation.',
            $params
        );

        return $transaction->fresh() ?? $transaction;
    }

    /**
     * Verifies and processes an incoming gateway webhook.
     * - Invalid signature -> rejected (no status mutation to succeeded).
     * - Duplicate external_event_id -> idempotent no-op.
     * - Out-of-order transition after terminal status -> ignored idempotently.
     * - Amount/currency mismatch -> moves transaction to `under_review`.
     * - Valid succeeded -> marks `succeeded`, sets `confirmed_at`, dispatches `PaymentSucceeded`.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $headers
     * @return array{transaction: ?PaymentTransaction, event: ?PaymentEvent, idempotent: bool, status: string}
     */
    public function handleWebhook(string $gatewayCode, array $payload, array $headers = []): array
    {
        $adapter = $this->gateways->driver($gatewayCode);
        $parsed = $adapter->parseAndVerifyWebhook($payload, $headers);

        $transaction = $this->findTransactionForWebhook($parsed['reference'], $parsed['provider_reference']);

        if (! $parsed['signature_valid']) {
            if ($transaction !== null) {
                $event = $this->logEvent(
                    $transaction,
                    'webhook_invalid_signature',
                    $transaction->status->value,
                    $transaction->status->value,
                    'webhook',
                    $parsed['external_event_id'],
                    null,
                    'Invalid webhook HMAC signature.',
                    $parsed['raw']
                );

                return ['transaction' => $transaction, 'event' => $event, 'idempotent' => false, 'status' => 'invalid_signature'];
            }

            return ['transaction' => null, 'event' => null, 'idempotent' => false, 'status' => 'invalid_signature'];
        }

        if ($transaction === null) {
            return ['transaction' => null, 'event' => null, 'idempotent' => false, 'status' => 'not_found'];
        }

        // Duplicate webhook idempotency check
        if ($parsed['external_event_id'] !== null && $parsed['external_event_id'] !== '') {
            $duplicate = PaymentEvent::query()
                ->where('payment_transaction_id', $transaction->id)
                ->where('source', 'webhook')
                ->where('external_event_id', $parsed['external_event_id'])
                ->first();

            if ($duplicate !== null) {
                return ['transaction' => $transaction, 'event' => $duplicate, 'idempotent' => true, 'status' => 'duplicate_ignored'];
            }
        }

        return DB::transaction(function () use ($transaction, $parsed): array {
            $locked = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $locked->status;

            // Out-of-order guard: terminal states (succeeded/refunded/partially_refunded) cannot regress to processing/pending/failed
            $terminalStates = [
                PaymentStatus::Succeeded,
                PaymentStatus::Refunded,
                PaymentStatus::PartiallyRefunded,
            ];

            if (in_array($fromStatus, $terminalStates, true)) {
                $event = $this->logEvent(
                    $locked,
                    'webhook_out_of_order_ignored',
                    $fromStatus->value,
                    $fromStatus->value,
                    'webhook',
                    $parsed['external_event_id'],
                    null,
                    'Ignored out-of-order webhook after terminal state.',
                    $parsed['raw']
                );

                return ['transaction' => $locked, 'event' => $event, 'idempotent' => true, 'status' => 'out_of_order_ignored'];
            }

            // Amount & currency verification
            $amountMismatch = $parsed['amount'] !== null && MoneyMath::cmp($parsed['amount'], (string) $locked->amount) !== 0;
            $currencyMismatch = $parsed['currency'] !== null && strtoupper($parsed['currency']) !== strtoupper($locked->currency_code);

            if ($amountMismatch || $currencyMismatch) {
                $reason = sprintf(
                    'Webhook mismatch: expected %s %s, received %s %s.',
                    (string) $locked->amount,
                    $locked->currency_code,
                    $parsed['amount'] ?? 'null',
                    $parsed['currency'] ?? 'null'
                );

                $locked->status = PaymentStatus::UnderReview;
                $locked->under_review_reason = $reason;
                $locked->save();

                $event = $this->logEvent(
                    $locked,
                    'webhook_amount_or_currency_mismatch',
                    $fromStatus->value,
                    PaymentStatus::UnderReview->value,
                    'webhook',
                    $parsed['external_event_id'],
                    null,
                    $reason,
                    $parsed['raw']
                );

                return ['transaction' => $locked, 'event' => $event, 'idempotent' => false, 'status' => 'under_review'];
            }

            $incomingStatus = PaymentStatus::tryFrom($parsed['status']) ?? PaymentStatus::Failed;

            if ($incomingStatus === PaymentStatus::Succeeded) {
                $locked->status = PaymentStatus::Succeeded;
                $locked->verification_source = 'webhook';
                $locked->confirmed_at = Carbon::now();
                $locked->save();

                $latestAttempt = $locked->attempts()->latest('id')->first();
                if ($latestAttempt !== null) {
                    $latestAttempt->status = PaymentAttemptStatus::Completed;
                    $latestAttempt->completed_at = Carbon::now();
                    $latestAttempt->save();
                }

                $event = $this->logEvent(
                    $locked,
                    'webhook_payment_succeeded',
                    $fromStatus->value,
                    PaymentStatus::Succeeded->value,
                    'webhook',
                    $parsed['external_event_id'],
                    null,
                    null,
                    $parsed['raw']
                );

                PaymentSucceeded::dispatch($locked);

                return ['transaction' => $locked, 'event' => $event, 'idempotent' => false, 'status' => 'succeeded'];
            }

            if ($incomingStatus === PaymentStatus::Failed || $incomingStatus === PaymentStatus::Cancelled || $incomingStatus === PaymentStatus::Expired) {
                $locked->status = $incomingStatus;
                $locked->save();

                $latestAttempt = $locked->attempts()->latest('id')->first();
                if ($latestAttempt !== null) {
                    $latestAttempt->status = $incomingStatus === PaymentStatus::Expired
                        ? PaymentAttemptStatus::Expired
                        : PaymentAttemptStatus::Failed;
                    $latestAttempt->failure_reason = $parsed['failure_reason'];
                    $latestAttempt->completed_at = Carbon::now();
                    $latestAttempt->save();
                }

                $event = $this->logEvent(
                    $locked,
                    'webhook_payment_'.$incomingStatus->value,
                    $fromStatus->value,
                    $incomingStatus->value,
                    'webhook',
                    $parsed['external_event_id'],
                    null,
                    $parsed['failure_reason'],
                    $parsed['raw']
                );

                return ['transaction' => $locked, 'event' => $event, 'idempotent' => false, 'status' => $incomingStatus->value];
            }

            $event = $this->logEvent(
                $locked,
                'webhook_status_update',
                $fromStatus->value,
                $locked->status->value,
                'webhook',
                $parsed['external_event_id'],
                null,
                null,
                $parsed['raw']
            );

            return ['transaction' => $locked, 'event' => $event, 'idempotent' => false, 'status' => $locked->status->value];
        });
    }

    /**
     * Reconciles a transaction against its gateway via `queryStatus()`.
     */
    public function reconcileTransaction(PaymentTransaction $transaction, ?int $actorUserId = null): PaymentTransaction
    {
        $adapter = $this->gateways->driver($transaction->gateway_code);
        $queryResult = $adapter->queryStatus($transaction);

        return DB::transaction(function () use ($transaction, $queryResult, $actorUserId): PaymentTransaction {
            $run = ReconciliationRun::query()->create([
                'run_number' => $this->nextReference('REC'),
                'gateway_code' => $transaction->gateway_code,
                'trigger_type' => $actorUserId !== null ? 'manual' : 'scheduled',
                'window_from' => now()->subDay(),
                'window_to' => now(),
                'checked_count' => 1,
                'resolved_count' => 0,
                'discrepancy_count' => 0,
                'status' => 'completed',
                'initiated_by' => $actorUserId,
                'started_at' => now(),
                'finished_at' => now(),
            ]);

            $localStatus = $transaction->status->value;
            $gatewayStatus = $queryResult['status'];
            $gatewayAmount = $queryResult['amount'];
            $gatewayCurrency = $queryResult['currency'];

            $amountMismatch = $gatewayAmount !== null && MoneyMath::cmp($gatewayAmount, (string) $transaction->amount) !== 0;
            $currencyMismatch = $gatewayCurrency !== null && strtoupper($gatewayCurrency) !== strtoupper($transaction->currency_code);

            $resolutionAction = 'no_change';
            $notes = null;

            if ($amountMismatch || $currencyMismatch) {
                $resolutionAction = 'flagged_under_review';
                $notes = 'Amount or currency mismatch detected during gateway reconciliation.';
                $transaction->status = PaymentStatus::UnderReview;
                $transaction->under_review_reason = $notes;
                $transaction->save();
                $run->discrepancy_count = 1;
                $run->save();

                $this->logEvent($transaction, 'reconciliation_discrepancy', $localStatus, PaymentStatus::UnderReview->value, 'reconciliation', null, $actorUserId, $notes, $queryResult['raw']);
            } elseif ($gatewayStatus === PaymentStatus::Succeeded->value && $transaction->status !== PaymentStatus::Succeeded) {
                $resolutionAction = 'confirmed_succeeded';
                $transaction->status = PaymentStatus::Succeeded;
                $transaction->verification_source = 'reconciliation';
                $transaction->confirmed_at = Carbon::now();
                $transaction->save();
                $run->resolved_count = 1;
                $run->save();

                $this->logEvent($transaction, 'reconciliation_confirmed_succeeded', $localStatus, PaymentStatus::Succeeded->value, 'reconciliation', null, $actorUserId, null, $queryResult['raw']);
                PaymentSucceeded::dispatch($transaction);
            } elseif ($gatewayStatus === PaymentStatus::Failed->value && in_array($transaction->status, [PaymentStatus::Pending, PaymentStatus::Processing], true)) {
                $resolutionAction = 'marked_failed';
                $transaction->status = PaymentStatus::Failed;
                $transaction->save();
                $run->resolved_count = 1;
                $run->save();

                $this->logEvent($transaction, 'reconciliation_marked_failed', $localStatus, PaymentStatus::Failed->value, 'reconciliation', null, $actorUserId, null, $queryResult['raw']);
            }

            ReconciliationItem::query()->create([
                'reconciliation_run_id' => $run->id,
                'payment_transaction_id' => $transaction->id,
                'local_status' => $localStatus,
                'gateway_status' => $gatewayStatus,
                'local_amount' => $transaction->amount,
                'gateway_amount' => $gatewayAmount,
                'gateway_currency' => $gatewayCurrency,
                'resolution_action' => $resolutionAction,
                'discrepancy_notes' => $notes,
                'raw_query_response' => $queryResult['raw'],
                'checked_at' => now(),
            ]);

            return $transaction->fresh() ?? $transaction;
        });
    }

    /**
     * Allocates a confirmed payment across 1 or multiple sibling charges/invoices/installments.
     * Strictly enforces: total allocated NEVER exceeds (transaction.amount - transaction.refunded_amount).
     *
     * @param  list<array{charge_id: int, amount: string, invoice_id?: ?int, installment_id?: ?int}>  $allocations
     * @return list<PaymentAllocation>
     */
    public function allocatePayment(PaymentTransaction $transaction, array $allocations, ?int $createdBy = null): array
    {
        if (! in_array($transaction->status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true)) {
            throw new \RuntimeException('Only confirmed succeeded payments can be allocated.');
        }

        if ($allocations === []) {
            throw new \InvalidArgumentException('At least one allocation item is required.');
        }

        return DB::transaction(function () use ($transaction, $allocations, $createdBy): array {
            $lockedTx = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedTx->status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true)) {
                throw new \RuntimeException('Only confirmed succeeded payments can be allocated.');
            }

            $maxAllocatable = MoneyMath::sub(
                MoneyMath::sub((string) $lockedTx->amount, (string) $lockedTx->refunded_amount),
                (string) $lockedTx->allocated_amount
            );

            $requestedTotal = '0.00';
            $chargeIds = [];
            $invoiceIds = [];
            $installmentIds = [];

            foreach ($allocations as $item) {
                $amt = MoneyMath::normalize($item['amount']);
                if (! MoneyMath::isPositive($amt)) {
                    throw new \InvalidArgumentException('Each allocation amount must be positive.');
                }
                $requestedTotal = MoneyMath::add($requestedTotal, $amt);
                $chargeIds[] = (int) $item['charge_id'];
                if (isset($item['invoice_id'])) {
                    $invoiceIds[] = (int) $item['invoice_id'];
                }
                if (isset($item['installment_id'])) {
                    $installmentIds[] = (int) $item['installment_id'];
                }
            }

            if (MoneyMath::cmp($requestedTotal, $maxAllocatable) > 0) {
                throw new \RuntimeException("Allocation total ({$requestedTotal}) exceeds available confirmed payment balance ({$maxAllocatable}).");
            }

            // Lock all referenced rows in deterministic ascending ID order before any validation or write.
            $chargeIds = array_values(array_unique($chargeIds));
            sort($chargeIds);
            $lockedCharges = Charge::query()
                ->whereIn('id', $chargeIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $invoiceIds = array_values(array_unique($invoiceIds));
            sort($invoiceIds);
            $lockedInvoices = $invoiceIds !== []
                ? Invoice::query()->whereIn('id', $invoiceIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();

            $installmentIds = array_values(array_unique($installmentIds));
            sort($installmentIds);
            $lockedInstallments = $installmentIds !== []
                ? Installment::query()->whereIn('id', $installmentIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();

            $planIds = $lockedInstallments
                ->pluck('installment_plan_id')
                ->filter()
                ->unique()
                ->values()
                ->all();
            $plansById = $planIds !== []
                ? InstallmentPlan::query()->whereIn('id', $planIds)->get()->keyBy('id')
                : collect();

            $txCurrency = strtoupper((string) $lockedTx->currency_code);
            $txAccountId = $lockedTx->student_financial_account_id !== null ? (int) $lockedTx->student_financial_account_id : null;

            // Phase 1: Validate every allocation item strictly before performing any write.
            /** @var array<int, string> $perChargeRequested */
            $perChargeRequested = [];
            /** @var array<int, string> $perInstallmentRequested */
            $perInstallmentRequested = [];

            foreach ($allocations as $item) {
                $chargeId = (int) $item['charge_id'];
                /** @var Charge|null $charge */
                $charge = $lockedCharges->get($chargeId);
                if ($charge === null) {
                    throw new AllocationMismatchException("Charge #{$chargeId} not found for allocation.");
                }

                if ($charge->student_id === null) {
                    throw new AllocationMismatchException('Charge must be associated with a student for allocation.');
                }

                if (! in_array($charge->status, [ChargeStatus::Open, ChargeStatus::PartiallyPaid], true)) {
                    throw new AllocationMismatchException("Charge {$charge->charge_number} is not allocatable (status: {$charge->status->value}).");
                }

                if ($txAccountId !== null && (int) $charge->student_financial_account_id !== $txAccountId) {
                    throw new AllocationMismatchException(
                        "Charge {$charge->charge_number} does not belong to the payment transaction's financial account."
                    );
                }

                if ($txCurrency !== '' && strtoupper((string) $charge->currency_code) !== $txCurrency) {
                    throw new AllocationMismatchException(
                        "Currency mismatch: payment is {$txCurrency}, charge {$charge->charge_number} is {$charge->currency_code}."
                    );
                }

                $amt = MoneyMath::normalize($item['amount']);
                $perChargeRequested[$chargeId] = MoneyMath::add($perChargeRequested[$chargeId] ?? '0.00', $amt);
                if (MoneyMath::cmp($perChargeRequested[$chargeId], (string) $charge->remaining_amount) > 0) {
                    throw new \RuntimeException(
                        "Allocation ({$perChargeRequested[$chargeId]}) exceeds remaining balance ({$charge->remaining_amount}) of charge {$charge->charge_number}."
                    );
                }

                $invoiceId = isset($item['invoice_id']) ? (int) $item['invoice_id'] : null;
                if ($invoiceId !== null) {
                    /** @var Invoice|null $invoice */
                    $invoice = $lockedInvoices->get($invoiceId);
                    if ($invoice === null) {
                        throw new AllocationMismatchException("Invoice #{$invoiceId} not found for allocation.");
                    }

                    if (
                        $invoice->student_financial_account_id !== null
                        && (int) $invoice->student_financial_account_id !== (int) $charge->student_financial_account_id
                    ) {
                        throw new AllocationMismatchException(
                            "Invoice {$invoice->invoice_number} does not belong to charge {$charge->charge_number}'s account."
                        );
                    }

                    if ($invoice->student_id !== null && (int) $invoice->student_id !== (int) $charge->student_id) {
                        throw new AllocationMismatchException(
                            "Invoice {$invoice->invoice_number} does not belong to charge {$charge->charge_number}'s student."
                        );
                    }

                    if ($txCurrency !== '' && strtoupper((string) $invoice->currency_code) !== $txCurrency) {
                        throw new AllocationMismatchException(
                            "Currency mismatch: payment is {$txCurrency}, invoice {$invoice->invoice_number} is {$invoice->currency_code}."
                        );
                    }

                    $invoiceContainsCharge = InvoiceItem::query()
                        ->where('invoice_id', $invoice->id)
                        ->where('charge_id', $charge->id)
                        ->exists();
                    if (! $invoiceContainsCharge) {
                        throw new AllocationMismatchException(
                            "Charge {$charge->charge_number} is not an item on invoice {$invoice->invoice_number}."
                        );
                    }
                }

                $installmentId = isset($item['installment_id']) ? (int) $item['installment_id'] : null;
                if ($installmentId !== null) {
                    /** @var Installment|null $installment */
                    $installment = $lockedInstallments->get($installmentId);
                    if ($installment === null) {
                        throw new AllocationMismatchException("Installment #{$installmentId} not found for allocation.");
                    }

                    /** @var InstallmentPlan|null $plan */
                    $plan = $plansById->get((int) $installment->installment_plan_id);
                    if ($plan === null || (int) $plan->student_financial_account_id !== (int) $charge->student_financial_account_id) {
                        throw new AllocationMismatchException(
                            "Installment #{$installment->id} does not belong to charge {$charge->charge_number}'s financial account."
                        );
                    }

                    if ($invoiceId !== null && $plan->invoice_id !== null && (int) $plan->invoice_id !== $invoiceId) {
                        throw new AllocationMismatchException(
                            "Installment #{$installment->id} does not belong to invoice #{$invoiceId}."
                        );
                    }

                    if ($installment->charge_id !== null) {
                        if ((int) $installment->charge_id !== $charge->id) {
                            throw new AllocationMismatchException(
                                "Installment #{$installment->id} is linked to a different charge than {$charge->charge_number}."
                            );
                        }
                    } else {
                        // Legacy installment with null charge_id: its plan's invoice must contain this charge.
                        $legacyInvoiceLinked = $plan->invoice_id !== null
                            && InvoiceItem::query()
                                ->where('invoice_id', $plan->invoice_id)
                                ->where('charge_id', $charge->id)
                                ->exists();
                        if (! $legacyInvoiceLinked) {
                            throw new AllocationMismatchException(
                                "Installment #{$installment->id} is not linked to charge {$charge->charge_number}."
                            );
                        }
                    }

                    $perInstallmentRequested[$installmentId] = MoneyMath::add($perInstallmentRequested[$installmentId] ?? '0.00', $amt);
                    if (MoneyMath::cmp($perInstallmentRequested[$installmentId], (string) $installment->remaining_amount) > 0) {
                        throw new AllocationMismatchException(
                            "Allocation ({$perInstallmentRequested[$installmentId]}) exceeds remaining balance ({$installment->remaining_amount}) of installment #{$installment->id}."
                        );
                    }
                }
            }

            // Phase 2: All checks passed — apply ledger writes atomically.
            /** @var list<PaymentAllocation> $created */
            $created = [];
            $touchedInvoiceIds = [];
            $touchedAccountIds = [];

            foreach ($allocations as $item) {
                /** @var Charge $charge */
                $charge = $lockedCharges->get((int) $item['charge_id']);
                $amt = MoneyMath::normalize($item['amount']);
                $invoiceId = isset($item['invoice_id']) ? (int) $item['invoice_id'] : null;
                $installmentId = isset($item['installment_id']) ? (int) $item['installment_id'] : null;

                $allocation = PaymentAllocation::query()->create([
                    'payment_transaction_id' => $lockedTx->id,
                    'charge_id' => $charge->id,
                    'invoice_id' => $invoiceId,
                    'installment_id' => $installmentId,
                    'student_id' => $charge->student_id,
                    'entry_type' => 'allocation',
                    'amount' => $amt,
                    'created_by' => $createdBy,
                ]);
                $created[] = $allocation;

                $charge->paid_amount = MoneyMath::add((string) $charge->paid_amount, $amt);
                $charge->remaining_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->final_amount, (string) $charge->paid_amount));
                $charge->status = MoneyMath::isZero((string) $charge->remaining_amount)
                    ? ChargeStatus::Paid
                    : ChargeStatus::PartiallyPaid;
                $charge->save();

                if ($charge->student_financial_account_id !== null) {
                    $touchedAccountIds[$charge->student_financial_account_id] = true;
                }

                if ($invoiceId !== null) {
                    $touchedInvoiceIds[$invoiceId] = true;
                }

                if ($installmentId !== null) {
                    /** @var Installment $installment */
                    $installment = $lockedInstallments->get($installmentId);
                    $installment->paid_amount = MoneyMath::add((string) $installment->paid_amount, $amt);
                    $installment->remaining_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $installment->amount_due, (string) $installment->paid_amount));
                    if (MoneyMath::isZero((string) $installment->remaining_amount)) {
                        $installment->status = InstallmentStatus::Paid;
                        $installment->paid_at = Carbon::now();
                    } else {
                        $installment->status = InstallmentStatus::PartiallyPaid;
                    }
                    $installment->save();
                }
            }

            $lockedTx->allocated_amount = MoneyMath::add((string) $lockedTx->allocated_amount, $requestedTotal);
            $lockedTx->save();

            foreach (array_keys($touchedInvoiceIds) as $invoiceId) {
                $this->recalculateInvoice($invoiceId);
            }

            foreach (array_keys($touchedAccountIds) as $accountId) {
                $account = StudentFinancialAccount::query()->find($accountId);
                if ($account !== null) {
                    $this->billingService->recalculateAccount($account);
                }
            }

            return $created;
        });
    }

    /**
     * Requests a refund (enforcing max refundable amount).
     */
    public function requestRefund(
        PaymentTransaction $transaction,
        string $amount,
        string $reason,
        int $requestedBy,
        string $refundMethod = 'original_gateway',
    ): Refund {
        if (! in_array($transaction->status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true)) {
            throw new \RuntimeException('Only succeeded or partially refunded payments can be refunded.');
        }

        $normalized = MoneyMath::normalize($amount);
        if (! MoneyMath::isPositive($normalized)) {
            throw new \InvalidArgumentException('Refund amount must be positive.');
        }

        $alreadyRequestedOrCompleted = Refund::query()
            ->where('payment_transaction_id', $transaction->id)
            ->whereIn('status', [RefundStatus::Requested->value, RefundStatus::Approved->value, RefundStatus::Processing->value, RefundStatus::Completed->value])
            ->get()
            ->reduce(static fn (string $carry, Refund $r): string => MoneyMath::add($carry, (string) $r->amount), '0.00');

        $maxRefundable = MoneyMath::sub((string) $transaction->amount, $alreadyRequestedOrCompleted);
        if (MoneyMath::cmp($normalized, $maxRefundable) > 0) {
            throw new \RuntimeException("Requested refund ({$normalized}) exceeds maximum refundable amount ({$maxRefundable}).");
        }

        $isFull = MoneyMath::cmp(MoneyMath::add($alreadyRequestedOrCompleted, $normalized), (string) $transaction->amount) === 0;

        return Refund::query()->create([
            'refund_number' => $this->nextReference('RFD'),
            'payment_transaction_id' => $transaction->id,
            'student_financial_account_id' => $transaction->student_financial_account_id,
            'branch_id' => $transaction->branch_id,
            'refund_type' => $isFull ? 'full' : 'partial',
            'refund_method' => $refundMethod,
            'currency_code' => $transaction->currency_code,
            'amount' => $normalized,
            'reason' => $reason,
            'status' => RefundStatus::Requested,
            'requested_by' => $requestedBy,
        ]);
    }

    /**
     * Approves and executes a refund, reversing allocations as needed and updating balances.
     */
    public function approveAndProcessRefund(Refund $refund, int $approvedBy): Refund
    {
        if ($refund->status !== RefundStatus::Requested) {
            throw new \RuntimeException('Only requested refunds can be approved.');
        }

        return DB::transaction(function () use ($refund, $approvedBy): Refund {
            $transaction = PaymentTransaction::query()->whereKey($refund->payment_transaction_id)->lockForUpdate()->firstOrFail();

            // F-10 (Revised — Manual Refund Recording Only): Never execute automatic gateway refund APIs.
            $refund->status = RefundStatus::Completed;
            $refund->approved_by = $approvedBy;
            $refund->confirmed_by = $approvedBy;
            $refund->processed_by = $approvedBy;
            $refund->approved_at = Carbon::now();
            $refund->completed_at = Carbon::now();
            $refund->save();

            $fromStatus = $transaction->status->value;
            $transaction->refunded_amount = MoneyMath::add((string) $transaction->refunded_amount, (string) $refund->amount);
            $transaction->status = MoneyMath::cmp((string) $transaction->refunded_amount, (string) $transaction->amount) >= 0
                ? PaymentStatus::Refunded
                : PaymentStatus::PartiallyRefunded;
            $transaction->save();

            $this->logEvent(
                $transaction,
                'refund_completed',
                $fromStatus,
                $transaction->status->value,
                'refund',
                $refund->refund_number,
                $approvedBy,
                $refund->reason,
                ['refund_amount' => (string) $refund->amount]
            );

            // Reverse allocations if refunded amount exceeds unallocated portion
            $remainingToReverse = (string) $refund->amount;
            $allocations = PaymentAllocation::query()
                ->where('payment_transaction_id', $transaction->id)
                ->where('entry_type', 'allocation')
                ->orderByDesc('id')
                ->get();

            $touchedInvoiceIds = [];
            $touchedCharges = [];

            foreach ($allocations as $alloc) {
                if (! MoneyMath::isPositive($remainingToReverse)) {
                    break;
                }

                $reverseAmt = MoneyMath::min($remainingToReverse, (string) $alloc->amount);
                PaymentAllocation::query()->create([
                    'payment_transaction_id' => $transaction->id,
                    'charge_id' => $alloc->charge_id,
                    'invoice_id' => $alloc->invoice_id,
                    'installment_id' => $alloc->installment_id,
                    'student_id' => $alloc->student_id,
                    'entry_type' => 'reversal',
                    'reverses_allocation_id' => $alloc->id,
                    'amount' => $reverseAmt,
                    'created_by' => $approvedBy,
                ]);

                $transaction->allocated_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $transaction->allocated_amount, $reverseAmt));

                $charge = Charge::query()->find($alloc->charge_id);
                if ($charge !== null) {
                    $charge->paid_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->paid_amount, $reverseAmt));
                    $charge->remaining_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->final_amount, (string) $charge->paid_amount));
                    $charge->status = MoneyMath::isZero((string) $charge->paid_amount)
                        ? ChargeStatus::Refunded
                        : ChargeStatus::PartiallyPaid;
                    $charge->save();
                    $touchedCharges[$charge->id] = $charge;
                }

                if ($alloc->invoice_id !== null) {
                    $touchedInvoiceIds[$alloc->invoice_id] = true;
                }

                $remainingToReverse = MoneyMath::sub($remainingToReverse, $reverseAmt);
            }

            $transaction->save();

            foreach (array_keys($touchedInvoiceIds) as $invoiceId) {
                $this->recalculateInvoice($invoiceId);
            }

            if ($transaction->financialAccount !== null) {
                $account = $transaction->financialAccount;
                $account->total_refunded = MoneyMath::add((string) $account->total_refunded, (string) $refund->amount);
                $account->save();
                $this->billingService->recalculateAccount($account);
            }

            foreach ($touchedCharges as $charge) {
                ChargeRefunded::dispatch($charge, $refund);
            }

            return $refund->fresh() ?? $refund;
        });
    }

    public function openCashDrawer(
        int $branchId,
        int $cashierUserId,
        string $openingFloat = '0.00',
        ?string $currencyCode = null,
    ): CashDrawerSession {
        $existingOpen = CashDrawerSession::query()
            ->where('branch_id', $branchId)
            ->where('cashier_user_id', $cashierUserId)
            ->where('status', CashDrawerStatus::Open->value)
            ->first();

        if ($existingOpen !== null) {
            throw new \RuntimeException('An open cash drawer session already exists for this cashier in this branch.');
        }

        $float = MoneyMath::normalize($openingFloat);

        return CashDrawerSession::query()->create([
            'branch_id' => $branchId,
            'cashier_user_id' => $cashierUserId,
            'session_number' => $this->nextReference('DRW'),
            'currency_code' => strtoupper($currencyCode ?? FinanceCurrency::defaultCode()),
            'opening_float' => $float,
            'expected_cash_total' => $float,
            'status' => CashDrawerStatus::Open,
            'opened_at' => now(),
        ]);
    }

    public function closeCashDrawer(
        CashDrawerSession $session,
        string $countedCashTotal,
        ?string $closeNotes = null,
    ): CashDrawerSession {
        if ($session->status !== CashDrawerStatus::Open) {
            throw new \RuntimeException('Only open cash drawer sessions can be closed.');
        }

        $counted = MoneyMath::normalize($countedCashTotal);
        $variance = MoneyMath::sub($counted, (string) $session->expected_cash_total);

        $session->counted_cash_total = $counted;
        $session->variance_amount = $variance;
        $session->close_notes = $closeNotes;
        $session->closed_at = Carbon::now();
        $session->status = MoneyMath::isZero($variance)
            ? CashDrawerStatus::ClosedPendingReview
            : CashDrawerStatus::DiscrepancyFlagged;
        $session->save();

        return $session->fresh() ?? $session;
    }

    private function recalculateInvoice(int $invoiceId): void
    {
        $invoice = Invoice::query()->with('items.charge')->find($invoiceId);
        if ($invoice === null || $invoice->status === InvoiceStatus::Voided) {
            return;
        }

        $paid = '0.00';
        foreach ($invoice->items as $item) {
            if ($item->charge !== null) {
                $paid = MoneyMath::add($paid, (string) $item->charge->paid_amount);
            }
        }

        $outstanding = MoneyMath::max('0.00', MoneyMath::sub((string) $invoice->total_amount, $paid));
        $invoice->paid_amount = $paid;
        $invoice->outstanding_amount = $outstanding;

        if (MoneyMath::isZero($outstanding)) {
            $invoice->status = InvoiceStatus::Paid;
        } elseif (MoneyMath::isPositive($paid)) {
            $invoice->status = InvoiceStatus::PartiallyPaid;
        } elseif ($invoice->status !== InvoiceStatus::Draft) {
            $invoice->status = InvoiceStatus::Issued;
        }

        $invoice->save();
    }

    /**
     * Automatically allocates a confirmed payment to the student's oldest open charges & installments,
     * then checks Guardrail #1 (Installment-Aware Smart Auto-Unlock).
     */
    public function autoAllocateAndCheckUnlock(PaymentTransaction $transaction, ?int $actorId = null): void
    {
        if ($transaction->student_financial_account_id === null) {
            return;
        }

        $account = StudentFinancialAccount::query()->find($transaction->student_financial_account_id);
        if ($account === null) {
            return;
        }

        $remainingToAllocate = MoneyMath::sub((string) $transaction->amount, (string) $transaction->allocated_amount);
        if (MoneyMath::isPositive($remainingToAllocate)) {
            $openCharges = Charge::query()
                ->where('student_financial_account_id', $account->id)
                ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value])
                ->orderBy('due_date')
                ->orderBy('id')
                ->get();

            $allocItems = [];
            foreach ($openCharges as $charge) {
                if (! MoneyMath::isPositive($remainingToAllocate)) {
                    break;
                }
                $chargeRemaining = (string) $charge->remaining_amount;
                if (! MoneyMath::isPositive($chargeRemaining)) {
                    continue;
                }
                $take = MoneyMath::min($remainingToAllocate, $chargeRemaining);
                $invoiceId = InvoiceItem::query()
                    ->where('charge_id', $charge->id)
                    ->value('invoice_id');
                $installmentId = Installment::query()
                    ->where('charge_id', $charge->id)
                    ->whereIn('status', [InstallmentStatus::Overdue->value, InstallmentStatus::Upcoming->value, InstallmentStatus::PartiallyPaid->value])
                    ->orderBy('due_date')
                    ->orderBy('sequence_number')
                    ->value('id');

                $allocItems[] = [
                    'charge_id' => $charge->id,
                    'amount' => $take,
                    'invoice_id' => $invoiceId ? (int) $invoiceId : null,
                    'installment_id' => $installmentId ? (int) $installmentId : null,
                ];
                $remainingToAllocate = MoneyMath::sub($remainingToAllocate, $take);
            }

            if ($allocItems !== []) {
                $this->allocatePayment($transaction, $allocItems, $actorId);
            }
        }

        $this->billingService->recalculateAccount($account->fresh() ?? $account);
        $this->tryAutoUnlockSuspendedStudent($account->fresh() ?? $account);

        // Deliverable 4 Trigger: Notify linked guardian(s) in-app with link to PDF receipt
        $student = $account->student;
        if ($student !== null) {
            $guardianUsers = StudentGuardian::query()
                ->with('guardian.user')
                ->where('student_id', $student->id)
                ->get()
                ->map(static fn ($link) => $link->guardian?->user)
                ->filter()
                ->unique('id');

            foreach ($guardianUsers as $gUser) {
                $gUser->notify(new SystemInAppNotification(
                    titleEn: 'Payment Confirmed — Receipt Ready',
                    titleAr: 'تم تأكيد الدفعة — الإيصال جاهز',
                    bodyEn: "Payment {$transaction->reference} of {$transaction->amount} {$transaction->currency_code} has been confirmed.",
                    bodyAr: "تم تأكيد الدفعة {$transaction->reference} بمبلغ {$transaction->amount} {$transaction->currency_code}.",
                    category: 'finance',
                    priority: 'normal',
                    actionUrl: '/portal/parent/payments',
                    meta: ['payment_transaction_id' => $transaction->id, 'receipt_url' => "/finance/payments/{$transaction->id}/receipt.pdf"],
                ));
            }
        }
    }

    /**
     * Deliverable 2 Policy:
     * Financial payments NEVER auto-unlock a suspended student — payment succeeds and
     * generates the PDF receipt immediately, while Admin / Student Affairs reviews and
     * manually approves reactivation (triggered via the parent's "Request Platform Unblock").
     */
    public function tryAutoUnlockSuspendedStudent(StudentFinancialAccount $account): bool
    {
        return false;
    }

    private function incrementCashDrawerIfOpen(PaymentTransaction $transaction): void
    {
        if ($transaction->cash_drawer_session_id === null) {
            return;
        }

        // POS Visa payments must NEVER inflate physical cash drawer totals
        if ($transaction->payment_channel === 'pos_visa_at_school') {
            return;
        }

        $method = $transaction->paymentMethod;
        if ($method !== null && ! $method->requires_cash_drawer) {
            return;
        }

        $drawer = CashDrawerSession::query()->find($transaction->cash_drawer_session_id);
        if ($drawer !== null && $drawer->status === CashDrawerStatus::Open) {
            $drawer->expected_cash_total = MoneyMath::add((string) $drawer->expected_cash_total, (string) $transaction->amount);
            $drawer->save();
        }
    }

    private function findTransactionForWebhook(?string $reference, ?string $providerReference): ?PaymentTransaction
    {
        if ($reference !== null && $reference !== '') {
            $byRef = PaymentTransaction::query()->where('reference', $reference)->first();
            if ($byRef !== null) {
                return $byRef;
            }
        }

        if ($providerReference !== null && $providerReference !== '') {
            return PaymentTransaction::query()->where('provider_reference', $providerReference)->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $payloadSnapshot
     */
    private function logEvent(
        PaymentTransaction $transaction,
        string $eventType,
        ?string $fromStatus,
        ?string $toStatus,
        string $source,
        ?string $externalEventId = null,
        ?int $actorUserId = null,
        ?string $reason = null,
        ?array $payloadSnapshot = null,
    ): PaymentEvent {
        return PaymentEvent::query()->create([
            'payment_transaction_id' => $transaction->id,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'source' => $source,
            'external_event_id' => $externalEventId,
            'actor_user_id' => $actorUserId,
            'reason' => $reason,
            'payload_snapshot' => $payloadSnapshot,
            'occurred_at' => now(),
        ]);
    }

    private function nextReference(string $prefix): string
    {
        return sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), Str::upper(Str::random(6)));
    }
}
