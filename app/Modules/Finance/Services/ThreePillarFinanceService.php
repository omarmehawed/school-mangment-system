<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountType;
use App\Modules\Finance\Enums\InstallmentPlanStatus;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Enums\PriceListStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PriceList;
use App\Modules\Finance\Models\PriceListItem;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 3-Pillar Finance Orchestrator:
 * 1. Pillar 1: Tuition Fees (All Grades / Specific Grades / Specific Students — NO class selector)
 * 2. Pillar 2: Flexible Installments (custom N stages with exact amounts & due dates)
 * 3. Pillar 3: Dynamic Other Fees (Mandatory vs Optional with expiry date)
 * + Post-issuance Quick Discount on Student Tuition
 */
final class ThreePillarFinanceService
{
    public function __construct(
        private readonly FinanceBillingService $billingService,
    ) {}

    /**
     * Pillar 1: Set Tuition Fees & atomically issue Tuition Invoices idempotently.
     *
     * @param  array<string, mixed>  $payload
     * @return array{billed_count: int, skipped_count: int}
     */
    public function setTuitionFees(array $payload, int $actorId): array
    {
        $academicYearId = (int) $payload['academic_year_id'];
        $academicYear = AcademicYear::query()->findOrFail($academicYearId);
        $branchId = ! empty($payload['branch_id'])
            ? (int) $payload['branch_id']
            : (int) Branch::query()->orderByDesc('is_default')->value('id');
        $currency = FinanceCurrency::defaultCode();
        $scope = (string) ($payload['target_scope'] ?? 'all_grades');
        $gatewayId = ! empty($payload['payment_gateway_id']) ? (int) $payload['payment_gateway_id'] : null;
        $allowedMethods = (string) ($payload['allowed_online_methods'] ?? 'both');

        $tuitionItem = $this->ensurePrimaryTuitionItem();

        $gradePrices = [];
        if (is_array($payload['grade_prices'] ?? null)) {
            foreach ($payload['grade_prices'] as $gp) {
                if (isset($gp['grade_level_id'], $gp['price']) && is_numeric($gp['price']) && (float) $gp['price'] > 0) {
                    $gradePrices[(int) $gp['grade_level_id']] = MoneyMath::normalize((string) $gp['price']);
                }
            }
        }

        // Persist grade prices into published PriceLists for reference
        foreach ($gradePrices as $gradeLevelId => $price) {
            $pl = PriceList::query()->firstOrCreate(
                ['academic_year_id' => $academicYearId, 'grade_level_id' => $gradeLevelId, 'branch_id' => null, 'study_system' => null],
                [
                    'code' => "PL-{$academicYearId}-G{$gradeLevelId}",
                    'name_en' => "Tuition ({$academicYear->name_en})",
                    'name_ar' => "المصروفات ({$academicYear->name_ar})",
                    'status' => PriceListStatus::Published,
                    'effective_from' => now()->toDateString(),
                    'currency_code' => $currency,
                    'created_by' => $actorId,
                ],
            );
            PriceListItem::query()->updateOrCreate(
                ['price_list_id' => $pl->id, 'billable_item_id' => $tuitionItem->id, 'student_category_code' => null],
                ['price' => $price],
            );
        }

        $targets = $this->resolveStudentsForScope(
            $scope,
            $academicYearId,
            $branchId,
            array_keys($gradePrices),
            array_map('intval', is_array($payload['student_ids'] ?? null) ? $payload['student_ids'] : []),
        );

        $customStudentAmount = isset($payload['custom_amount']) && is_numeric($payload['custom_amount'])
            ? MoneyMath::normalize((string) $payload['custom_amount'])
            : null;
        $basePrice = isset($payload['base_price']) && is_numeric($payload['base_price'])
            ? MoneyMath::normalize((string) $payload['base_price'])
            : null;

        $billed = 0;
        $skipped = 0;

        foreach ($targets as $target) {
            /** @var Student $student */
            $student = $target['student'];
            $stuBranchId = (int) $target['branch_id'];
            $gradeId = $target['grade_level_id'];

            $amount = $scope === 'specific_students'
                ? ($customStudentAmount ?? $basePrice)
                : ($gradePrices[$gradeId] ?? $basePrice);

            if ($amount === null || ! MoneyMath::isPositive($amount)) {
                continue;
            }

            // Idempotency: skip if student already has an active Tuition charge for this year
            $exists = Charge::query()
                ->where('student_id', $student->id)
                ->where('billable_item_id', $tuitionItem->id)
                ->where('academic_year_id', $academicYearId)
                ->whereNotIn('status', [ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            DB::transaction(function () use ($student, $stuBranchId, $academicYearId, $tuitionItem, $amount, $currency, $gatewayId, $allowedMethods, $actorId): void {
                $charge = $this->billingService->createCharge(
                    'tuition_pillar',
                    "tuition:{$academicYearId}:{$student->id}:".Str::random(6),
                    $student->id,
                    null,
                    $tuitionItem->id,
                    [
                        'academic_year_id' => $academicYearId,
                        'branch_id' => $stuBranchId,
                        'unit_amount' => $amount,
                        'currency_code' => $currency,
                        'created_by' => $actorId,
                        'bypass_module_check' => true,
                    ],
                );

                if ($charge !== null) {
                    $invoice = $this->billingService->createInvoice([
                        'branch_id' => $stuBranchId,
                        'academic_year_id' => $academicYearId,
                        'student_id' => $student->id,
                        'charge_ids' => [$charge->id],
                        'issue_immediately' => true,
                    ], $actorId);

                    $invoice->update([
                        'fee_pillar' => 'tuition',
                        'payment_gateway_id' => $gatewayId,
                        'allowed_online_methods' => $allowedMethods,
                    ]);
                }
            });

            $billed++;
        }

        return ['billed_count' => $billed, 'skipped_count' => $skipped];
    }

    /**
     * Pillar 2: Create Flexible Installment Plan (N custom stages with exact amounts & due dates).
     *
     * @param  array<string, mixed>  $payload
     * @return int Number of student plans created
     */
    public function createFlexibleInstallments(array $payload, int $actorId): int
    {
        $academicYearId = (int) $payload['academic_year_id'];
        $studentIds = array_values(array_unique(array_map('intval', is_array($payload['student_ids'] ?? null) ? $payload['student_ids'] : [])));
        $stages = is_array($payload['stages'] ?? null) ? $payload['stages'] : [];
        $gatewayId = ! empty($payload['payment_gateway_id']) ? (int) $payload['payment_gateway_id'] : null;
        $allowedMethods = (string) ($payload['allowed_online_methods'] ?? 'both');

        if ($studentIds === [] || count($stages) < 2) {
            throw new \InvalidArgumentException(__('Select at least one student and at least 2 installment stages.'));
        }

        $stageSum = '0.00';
        foreach ($stages as $st) {
            $stageSum = MoneyMath::add($stageSum, MoneyMath::normalize((string) ($st['amount'] ?? '0')));
        }

        $createdCount = 0;

        DB::transaction(function () use ($studentIds, $academicYearId, $stages, $stageSum, $gatewayId, $allowedMethods, $actorId, &$createdCount): void {
            foreach ($studentIds as $studentId) {
                $account = StudentFinancialAccount::query()->where('student_id', $studentId)->first();
                if ($account === null) {
                    continue;
                }

                $tuitionInvoice = Invoice::query()
                    ->where('student_id', $studentId)
                    ->where('academic_year_id', $academicYearId)
                    ->where('fee_pillar', 'tuition')
                    ->latest('id')
                    ->first();

                if ($tuitionInvoice !== null && ($gatewayId !== null || $allowedMethods !== '')) {
                    $tuitionInvoice->update([
                        'payment_gateway_id' => $gatewayId ?? $tuitionInvoice->payment_gateway_id,
                        'allowed_online_methods' => $allowedMethods,
                    ]);
                }

                $plan = InstallmentPlan::query()->create([
                    'student_financial_account_id' => $account->id,
                    'invoice_id' => $tuitionInvoice?->id,
                    'academic_year_id' => $academicYearId,
                    'plan_number' => 'INS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                    'name_en' => (string) ($payload['name_en'] ?? 'Tuition Installment Plan'),
                    'name_ar' => (string) ($payload['name_ar'] ?? 'خطة تقسيط المصروفات'),
                    'total_planned_amount' => $stageSum,
                    'installment_count' => count($stages),
                    'status' => InstallmentPlanStatus::Active,
                    'created_by' => $actorId,
                ]);

                foreach (array_values($stages) as $idx => $st) {
                    $amt = MoneyMath::normalize((string) $st['amount']);
                    Installment::query()->create([
                        'installment_plan_id' => $plan->id,
                        'sequence_number' => $idx + 1,
                        'due_date' => (string) $st['due_date'],
                        'amount_due' => $amt,
                        'paid_amount' => '0.00',
                        'remaining_amount' => $amt,
                        'status' => InstallmentStatus::Upcoming,
                    ]);
                }

                $createdCount++;
            }
        });

        return $createdCount;
    }

    /**
     * Pillar 3: Create or Update a dynamic Other Fee (Mandatory or Optional).
     *
     * @param  array<string, mixed>  $payload
     */
    public function saveOtherFee(array $payload, int $actorId, ?SchoolOtherFee $existing = null): SchoolOtherFee
    {
        $nameEn = trim((string) ($payload['name_en'] ?? ''));
        $nameAr = trim((string) ($payload['name_ar'] ?? ''));
        if ($nameEn === '' && $nameAr !== '') {
            $nameEn = $nameAr;
        }
        if ($nameAr === '' && $nameEn !== '') {
            $nameAr = $nameEn;
        }

        $obligation = (string) ($payload['obligation_type'] ?? SchoolOtherFee::OBLIGATION_MANDATORY);
        $academicYearId = (int) $payload['academic_year_id'];
        $branchId = ! empty($payload['branch_id']) ? (int) $payload['branch_id'] : null;
        $amount = MoneyMath::normalize((string) $payload['amount']);
        $currency = FinanceCurrency::defaultCode();
        $scope = (string) ($payload['target_scope'] ?? 'all_grades');
        $targetIds = array_values(array_unique(array_map('intval', is_array($payload['target_ids'] ?? null) ? $payload['target_ids'] : [])));
        $gatewayId = ! empty($payload['payment_gateway_id']) ? (int) $payload['payment_gateway_id'] : null;
        $allowedMethods = (string) ($payload['allowed_online_methods'] ?? 'both');

        $otherCat = BillableCategory::query()->firstOrCreate(
            ['code' => 'OTHER_FEES'],
            ['name_en' => 'Other Fees', 'name_ar' => 'مصروفات أخرى', 'category_type' => 'other', 'sort_order' => 99],
        );

        $item = $existing?->billableItem ?? BillableItem::query()->create([
            'billable_category_id' => $otherCat->id,
            'code' => 'OTH-'.Str::upper(Str::random(6)),
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'billing_frequency' => 'one_time',
        ]);

        $attrs = [
            'branch_id' => $branchId,
            'academic_year_id' => $academicYearId,
            'billable_item_id' => $item->id,
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'amount' => $amount,
            'currency_code' => $currency,
            'obligation_type' => $obligation,
            'expires_at' => $obligation === SchoolOtherFee::OBLIGATION_OPTIONAL && ! empty($payload['expires_at'])
                ? $payload['expires_at']
                : null,
            'target_scope' => $scope,
            'target_ids' => $targetIds,
            'payment_gateway_id' => $gatewayId,
            'allowed_online_methods' => $allowedMethods,
            'updated_by' => $actorId,
        ];

        if ($existing !== null) {
            $existing->update($attrs);
            $fee = $existing->fresh() ?? $existing;
        } else {
            $attrs['created_by'] = $actorId;
            $fee = SchoolOtherFee::query()->create($attrs);

            // If MANDATORY, immediately issue official charges & invoices for all targeted students
            if ($obligation === SchoolOtherFee::OBLIGATION_MANDATORY) {
                $defaultBranchId = $branchId ?? (int) Branch::query()->orderByDesc('is_default')->value('id');
                $targets = $this->resolveStudentsForScope(
                    $scope,
                    $academicYearId,
                    $defaultBranchId,
                    $scope === 'specific_grades' ? $targetIds : [],
                    $scope === 'specific_students' ? $targetIds : [],
                );

                foreach ($targets as $target) {
                    /** @var Student $stu */
                    $stu = $target['student'];
                    $stuBranchId = (int) $target['branch_id'];
                    $charge = $this->billingService->createCharge(
                        'other_fee_mandatory',
                        "other:{$fee->id}:{$stu->id}",
                        $stu->id,
                        null,
                        $item->id,
                        [
                            'academic_year_id' => $academicYearId,
                            'branch_id' => $stuBranchId,
                            'unit_amount' => $amount,
                            'currency_code' => $currency,
                            'created_by' => $actorId,
                            'bypass_module_check' => true,
                        ],
                    );

                    if ($charge !== null) {
                        $inv = $this->billingService->createInvoice([
                            'branch_id' => $stuBranchId,
                            'academic_year_id' => $academicYearId,
                            'student_id' => $stu->id,
                            'charge_ids' => [$charge->id],
                            'issue_immediately' => true,
                        ], $actorId);

                        $inv->update([
                            'fee_pillar' => 'other_mandatory',
                            'school_other_fee_id' => $fee->id,
                            'payment_gateway_id' => $gatewayId,
                            'allowed_online_methods' => $allowedMethods,
                        ]);
                    }
                }
            }
        }

        return $fee;
    }

    public function deleteOtherFee(SchoolOtherFee $fee, int $actorId): void
    {
        $fee->update(['deleted_by' => $actorId]);
        $fee->delete();
    }

    /**
     * When a parent chooses to pay an active Optional Fee, atomically generate its official
     * Charge + Invoice (`fee_pillar = 'other_optional'`) so checkout & PDF receipt work identically.
     */
    public function materializeOptionalFeeInvoiceForStudent(Student $student, SchoolOtherFee $fee, int $actorId): Invoice
    {
        if ($fee->obligation_type !== SchoolOtherFee::OBLIGATION_OPTIONAL || $fee->isExpired()) {
            throw new \RuntimeException(__('This optional fee is no longer available or has expired.'));
        }

        $existingInvoice = Invoice::query()
            ->where('student_id', $student->id)
            ->where('school_other_fee_id', $fee->id)
            ->latest('id')
            ->first();

        if ($existingInvoice !== null) {
            return $existingInvoice;
        }

        $branchId = $fee->branch_id
            ?? (int) ($student->enrollments()->latest('id')->value('branch_id')
            ?: Branch::query()->orderByDesc('is_default')->value('id'));

        $charge = $this->billingService->createCharge(
            'other_fee_optional',
            "opt:{$fee->id}:{$student->id}",
            $student->id,
            null,
            (int) $fee->billable_item_id,
            [
                'academic_year_id' => $fee->academic_year_id,
                'branch_id' => $branchId,
                'unit_amount' => (string) $fee->amount,
                'currency_code' => $fee->currency_code,
                'created_by' => $actorId,
                'bypass_module_check' => true,
            ],
        );

        $inv = $this->billingService->createInvoice([
            'branch_id' => $branchId,
            'academic_year_id' => $fee->academic_year_id,
            'student_id' => $student->id,
            'charge_ids' => [$charge->id],
            'issue_immediately' => true,
        ], $actorId);

        $inv->update([
            'fee_pillar' => 'other_optional',
            'school_other_fee_id' => $fee->id,
            'payment_gateway_id' => $fee->payment_gateway_id,
            'allowed_online_methods' => $fee->allowed_online_methods,
        ]);

        return $inv->fresh() ?? $inv;
    }

    /**
     * Post-issuance Quick Discount on a student's Tuition Fee — recalculates balance & unpaid installments!
     *
     * @param  array<string, mixed>  $payload
     */
    public function applyQuickTuitionDiscount(Student $student, array $payload, int $actorId): ChargeDiscount
    {
        $charge = Charge::query()
            ->where('student_id', $student->id)
            ->where('remaining_amount', '>', 0)
            ->whereNotIn('status', [ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
            ->orderByDesc('id')
            ->firstOrFail();

        $type = (string) ($payload['discount_type'] ?? 'fixed');
        $rawValue = MoneyMath::normalize((string) ($payload['value'] ?? '0'));
        $calculated = $type === 'percentage'
            ? MoneyMath::mul((string) $charge->remaining_amount, MoneyMath::div(min(100.0, (float) $rawValue) / 100.0 > 0 ? (string) min(100.0, (float) $rawValue) : '0', '100'))
            : MoneyMath::min($rawValue, (string) $charge->remaining_amount);

        if (! MoneyMath::isPositive($calculated)) {
            throw new \InvalidArgumentException(__('Discount amount must be greater than zero.'));
        }

        return DB::transaction(function () use ($charge, $type, $rawValue, $calculated, $payload, $actorId): ChargeDiscount {
            $discount = ChargeDiscount::query()->create([
                'charge_id' => $charge->id,
                'discount_type' => $type === 'percentage' ? DiscountType::Percentage : DiscountType::Fixed,
                'value' => $rawValue,
                'calculated_amount' => $calculated,
                'status' => 'approved',
                'reason' => (string) ($payload['reason'] ?? 'Quick Tuition Discount'),
                'applied_by' => $actorId,
                'approved_by' => $actorId,
                'approved_at' => now(),
            ]);

            $newDiscount = MoneyMath::add((string) $charge->discount_amount, $calculated);
            $newFinal = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->original_amount, $newDiscount));
            $newRemaining = MoneyMath::max('0.00', MoneyMath::sub($newFinal, (string) $charge->paid_amount));

            $charge->update([
                'discount_amount' => $newDiscount,
                'final_amount' => $newFinal,
                'remaining_amount' => $newRemaining,
            ]);

            // Reduce remaining unpaid installments from the last installment backwards
            $toDeduct = $calculated;
            $unpaidInsts = Installment::query()
                ->whereHas('plan', static fn ($q) => $q->where('student_financial_account_id', $charge->student_financial_account_id))
                ->where('remaining_amount', '>', 0)
                ->orderByDesc('sequence_number')
                ->get();

            foreach ($unpaidInsts as $inst) {
                if (! MoneyMath::isPositive($toDeduct)) {
                    break;
                }
                $take = MoneyMath::min($toDeduct, (string) $inst->remaining_amount);
                $inst->update([
                    'amount_due' => MoneyMath::max('0.00', MoneyMath::sub((string) $inst->amount_due, $take)),
                    'remaining_amount' => MoneyMath::max('0.00', MoneyMath::sub((string) $inst->remaining_amount, $take)),
                ]);
                $toDeduct = MoneyMath::sub($toDeduct, $take);
            }

            if ($charge->financialAccount !== null) {
                $this->billingService->recalculateAccount($charge->financialAccount);
            }

            return $discount;
        });
    }

    private function ensurePrimaryTuitionItem(): BillableItem
    {
        $cat = BillableCategory::query()->firstOrCreate(
            ['code' => 'TUITION'],
            ['name_en' => 'Tuition Fees', 'name_ar' => 'المصروفات الدراسية', 'category_type' => 'tuition', 'sort_order' => 1],
        );

        return BillableItem::query()->firstOrCreate(
            ['code' => 'TUI-ANNUAL'],
            ['billable_category_id' => $cat->id, 'name_en' => 'Annual Tuition Fees', 'name_ar' => 'المصروفات الدراسية السنوية', 'billing_frequency' => 'annual'],
        );
    }

    /**
     * @param  list<int>  $gradeIds
     * @param  list<int>  $studentIds
     * @return list<array{student: Student, branch_id: int, grade_level_id: ?int}>
     */
    private function resolveStudentsForScope(string $scope, int $academicYearId, int $defaultBranchId, array $gradeIds, array $studentIds): array
    {
        if ($scope === 'specific_students') {
            return Student::query()
                ->with(['enrollments' => static fn ($q) => $q->where('academic_year_id', $academicYearId)->latest('id')])
                ->whereIn('id', $studentIds)
                ->get()
                ->map(static function (Student $s) use ($defaultBranchId): array {
                    $enr = $s->enrollments->first();

                    return [
                        'student' => $s,
                        'branch_id' => (int) ($enr?->branch_id ?? $defaultBranchId),
                        'grade_level_id' => $enr?->grade_level_id,
                    ];
                })
                ->values()
                ->all();
        }

        $enrQuery = StudentEnrollment::query()
            ->with('student')
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active);

        if ($scope === 'specific_grades' && $gradeIds !== []) {
            $enrQuery->whereIn('grade_level_id', $gradeIds);
        }

        return $enrQuery->get()
            ->filter(static fn (StudentEnrollment $e): bool => $e->student !== null)
            ->unique('student_id')
            ->map(static fn (StudentEnrollment $e): array => [
                'student' => $e->student,
                'branch_id' => (int) ($e->branch_id ?: $defaultBranchId),
                'grade_level_id' => $e->grade_level_id,
            ])
            ->values()
            ->all();
    }
}
