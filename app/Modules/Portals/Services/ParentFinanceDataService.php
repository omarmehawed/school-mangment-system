<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\FinancialDocument;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\OptionalFeeEligibilityService;
use App\Modules\Finance\Services\PaymentGatewayRouterService;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

final class ParentFinanceDataService
{
    public function __construct(
        private readonly PortalAccessService $accessService,
    ) {}

    public function isFinanceModuleEnabled(): bool
    {
        if (ModuleRegistry::find('finance') === null) {
            return false;
        }

        return SchoolModuleSetting::query()
            ->where('module_key', 'finance')
            ->where('is_enabled', true)
            ->exists();
    }

    /**
     * Compact financial summary card for Home / My Children views.
     * Caller MUST ensure finance module is enabled AND guardian link has can_view_financial = true.
     *
     * @return array<string, mixed>
     */
    public function buildChildFinancialSummary(Student $student): array
    {
        $defaultCurrency = FinanceCurrency::defaultCode();

        $account = StudentFinancialAccount::query()
            ->where('student_id', $student->id)
            ->first();

        if ($account === null) {
            return [
                'has_account' => false,
                'account_number' => null,
                'currency_code' => $defaultCurrency,
                'total_charged' => 0.0,
                'total_discounted' => 0.0,
                'total_paid' => 0.0,
                'outstanding_balance' => 0.0,
                'overdue_balance' => 0.0,
                'next_due_date' => null,
                'next_due_amount' => null,
                'status' => 'no_account',
            ];
        }

        $overdueBalance = $this->calculateOverdueBalance($account);
        $nextInstallment = Installment::query()
            ->whereHas('plan', static function ($q) use ($account): void {
                $q->where('student_financial_account_id', $account->id)
                    ->where('status', 'active');
            })
            ->whereIn('status', [
                InstallmentStatus::Upcoming->value,
                InstallmentStatus::Due->value,
                InstallmentStatus::PartiallyPaid->value,
                InstallmentStatus::Overdue->value,
            ])
            ->orderBy('due_date')
            ->first();

        return [
            'has_account' => true,
            'account_number' => $account->account_number,
            'currency_code' => $account->currency_code !== '' ? $account->currency_code : $defaultCurrency,
            'total_charged' => (float) $account->total_charged,
            'total_discounted' => (float) $account->total_discounted,
            'total_paid' => (float) $account->total_paid,
            'outstanding_balance' => max(0.0, (float) $account->balance),
            'overdue_balance' => $overdueBalance,
            'next_due_date' => $nextInstallment?->due_date->toDateString(),
            'next_due_amount' => $nextInstallment !== null ? (float) $nextInstallment->remaining_amount : null,
            'status' => $account->status,
        ];
    }

