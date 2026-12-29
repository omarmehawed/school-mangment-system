<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use App\Models\User;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentAllocation;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Services\FinancialIdempotencyService;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-10 (Revised — Manual Refund Recording Only, Decision D6):
 *
 * Records school-managed manual refunds ONLY. Never invokes any payment gateway
 * refund API or adapter. After staff confirm the refund record, the school returns
 * money independently via InstaPay, electronic wallet, bank transfer, cash, or cheque.
 */
final class ManualRefundService
{
    /** @var list<string> */
    public const ALLOWED_METHODS = [
        'instapay',
        'electronic_wallet',
        'bank_transfer',
        'cash',
        'cheque',
    ];

    /** @var list<string> */
    public const ALLOWED_REASON_CODES = [
        'duplicate_payment',
        'paid_by_mistake',
        'overpayment',
        'approved_other',
    ];

    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly FinancialIdempotencyService $idempotency,
        private readonly FinanceBillingService $billingService,
    ) {}

    public function directConfirmThreshold(): string
    {
        $settings = SchoolModuleSetting::query()
            ->where('module_key', 'finance')
            ->value('settings');

        if (is_array($settings) && isset($settings['refund_direct_confirm_limit'])) {
            return MoneyMath::normalize((string) $settings['refund_direct_confirm_limit']);
        }

        return '0.00';
    }

    /**
     * Looks up a payment transaction by its reference and computes its remaining refundable balance.
     *
     * @return array{
     *   transaction: PaymentTransaction,
     *   amount: string,
     *   refunded_or_pending: string,
     *   remaining_refundable: string
     * }
     */
    public function lookupByReference(string $reference): array
    {
        $tx = PaymentTransaction::query()
            ->with(['financialAccount.student', 'allocations.charge', 'allocations.invoice'])
            ->where('reference', trim($reference))
            ->firstOrFail();

        $committed = $this->committedRefundTotal($tx->id);
        $remaining = MoneyMath::max('0.00', MoneyMath::sub((string) $tx->amount, $committed));

        return [
            'transaction' => $tx,
            'amount' => MoneyMath::normalize((string) $tx->amount),
            'refunded_or_pending' => $committed,
            'remaining_refundable' => $remaining,
        ];
    }

    /**
     * Records a manual refund against an original succeeded/partially-refunded payment.
     * Confirms immediately if the actor has `finance.refunds.approve` (or within configured limit);
     * otherwise records as `Requested` awaiting approval.
     *
     * @param  array{
     *   amount: string|int|float,
     *   refund_method: string,
     *   reason_code: string,
     *   reason: string,
     *   refund_date?: string|null,
     *   external_reference?: string|null,
     *   evidence_file_id?: int|null,
     *   idempotency_key?: string|null,
     *   allocation_ids?: list<int>|null
     * }  $data
     */
    public function recordManualRefund(PaymentTransaction $transaction, array $data, User $actor): Refund
    {
        $method = strtolower(trim((string) $data['refund_method']));
        if (! in_array($method, self::ALLOWED_METHODS, true)) {
            throw ValidationException::withMessages([
                'refund_method' => __('Invalid manual refund method. Allowed: :methods.', ['methods' => implode(', ', self::ALLOWED_METHODS)]),
            ]);
        }

        $reasonCode = strtolower(trim((string) $data['reason_code']));
        if (! in_array($reasonCode, self::ALLOWED_REASON_CODES, true)) {
            throw ValidationException::withMessages([
                'reason_code' => __('Invalid refund reason code.'),
            ]);
        }

        $amount = MoneyMath::normalize((string) $data['amount']);
        if (! MoneyMath::isPositive($amount)) {
            throw ValidationException::withMessages([
                'amount' => __('Refund amount must be greater than zero.'),
            ]);
        }

        $idempotencyKey = isset($data['idempotency_key'])
            ? trim($data['idempotency_key'])
            : null;

        return $this->idempotency->run(
            'refund.manual',
            $idempotencyKey,
            function () use ($transaction, $data, $actor, $method, $reasonCode, $amount, $idempotencyKey): array {
                $refund = $this->createManualRefundLocked(
                    $transaction,
                    $data,
                    $actor,
                    $method,
                    $reasonCode,
                    $amount,
                    $idempotencyKey
                );

                return [
                    'resource_type' => Refund::class,
                    'resource_id' => $refund->id,
                    'result' => $refund,
                ];
            },
            static fn (?int $id): Refund => Refund::query()->findOrFail($id),
        );
    }

    /**
     * Approves and confirms a previously requested manual refund (reverses allocations & updates balances).
     *
     * @param  list<int>|null  $allocationIds
     */
    public function approveAndConfirm(Refund $refund, User $approver, ?array $allocationIds = null): Refund
    {
        if (! $approver->can('finance.refunds.approve')) {
            abort(403, 'You do not have permission to approve refunds.');
        }

        return DB::transaction(function () use ($refund, $approver, $allocationIds): Refund {
            /** @var Refund $lockedRefund */
            $lockedRefund = Refund::query()->whereKey($refund->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedRefund->status, [RefundStatus::Requested, RefundStatus::Approved], true)) {
                throw ValidationException::withMessages([
                    'refund' => __('Only requested or approved refunds can be confirmed.'),
                ]);
            }

            /** @var PaymentTransaction $lockedTx */
            $lockedTx = PaymentTransaction::query()
                ->whereKey($lockedRefund->payment_transaction_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRefund->update([
                'status' => RefundStatus::Completed,
                'approved_by' => $approver->id,
                'confirmed_by' => $approver->id,
                'processed_by' => $approver->id,
                'approved_at' => now(),
                'completed_at' => now(),
                'updated_by' => $approver->id,
            ]);

            $this->applyConfirmedRefundToLedger($lockedTx, $lockedRefund, $approver->id, $allocationIds);

            return $lockedRefund->fresh() ?? $lockedRefund;
        });
    }

    public function reject(Refund $refund, User $approver, ?string $reason = null): Refund
    {
        if (! $approver->can('finance.refunds.approve')) {
            abort(403, 'You do not have permission to reject refunds.');
        }

        return DB::transaction(static function () use ($refund, $approver, $reason): Refund {
            /** @var Refund $locked */
            $locked = Refund::query()->whereKey($refund->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== RefundStatus::Requested) {
                throw ValidationException::withMessages([
                    'refund' => __('Only requested refunds can be rejected.'),
                ]);
            }

            $locked->update([
                'status' => RefundStatus::Rejected,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : $locked->reason,
                'updated_by' => $approver->id,
            ]);

            return $locked->fresh() ?? $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createManualRefundLocked(
        PaymentTransaction $transaction,
        array $data,
        User $actor,
        string $method,
        string $reasonCode,
        string $amount,
        ?string $idempotencyKey,
    ): Refund {
        return DB::transaction(function () use ($transaction, $data, $actor, $method, $reasonCode, $amount, $idempotencyKey): Refund {
            /** @var PaymentTransaction $lockedTx */
            $lockedTx = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedTx->status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true)) {
                throw ValidationException::withMessages([
                    'payment_transaction_id' => __('Only succeeded or partially refunded payments can be refunded.'),
                ]);
            }

            $committed = $this->committedRefundTotal($lockedTx->id);
            $remainingRefundable = MoneyMath::max('0.00', MoneyMath::sub((string) $lockedTx->amount, $committed));

            if (MoneyMath::cmp($amount, $remainingRefundable) > 0) {
                throw ValidationException::withMessages([
                    'amount' => __(
                        'Refund amount (:amount) exceeds remaining refundable balance (:remaining).',
                        ['amount' => $amount, 'remaining' => $remainingRefundable]
                    ),
                ]);
            }

            $threshold = $this->directConfirmThreshold();
            $canConfirmNow = $actor->can('finance.refunds.approve')
                || (MoneyMath::isPositive($threshold) && MoneyMath::cmp($amount, $threshold) <= 0);

            $isFull = MoneyMath::cmp(MoneyMath::add($committed, $amount), (string) $lockedTx->amount) === 0;

            $refund = Refund::query()->create([
                'refund_number' => $this->numbers->next('RFD'),
                'idempotency_key' => $idempotencyKey,
                'payment_transaction_id' => $lockedTx->id,
                'student_financial_account_id' => $lockedTx->student_financial_account_id,
                'branch_id' => $lockedTx->branch_id,
                'refund_type' => $isFull ? 'full' : 'partial',
                'refund_method' => $method,
                'currency_code' => $lockedTx->currency_code,
                'amount' => $amount,
                'reason_code' => $reasonCode,
                'reason' => trim((string) $data['reason']),
                'refund_date' => ! empty($data['refund_date']) ? (string) $data['refund_date'] : now()->toDateString(),
                'external_reference' => isset($data['external_reference']) ? trim((string) $data['external_reference']) : null,
                'evidence_file_id' => isset($data['evidence_file_id']) ? (int) $data['evidence_file_id'] : null,
                'status' => $canConfirmNow ? RefundStatus::Completed : RefundStatus::Requested,
                'requested_by' => $actor->id,
                'approved_by' => $canConfirmNow ? $actor->id : null,
                'confirmed_by' => $canConfirmNow ? $actor->id : null,
                'processed_by' => $canConfirmNow ? $actor->id : null,
                'approved_at' => $canConfirmNow ? now() : null,
                'completed_at' => $canConfirmNow ? now() : null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if ($canConfirmNow) {
                $allocationIds = isset($data['allocation_ids']) && is_array($data['allocation_ids'])
                    ? array_values(array_map('intval', $data['allocation_ids']))
                    : null;
                $this->applyConfirmedRefundToLedger($lockedTx, $refund, $actor->id, $allocationIds);
            }

            return $refund;
        });
    }

    private function committedRefundTotal(int $transactionId): string
    {
        return Refund::query()
            ->where('payment_transaction_id', $transactionId)
            ->whereIn('status', [
                RefundStatus::Requested->value,
                RefundStatus::Approved->value,
                RefundStatus::Processing->value,
                RefundStatus::Completed->value,
            ])
            ->get(['amount'])
            ->reduce(static fn (string $carry, Refund $r): string => MoneyMath::add($carry, (string) $r->amount), '0.00');
    }

    /**
     * Reverses allocations (newest-first by default per Decision D6) and recomputes
     * charges, installments, invoices, payment transaction, and student financial account.
     *
     * @param  list<int>|null  $preferredAllocationIds
     */
    private function applyConfirmedRefundToLedger(
        PaymentTransaction $lockedTx,
        Refund $refund,
        int $actorId,
        ?array $preferredAllocationIds = null,
    ): void {
        $refundAmount = MoneyMath::normalize((string) $refund->amount);
        $newRefundedTotal = MoneyMath::add((string) $lockedTx->refunded_amount, $refundAmount);
        $newNetPaid = MoneyMath::max('0.00', MoneyMath::sub((string) $lockedTx->amount, $newRefundedTotal));

        // Only reverse allocations to the extent allocated_amount exceeds remaining net paid.
        $toReverse = MoneyMath::max('0.00', MoneyMath::sub((string) $lockedTx->allocated_amount, $newNetPaid));
        $reversedTotal = '0.00';
        $touchedInvoiceIds = [];

        if (MoneyMath::isPositive($toReverse)) {
            $allocQuery = PaymentAllocation::query()
                ->where('payment_transaction_id', $lockedTx->id)
                ->where('entry_type', 'allocation');

            if ($preferredAllocationIds !== null && $preferredAllocationIds !== []) {
                $allocQuery->whereIn('id', $preferredAllocationIds);
            }

            // Decision D6: Reverse newest allocations first.
            $allocations = $allocQuery->orderByDesc('id')->get();

            foreach ($allocations as $alloc) {
                if (! MoneyMath::isPositive($toReverse)) {
                    break;
                }

                $alreadyReversed = PaymentAllocation::query()
                    ->where('reverses_allocation_id', $alloc->id)
                    ->get(['amount'])
                    ->reduce(static fn (string $c, PaymentAllocation $r): string => MoneyMath::add($c, ltrim((string) $r->amount, '-')), '0.00');

                $reversible = MoneyMath::max('0.00', MoneyMath::sub((string) $alloc->amount, $alreadyReversed));
                if (! MoneyMath::isPositive($reversible)) {
                    continue;
                }

                $revAmt = MoneyMath::cmp($toReverse, $reversible) <= 0 ? $toReverse : $reversible;

                PaymentAllocation::query()->create([
                    'payment_transaction_id' => $lockedTx->id,
                    'charge_id' => $alloc->charge_id,
                    'invoice_id' => $alloc->invoice_id,
                    'installment_id' => $alloc->installment_id,
                    'student_id' => $alloc->student_id,
                    'entry_type' => 'reversal',
                    'reverses_allocation_id' => $alloc->id,
                    'amount' => '-'.$revAmt,
                    'created_by' => $actorId,
                ]);

                /** @var Charge|null $charge */
                $charge = Charge::query()->whereKey($alloc->charge_id)->lockForUpdate()->first();
                if ($charge !== null) {
                    $charge->paid_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->paid_amount, $revAmt));
                    $charge->remaining_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->final_amount, (string) $charge->paid_amount));
                    $charge->status = MoneyMath::isZero((string) $charge->paid_amount)
                        ? ChargeStatus::Open
                        : ChargeStatus::PartiallyPaid;
                    $charge->save();
                }

                if ($alloc->installment_id !== null) {
                    /** @var Installment|null $inst */
                    $inst = Installment::query()->whereKey($alloc->installment_id)->lockForUpdate()->first();
                    if ($inst !== null) {
                        $inst->paid_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $inst->paid_amount, $revAmt));
                        $inst->remaining_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $inst->amount_due, (string) $inst->paid_amount));
                        $inst->status = MoneyMath::isZero((string) $inst->paid_amount)
                            ? InstallmentStatus::Due
                            : InstallmentStatus::PartiallyPaid;
                        $inst->paid_at = null;
                        $inst->save();
                    }
                }

                if ($alloc->invoice_id !== null) {
                    $touchedInvoiceIds[$alloc->invoice_id] = true;
                }

                $reversedTotal = MoneyMath::add($reversedTotal, $revAmt);
                $toReverse = MoneyMath::sub($toReverse, $revAmt);
            }
        }

        $lockedTx->refunded_amount = $newRefundedTotal;
        $lockedTx->allocated_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $lockedTx->allocated_amount, $reversedTotal));
        $lockedTx->status = MoneyMath::cmp($newRefundedTotal, (string) $lockedTx->amount) >= 0
            ? PaymentStatus::Refunded
            : PaymentStatus::PartiallyRefunded;
        $lockedTx->save();

        foreach (array_keys($touchedInvoiceIds) as $invoiceId) {
            /** @var Invoice|null $inv */
            $inv = Invoice::query()->with('items.charge')->whereKey($invoiceId)->lockForUpdate()->first();
            if ($inv !== null) {
                $paid = '0.00';
                foreach ($inv->items as $item) {
                    if ($item->charge !== null) {
                        $paid = MoneyMath::add($paid, (string) $item->charge->paid_amount);
                    }
                }
                $inv->paid_amount = $paid;
                $inv->outstanding_amount = MoneyMath::max('0.00', MoneyMath::sub((string) $inv->total_amount, $paid));
                $inv->status = MoneyMath::isZero((string) $inv->outstanding_amount)
                    ? InvoiceStatus::Paid
                    : (MoneyMath::isPositive($paid) ? InvoiceStatus::PartiallyPaid : InvoiceStatus::Issued);
                $inv->save();
            }
        }

        if ($lockedTx->student_financial_account_id !== null) {
            $account = StudentFinancialAccount::query()->find($lockedTx->student_financial_account_id);
            if ($account !== null) {
                $this->billingService->recalculateAccount($account);
            }
        }
    }
}
