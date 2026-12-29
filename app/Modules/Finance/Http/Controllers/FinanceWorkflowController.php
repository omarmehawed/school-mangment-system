<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Enums\FileCategory;
use App\Modules\Core\Services\FileStorageService;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\Finance\Core\AccountTotalsService;
use App\Modules\Finance\Core\InstallmentPlanService;
use App\Modules\Finance\Core\ManualRefundService;
use App\Modules\Finance\Core\PaymentReconciliationService;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 4 (FU-1 through FU-5): Guided Finance Workflow Controllers.
 *
 * - FU-1: Installment Plan Wizard (student -> account -> invoice -> schedule preview -> create)
 * - FU-2: Record Payment Workflow (student -> invoice/charge -> installment -> method -> receipt)
 * - FU-3: Payment Allocation Desk (Unallocated / Partially Allocated / Fully Allocated + drawer)
 * - FU-4: Manual Refund Recording Only (lookup by transaction reference -> verify -> OK; NO gateway refund API)
 * - FU-5: Reconciliation Desk (attempts queue -> evidence -> dual-approval confirmation)
 */
final class FinanceWorkflowController extends Controller
{
    public function __construct(
        private readonly InstallmentPlanService $installmentPlanService,
        private readonly PaymentLedgerService $ledgerService,
        private readonly ManualRefundService $manualRefundService,
        private readonly PaymentReconciliationService $reconciliationService,
        private readonly AccountTotalsService $totalsService,
        private readonly FileStorageService $fileStorage,
    ) {}

    /**
     * Lightweight student search for FU-1 & FU-2 (scoped to allowed branches).
     */
    public function searchStudents(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, null);
        $q = trim((string) $request->query('q', ''));

        $accountsQuery = StudentFinancialAccount::query()
            ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar'])
            ->orderByDesc('id')
            ->limit(25);

        FinanceBranchScope::applyToQuery($accountsQuery, $branchIds);

        if ($q !== '') {
            $accountsQuery->where(static function ($builder) use ($q): void {
                $builder->where('account_number', 'like', "%{$q}%")
                    ->orWhereHas('student', static function ($sq) use ($q): void {
                        $sq->where('student_number', 'like', "%{$q}%")
                            ->orWhere('first_name_en', 'like', "%{$q}%")
                            ->orWhere('last_name_en', 'like', "%{$q}%")
                            ->orWhere('first_name_ar', 'like', "%{$q}%")
                            ->orWhere('last_name_ar', 'like', "%{$q}%");
                    });
            });
        }

        $items = $accountsQuery->get()->map(static fn (StudentFinancialAccount $acc): array => [
            'student_id' => $acc->student_id,
            'account_id' => $acc->id,
            'account_number' => $acc->account_number,
            'student_number' => $acc->student->student_number ?? '',
            'name_en' => trim(($acc->student->first_name_en ?? '').' '.($acc->student->last_name_en ?? '')),
            'name_ar' => trim(($acc->student->first_name_ar ?? '').' '.($acc->student->last_name_ar ?? '')),
            'balance' => MoneyMath::normalize((string) $acc->balance),
            'currency_code' => $acc->currency_code,
        ])->values()->all();