    /**
     * Full My Fees payload for `/portal/parent/fees`.
     *
     * @param  Collection<int, StudentGuardian>  $unblockedLinks
     * @return array<string, mixed>
     */
    public function buildFeesPageData(
        Guardian $guardian,
        Collection $unblockedLinks,
        ?StudentGuardian $selectedLink,
        ?int $academicYearId = null,
    ): array {
        $defaultCurrency = FinanceCurrency::defaultCode();

        if (! $this->isFinanceModuleEnabled()) {
            return $this->emptyFeesPayload('module_disabled', $defaultCurrency);
        }

        if ($selectedLink === null) {
            return $this->emptyFeesPayload('no_child', $defaultCurrency);
        }

        if (! $selectedLink->can_view_financial) {
            return $this->emptyFeesPayload('restricted', $defaultCurrency);
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $account = StudentFinancialAccount::query()
            ->where('student_id', $student->id)
            ->first();

        $currencyCode = ($account !== null && $account->currency_code !== '')
            ? $account->currency_code
            : $defaultCurrency;

        $accountSummary = $account !== null
            ? [
                'has_account' => true,
                'account_number' => $account->account_number,
                'currency_code' => $currencyCode,
                'total_charged' => (float) $account->total_charged,
                'total_discounted' => (float) $account->total_discounted,
                'total_paid' => (float) $account->total_paid,
                'total_refunded' => (float) $account->total_refunded,
                'balance' => (float) $account->balance,
                'outstanding_balance' => max(0.0, (float) $account->balance),
                'overdue_balance' => $this->calculateOverdueBalance($account),
                'unallocated_credit' => (float) $account->unallocated_credit,
                'status' => $account->status,
            ]
            : [
                'has_account' => false,
                'account_number' => null,
                'currency_code' => $currencyCode,
                'total_charged' => 0.0,
                'total_discounted' => 0.0,
                'total_paid' => 0.0,
                'total_refunded' => 0.0,
                'balance' => 0.0,
                'outstanding_balance' => 0.0,
                'overdue_balance' => 0.0,
                'unallocated_credit' => 0.0,
                'status' => 'no_account',
            ];

        $invoiceDocsByInvoiceId = $account !== null
            ? FinancialDocument::query()
                ->where('student_financial_account_id', $account->id)
                ->whereNotNull('invoice_id')
                ->orderByDesc('issued_at')
                ->get()
                ->unique('invoice_id')
                ->keyBy('invoice_id')
            : collect();

        $routerService = app(PaymentGatewayRouterService::class);
        $planInvoiceIds = $account !== null
            ? InstallmentPlan::query()
                ->where('student_financial_account_id', $account->id)
                ->whereNotNull('invoice_id')
                ->pluck('invoice_id')
                ->flip()
            : collect();

        $invoices = $account !== null
            ? Invoice::query()
                ->with(['items.charge.billableItem', 'academicYear'])
                ->where('student_financial_account_id', $account->id)
                ->whereNotIn('status', [InvoiceStatus::Draft->value, InvoiceStatus::Voided->value])
                ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->orderByDesc('issue_date')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(static function (Invoice $inv) use ($invoiceDocsByInvoiceId, $routerService, $planInvoiceIds): array {
                    /** @var FinancialDocument|null $doc */
                    $doc = $invoiceDocsByInvoiceId->get($inv->id);
                    $policy = $routerService->resolvePolicyForInvoice($inv);

                    return [
                        'id' => $inv->id,
                        'invoice_number' => $inv->invoice_number,
                        'academic_year_en' => $inv->academicYear->name_en ?? '',
                        'academic_year_ar' => $inv->academicYear->name_ar ?? '',
                        'issue_date' => $inv->issue_date->toDateString(),
                        'due_date' => $inv->due_date?->toDateString(),
                        'subtotal' => (float) $inv->subtotal,
                        'discount_total' => (float) $inv->discount_total,
                        'tax_total' => (float) $inv->tax_total,
                        'total_amount' => (float) $inv->total_amount,
                        'paid_amount' => (float) $inv->paid_amount,
                        'outstanding_amount' => (float) $inv->outstanding_amount,
                        'currency_code' => $inv->currency_code,
                        'fee_pillar' => $inv->fee_pillar ?? 'tuition',
                        'status' => $inv->status->value,
                        'has_installment_plan' => $planInvoiceIds->has($inv->id),
                        'allowed_online_methods' => $policy['allowed_online_methods'],
                        'gateway_name_en' => $policy['gateway']?->name_en,
                        'gateway_name_ar' => $policy['gateway']?->name_ar,
                        'notes' => $inv->notes,
                        'document_id' => $doc?->id,
                        'download_url' => $doc !== null
                            ? route('portal.parent.financial-documents.download', ['document' => $doc->id])
                            : null,
                        'items' => $inv->items->map(static fn ($item): array => [
                            'id' => $item->id,
                            'description_en' => $item->description,
                            'description_ar' => $item->description_ar ?? $item->description,
                            'quantity' => $item->quantity,
                            'unit_price' => (float) $item->unit_price,
                            'discount_amount' => (float) $item->discount_amount,
                            'line_total' => (float) $item->line_total,
                        ])->values()->all(),
                    ];
                })
                ->values()
                ->all()
            : [];

        $installments = $account !== null
            ? Installment::query()
                ->with(['plan.invoice.items.charge.billableItem'])
                ->whereHas('plan', static function ($q) use ($account, $academicYearId): void {
                    $q->where('student_financial_account_id', $account->id)
                        ->when($academicYearId !== null, static fn ($yq) => $yq->where('academic_year_id', $academicYearId));
                })
                ->orderBy('due_date')
                ->orderBy('sequence_number')
                ->limit(100)
                ->get()
                ->map(static function (Installment $inst) use ($routerService): array {
                    $policy = $routerService->resolvePolicyForInvoice($inst->plan?->invoice);

                    return [
                        'id' => $inst->id,
                        'invoice_id' => $inst->plan?->invoice_id,
                        'plan_id' => $inst->installment_plan_id,
                        'plan_number' => $inst->plan->plan_number ?? '',
                        'plan_name_en' => $inst->plan->name_en ?? '',
                        'plan_name_ar' => $inst->plan->name_ar ?? '',
                        'sequence_number' => $inst->sequence_number,
                        'due_date' => $inst->due_date->toDateString(),
                        'grace_until_date' => $inst->grace_until_date?->toDateString(),
                        'amount_due' => (float) $inst->amount_due,
                        'paid_amount' => (float) $inst->paid_amount,
                        'remaining_amount' => (float) $inst->remaining_amount,
                        'status' => $inst->status->value,
                        'allowed_online_methods' => $policy['allowed_online_methods'],
                        'gateway_name_en' => $policy['gateway']?->name_en,
                        'gateway_name_ar' => $policy['gateway']?->name_ar,
                        'is_overdue' => $inst->status === InstallmentStatus::Overdue
                            || (
                                in_array($inst->status, [InstallmentStatus::Upcoming, InstallmentStatus::Due, InstallmentStatus::PartiallyPaid], true)
                                && $inst->due_date->isPast()
                                && (float) $inst->remaining_amount > 0
                            ),
                        'paid_at' => $inst->paid_at?->toIso8601String(),
                    ];
                })
                ->values()
                ->all()
            : [];

        $charges = $account !== null
            ? Charge::query()
                ->where('student_financial_account_id', $account->id)
                ->whereNotIn('status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value])
                ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->orderByDesc('due_date')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->map(static fn (Charge $charge): array => [
                    'id' => $charge->id,
                    'charge_number' => $charge->charge_number,
                    'description_en' => $charge->description_en_snapshot,
                    'description_ar' => $charge->description_ar_snapshot,
                    'original_amount' => (float) $charge->original_amount,
                    'discount_amount' => (float) $charge->discount_amount,
                    'tax_amount' => (float) $charge->tax_amount,
                    'final_amount' => (float) $charge->final_amount,
                    'paid_amount' => (float) $charge->paid_amount,
                    'remaining_amount' => (float) $charge->remaining_amount,
                    'currency_code' => $charge->currency_code,
                    'due_date' => $charge->due_date?->toDateString(),
                    'status' => $charge->status->value,
                ])
                ->values()
                ->all()
            : [];

        $discounts = $account !== null
            ? ChargeDiscount::query()
                ->with(['charge'])
                ->where('status', DiscountStatus::Approved->value)
                ->whereHas('charge', static function ($q) use ($account, $academicYearId): void {
                    $q->where('student_financial_account_id', $account->id)
                        ->when($academicYearId !== null, static fn ($yq) => $yq->where('academic_year_id', $academicYearId));
                })
                ->orderByDesc('approved_at')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(static fn (ChargeDiscount $disc): array => [
                    'id' => $disc->id,
                    'charge_number' => $disc->charge->charge_number ?? '',
                    'charge_description_en' => $disc->charge->description_en_snapshot ?? '',
                    'charge_description_ar' => $disc->charge->description_ar_snapshot ?? '',
                    'discount_name_en' => $disc->discount_name_en_snapshot,
                    'discount_name_ar' => $disc->discount_name_ar_snapshot,
                    'discount_type' => $disc->discount_type_snapshot->value,
                    'value' => (float) $disc->value_snapshot,
                    'calculated_amount' => (float) $disc->calculated_amount,
                    'status' => $disc->status->value,
                    'reason' => $disc->reason,
                    'approved_at' => $disc->approved_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        $multiChildSummary = $this->buildMultiChildPayerSummary($guardian, $unblockedLinks, $currencyCode);

        $activeOptionalFees = [];
        if (Schema::hasTable('school_other_fees')) {
            $enrGradeId = $student->enrollments()->latest('id')->value('grade_level_id');
            $paidOptionalFeeIds = Invoice::query()
                ->where('student_id', $student->id)
                ->whereNotNull('school_other_fee_id')
                ->where('outstanding_amount', '<=', 0)
                ->pluck('school_other_fee_id')
                ->flip();

            $eligibilityService = app(OptionalFeeEligibilityService::class);
            $activeOptionalFees = SchoolOtherFee::query()
                ->with('gateway:id,name_en,name_ar')
                ->where('obligation_type', 'optional')
                ->where(static fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
                ->orderBy('expires_at')
                ->orderByDesc('id')
                ->get()
                ->filter(static fn ($fee): bool => $paidOptionalFeeIds->has($fee->id) || $eligibilityService->isEligible($fee, $student))
                ->map(static fn ($fee): array => [
                    'id' => $fee->id,
                    'name_en' => $fee->name_en,
                    'name_ar' => $fee->name_ar,
                    'amount' => (float) $fee->amount,
                    'currency_code' => $fee->currency_code,
                    'expires_at' => $fee->expires_at?->toDateString(),
                    'is_paid' => $paidOptionalFeeIds->has($fee->id),
                    'allowed_online_methods' => $fee->allowed_online_methods ?? 'both',
                    'gateway_name_en' => $fee->gateway?->name_en,
                    'gateway_name_ar' => $fee->gateway?->name_ar,
                ])
                ->values()
                ->all();
        }

        return [
            'access_state' => 'available',
            'currency_code' => $currencyCode,
            'account_summary' => $accountSummary,
            'invoices' => $invoices,
            'installments' => $installments,
            'charges' => $charges,
            'discounts' => $discounts,
            'active_optional_fees' => $activeOptionalFees,
            'multi_child_summary' => $multiChildSummary,
        ];
    }

    /**
     * Full Payments & Receipts payload for `/portal/parent/payments`.
     *
     * @param  Collection<int, StudentGuardian>  $unblockedLinks
     * @return array<string, mixed>
     */
    public function buildPaymentsPageData(
        Guardian $guardian,
        Collection $unblockedLinks,
        ?StudentGuardian $selectedLink,
        string $scope = 'child',
    ): array {
        $defaultCurrency = FinanceCurrency::defaultCode();
        $resolvedScope = in_array($scope, ['child', 'all'], true) ? $scope : 'child';

        if (! $this->isFinanceModuleEnabled()) {
            return $this->emptyPaymentsPayload('module_disabled', $defaultCurrency, $resolvedScope);
        }

        if ($selectedLink === null) {
            return $this->emptyPaymentsPayload('no_child', $defaultCurrency, $resolvedScope);
        }

        if (! $selectedLink->can_view_financial) {
            return $this->emptyPaymentsPayload('restricted', $defaultCurrency, $resolvedScope);
        }

        $authorizedStudentIds = $resolvedScope === 'all'
            ? $unblockedLinks
                ->filter(static fn (StudentGuardian $link): bool => (bool) $link->can_view_financial)
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all()
            : [$selectedLink->student_id];

        $accounts = StudentFinancialAccount::query()
            ->with(['student'])
            ->whereIn('student_id', $authorizedStudentIds)
            ->get();

        $accountIds = $accounts->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $currencyCode = $accounts->first()?->currency_code ?: $defaultCurrency;

        if ($accountIds === []) {
            return [
                'access_state' => 'available',
                'currency_code' => $currencyCode,
                'scope' => $resolvedScope,
                'summary' => [
                    'total_paid' => 0.0,
                    'payments_count' => 0,
                    'receipts_count' => 0,
                    'last_payment_at' => null,
                ],
                'payments' => [],
                'receipts' => [],
            ];
        }

        $documents = FinancialDocument::query()
            ->with(['student'])
            ->where(static function ($q) use ($accountIds, $authorizedStudentIds): void {
                $q->whereIn('student_financial_account_id', $accountIds)
                    ->orWhereIn('student_id', $authorizedStudentIds);
            })
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $receiptByTxId = $documents
            ->filter(static fn (FinancialDocument $doc): bool => $doc->payment_transaction_id !== null)
            ->unique('payment_transaction_id')
            ->keyBy('payment_transaction_id');

        $transactions = PaymentTransaction::query()
            ->with(['financialAccount.student', 'paymentMethod'])
            ->whereIn('student_financial_account_id', $accountIds)
            ->orderByDesc('confirmed_at')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $grossPaid = '0.00';
        $totalRefunded = '0.00';
        $totalAllocated = '0.00';
        $lastPaymentAt = null;
        $paymentsPayload = [];

        foreach ($transactions as $tx) {
            if (in_array($tx->status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded], true)) {
                $grossPaid = MoneyMath::add($grossPaid, (string) $tx->amount);
                $totalRefunded = MoneyMath::add($totalRefunded, (string) $tx->refunded_amount);
                $totalAllocated = MoneyMath::add($totalAllocated, (string) $tx->allocated_amount);
                if ($lastPaymentAt === null) {
                    $lastPaymentAt = ($tx->confirmed_at ?? $tx->created_at)?->toIso8601String();
                }
            }

            /** @var FinancialDocument|null $receipt */
            $receipt = $receiptByTxId->get($tx->id);
            $txStudent = $tx->financialAccount?->student;

            $paymentsPayload[] = [
                'id' => $tx->id,
                'reference' => $tx->reference,
                'student_id' => $txStudent?->id,
                'student_name_en' => $txStudent?->fullName('en') ?? '',
                'student_name_ar' => $txStudent?->fullName('ar') ?? '',
                'amount' => (float) $tx->amount,
                'allocated_amount' => (float) $tx->allocated_amount,
                'refunded_amount' => (float) $tx->refunded_amount,
                'currency_code' => $tx->currency_code,
                'status' => $tx->status->value,
                'gateway_code' => $tx->gateway_code,
                'payment_method_en' => $tx->paymentMethod->name_en ?? $tx->gateway_code,
                'payment_method_ar' => $tx->paymentMethod->name_ar ?? $tx->gateway_code,
                'confirmed_at' => $tx->confirmed_at?->toIso8601String(),
                'created_at' => $tx->created_at?->toIso8601String(),
                'receipt_document_id' => $receipt?->id,
                'receipt_number' => $receipt?->document_number,
                'receipt_download_url' => $receipt !== null
                    ? route('portal.parent.financial-documents.download', ['document' => $receipt->id])
                    : null,
            ];
        }

        $receiptsPayload = $documents
            ->map(static function (FinancialDocument $doc) use ($currencyCode): array {
                $snapshot = $doc->snapshot ?? [];
                $rawAmount = $snapshot['amount'] ?? $snapshot['total_amount'] ?? $snapshot['balance'] ?? null;

                return [
                    'id' => $doc->id,
                    'document_number' => $doc->document_number,
                    'document_type' => $doc->document_type->value,
                    'student_id' => $doc->student_id,
                    'student_name_en' => $doc->student?->fullName('en') ?? (is_string($snapshot['student_name'] ?? null) ? $snapshot['student_name'] : ''),
                    'student_name_ar' => $doc->student?->fullName('ar') ?? (is_string($snapshot['student_name'] ?? null) ? $snapshot['student_name'] : ''),
                    'amount' => is_numeric($rawAmount) ? (float) $rawAmount : null,
                    'currency_code' => is_string($snapshot['currency_code'] ?? null) ? $snapshot['currency_code'] : $currencyCode,
                    'issued_at' => $doc->issued_at->toIso8601String(),
                    'download_url' => route('portal.parent.financial-documents.download', ['document' => $doc->id]),
                ];
            })
            ->values()
            ->all();

        $netPaid = MoneyMath::max('0.00', MoneyMath::sub($grossPaid, $totalRefunded));
        $unallocatedAmount = MoneyMath::max('0.00', MoneyMath::sub($netPaid, $totalAllocated));

        return [
            'access_state' => 'available',
            'currency_code' => $currencyCode,
            'scope' => $resolvedScope,
            'summary' => [
                'total_paid' => (float) $netPaid,
                'gross_paid' => $grossPaid,
                'total_refunded' => $totalRefunded,
                'net_paid' => $netPaid,
                'allocated_amount' => $totalAllocated,
                'unallocated_amount' => $unallocatedAmount,
                'payments_count' => count($paymentsPayload),
                'receipts_count' => count($receiptsPayload),
                'last_payment_at' => $lastPaymentAt,
            ],
            'payments' => $paymentsPayload,
            'receipts' => $receiptsPayload,
        ];
    }

    /**
     * Strictly verifies guardian authorization to download a FinancialDocument (receipt/invoice/statement/refund note).
     * Returns the resolved student_id for download logging.
     */
    public function assertGuardianCanDownloadFinancialDocument(Guardian $guardian, FinancialDocument $document): int
    {
        if (! $this->isFinanceModuleEnabled()) {
            abort(403, 'Finance module is disabled.');
        }

        $studentId = $document->student_id;

        if ($studentId === null && $document->student_financial_account_id !== null) {
            $studentId = StudentFinancialAccount::query()
                ->where('id', $document->student_financial_account_id)
                ->value('student_id');
            $studentId = is_numeric($studentId) ? (int) $studentId : null;
        }

        if ($studentId !== null) {
            $link = $this->accessService->assertGuardianCanAccessStudent($guardian, $studentId);
            if (! $link->can_view_financial) {
                abort(403, 'You do not have financial access for this student.');
            }

            return $studentId;
        }

        if ($document->guardian_id === $guardian->id) {
            $hasFinancialChild = $this->accessService->unblockedGuardianLinks($guardian)
                ->contains(static fn (StudentGuardian $l): bool => (bool) $l->can_view_financial);

            if ($hasFinancialChild) {
                $firstLink = $this->accessService->unblockedGuardianLinks($guardian)
                    ->first(static fn (StudentGuardian $l): bool => (bool) $l->can_view_financial);

                return $firstLink !== null ? $firstLink->student_id : 0;
            }
        }

        abort(403, 'You are not authorized to download this financial document.');
    }

    private function calculateOverdueBalance(StudentFinancialAccount $account): float
    {
        $overdueInstallments = Installment::query()
            ->whereHas('plan', static function ($q) use ($account): void {
                $q->where('student_financial_account_id', $account->id)
                    ->where('status', 'active');
            })
            ->where(static function ($q): void {
                $q->where('status', InstallmentStatus::Overdue->value)
                    ->orWhere(static function ($sub): void {
                        $sub->whereIn('status', [
                            InstallmentStatus::Upcoming->value,
                            InstallmentStatus::Due->value,
                            InstallmentStatus::PartiallyPaid->value,
                        ])->whereDate('due_date', '<', now()->toDateString());
                    });
            })
            ->sum('remaining_amount');

        if ((float) $overdueInstallments > 0) {
            return round((float) $overdueInstallments, 2);
        }

        $overdueInvoices = Invoice::query()
            ->where('student_financial_account_id', $account->id)
            ->where(static function ($q): void {
                $q->where('status', InvoiceStatus::Overdue->value)
                    ->orWhere(static function ($sub): void {
                        $sub->whereIn('status', [
                            InvoiceStatus::Issued->value,
                            InvoiceStatus::PartiallyPaid->value,
                        ])->whereDate('due_date', '<', now()->toDateString());
                    });
            })
            ->sum('outstanding_amount');

        return round((float) $overdueInvoices, 2);
    }

    /**
     * Batched, zero-N+1 multi-child payer summary.
     *
     * @param  Collection<int, StudentGuardian>  $unblockedLinks
     * @return array<string, mixed>
     */
    private function buildMultiChildPayerSummary(
        Guardian $guardian,
        Collection $unblockedLinks,
        string $currencyCode,
    ): array {
        $financialLinks = $unblockedLinks
            ->filter(static fn (StudentGuardian $link): bool => (bool) $link->can_view_financial)
            ->values();

        if ($financialLinks->isEmpty()) {
            return [
                'guardian_id' => $guardian->id,
                'currency_code' => $currencyCode,
                'children_count' => 0,
                'total_charged' => 0.0,
                'total_discounted' => 0.0,
                'total_paid' => 0.0,
                'total_outstanding' => 0.0,
                'total_overdue' => 0.0,
                'children_breakdown' => [],
            ];
        }

        $studentIds = $financialLinks->pluck('student_id')->all();

        // Batch 1: Accounts
        $accountsByStudent = StudentFinancialAccount::query()
            ->whereIn('student_id', $studentIds)
            ->get(['id', 'student_id', 'account_number', 'currency_code', 'total_charged', 'total_discounted', 'total_paid', 'balance'])
            ->keyBy('student_id');

        $accountIds = $accountsByStudent->pluck('id')->all();
        $today = now()->toDateString();

        // Batch 2: Overdue installments grouped by account
        $overdueInstByAccount = [];
        if ($accountIds !== []) {
            $insts = Installment::query()
                ->with(['plan:id,student_financial_account_id'])
                ->whereHas('plan', static function ($q) use ($accountIds): void {
                    $q->whereIn('student_financial_account_id', $accountIds)
                        ->where('status', 'active');
                })
                ->where(static function ($q) use ($today): void {
                    $q->where('status', InstallmentStatus::Overdue->value)
                        ->orWhere(static function ($sub) use ($today): void {
                            $sub->whereIn('status', [
                                InstallmentStatus::Upcoming->value,
                                InstallmentStatus::Due->value,
                                InstallmentStatus::PartiallyPaid->value,
                            ])->whereDate('due_date', '<', $today);
                        });
                })
                ->get(['id', 'installment_plan_id', 'remaining_amount']);

            foreach ($insts as $inst) {
                $aid = (int) ($inst->plan->student_financial_account_id ?? 0);
                $overdueInstByAccount[$aid] = MoneyMath::add($overdueInstByAccount[$aid] ?? '0.00', (string) $inst->remaining_amount);
            }
        }

        // Batch 3: Overdue invoices grouped by account
        $overdueInvByAccount = [];
        if ($accountIds !== []) {
            $invs = Invoice::query()
                ->whereIn('student_financial_account_id', $accountIds)
                ->where(static function ($q) use ($today): void {
                    $q->where('status', InvoiceStatus::Overdue->value)
                        ->orWhere(static function ($sub) use ($today): void {
                            $sub->whereIn('status', [
                                InvoiceStatus::Issued->value,
                                InvoiceStatus::PartiallyPaid->value,
                            ])->whereDate('due_date', '<', $today);
                        });
                })
                ->get(['id', 'student_financial_account_id', 'outstanding_amount']);

            foreach ($invs as $inv) {
                $aid = (int) $inv->student_financial_account_id;
                $overdueInvByAccount[$aid] = MoneyMath::add($overdueInvByAccount[$aid] ?? '0.00', (string) $inv->outstanding_amount);
            }
        }

        $totalCharged = '0.00';
        $totalDiscounted = '0.00';
        $totalPaid = '0.00';
        $totalOutstanding = '0.00';
        $totalOverdue = '0.00';
        $breakdown = [];

        foreach ($financialLinks as $link) {
            /** @var Student $child */
            $child = $link->student;
            /** @var StudentFinancialAccount|null $account */
            $account = $accountsByStudent->get($child->id);

            $childCurrency = ($account !== null && $account->currency_code !== '')
                ? $account->currency_code
                : $currencyCode;
            $charged = $account !== null ? (string) $account->total_charged : '0.00';
            $discounted = $account !== null ? (string) $account->total_discounted : '0.00';
            $paid = $account !== null ? (string) $account->total_paid : '0.00';
            $outstanding = $account !== null ? MoneyMath::max('0.00', (string) $account->balance) : '0.00';
            $overdueInst = $account !== null ? ($overdueInstByAccount[$account->id] ?? '0.00') : '0.00';
            $overdueInv = $account !== null ? ($overdueInvByAccount[$account->id] ?? '0.00') : '0.00';
            $overdue = MoneyMath::isPositive($overdueInst) ? $overdueInst : $overdueInv;

            if ($childCurrency === $currencyCode) {
                $totalCharged = MoneyMath::add($totalCharged, $charged);
                $totalDiscounted = MoneyMath::add($totalDiscounted, $discounted);
                $totalPaid = MoneyMath::add($totalPaid, $paid);
                $totalOutstanding = MoneyMath::add($totalOutstanding, $outstanding);
                $totalOverdue = MoneyMath::add($totalOverdue, $overdue);
            }

            $breakdown[] = [
                'student_id' => $child->id,
                'student_number' => $child->student_number,
                'full_name_en' => $child->fullName('en'),
                'full_name_ar' => $child->fullName('ar'),
                'account_number' => $account?->account_number,
                'total_charged' => (float) $charged,
                'total_discounted' => (float) $discounted,
                'total_paid' => (float) $paid,
                'outstanding_balance' => (float) $outstanding,
                'overdue_balance' => (float) $overdue,
                'currency_code' => $childCurrency,
            ];
        }

        return [
            'guardian_id' => $guardian->id,
            'currency_code' => $currencyCode,
            'children_count' => count($breakdown),
            'total_charged' => (float) $totalCharged,
            'total_discounted' => (float) $totalDiscounted,
            'total_paid' => (float) $totalPaid,
            'total_outstanding' => (float) $totalOutstanding,
            'total_overdue' => (float) $totalOverdue,
            'children_breakdown' => $breakdown,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFeesPayload(string $accessState, string $currencyCode): array
    {
        return [
            'access_state' => $accessState,
            'currency_code' => $currencyCode,
            'account_summary' => null,
            'invoices' => [],
            'installments' => [],
            'charges' => [],
            'discounts' => [],
            'multi_child_summary' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPaymentsPayload(string $accessState, string $currencyCode, string $scope): array
    {
        return [
            'access_state' => $accessState,
            'currency_code' => $currencyCode,
            'scope' => $scope,
            'summary' => null,
            'payments' => [],
            'receipts' => [],
        ];
    }
}
