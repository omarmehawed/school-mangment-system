<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Contracts\FinanceChargeContract;
use App\Modules\Finance\Core\DocumentNumberService;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Enums\DiscountType;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Events\ChargeCancelled;
use App\Modules\Finance\Events\ChargeCreated;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class FinanceBillingService implements FinanceChargeContract
{
    public function __construct(
        private readonly PriceResolutionService $priceResolution,
    ) {}

    public function isFinanceEnabled(?int $branchId = null): bool
    {
        if (Schema::hasTable('school_module_settings')) {
            $setting = SchoolModuleSetting::query()
                ->where('module_key', 'finance')
                ->first();

            if ($setting !== null) {
                return (bool) $setting->is_enabled;
            }
        }

        if (Schema::hasTable('school_modules')) {
            $record = DB::table('school_modules')->where('module_key', 'finance')->first();
            if ($record !== null) {
                return (bool) ($record->is_enabled ?? false);
            }
        }

        return true;
    }

    public function getOrCreateAccount(
        int $studentId,
        int $branchId,
        ?int $primaryPayerGuardianId = null,
        ?string $currencyCode = null,
    ): StudentFinancialAccount {
        $existing = StudentFinancialAccount::query()->where('student_id', $studentId)->first();
        if ($existing !== null) {
            return $existing;
        }

        $accountNumber = app(DocumentNumberService::class)->next('ACC', 6);
        $resolvedCurrency = strtoupper($currencyCode ?? FinanceCurrency::defaultCode());

        return StudentFinancialAccount::query()->create([
            'student_id' => $studentId,
            'primary_payer_guardian_id' => $primaryPayerGuardianId,
            'branch_id' => $branchId,
            'account_number' => $accountNumber,
            'currency_code' => $resolvedCurrency,
            'balance' => '0.00',
            'total_charged' => '0.00',
            'total_discounted' => '0.00',
            'total_paid' => '0.00',
            'total_refunded' => '0.00',
            'unallocated_credit' => '0.00',
            'status' => 'active',
            'portal_access_blocked' => false,
        ]);
    }

    /**
     * D13 Chargeable Item contract with (source_type, source_id) idempotency,
     * D14 optional-module pass-through when `finance` is disabled, and free-item 0.00 skip.
     *
     * @param  array<string, mixed>  $context
     */
    public function createCharge(
        string $sourceType,
        string $sourceId,
        ?int $studentId,
        ?int $guardianId,
        int $billableItemId,
        array $context = [],
    ): ?Charge {
        $branchId = isset($context['branch_id']) && is_numeric($context['branch_id']) ? (int) $context['branch_id'] : null;
        $bypassModuleCheck = (bool) ($context['bypass_module_check'] ?? false);

        if (! $bypassModuleCheck && ! $this->isFinanceEnabled($branchId)) {
            return null;
        }

        $existing = Charge::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $item = BillableItem::query()->findOrFail($billableItemId);
        $academicYearId = isset($context['academic_year_id']) && is_numeric($context['academic_year_id'])
            ? (int) $context['academic_year_id']
            : throw new \InvalidArgumentException('academic_year_id is required to create a charge.');

        if ($branchId === null) {
            throw new \InvalidArgumentException('branch_id is required to create a charge.');
        }

        $quantity = isset($context['quantity']) && is_numeric($context['quantity']) ? max(1, (int) $context['quantity']) : 1;
        $priceListItemId = null;
        $currencyCode = is_string($context['currency_code'] ?? null) ? strtoupper($context['currency_code']) : FinanceCurrency::defaultCode();
        $priceSnapshot = [];

        if (isset($context['unit_amount']) && is_numeric($context['unit_amount'])) {
            $unitAmount = MoneyMath::normalize((string) $context['unit_amount']);
            $priceSnapshot = [
                'source' => 'explicit_override',
                'unit_amount' => $unitAmount,
                'currency_code' => $currencyCode,
                'billable_item_code' => $item->code,
            ];
        } else {
            $resolution = $this->priceResolution->resolve($billableItemId, [
                'academic_year_id' => $academicYearId,
                'branch_id' => $branchId,
                'educational_stage_id' => isset($context['educational_stage_id']) && is_numeric($context['educational_stage_id']) ? (int) $context['educational_stage_id'] : null,
                'grade_level_id' => isset($context['grade_level_id']) && is_numeric($context['grade_level_id']) ? (int) $context['grade_level_id'] : null,
                'study_system' => is_string($context['study_system'] ?? null) ? $context['study_system'] : null,
                'student_category_code' => is_string($context['student_category_code'] ?? null) ? $context['student_category_code'] : null,
                'effective_date' => is_string($context['effective_date'] ?? null) ? $context['effective_date'] : null,
            ]);

            if ($resolution['conflict']) {
                throw new \RuntimeException($resolution['explanation']);
            }
            if (! $resolution['resolved'] || $resolution['price'] === null) {
                throw new \RuntimeException($resolution['explanation']);
            }

            $unitAmount = $resolution['price'];
            $currencyCode = $resolution['currency_code'];
            $priceListItemId = $resolution['price_list_item']?->id;
            $priceSnapshot = $resolution['snapshot'];
        }

        $originalAmount = MoneyMath::mul($unitAmount, $quantity);

        // Free-item 0.00 skip
        if (MoneyMath::isZero($originalAmount)) {
            return null;
        }

        if (MoneyMath::isNegative($originalAmount)) {
            throw new \InvalidArgumentException('Charge amount cannot be negative.');
        }

        return DB::transaction(function () use (
            $sourceType,
            $sourceId,
            $studentId,
            $guardianId,
            $billableItemId,
            $academicYearId,
            $branchId,
            $quantity,
            $unitAmount,
            $originalAmount,
            $currencyCode,
            $priceListItemId,
            $priceSnapshot,
            $item,
            $context,
        ): Charge {
            $account = $studentId !== null
                ? $this->getOrCreateAccount($studentId, $branchId, $guardianId, $currencyCode)
                : null;

            $chargeNumber = $this->nextSequentialNumber('CHG', Charge::query()->max('id'));

            $charge = Charge::query()->create([
                'student_financial_account_id' => $account?->id,
                'student_id' => $studentId,
                'guardian_id' => $guardianId,
                'student_enrollment_id' => isset($context['student_enrollment_id']) && is_numeric($context['student_enrollment_id']) ? (int) $context['student_enrollment_id'] : null,
                'academic_year_id' => $academicYearId,
                'branch_id' => $branchId,
                'billable_item_id' => $billableItemId,
                'price_list_item_id' => $priceListItemId,
                'charge_number' => $chargeNumber,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description_en_snapshot' => is_string($context['description_en'] ?? null) ? $context['description_en'] : $item->name_en,
                'description_ar_snapshot' => is_string($context['description_ar'] ?? null) ? $context['description_ar'] : $item->name_ar,
                'price_snapshot' => $priceSnapshot,
                'quantity' => $quantity,
                'unit_amount' => $unitAmount,
                'original_amount' => $originalAmount,
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'final_amount' => $originalAmount,
                'paid_amount' => '0.00',
                'remaining_amount' => $originalAmount,
                'currency_code' => $currencyCode,
                'due_date' => is_string($context['due_date'] ?? null) ? $context['due_date'] : null,
                'status' => ChargeStatus::Open,
                'created_by' => isset($context['created_by']) && is_numeric($context['created_by']) ? (int) $context['created_by'] : null,
                'confirmed_at' => now(),
            ]);

            if ($account !== null) {
                $this->recalculateAccount($account);
            }

            ChargeCreated::dispatch($charge);

            return $charge;
        });
    }

    public function cancelCharge(Charge $charge, ?string $reason = null): Charge
    {
        if (MoneyMath::isPositive((string) $charge->paid_amount)) {
            throw new \RuntimeException('Cannot cancel a charge that already has payments allocated. Refund first.');
        }

        return DB::transaction(function () use ($charge, $reason): Charge {
            $charge->status = ChargeStatus::Cancelled;
            $charge->remaining_amount = '0.00';
            $charge->save();

            if ($charge->financialAccount !== null) {
                $this->recalculateAccount($charge->financialAccount);
            }

            ChargeCancelled::dispatch($charge, $reason);

            return $charge->fresh() ?? $charge;
        });
    }

    /**
     * Creates an invoice from one or more charges (server-side total validation, sequential numbering).
     *
     * @param  array{
     *     branch_id: int,
     *     academic_year_id: int,
     *     student_id?: ?int,
     *     guardian_id?: ?int,
     *     billing_scope?: string,
     *     charge_ids: list<int>,
     *     issue_date?: ?string,
     *     due_date?: ?string,
     *     notes?: ?string,
     *     issue_immediately?: bool,
     *     idempotency_key?: ?string
     * }  $data
     */
    public function createInvoice(array $data, ?int $issuedBy = null): Invoice
    {
        $idempotencyKey = isset($data['idempotency_key'])
            ? trim($data['idempotency_key'])
            : null;

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            return app(FinancialIdempotencyService::class)->run(
                'invoice.create',
                $idempotencyKey,
                function () use ($data, $issuedBy): array {
                    $invoice = $this->createInvoiceInternal($data, $issuedBy);

                    return [
                        'resource_type' => Invoice::class,
                        'resource_id' => $invoice->id,
                        'result' => $invoice,
                    ];
                },
                static fn (?int $id): Invoice => Invoice::query()->with('items')->findOrFail($id),
            );
        }

        return $this->createInvoiceInternal($data, $issuedBy);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createInvoiceInternal(array $data, ?int $issuedBy = null): Invoice
    {
        $chargeIds = array_values(array_unique(array_map('intval', $data['charge_ids'])));
        if ($chargeIds === []) {
            throw new \InvalidArgumentException('At least one charge is required to create an invoice.');
        }

        sort($chargeIds);

        return DB::transaction(function () use ($data, $chargeIds, $issuedBy): Invoice {
            $lockedCharges = Charge::query()
                ->whereIn('id', $chargeIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            foreach ($chargeIds as $requestedId) {
                if (! $lockedCharges->has($requestedId)) {
                    $errors[] = "Charge #{$requestedId} was not found.";
                }
            }

            $activeInvoicedChargeIds = InvoiceItem::query()
                ->whereIn('charge_id', $chargeIds)
                ->whereHas('invoice', static fn ($q) => $q->where('status', '!=', InvoiceStatus::Voided->value))
                ->pluck('charge_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $activeInvoicedLookup = array_flip($activeInvoicedChargeIds);

            $billingScope = (string) ($data['billing_scope'] ?? 'student');
            $targetBranchId = (int) $data['branch_id'];
            $targetYearId = (int) $data['academic_year_id'];
            $targetStudentId = isset($data['student_id']) ? (int) $data['student_id'] : null;

            /** @var Charge|null $anchor */
            $anchor = null;
            foreach ($chargeIds as $requestedId) {
                /** @var Charge|null $charge */
                $charge = $lockedCharges->get($requestedId);
                if ($charge === null) {
                    continue;
                }

                if (in_array($charge->status, [ChargeStatus::Cancelled, ChargeStatus::Waived, ChargeStatus::Refunded], true)) {
                    $errors[] = "Charge {$charge->charge_number} has non-billable status ({$charge->status->value}).";
                }

                if (isset($activeInvoicedLookup[$charge->id])) {
                    $errors[] = "Charge {$charge->charge_number} is already included on an active invoice.";
                }

                if ((int) $charge->branch_id !== $targetBranchId) {
                    $errors[] = "Charge {$charge->charge_number} belongs to branch #{$charge->branch_id}, not invoice branch #{$targetBranchId}.";
                }

                if ((int) $charge->academic_year_id !== $targetYearId) {
                    $errors[] = "Charge {$charge->charge_number} belongs to academic year #{$charge->academic_year_id}, not invoice academic year #{$targetYearId}.";
                }

                if ($billingScope !== 'family' && $targetStudentId !== null && $charge->student_id !== null && (int) $charge->student_id !== $targetStudentId) {
                    $errors[] = "Charge {$charge->charge_number} belongs to student #{$charge->student_id}, not student #{$targetStudentId}.";
                }

                if ($anchor === null) {
                    $anchor = $charge;
                } else {
                    if ($billingScope !== 'family' && (int) $charge->student_id !== (int) $anchor->student_id) {
                        $errors[] = "Charge {$charge->charge_number} belongs to a different student than {$anchor->charge_number}.";
                    }
                    if ($billingScope !== 'family' && (int) $charge->student_financial_account_id !== (int) $anchor->student_financial_account_id) {
                        $errors[] = "Charge {$charge->charge_number} belongs to a different financial account than {$anchor->charge_number}.";
                    }
                    if (strtoupper((string) $charge->currency_code) !== strtoupper((string) $anchor->currency_code)) {
                        $errors[] = "Charge {$charge->charge_number} currency ({$charge->currency_code}) does not match {$anchor->charge_number} ({$anchor->currency_code}).";
                    }
                }
            }

            if ($errors !== [] || $anchor === null) {
                throw ValidationException::withMessages([
                    'charge_ids' => $errors !== [] ? $errors : ['No billable charges found for the invoice.'],
                ]);
            }

            $charges = $lockedCharges->values();
            $subtotal = '0.00';
            $discountTotal = '0.00';
            $taxTotal = '0.00';
            $totalAmount = '0.00';
            $paidAmount = '0.00';
            $currency = $anchor->currency_code ?: FinanceCurrency::defaultCode();

            foreach ($charges as $charge) {
                $subtotal = MoneyMath::add($subtotal, (string) $charge->original_amount);
                $discountTotal = MoneyMath::add($discountTotal, (string) $charge->discount_amount);
                $taxTotal = MoneyMath::add($taxTotal, (string) $charge->tax_amount);
                $totalAmount = MoneyMath::add($totalAmount, (string) $charge->final_amount);
                $paidAmount = MoneyMath::add($paidAmount, (string) $charge->paid_amount);
            }

            $outstandingAmount = MoneyMath::max('0.00', MoneyMath::sub($totalAmount, $paidAmount));
            $issueImmediately = (bool) ($data['issue_immediately'] ?? true);

            $status = InvoiceStatus::Draft;
            if ($issueImmediately) {
                if (MoneyMath::isZero($outstandingAmount)) {
                    $status = InvoiceStatus::Paid;
                } elseif (MoneyMath::isPositive($paidAmount)) {
                    $status = InvoiceStatus::PartiallyPaid;
                } else {
                    $status = InvoiceStatus::Issued;
                }
            }

            $firstCharge = $anchor;
            $studentId = $data['student_id'] ?? $firstCharge->student_id;
            $guardianId = $data['guardian_id'] ?? $firstCharge->guardian_id;
            $account = $studentId !== null
                ? $this->getOrCreateAccount($studentId, $data['branch_id'], $guardianId, $currency)
                : null;

            $invoiceNumber = $this->nextSequentialNumber('INV', Invoice::query()->max('id'));

            $invoice = Invoice::query()->create([
                'invoice_number' => $invoiceNumber,
                'branch_id' => $data['branch_id'],
                'student_financial_account_id' => $account?->id,
                'student_id' => $studentId,
                'guardian_id' => $guardianId,
                'academic_year_id' => $data['academic_year_id'],
                'billing_scope' => $data['billing_scope'] ?? ($studentId !== null ? 'student' : 'family'),
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? now()->addDays(30)->toDateString(),
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'outstanding_amount' => $outstandingAmount,
                'currency_code' => $currency,
                'status' => $status,
                'snapshot' => [
                    'charge_ids' => $charges->pluck('id')->all(),
                    'generated_at' => now()->toIso8601String(),
                ],
                'notes' => $data['notes'] ?? null,
                'issued_by' => $issueImmediately ? $issuedBy : null,
                'issued_at' => $issueImmediately ? now() : null,
            ]);

            foreach ($charges as $charge) {
                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'charge_id' => $charge->id,
                    'student_id' => $charge->student_id,
                    'description' => $charge->description_en_snapshot,
                    'description_ar' => $charge->description_ar_snapshot,
                    'quantity' => $charge->quantity,
                    'unit_price' => $charge->unit_amount,
                    'discount_amount' => $charge->discount_amount,
                    'tax_amount' => $charge->tax_amount,
                    'line_total' => $charge->final_amount,
                    'snapshot' => $charge->price_snapshot,
                ]);
            }

            return $invoice->load('items');
        });
    }

    public function voidInvoice(Invoice $invoice): Invoice
    {
        if (MoneyMath::isPositive((string) $invoice->paid_amount)) {
            throw new \RuntimeException('Cannot void an invoice that has recorded payments.');
        }

        $invoice->status = InvoiceStatus::Voided;
        $invoice->outstanding_amount = '0.00';
        $invoice->save();

        return $invoice->fresh() ?? $invoice;
    }

    /**
     * Creates an installment plan with exact total reconciliation (remainder cent on final installment).
     *
     * @param  array{
     *     student_financial_account_id: int,
     *     invoice_id?: ?int,
     *     academic_year_id: int,
     *     name_en: string,
     *     name_ar: string,
     *     total_planned_amount: string,
     *     installment_count: int,
     *     first_due_date: string,
     *     interval_days?: int,
     *     grace_period_days?: int,
     *     late_fee_enabled?: bool,
     *     late_fee_amount?: ?string,
     *     charge_id?: ?int
     * }  $data
     */
    public function createInstallmentPlan(array $data, ?int $createdBy = null): InstallmentPlan
    {
        $count = max(1, $data['installment_count']);
        $totalPlanned = MoneyMath::normalize($data['total_planned_amount']);
        if (! MoneyMath::isPositive($totalPlanned)) {
            throw new \InvalidArgumentException('Installment plan total must be positive.');
        }

        $intervalDays = max(1, (int) ($data['interval_days'] ?? 30));
        $graceDays = max(0, (int) ($data['grace_period_days'] ?? 0));
        $firstDue = Carbon::parse($data['first_due_date']);

        return DB::transaction(function () use ($data, $count, $totalPlanned, $intervalDays, $graceDays, $firstDue, $createdBy): InstallmentPlan {
            $planNumber = $this->nextSequentialNumber('PLN', InstallmentPlan::query()->max('id'));

            $plan = InstallmentPlan::query()->create([
                'student_financial_account_id' => $data['student_financial_account_id'],
                'invoice_id' => $data['invoice_id'] ?? null,
                'academic_year_id' => $data['academic_year_id'],
                'plan_number' => $planNumber,
                'name_en' => $data['name_en'],
                'name_ar' => $data['name_ar'],
                'schedule_type' => 'equal',
                'allocation_policy' => 'oldest_first',
                'installment_count' => $count,
                'grace_period_days' => $graceDays,
                'late_fee_enabled' => (bool) ($data['late_fee_enabled'] ?? false),
                'late_fee_amount' => isset($data['late_fee_amount']) && is_numeric($data['late_fee_amount'])
                    ? MoneyMath::normalize((string) $data['late_fee_amount'])
                    : null,
                'total_planned_amount' => $totalPlanned,
                'status' => 'active',
                'created_by' => $createdBy,
            ]);

            $baseAmount = MoneyMath::div($totalPlanned, $count);
            $allocatedSoFar = '0.00';

            for ($i = 1; $i <= $count; $i++) {
                $amountDue = $i === $count
                    ? MoneyMath::sub($totalPlanned, $allocatedSoFar)
                    : $baseAmount;

                $allocatedSoFar = MoneyMath::add($allocatedSoFar, $amountDue);
                $dueDate = $firstDue->copy()->addDays(($i - 1) * $intervalDays);
                $graceUntil = $graceDays > 0 ? $dueDate->copy()->addDays($graceDays) : null;

                Installment::query()->create([
                    'installment_plan_id' => $plan->id,
                    'charge_id' => $data['charge_id'] ?? null,
                    'sequence_number' => $i,
                    'due_date' => $dueDate->toDateString(),
                    'grace_until_date' => $graceUntil?->toDateString(),
                    'amount_due' => $amountDue,
                    'paid_amount' => '0.00',
                    'remaining_amount' => $amountDue,
                    'status' => $dueDate->isPast() ? InstallmentStatus::Overdue : InstallmentStatus::Upcoming,
                ]);
            }

            return $plan->load('installments');
        });
    }

    /**
     * Applies a discount to a charge with anti-stacking, approval workflow, and non-negative guard.
     */
    public function applyDiscount(
        Charge $charge,
        Discount $discount,
        int $requestedBy,
        ?string $reason = null,
    ): ChargeDiscount {
        if (! $discount->is_active) {
            throw new \RuntimeException('Selected discount is not active.');
        }

        $existingApprovedOrPending = ChargeDiscount::query()
            ->where('charge_id', $charge->id)
            ->whereIn('status', [DiscountStatus::Pending->value, DiscountStatus::Approved->value])
            ->with('discount')
            ->get();

        if ($existingApprovedOrPending->isNotEmpty()) {
            if (! $discount->is_stackable) {
                throw new \RuntimeException('This discount is not stackable with existing discounts on the charge.');
            }

            foreach ($existingApprovedOrPending as $existing) {
                if ($existing->discount !== null && ! $existing->discount->is_stackable) {
                    throw new \RuntimeException('An existing non-stackable discount is already applied to this charge.');
                }
            }
        }

        $rawCalculated = $discount->discount_type === DiscountType::Percentage
            ? MoneyMath::percent((string) $charge->original_amount, (string) $discount->value)
            : MoneyMath::normalize((string) $discount->value);

        if ($discount->max_amount !== null && MoneyMath::cmp($rawCalculated, (string) $discount->max_amount) > 0) {
            $rawCalculated = MoneyMath::normalize((string) $discount->max_amount);
        }

        // Non-negative guard: total discount cannot exceed original_amount - paid_amount
        $maxAllowable = MoneyMath::max(
            '0.00',
            MoneyMath::sub(
                MoneyMath::sub((string) $charge->original_amount, (string) $charge->discount_amount),
                (string) $charge->paid_amount
            )
        );
        $calculatedAmount = MoneyMath::min($rawCalculated, $maxAllowable);

        return DB::transaction(function () use ($charge, $discount, $calculatedAmount, $requestedBy, $reason): ChargeDiscount {
            $autoApprove = ! $discount->requires_approval;

            $chargeDiscount = ChargeDiscount::query()->create([
                'charge_id' => $charge->id,
                'discount_id' => $discount->id,
                'discount_name_en_snapshot' => $discount->name_en,
                'discount_name_ar_snapshot' => $discount->name_ar,
                'discount_type_snapshot' => $discount->discount_type,
                'value_snapshot' => $discount->value,
                'calculated_amount' => $calculatedAmount,
                'status' => $autoApprove ? DiscountStatus::Approved : DiscountStatus::Pending,
                'reason' => $reason,
                'requested_by' => $requestedBy,
                'approved_by' => $autoApprove ? $requestedBy : null,
                'approved_at' => $autoApprove ? now() : null,
            ]);

            if ($autoApprove) {
                $this->recalculateChargeDiscounts($charge);
            }

            return $chargeDiscount;
        });
    }

    public function approveDiscount(ChargeDiscount $chargeDiscount, int $approvedBy): ChargeDiscount
    {
        if ($chargeDiscount->status !== DiscountStatus::Pending) {
            throw new \RuntimeException('Only pending discounts can be approved.');
        }

        return DB::transaction(function () use ($chargeDiscount, $approvedBy): ChargeDiscount {
            $chargeDiscount->status = DiscountStatus::Approved;
            $chargeDiscount->approved_by = $approvedBy;
            $chargeDiscount->approved_at = Carbon::now();
            $chargeDiscount->save();

            $charge = $chargeDiscount->charge;
            if ($charge !== null) {
                $this->recalculateChargeDiscounts($charge);
            }

            return $chargeDiscount->fresh() ?? $chargeDiscount;
        });
    }

    public function rejectDiscount(ChargeDiscount $chargeDiscount, int $rejectedBy, ?string $reason = null): ChargeDiscount
    {
        if ($chargeDiscount->status !== DiscountStatus::Pending) {
            throw new \RuntimeException('Only pending discounts can be rejected.');
        }

        $chargeDiscount->status = DiscountStatus::Rejected;
        $chargeDiscount->approved_by = $rejectedBy;
        $chargeDiscount->approved_at = Carbon::now();
        if ($reason !== null && $reason !== '') {
            $chargeDiscount->reason = $reason;
        }
        $chargeDiscount->save();

        return $chargeDiscount->fresh() ?? $chargeDiscount;
    }

    public function recalculateChargeDiscounts(Charge $charge): Charge
    {
        $approvedTotal = '0.00';
        $approved = ChargeDiscount::query()
            ->where('charge_id', $charge->id)
            ->where('status', DiscountStatus::Approved->value)
            ->get();

        foreach ($approved as $cd) {
            $approvedTotal = MoneyMath::add($approvedTotal, (string) $cd->calculated_amount);
        }

        // Non-negative guard
        $cappedDiscount = MoneyMath::min($approvedTotal, (string) $charge->original_amount);
        $finalAmount = MoneyMath::max('0.00', MoneyMath::add(MoneyMath::sub((string) $charge->original_amount, $cappedDiscount), (string) $charge->tax_amount));
        $remaining = MoneyMath::max('0.00', MoneyMath::sub($finalAmount, (string) $charge->paid_amount));

        $charge->discount_amount = $cappedDiscount;
        $charge->final_amount = $finalAmount;
        $charge->remaining_amount = $remaining;

        if ($charge->status !== ChargeStatus::Cancelled && $charge->status !== ChargeStatus::Refunded) {
            if (MoneyMath::isZero($remaining)) {
                $charge->status = ChargeStatus::Paid;
            } elseif (MoneyMath::isPositive((string) $charge->paid_amount)) {
                $charge->status = ChargeStatus::PartiallyPaid;
            } else {
                $charge->status = ChargeStatus::Open;
            }
        }

        $charge->save();

        if ($charge->financialAccount !== null) {
            $this->recalculateAccount($charge->financialAccount);
        }

        return $charge;
    }

    public function recalculateAccount(StudentFinancialAccount $account): StudentFinancialAccount
    {
        $charges = Charge::query()
            ->where('student_financial_account_id', $account->id)
            ->whereNotIn('status', [ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
            ->get();

        $totalCharged = '0.00';
        $totalDiscounted = '0.00';
        $totalPaid = '0.00';

        foreach ($charges as $charge) {
            $totalCharged = MoneyMath::add($totalCharged, (string) $charge->original_amount);
            $totalDiscounted = MoneyMath::add($totalDiscounted, (string) $charge->discount_amount);
            $totalPaid = MoneyMath::add($totalPaid, (string) $charge->paid_amount);
        }

        $netDue = MoneyMath::max('0.00', MoneyMath::sub($totalCharged, $totalDiscounted));
        $balance = MoneyMath::sub($netDue, $totalPaid);

        $account->total_charged = $totalCharged;
        $account->total_discounted = $totalDiscounted;
        $account->total_paid = $totalPaid;
        $account->balance = $balance;
        $account->save();

        return $account->fresh() ?? $account;
    }

    private function nextSequentialNumber(string $prefix, mixed $maxId): string
    {
        return app(DocumentNumberService::class)->next($prefix, 6);
    }
}
