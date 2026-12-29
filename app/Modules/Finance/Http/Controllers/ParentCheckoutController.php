<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Finance\Adapters\ConfigurableOnlineGatewayAdapter;
use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\OptionalFeeEligibilityService;
use App\Modules\Finance\Services\PaymentGatewayRouterService;
use App\Modules\Finance\Services\ThreePillarFinanceService;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Portals\Enums\GuardianAbility;
use App\Modules\Portals\Policies\GuardianAccessPolicy;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class ParentCheckoutController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayRouterService $router,
    ) {}

    public function initiate(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'invoice_id' => ['nullable', 'integer'],
            'installment_id' => ['nullable', 'integer'],
            'optional_fee_id' => ['nullable', 'integer'],
            'charge_id' => ['nullable', 'integer'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'method' => ['required', 'string', 'in:card,wallet'],
        ]);

        // Guardrail #2 (P0-7 Unified Guardian Authorization): Verify active, unblocked financial link
        $guardianLink = app(GuardianAccessPolicy::class)
            ->assertCanAccess($user, (int) $validated['student_id'], GuardianAbility::Pay);
        $student = $guardianLink->student;
        abort_if($student === null, 403, __('You are not authorized to pay for this student.'));

        $account = StudentFinancialAccount::query()->where('student_id', $student->id)->first();
        $invoice = null;
        $installment = null;
        $payableAmount = 0.0;

        // Deliverable 1: Compute exact fixed payable amount SERVER-SIDE (never trust arbitrary client amounts)
        if (! empty($validated['optional_fee_id'])) {
            $otherFee = SchoolOtherFee::query()
                ->where('id', (int) $validated['optional_fee_id'])
                ->first();

            if ($otherFee === null) {
                return response()->json([
                    'configured' => true,
                    'message' => __('This optional fee is no longer available.'),
                ], 422);
            }

            // P0-5: Re-verify full server-side eligibility (branch, academic year, grade/student target, expiry, status)
            $ineligibilityReason = app(OptionalFeeEligibilityService::class)
                ->ineligibilityReason($otherFee, $student);
            if ($ineligibilityReason !== null) {
                return response()->json([
                    'configured' => true,
                    'message' => __($ineligibilityReason),
                ], 422);
            }

            $invoice = app(ThreePillarFinanceService::class)
                ->materializeOptionalFeeInvoice($otherFee, $student, $user->id);
            $account = StudentFinancialAccount::query()->where('student_id', $student->id)->first();
            $payableAmount = round((float) $invoice->outstanding_amount, 2);
            if ($payableAmount <= 0.00) {
                return response()->json([
                    'configured' => true,
                    'message' => __('This optional fee has already been paid.'),
                ], 422);
            }
        } elseif (! empty($validated['installment_id'])) {
            $installment = Installment::query()
                ->with(['plan.invoice.items.charge.billableItem'])
                ->where('id', (int) $validated['installment_id'])
                ->whereHas('plan', static fn ($q) => $q->where('student_financial_account_id', $account?->id ?? -1))
                ->first();

            if ($installment === null || (float) $installment->remaining_amount <= 0.00) {
                return response()->json([
                    'configured' => true,
                    'message' => __('The selected installment is already paid or invalid.'),
                ], 422);
            }

            $payableAmount = round((float) $installment->remaining_amount, 2);
            $invoice = $installment->plan?->invoice;
        } elseif (! empty($validated['invoice_id'])) {
            $invoice = Invoice::query()
                ->with(['items.charge.billableItem'])
                ->where('id', (int) $validated['invoice_id'])
                ->where('student_id', $student->id)
                ->first();

            if ($invoice === null || (float) $invoice->outstanding_amount <= 0.00) {
                return response()->json([
                    'configured' => true,
                    'message' => __('The selected invoice is already paid or invalid.'),
                ], 422);
            }

            $payableAmount = round((float) $invoice->outstanding_amount, 2);
        } else {
            // Require explicit invoice_id or installment_id (fallback to student's single unpaid balance ONLY if amount wasn't tampered)
            if ($account === null || (float) $account->balance <= 0.00) {
                return response()->json([
                    'configured' => true,
                    'message' => __('Please select an unpaid invoice or installment to pay.'),
                ], 422);
            }
            $payableAmount = round((float) $account->balance, 2);
            $invoice = Invoice::query()
                ->with(['items.charge.billableItem'])
                ->where('student_id', $student->id)
                ->where('outstanding_amount', '>', 0)
                ->orderBy('due_date')
                ->orderBy('id')
                ->first();
        }

        // Reject any tampered/arbitrary client-supplied partial or mismatched amount
        if (isset($validated['amount']) && abs(round((float) $validated['amount'], 2) - $payableAmount) > 0.01) {
            return response()->json([
                'configured' => true,
                'message' => __('Custom or partial payment amounts are not permitted. Please pay the exact scheduled amount.'),
            ], 422);
        }

        $policyResolution = $this->router->resolvePolicyForInvoice($invoice);
        $gateway = $policyResolution['gateway'];
        $allowedPolicy = $policyResolution['allowed_online_methods'];

        // Deliverable 2: Strict server-side enforcement of Admin-controlled payment method policy
        if (! PaymentGatewayRouterService::isMethodAllowedByPolicy($validated['method'], $allowedPolicy)) {
            return response()->json([
                'configured' => true,
                'allowed_online_methods' => $allowedPolicy,
                'message' => __('The selected payment method is not permitted for this fee category or invoice.'),
            ], 422);
        }

        if ($gateway === null || ! $gateway->hasLiveCredentials()) {
            return response()->json([
                'configured' => false,
                'allowed_online_methods' => $allowedPolicy,
                'message' => __('Online payment gateway is not configured yet.'),
            ], 422);
        }

        if (! $gateway->supportsMethod($validated['method'])) {
            return response()->json([
                'configured' => true,
                'allowed_online_methods' => $allowedPolicy,
                'message' => __('The selected payment method is not enabled for this gateway.'),
            ], 422);
        }

        $branchId = $account?->branch_id
            ?? $student->enrollments()->latest('id')->value('branch_id')
            ?? Branch::query()->orderByDesc('is_default')->value('id');
        $currency = $account?->currency_code ?? FinanceCurrency::defaultCode();

        $reference = 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        $channel = $validated['method'] === 'wallet' ? 'parent_portal_wallet' : 'parent_portal_card';

        $paymentMethod = PaymentMethod::query()->firstOrCreate(
            ['code' => $channel],
            [
                'name_en' => $validated['method'] === 'wallet' ? 'Online Wallet' : 'Online Card',
                'name_ar' => $validated['method'] === 'wallet' ? 'محفظة إلكترونية' : 'بطاقة إلكترونية',
                'channel_type' => 'online',
                'gateway_driver' => $gateway->code,
                'requires_verification' => false,
                'requires_cash_drawer' => false,
                'is_active' => true,
            ],
        );

        $transaction = PaymentTransaction::query()->create([
            'reference' => $reference,
            'student_financial_account_id' => $account?->id,
            'branch_id' => $branchId,
            'payment_method_id' => $paymentMethod->id,
            'gateway_code' => $gateway->code,
            'payment_channel' => 'online_gateway',
            'amount' => number_format($payableAmount, 2, '.', ''),
            'currency_code' => $currency,
            'status' => PaymentStatus::Pending,
            'recorded_by' => $user->id,
            'metadata' => array_filter([
                'invoice_id' => $invoice?->id,
                'installment_id' => $installment?->id,
                'allowed_online_methods' => $allowedPolicy,
            ]),
        ]);

        $attempt = PaymentAttempt::query()->create([
            'attempt_reference' => 'ATT-'.Str::upper(Str::random(10)),
            'payment_transaction_id' => $transaction->id,
            'payment_gateway_id' => $gateway->id,
            'attempt_number' => 1,
            'gateway_code' => $gateway->code,
            'payment_channel' => $channel,
            'initiated_by_user_id' => $user->id,
            'idempotency_key' => Str::uuid()->toString(),
            'status' => PaymentAttemptStatus::Initiated,
            'initiated_at' => now(),
        ]);

        $adapter = new ConfigurableOnlineGatewayAdapter($gateway);
        $init = $adapter->createPayment($transaction, $attempt, ['method' => $validated['method']]);

        $attempt->update([
            'provider_reference' => $init['provider_reference'] ?: null,
            'checkout_url' => $init['checkout_url'],
            'safe_metadata' => $init['metadata'],
        ]);

        PaymentEvent::query()->create([
            'payment_transaction_id' => $transaction->id,
            'payment_attempt_id' => $attempt->id,
            'gateway_code' => $gateway->code,
            'event_type' => 'checkout.initiated',
            'signature_verified' => true,
            'payload' => ['channel' => $channel, 'gateway' => $gateway->code],
            'processed_at' => now(),
        ]);

        return response()->json([
            'configured' => true,
            'attempt_id' => $attempt->id,
            'reference' => $reference,
            'gateway_code' => $gateway->code,
            'checkout_url' => $init['checkout_url'],
            'callback_url' => route('portal.parent.payments.callback', ['attempt' => $attempt->id]),
        ]);
    }

    public function callback(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $attemptId = $request->integer('attempt');

        $attempt = PaymentAttempt::query()
            ->with(['transaction.financialAccount.student', 'gateway:id,code,name_en,name_ar'])
            ->find($attemptId);

        if ($attempt !== null) {
            $this->assertOwnsAttempt($user, $attempt);
        }

        return Inertia::render('portals/parent/payment-callback', [
            'attemptId' => $attempt?->id,
            'initialStatus' => $attempt?->status->value ?? 'pending',
            'reference' => $attempt?->transaction?->reference,
            'amount' => $attempt?->transaction?->amount,
            'currency' => $attempt?->transaction?->currency_code,
            'failureReason' => $attempt?->failure_reason,
            'receiptUrl' => $attempt?->transaction !== null ? "/finance/payments/{$attempt->transaction->id}/receipt.pdf" : null,
        ]);
    }

    public function attemptStatus(Request $request, PaymentAttempt $attempt): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertOwnsAttempt($user, $attempt);

        $attempt->load('transaction');

        return response()->json([
            'attempt_id' => $attempt->id,
            'status' => $attempt->status->value,
            'transaction_status' => $attempt->transaction?->status->value,
            'reference' => $attempt->transaction?->reference,
            'failure_reason' => $attempt->failure_reason,
            'completed_at' => $attempt->completed_at?->toIso8601String(),
        ]);
    }

    private function assertOwnsAttempt(User $user, PaymentAttempt $attempt): void
    {
        if ($attempt->initiated_by_user_id === $user->id) {
            return;
        }

        $studentId = $attempt->transaction?->financialAccount?->student_id;
        if ($studentId !== null && Student::query()->visibleToGuardianUser($user)->whereKey($studentId)->exists()) {
            return;
        }

        abort(403, __('Unauthorized access to payment attempt.'));
    }
}
