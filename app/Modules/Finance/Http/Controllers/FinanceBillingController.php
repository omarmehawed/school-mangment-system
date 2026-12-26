<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Enums\DiscountType;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Services\UnifiedFeeAssignmentService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class FinanceBillingController extends Controller
{
    public function __construct(
        private readonly FinanceBillingService $billingService,
    ) {}

    public function storeCharge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'billable_item_id' => ['required', 'integer', 'exists:billable_items,id'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
            'unit_amount' => ['nullable', 'numeric', 'min:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'due_date' => ['nullable', 'date'],
            'source_type' => ['sometimes', 'string', 'max:80'],
            'source_id' => ['sometimes', 'string', 'max:100'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, (int) $validated['branch_id']);

        $this->billingService->createCharge(
            sourceType: $validated['source_type'] ?? 'manual_charge',
            sourceId: $validated['source_id'] ?? ('manual_'.Str::uuid()->toString()),
            studentId: (int) $validated['student_id'],
            guardianId: isset($validated['guardian_id']) ? (int) $validated['guardian_id'] : null,
            billableItemId: (int) $validated['billable_item_id'],
            context: [
                'academic_year_id' => (int) $validated['academic_year_id'],
                'branch_id' => (int) $validated['branch_id'],
                'quantity' => (int) ($validated['quantity'] ?? 1),
                'unit_amount' => $validated['unit_amount'] ?? null,
                'currency_code' => $validated['currency_code'] ?? FinanceCurrency::defaultCode(),
                'due_date' => $validated['due_date'] ?? null,
                'created_by' => $user->id,
                'bypass_module_check' => false,
            ],
        );

        return back()->with('success', 'Charge created.');
    }

    public function cancelCharge(Request $request, Charge $charge): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $charge->branch_id);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->billingService->cancelCharge($charge, $validated['reason'] ?? null);

        return back()->with('success', 'Charge cancelled.');
    }

    public function storeInvoice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'charge_ids' => ['required', 'array', 'min:1'],
            'charge_ids.*' => ['integer', 'exists:charges,id'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, (int) $validated['branch_id']);

        /** @var list<int> $chargeIds */
        $chargeIds = array_map(static fn (mixed $id): int => (int) $id, $validated['charge_ids']);

        $this->billingService->createInvoice([
            'branch_id' => (int) $validated['branch_id'],
            'academic_year_id' => (int) $validated['academic_year_id'],
            'student_id' => isset($validated['student_id']) ? (int) $validated['student_id'] : null,
            'guardian_id' => isset($validated['guardian_id']) ? (int) $validated['guardian_id'] : null,
            'charge_ids' => $chargeIds,
            'due_date' => $validated['due_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ], $request->user()?->id);

        return back()->with('success', 'Invoice created.');
    }

    public function voidInvoice(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $invoice->branch_id);

        $this->billingService->voidInvoice($invoice);

        return back()->with('success', 'Invoice voided.');
    }

    public function assignFees(Request $request, UnifiedFeeAssignmentService $assignmentService): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validate([
            'scope' => ['required', 'in:single,grade'],
            'student_id' => ['nullable', 'integer', 'exists:students,id', 'required_if:scope,single'],
            'grade_level_id' => ['nullable', 'integer', 'exists:grade_levels,id', 'required_if:scope,grade'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'billable_item_id' => ['required', 'integer', 'exists:billable_items,id'],
            'override_amount' => ['nullable', 'numeric', 'gt:0'],
            'due_date' => ['nullable', 'date'],
            'discount_mode' => ['sometimes', 'in:none,rule,custom'],
            'discount_id' => ['nullable', 'integer', 'exists:discounts,id'],
            'custom_discount_type' => ['nullable', 'in:fixed,percentage'],
            'custom_discount_value' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
            'payment_plan' => ['sometimes', 'in:full,installments'],
            'installment_count' => ['nullable', 'integer', 'min:2', 'max:24'],
            'first_due_date' => ['nullable', 'date'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['branch_id'])) {
            FinanceBranchScope::assertBranchAccess($user, (int) $validated['branch_id']);
        }

        try {
            $result = $assignmentService->assignFees($validated, $user->id);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return back()->withErrors(['assign_fees' => $e->getMessage()]);
        }

        $summary = $result['skipped_count'] > 0
            ? __('Billed :billed student(s), skipped :skipped already billed.', [
                'billed' => $result['billed_count'],
                'skipped' => $result['skipped_count'],
            ])
            : __('Billed :billed student(s) and generated invoice(s) successfully.', [
                'billed' => $result['billed_count'],
            ]);

        return back()->with('success', $summary);
    }

    public function storeInstallmentPlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_financial_account_id' => ['nullable', 'integer', 'exists:student_financial_accounts,id', 'required_without:student_id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id', 'required_without:student_financial_account_id'],
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'total_planned_amount' => ['required', 'numeric', 'gt:0'],
            'installment_count' => ['required', 'integer', 'min:1', 'max:24'],
            'first_due_date' => ['required', 'date'],
            'interval_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'grace_period_days' => ['sometimes', 'integer', 'min:0', 'max:60'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        if (! empty($validated['student_financial_account_id'])) {
            $account = StudentFinancialAccount::query()->findOrFail((int) $validated['student_financial_account_id']);
        } else {
            $studentId = (int) $validated['student_id'];
            $branchId = (int) (\App\Modules\Students\Models\StudentEnrollment::query()
                ->where('student_id', $studentId)
                ->latest('id')
                ->value('branch_id')
                ?? \App\Modules\SchoolSetup\Models\Branch::query()->orderByDesc('is_default')->value('id'));
            $account = $this->billingService->getOrCreateAccount($studentId, $branchId);
        }

        FinanceBranchScope::assertBranchAccess($user, $account->branch_id);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        if ($nameEn === '' && $nameAr === '') {
            $nameEn = 'Installment Plan';
            $nameAr = 'خطة تقسيط';
        } elseif ($nameEn === '') {
            $nameEn = $nameAr;
        } elseif ($nameAr === '') {
            $nameAr = $nameEn;
        }

        $this->billingService->createInstallmentPlan([
            'student_financial_account_id' => $account->id,
            'invoice_id' => isset($validated['invoice_id']) ? (int) $validated['invoice_id'] : null,
            'academic_year_id' => (int) $validated['academic_year_id'],
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'total_planned_amount' => MoneyMath::normalize((string) $validated['total_planned_amount']),
            'installment_count' => (int) $validated['installment_count'],
            'first_due_date' => $validated['first_due_date'],
            'interval_days' => (int) ($validated['interval_days'] ?? 30),
            'grace_period_days' => (int) ($validated['grace_period_days'] ?? 0),
        ], $request->user()?->id);

        return back()->with('success', 'Installment plan created.');
    }

    public function storeDiscount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:60', 'unique:discounts,code'],
            'name_en' => ['nullable', 'string', 'max:255', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:255', 'required_without:name_en'],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'category' => ['sometimes', 'string', 'max:40'],
            'value' => ['required', 'numeric', 'gt:0'],
            'max_amount' => ['nullable', 'numeric', 'gt:0'],
            'is_stackable' => ['sometimes', 'boolean'],
            'requires_approval' => ['sometimes', 'boolean'],
        ]);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        $code = ! empty($validated['code'])
            ? strtoupper(trim((string) $validated['code']))
            : 'DSC-'.Str::upper(Str::random(6));

        Discount::query()->create([
            ...$validated,
            'code' => $code,
            'name_en' => $nameEn !== '' ? $nameEn : $nameAr,
            'name_ar' => $nameAr !== '' ? $nameAr : $nameEn,
            'discount_type' => DiscountType::from($validated['discount_type']),
            'value' => MoneyMath::normalize((string) $validated['value']),
            'max_amount' => isset($validated['max_amount']) ? MoneyMath::normalize((string) $validated['max_amount']) : null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Discount rule created.');
    }

    public function applyDiscount(Request $request, Charge $charge): RedirectResponse
    {
        $validated = $request->validate([
            'discount_id' => ['required', 'integer', 'exists:discounts,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $discount = Discount::query()->findOrFail((int) $validated['discount_id']);
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $charge->branch_id);

        $this->billingService->applyDiscount($charge, $discount, $user->id, $validated['reason'] ?? null);

        return back()->with('success', 'Discount applied.');
    }

    public function approveDiscount(Request $request, ChargeDiscount $chargeDiscount): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $chargeDiscount->charge?->branch_id);
        $this->billingService->approveDiscount($chargeDiscount, $user->id);

        return back()->with('success', 'Discount approved.');
    }

    public function rejectDiscount(Request $request, ChargeDiscount $chargeDiscount): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $chargeDiscount->charge?->branch_id);

        $this->billingService->rejectDiscount($chargeDiscount, $user->id, $validated['reason'] ?? null);

        return back()->with('success', 'Discount rejected.');
    }
}
