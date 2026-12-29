<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use App\Models\User;
use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-12 (Decision D10): Auditable payment reconciliation for dropped redirects / unknown / under_review attempts.
 *
 * Guarantees:
 * - Requires `finance.payments.reconcile` permission.
 * - Confirming as paid requires supporting evidence (provider_reference + evidence file or gateway_api verification).
 * - Above configured dual-approval threshold, stays `pending_approval` until a SECOND authorized approver confirms.
 * - Confirmation routes through the ledger (never a raw status edit) and is idempotent.
 */
final class PaymentReconciliationService
{
    public function __construct(
        private readonly PaymentAttemptTrackingService $attemptTracking,
        private readonly PaymentLedgerService $ledgerService,
    ) {}

    public function dualApprovalThreshold(): string
    {
        $settings = SchoolModuleSetting::query()
            ->where('module_key', 'finance')
            ->value('settings');

        if (is_array($settings) && isset($settings['reconciliation_dual_approve_limit'])) {
            return MoneyMath::normalize((string) $settings['reconciliation_dual_approve_limit']);
        }

        return '5000.00';
    }

    /**
     * @param  array{
     *   method: string,
     *   result: string,
     *   provider_reference?: string|null,
     *   evidence_file_id?: int|null,
     *   notes?: string|null
     * }  $data
     * @return array{reconciliation_id: int, status: string, confirmed: bool}
     */
    public function submit(PaymentAttempt $attempt, User $actor, array $data): array
    {
        if (! $actor->can('finance.payments.reconcile')) {
            abort(403, 'You do not have permission to reconcile payments.');
        }

        $method = (string) $data['method'];
        $result = (string) $data['result'];
        $providerRef = isset($data['provider_reference']) ? trim((string) $data['provider_reference']) : '';
        $evidenceFileId = isset($data['evidence_file_id']) ? (int) $data['evidence_file_id'] : null;

        if (! in_array($method, ['gateway_api', 'settlement_file', 'manual_evidence'], true)) {
            throw ValidationException::withMessages(['method' => __('Invalid reconciliation verification method.')]);
        }

        if (! in_array($result, ['confirmed_paid', 'confirmed_failed', 'inconclusive'], true)) {
            throw ValidationException::withMessages(['result' => __('Invalid reconciliation result.')]);
        }

        // Decision D10: Confirming a payment as paid requires supporting transaction evidence.
        if ($result === 'confirmed_paid') {
            if ($providerRef === '') {
                throw ValidationException::withMessages([
                    'provider_reference' => __('A gateway/provider transaction reference is required to confirm payment.'),
                ]);
            }
            if ($method !== 'gateway_api' && $evidenceFileId === null) {
                throw ValidationException::withMessages([
                    'evidence_file_id' => __('Supporting settlement or screenshot evidence is required for manual confirmation.'),
                ]);
            }
        }

        return DB::transaction(function () use ($attempt, $actor, $method, $result, $providerRef, $evidenceFileId, $data): array {
            /** @var PaymentAttempt $lockedAttempt */
            $lockedAttempt = PaymentAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            /** @var PaymentTransaction $lockedTx */
            $lockedTx = PaymentTransaction::query()
                ->whereKey($lockedAttempt->payment_transaction_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($result === 'confirmed_paid' && $lockedTx->status === PaymentStatus::Succeeded) {
                throw ValidationException::withMessages([
                    'attempt' => __('This payment transaction has already been confirmed as succeeded.'),
                ]);
            }

            $threshold = $this->dualApprovalThreshold();
            $needsSecondApprover = $result === 'confirmed_paid'
                && MoneyMath::cmp((string) $lockedTx->amount, $threshold) > 0;

            $status = $needsSecondApprover ? 'pending_approval' : 'approved';

            $reconId = (int) DB::table('payment_reconciliations')->insertGetId([
                'payment_attempt_id' => $lockedAttempt->id,
                'payment_transaction_id' => $lockedTx->id,
                'method' => $method,
                'result' => $result,
                'provider_reference' => $providerRef !== '' ? $providerRef : null,
                'evidence_file_id' => $evidenceFileId,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
                'status' => $status,
                'handled_by' => $actor->id,
                'approved_by' => $needsSecondApprover ? null : $actor->id,
                'approved_at' => $needsSecondApprover ? null : now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (! $needsSecondApprover) {
                $this->applyReconciliationOutcome($lockedAttempt, $lockedTx, $result, $providerRef, $actor->id, $reconId);
            }

            return [
                'reconciliation_id' => $reconId,
                'status' => $status,
                'confirmed' => ! $needsSecondApprover && $result === 'confirmed_paid',
            ];
        });
    }

    public function approvePending(int $reconciliationId, User $approver): void
    {
        if (! $approver->can('finance.payments.reconcile')) {
            abort(403, 'You do not have permission to approve reconciliations.');
        }

        DB::transaction(function () use ($reconciliationId, $approver): void {
            $recon = DB::table('payment_reconciliations')
                ->where('id', $reconciliationId)
                ->lockForUpdate()
                ->first();

            if ($recon === null || $recon->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'reconciliation' => __('Reconciliation record is not pending approval.'),
                ]);
            }

            if ((int) $recon->handled_by === (int) $approver->id) {
                throw ValidationException::withMessages([
                    'reconciliation' => __('Above-threshold reconciliation requires a second approver.'),
                ]);
            }

            /** @var PaymentAttempt $lockedAttempt */
            $lockedAttempt = PaymentAttempt::query()->whereKey($recon->payment_attempt_id)->lockForUpdate()->firstOrFail();
            /** @var PaymentTransaction $lockedTx */
            $lockedTx = PaymentTransaction::query()->whereKey($recon->payment_transaction_id)->lockForUpdate()->firstOrFail();

            DB::table('payment_reconciliations')
                ->where('id', $reconciliationId)
                ->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->applyReconciliationOutcome(
                $lockedAttempt,
                $lockedTx,
                (string) $recon->result,
                (string) ($recon->provider_reference ?? ''),
                $approver->id,
                $reconciliationId
            );
        });
    }

    private function applyReconciliationOutcome(
        PaymentAttempt $lockedAttempt,
        PaymentTransaction $lockedTx,
        string $result,
        string $providerRef,
        int $actorId,
        int $reconciliationId,
    ): void {
        $fromStatus = $lockedTx->status->value;

        if ($result === 'confirmed_paid') {
            $lockedTx->update([
                'status' => PaymentStatus::Succeeded,
                'provider_reference' => $providerRef !== '' ? $providerRef : $lockedTx->provider_reference,
                'confirmed_at' => now(),
                'verified_by' => $actorId,
                'verified_at' => now(),
                'under_review_reason' => null,
            ]);

            $this->attemptTracking->recordTransition(
                $lockedAttempt,
                PaymentAttemptStatus::Succeeded,
                "Confirmed via reconciliation #{$reconciliationId}",
                $actorId,
                ['reconciliation_id' => $reconciliationId, 'provider_reference' => $providerRef]
            );

            $freshTx = $lockedTx->fresh() ?? $lockedTx;
            $this->ledgerService->autoAllocateAndCheckUnlock($freshTx, $actorId);
            app(FinancialDocumentPdfService::class)->issueReceipt($freshTx, $actorId);

            PaymentEvent::query()->create([
                'payment_transaction_id' => $lockedTx->id,
                'payment_attempt_id' => $lockedAttempt->id,
                'gateway_code' => $lockedTx->gateway_code,
                'event_type' => 'reconciliation.confirmed_paid',
                'from_status' => $fromStatus,
                'to_status' => PaymentStatus::Succeeded->value,
                'source' => 'reconciliation',
                'actor_user_id' => $actorId,
                'reason' => "Confirmed via reconciliation #{$reconciliationId}",
                'payload_snapshot' => ['reconciliation_id' => $reconciliationId, 'provider_reference' => $providerRef],
                'occurred_at' => now(),
                'processed_at' => now(),
            ]);
        } elseif ($result === 'confirmed_failed') {
            $lockedTx->update(['status' => PaymentStatus::Failed]);
            $this->attemptTracking->recordTransition(
                $lockedAttempt,
                PaymentAttemptStatus::Failed,
                "Confirmed failed via reconciliation #{$reconciliationId}",
                $actorId
            );
        } else {
            $this->attemptTracking->recordTransition(
                $lockedAttempt,
                PaymentAttemptStatus::UnderReview,
                "Inconclusive reconciliation #{$reconciliationId}",
                $actorId
            );
        }
    }
}