        return response()->json(['students' => $items]);
    }

    // -------------------------------------------------------------------------
    // FU-1: Installment Plan Wizard
    // -------------------------------------------------------------------------

    public function installmentWizard(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, null);
        $selectedStudentId = $request->filled('student_id') ? $request->integer('student_id') : null;

        $selectedAccount = null;
        $openInvoices = [];
        $existingPlans = [];

        if ($selectedStudentId !== null) {
            $account = StudentFinancialAccount::query()
                ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar', 'branch:id,name_en,name_ar'])
                ->where('student_id', $selectedStudentId)
                ->first();

            if ($account !== null) {
                FinanceBranchScope::assertBranchAccess($user, $account->branch_id);

                $selectedAccount = [
                    'id' => $account->id,
                    'student_id' => $account->student_id,
                    'account_number' => $account->account_number,
                    'student_number' => $account->student->student_number ?? '',
                    'student_name_en' => trim(($account->student->first_name_en ?? '').' '.($account->student->last_name_en ?? '')),
                    'student_name_ar' => trim(($account->student->first_name_ar ?? '').' '.($account->student->last_name_ar ?? '')),
                    'branch_name_en' => $account->branch->name_en ?? '',
                    'branch_name_ar' => $account->branch->name_ar ?? '',
                    'balance' => MoneyMath::normalize((string) $account->balance),
                    'currency_code' => $account->currency_code,
                ];

                $openInvoices = Invoice::query()
                    ->where('student_financial_account_id', $account->id)
                    ->where('outstanding_amount', '>', 0)
                    ->where('status', '!=', 'voided')
                    ->orderByDesc('id')
                    ->get(['id', 'invoice_number', 'total_amount', 'paid_amount', 'outstanding_amount', 'currency_code', 'due_date', 'status'])
                    ->map(static fn (Invoice $inv): array => [
                        'id' => $inv->id,
                        'invoice_number' => $inv->invoice_number,
                        'total_amount' => MoneyMath::normalize((string) $inv->total_amount),
                        'paid_amount' => MoneyMath::normalize((string) $inv->paid_amount),
                        'outstanding_amount' => MoneyMath::normalize((string) $inv->outstanding_amount),
                        'currency_code' => $inv->currency_code,
                        'due_date' => $inv->due_date?->toDateString(),
                    ])
                    ->values()
                    ->all();

                $existingPlans = InstallmentPlan::query()
                    ->with(['installments' => static fn ($q) => $q->orderBy('sequence_number')])
                    ->where('student_financial_account_id', $account->id)
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get()
                    ->map(static fn (InstallmentPlan $p): array => [
                        'id' => $p->id,
                        'invoice_id' => $p->invoice_id,
                        'plan_number' => $p->plan_number,
                        'status' => $p->status,
                        'total_planned_amount' => MoneyMath::normalize((string) $p->total_planned_amount),
                        'installments' => $p->installments->map(static fn (Installment $inst): array => [
                            'id' => $inst->id,
                            'sequence_number' => $inst->sequence_number,
                            'due_date' => $inst->due_date->toDateString(),
                            'amount_due' => MoneyMath::normalize((string) $inst->amount_due),
                            'paid_amount' => MoneyMath::normalize((string) $inst->paid_amount),
                            'remaining_amount' => MoneyMath::normalize((string) $inst->remaining_amount),
                            'status' => $inst->status->value,
                        ])->values()->all(),
                    ])
                    ->values()
                    ->all();
            }
        }

        $recentStudentsQuery = StudentFinancialAccount::query()
            ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar'])
            ->where('balance', '>', 0)
            ->orderByDesc('id')
            ->limit(20);
        FinanceBranchScope::applyToQuery($recentStudentsQuery, $branchIds);

        return Inertia::render('finance/installment-wizard', [
            'currencyCode' => FinanceCurrency::defaultCode(),
            'selectedAccount' => $selectedAccount,
            'openInvoices' => $openInvoices,
            'existingPlans' => $existingPlans,
            'recentStudents' => $recentStudentsQuery->get()->map(static fn (StudentFinancialAccount $acc): array => [
                'student_id' => $acc->student_id,
                'account_number' => $acc->account_number,
                'student_number' => $acc->student->student_number ?? '',
                'name_en' => trim(($acc->student->first_name_en ?? '').' '.($acc->student->last_name_en ?? '')),
                'name_ar' => trim(($acc->student->first_name_ar ?? '').' '.($acc->student->last_name_ar ?? '')),
                'balance' => MoneyMath::normalize((string) $acc->balance),
                'currency_code' => $acc->currency_code,
            ])->values()->all(),
        ]);
    }

    public function storeInstallmentPlan(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'stages' => ['required', 'array', 'min:1', 'max:24'],
            'stages.*.amount' => ['required', 'numeric', 'gt:0'],
            'stages.*.due_date' => ['required', 'date'],
        ]);

        $invoice = Invoice::query()->findOrFail((int) $validated['invoice_id']);
        FinanceBranchScope::assertBranchAccess($actor, $invoice->branch_id);

        $plan = $this->installmentPlanService->createOrReplaceForInvoice(
            invoice: $invoice,
            stages: $validated['stages'],
            actorId: $actor->id,
        );

        return back()->with('success', __('Installment plan :num created successfully.', ['num' => $plan->plan_number]));
    }

    // -------------------------------------------------------------------------
    // FU-2: Record Payment Workflow
    // -------------------------------------------------------------------------

    public function recordPaymentPage(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, null);
        $selectedStudentId = $request->filled('student_id') ? $request->integer('student_id') : null;

        $selectedAccount = null;
        $openCharges = [];
        $openInstallments = [];
        $branchBreakdown = [];

        if ($selectedStudentId !== null) {
            $account = StudentFinancialAccount::query()
                ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar', 'branch:id,name_en,name_ar'])
                ->where('student_id', $selectedStudentId)
                ->first();

            if ($account !== null) {
                FinanceBranchScope::assertCanCollectForAccount($user, $account->branch_id);

                $selectedAccount = [
                    'id' => $account->id,
                    'student_id' => $account->student_id,
                    'branch_id' => $account->branch_id,
                    'account_number' => $account->account_number,
                    'student_number' => $account->student->student_number ?? '',
                    'student_name_en' => trim(($account->student->first_name_en ?? '').' '.($account->student->last_name_en ?? '')),
                    'student_name_ar' => trim(($account->student->first_name_ar ?? '').' '.($account->student->last_name_ar ?? '')),
                    'balance' => MoneyMath::normalize((string) $account->balance),
                    'currency_code' => $account->currency_code,
                ];

                $branchBreakdown = $this->totalsService->branchOutstandingBreakdown($account);

                $openCharges = Charge::query()
                    ->with(['invoiceItems.invoice:id,invoice_number'])
                    ->where('student_financial_account_id', $account->id)
                    ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value])
                    ->where('remaining_amount', '>', 0)
                    ->orderBy('due_date')
                    ->orderBy('id')
                    ->get()
                    ->map(static function (Charge $c): array {
                        $inv = $c->invoiceItems->first()?->invoice;

                        return [
                            'id' => $c->id,
                            'charge_number' => $c->charge_number,
                            'description_en' => $c->description_en_snapshot,
                            'description_ar' => $c->description_ar_snapshot,
                            'remaining_amount' => MoneyMath::normalize((string) $c->remaining_amount),
                            'currency_code' => $c->currency_code,
                            'invoice_id' => $inv?->id,
                            'invoice_number' => $inv?->invoice_number,
                        ];
                    })
                    ->values()
                    ->all();

                $openInstallments = Installment::query()
                    ->with(['plan:id,plan_number,invoice_id,status'])
                    ->whereHas('plan', static fn ($q) => $q->where('student_financial_account_id', $account->id)->where('status', 'active'))
                    ->where('remaining_amount', '>', 0)
                    ->orderBy('due_date')
                    ->orderBy('sequence_number')
                    ->get()
                    ->map(static fn (Installment $inst): array => [
                        'id' => $inst->id,
                        'charge_id' => $inst->charge_id,
                        'invoice_id' => $inst->plan?->invoice_id,
                        'plan_number' => $inst->plan->plan_number ?? '',
                        'sequence_number' => $inst->sequence_number,
                        'due_date' => $inst->due_date->toDateString(),
                        'remaining_amount' => MoneyMath::normalize((string) $inst->remaining_amount),
                    ])
                    ->values()
                    ->all();
            }
        }

        $recentStudentsQuery = StudentFinancialAccount::query()
            ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar'])
            ->where('balance', '>', 0)
            ->orderByDesc('id')
            ->limit(20);
        FinanceBranchScope::applyToQuery($recentStudentsQuery, $branchIds);

        return Inertia::render('finance/record-payment', [
            'currencyCode' => FinanceCurrency::defaultCode(),
            'selectedAccount' => $selectedAccount,
            'branchBreakdown' => $branchBreakdown,
            'openCharges' => $openCharges,
            'openInstallments' => $openInstallments,
            'paymentMethods' => PaymentMethod::query()->orderBy('id')->get(['id', 'code', 'name_en', 'name_ar']),
            'recentStudents' => $recentStudentsQuery->get()->map(static fn (StudentFinancialAccount $acc): array => [
                'student_id' => $acc->student_id,
                'account_number' => $acc->account_number,
                'student_number' => $acc->student->student_number ?? '',
                'name_en' => trim(($acc->student->first_name_en ?? '').' '.($acc->student->last_name_en ?? '')),
                'name_ar' => trim(($acc->student->first_name_ar ?? '').' '.($acc->student->last_name_ar ?? '')),
                'balance' => MoneyMath::normalize((string) $acc->balance),
                'currency_code' => $acc->currency_code,
            ])->values()->all(),
        ]);
    }

    public function storeRecordedPayment(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'charge_id' => ['nullable', 'integer', 'exists:charges,id'],
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'installment_id' => ['nullable', 'integer', 'exists:installments,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'external_bank_reference' => ['nullable', 'string', 'max:120'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $account = StudentFinancialAccount::query()
            ->where('student_id', (int) $validated['student_id'])
            ->firstOrFail();

        $charge = ! empty($validated['charge_id']) ? Charge::query()->find((int) $validated['charge_id']) : null;
        FinanceBranchScope::assertCanCollectForAccount($actor, $account->branch_id, $charge?->branch_id);

        $amount = MoneyMath::normalize((string) $validated['amount']);

        $tx = $this->ledgerService->recordManualPayment([
            'branch_id' => $account->branch_id,
            'student_financial_account_id' => $account->id,
            'payment_method_id' => (int) $validated['payment_method_id'],
            'amount' => $amount,
            'currency_code' => $account->currency_code,
            'external_bank_reference' => $validated['external_bank_reference'] ?? null,
            'idempotency_key' => $validated['idempotency_key'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'auto_confirm' => true,
        ], $actor->id);

        // Allocate up to the selected charge/installment remaining balance; any excess stays as unallocated credit (D5).
        if ($charge !== null && MoneyMath::isZero((string) $tx->allocated_amount)) {
            $maxTarget = MoneyMath::normalize((string) $charge->remaining_amount);
            if (! empty($validated['installment_id'])) {
                $inst = Installment::query()->find((int) $validated['installment_id']);
                if ($inst !== null) {
                    $maxTarget = MoneyMath::min($maxTarget, MoneyMath::normalize((string) $inst->remaining_amount));
                }
            }
            $toAllocate = MoneyMath::min($amount, $maxTarget);
            if (MoneyMath::isPositive($toAllocate)) {
                $this->ledgerService->allocatePayment($tx, [[
                    'charge_id' => $charge->id,
                    'invoice_id' => ! empty($validated['invoice_id']) ? (int) $validated['invoice_id'] : null,
                    'installment_id' => ! empty($validated['installment_id']) ? (int) $validated['installment_id'] : null,
                    'amount' => $toAllocate,
                ]], $actor->id);
            }
        }

        app(FinancialDocumentPdfService::class)->issueReceipt($tx->fresh() ?? $tx, $actor->id);

        return back()
            ->with('success', __('Payment :ref recorded and receipt generated.', ['ref' => $tx->reference]))
            ->with('last_receipt', [
                'transaction_id' => $tx->id,
                'reference' => $tx->reference,
                'amount' => MoneyMath::normalize((string) $tx->amount),
                'currency_code' => $tx->currency_code,
                'receipt_pdf_url' => route('finance.payments.receipt.pdf', $tx),
            ]);
    }

    // -------------------------------------------------------------------------
    // FU-3: Payment Allocation Desk
    // -------------------------------------------------------------------------

    public function allocationDesk(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $requestedBranchId = $request->filled('branch_id') ? $request->integer('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $requestedBranchId);
        $allocationStatus = (string) $request->query('allocation_status', 'unallocated');
        $perPage = max(1, min($request->integer('per_page', 20), 100));

        $query = PaymentTransaction::query()
            ->with(['financialAccount.student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar', 'branch:id,name_en,name_ar'])
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        FinanceBranchScope::applyToQuery($query, $branchIds);

        if ($allocationStatus === 'unallocated') {
            $query->where('allocated_amount', '<=', 0);
        } elseif ($allocationStatus === 'partially_allocated') {
            $query->where('allocated_amount', '>', 0)
                ->whereRaw('(amount - refunded_amount - allocated_amount) > 0');
        } elseif ($allocationStatus === 'fully_allocated') {
            $query->whereRaw('(amount - refunded_amount - allocated_amount) <= 0');
        }

        $paginated = $query->paginate($perPage)->withQueryString();

        // Preload open charges for ONLY the accounts visible on this page (zero N+1!).
        $accountIds = $paginated->getCollection()->pluck('student_financial_account_id')->filter()->unique()->values()->all();
        $openChargesByAccount = $accountIds !== []
            ? Charge::query()
                ->with(['invoiceItems.invoice:id,invoice_number'])
                ->whereIn('student_financial_account_id', $accountIds)
                ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value])
                ->where('remaining_amount', '>', 0)
                ->orderBy('due_date')
                ->orderBy('id')
                ->get()
                ->groupBy('student_financial_account_id')
            : collect();

        $rows = $paginated->getCollection()->map(static function (PaymentTransaction $tx) use ($openChargesByAccount): array {
            $net = MoneyMath::max('0.00', MoneyMath::sub((string) $tx->amount, (string) $tx->refunded_amount));
            $allocated = MoneyMath::normalize((string) $tx->allocated_amount);
            $unallocated = MoneyMath::max('0.00', MoneyMath::sub($net, $allocated));
            $status = MoneyMath::isZero($allocated)
                ? 'unallocated'
                : (MoneyMath::isPositive($unallocated) ? 'partially_allocated' : 'fully_allocated');

            $student = $tx->financialAccount?->student;
            $charges = ($openChargesByAccount->get($tx->student_financial_account_id) ?? collect())
                ->map(static fn (Charge $c): array => [
                    'id' => $c->id,
                    'charge_number' => $c->charge_number,
                    'description_en' => $c->description_en_snapshot,
                    'description_ar' => $c->description_ar_snapshot,
                    'remaining_amount' => MoneyMath::normalize((string) $c->remaining_amount),
                    'currency_code' => $c->currency_code,
                    'invoice_id' => $c->invoiceItems->first()?->invoice?->id,
                    'invoice_number' => $c->invoiceItems->first()?->invoice?->invoice_number,
                ])->values()->all();

            return [
                'id' => $tx->id,
                'reference' => $tx->reference,
                'student_name_en' => trim(($student->first_name_en ?? '').' '.($student->last_name_en ?? '')),
                'student_name_ar' => trim(($student->first_name_ar ?? '').' '.($student->last_name_ar ?? '')),
                'student_number' => $student->student_number ?? '',
                'amount' => MoneyMath::normalize((string) $tx->amount),
                'allocated_amount' => $allocated,
                'unallocated_amount' => $unallocated,
                'currency_code' => $tx->currency_code,
                'allocation_status' => $status,
                'open_charges' => $charges,
            ];
        })->values()->all();

        return Inertia::render('finance/allocation-desk', [
            'filters' => [
                'allocation_status' => $allocationStatus,
                'branch_id' => $requestedBranchId,
            ],
            'payments' => [
                'data' => $rows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
            'branches' => app(ReferenceDataCacheService::class)->activeBranches(),
        ]);
    }

    public function allocateFromDesk(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $transaction->branch_id);

        $validated = $request->validate([
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.charge_id' => ['required', 'integer', 'exists:charges,id'],
            'allocations.*.invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'allocations.*.installment_id' => ['nullable', 'integer', 'exists:installments,id'],
            'allocations.*.amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $this->ledgerService->allocatePayment($transaction, $validated['allocations'], $actor->id);

        return back()->with('success', __('Payment :ref allocated successfully.', ['ref' => $transaction->reference]));
    }

    // -------------------------------------------------------------------------
    // FU-4: Manual Refund Recording Only (NO Gateway Refund Option)
    // -------------------------------------------------------------------------

    public function manualRefundsPage(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, null);
        $perPage = max(1, min($request->integer('per_page', 20), 100));

        $refundsQuery = Refund::query()
            ->with([
                'transaction:id,reference,amount,currency_code',
                'financialAccount.student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        FinanceBranchScope::applyToQuery($refundsQuery, $branchIds);
        $paginated = $refundsQuery->paginate($perPage)->withQueryString();

        return Inertia::render('finance/manual-refunds', [
            'canApprove' => $user->can('finance.refunds.approve'),
            'allowedMethods' => ManualRefundService::ALLOWED_METHODS,
            'allowedReasonCodes' => ManualRefundService::ALLOWED_REASON_CODES,
            'refunds' => [
                'data' => $paginated->getCollection()->map(static fn (Refund $r): array => [
                    'id' => $r->id,
                    'refund_number' => $r->refund_number,
                    'transaction_reference' => $r->transaction->reference ?? '—',
                    'student_name_en' => trim(($r->financialAccount?->student->first_name_en ?? '').' '.($r->financialAccount?->student->last_name_en ?? '')),
                    'student_name_ar' => trim(($r->financialAccount?->student->first_name_ar ?? '').' '.($r->financialAccount?->student->last_name_ar ?? '')),
                    'amount' => MoneyMath::normalize((string) $r->amount),
                    'currency_code' => $r->currency_code,
                    'refund_method' => $r->refund_method,
                    'reason_code' => $r->reason_code,
                    'reason' => $r->reason,
                    'refund_date' => $r->refund_date,
                    'external_reference' => $r->external_reference,
                    'status' => $r->status->value,
                    'receipt_pdf_url' => route('finance.refunds.note.pdf', $r),
                ])->values()->all(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function lookupPaymentForRefund(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reference = trim((string) $request->query('reference', ''));
        if ($reference === '') {
            return response()->json(['message' => __('Please enter a payment transaction reference.')], 422);
        }

        $found = $this->manualRefundService->lookupByReference($reference);
        /** @var PaymentTransaction $tx */
        $tx = $found['transaction'];
        FinanceBranchScope::assertBranchAccess($user, $tx->branch_id);

        $student = $tx->financialAccount?->student;

        return response()->json([
            'transaction' => [
                'id' => $tx->id,
                'reference' => $tx->reference,
                'status' => $tx->status->value,
                'currency_code' => $tx->currency_code,
                'amount' => $found['amount'],
                'refunded_or_pending' => $found['refunded_or_pending'],
                'remaining_refundable' => $found['remaining_refundable'],
                'confirmed_at' => $tx->confirmed_at?->toIso8601String(),
                'student_number' => $student->student_number ?? '',
                'student_name_en' => trim(($student->first_name_en ?? '').' '.($student->last_name_en ?? '')),
                'student_name_ar' => trim(($student->first_name_ar ?? '').' '.($student->last_name_ar ?? '')),
            ],
        ]);
    }

    public function storeManualRefund(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'transaction_reference' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'refund_method' => ['required', 'string', 'in:'.implode(',', ManualRefundService::ALLOWED_METHODS)],
            'reason_code' => ['required', 'string', 'in:'.implode(',', ManualRefundService::ALLOWED_REASON_CODES)],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'refund_date' => ['required', 'date'],
            'external_reference' => ['nullable', 'string', 'max:160'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'evidence_file' => ['nullable', 'file', 'max:5120'],
        ]);

        $tx = PaymentTransaction::query()
            ->where('reference', trim((string) $validated['transaction_reference']))
            ->firstOrFail();

        FinanceBranchScope::assertBranchAccess($actor, $tx->branch_id);

        $evidenceFileId = null;
        if ($request->hasFile('evidence_file')) {
            $stored = $this->fileStorage->store(
                $request->file('evidence_file'),
                FileCategory::FinancialDocument,
                $tx,
                $actor->id,
                $tx->branch_id
            );
            $evidenceFileId = $stored->id;
        }

        $refund = $this->manualRefundService->recordManualRefund($tx, [
            'amount' => $validated['amount'],
            'refund_method' => $validated['refund_method'],
            'reason_code' => $validated['reason_code'],
            'reason' => $validated['reason'],
            'refund_date' => $validated['refund_date'],
            'external_reference' => $validated['external_reference'] ?? null,
            'evidence_file_id' => $evidenceFileId,
            'idempotency_key' => $validated['idempotency_key'] ?? null,
        ], $actor);

        $msg = $refund->status === RefundStatus::Completed
            ? __('Manual refund :num confirmed and recorded.', ['num' => $refund->refund_number])
            : __('Manual refund :num submitted for approval.', ['num' => $refund->refund_number]);

        return back()->with('success', $msg);
    }

    public function approveManualRefund(Request $request, Refund $refund): RedirectResponse
    {
        /** @var User $approver */
        $approver = $request->user();
        FinanceBranchScope::assertBranchAccess($approver, $refund->branch_id);

        $this->manualRefundService->approveAndConfirm($refund, $approver);

        return back()->with('success', __('Manual refund :num approved and confirmed.', ['num' => $refund->refund_number]));
    }

    public function rejectManualRefund(Request $request, Refund $refund): RedirectResponse
    {
        /** @var User $approver */
        $approver = $request->user();
        FinanceBranchScope::assertBranchAccess($approver, $refund->branch_id);

        $this->manualRefundService->reject($refund, $approver, $request->string('reason')->toString() ?: null);

        return back()->with('success', __('Manual refund :num rejected.', ['num' => $refund->refund_number]));
    }

    // -------------------------------------------------------------------------
    // FU-5: Reconciliation Desk
    // -------------------------------------------------------------------------

    public function reconciliationDesk(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $requestedBranchId = $request->filled('branch_id') ? $request->integer('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $requestedBranchId);
        $statusFilter = (string) $request->query('status', 'needs_review');
        $perPage = max(1, min($request->integer('per_page', 20), 100));

        $attemptsQuery = PaymentAttempt::query()
            ->with(['transaction.financialAccount.student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($branchIds !== null) {
            $attemptsQuery->whereHas('transaction', static fn ($q) => FinanceBranchScope::applyToQuery($q, $branchIds));
        }

        if ($statusFilter === 'needs_review') {
            $attemptsQuery->whereIn('status', ['unknown', 'under_review', 'pending', 'initiated']);
        } elseif ($statusFilter !== 'all') {
            $attemptsQuery->where('status', $statusFilter);
        }

        $paginated = $attemptsQuery->paginate($perPage)->withQueryString();

        $pendingApprovals = DB::table('payment_reconciliations')
            ->where('status', 'pending_approval')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'payment_attempt_id' => $r->payment_attempt_id !== null ? (int) $r->payment_attempt_id : null,
                'method' => (string) $r->method,
                'result' => (string) $r->result,
                'provider_reference' => $r->provider_reference,
                'notes' => $r->notes,
                'handled_by' => (int) $r->handled_by,
                'created_at' => (string) $r->created_at,
            ])->all();

        return Inertia::render('finance/reconciliation-desk', [
            'filters' => [
                'status' => $statusFilter,
                'branch_id' => $requestedBranchId,
            ],
            'canReconcile' => $user->can('finance.payments.reconcile'),
            'attempts' => [
                'data' => $paginated->getCollection()->map(static function (PaymentAttempt $att): array {
                    $tx = $att->transaction;
                    $student = $tx?->financialAccount?->student;

                    return [
                        'id' => $att->id,
                        'attempt_reference' => $att->attempt_reference,
                        'transaction_reference' => $tx->reference ?? '—',
                        'gateway_code' => $att->gateway_code,
                        'provider_reference' => $att->provider_reference,
                        'amount' => $tx !== null ? MoneyMath::normalize((string) $tx->amount) : '0.00',
                        'currency_code' => $tx->currency_code ?? FinanceCurrency::defaultCode(),
                        'status' => $att->status->value,
                        'failure_reason' => $att->failure_reason,
                        'student_name_en' => trim(($student->first_name_en ?? '').' '.($student->last_name_en ?? '')),
                        'student_name_ar' => trim(($student->first_name_ar ?? '').' '.($student->last_name_ar ?? '')),
                        'created_at' => $att->created_at?->toIso8601String(),
                    ];
                })->values()->all(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
            'pendingApprovals' => $pendingApprovals,
            'gateways' => PaymentGateway::query()->orderBy('id')->get(['code', 'name_en', 'name_ar']),
            'branches' => app(ReferenceDataCacheService::class)->activeBranches(),
        ]);
    }

    public function submitReconciliation(Request $request, PaymentAttempt $attempt): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $tx = $attempt->transaction;
        if ($tx !== null) {
            FinanceBranchScope::assertBranchAccess($actor, $tx->branch_id);
        }

        $validated = $request->validate([
            'method' => ['required', 'string', 'in:gateway_api,settlement_file,manual_evidence'],
            'result' => ['required', 'string', 'in:confirmed_paid,confirmed_failed,inconclusive'],
            'provider_reference' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence_file' => ['nullable', 'file', 'max:5120'],
        ]);

        $evidenceFileId = null;
        if ($request->hasFile('evidence_file')) {
            $stored = $this->fileStorage->store(
                $request->file('evidence_file'),
                FileCategory::FinancialDocument,
                $attempt,
                $actor->id,
                $tx?->branch_id
            );
            $evidenceFileId = $stored->id;
        }

        $outcome = $this->reconciliationService->submit($attempt, $actor, [
            'method' => $validated['method'],
            'result' => $validated['result'],
            'provider_reference' => $validated['provider_reference'] ?? null,
            'evidence_file_id' => $evidenceFileId,
            'notes' => $validated['notes'] ?? null,
        ]);

        $msg = $outcome['status'] === 'pending_approval'
            ? __('Reconciliation recorded and queued for second approver.')
            : __('Reconciliation completed.');

        return back()->with('success', $msg);
    }

    public function approveReconciliation(Request $request, int $reconciliationId): RedirectResponse
    {
        /** @var User $approver */
        $approver = $request->user();
        $this->reconciliationService->approvePending($reconciliationId, $approver);

        return back()->with('success', __('Reconciliation approved and applied to ledger.'));
    }
}
