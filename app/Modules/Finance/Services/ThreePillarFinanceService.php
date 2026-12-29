<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Finance\Core\InstallmentPlanService;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Clean 3-Pillar Finance Orchestration Service:
 * - Pillar 1: Tuition Fees (All Grades + Exceptions | Specific Grades | Specific Students — NO class selector)
 * - Pillar 2: Flexible Installments (3, 4, 5, or N custom stages with exact amounts & due dates)
 * - Pillar 3: Dynamic Other Fees (Mandatory -> official invoice; Optional -> expires_at, no debt until paid)
 * - Quick Post-Issuance Discount (recalculates student balance & remaining unpaid installments)
 */
final class ThreePillarFinanceService
{
    public function __construct(
        private readonly FinanceBillingService $billingService,
    ) {}

    /**
     * Pillar 1: Assign Tuition Fees to All Grades (+ exceptions), Specific Grades, or Specific Students.
     *
     * @param  array<string, mixed>  $data
     * @return array{billed_count: int, skipped_count: int}
     */
    public function assignTuitionFees(array $data, int $actorId): array
    {
        $academicYearId = (int) $data['academic_year_id'];
        $scope = (string) $data['scope']; // all_grades | specific_grades | specific_students
        $gatewayId = ! empty($data['payment_gateway_id']) ? (int) $data['payment_gateway_id'] : null;
        $policy = (string) ($data['allowed_online_methods'] ?? 'both');
        $currency = FinanceCurrency::defaultCode();
        $defaultBranchId = (int) Branch::query()->orderByDesc('is_default')->value('id');

        $tuitionCategory = BillableCategory::query()->firstOrCreate(
            ['code' => 'TUITION'],
            ['name_en' => 'Tuition Fees', 'name_ar' => 'المصروفات الدراسية', 'category_type' => 'tuition', 'sort_order' => 1],
        );
        $tuitionItem = BillableItem::query()->firstOrCreate(
            ['code' => 'TUI-ANNUAL'],
            ['billable_category_id' => $tuitionCategory->id, 'name_en' => 'Annual Tuition Fees', 'name_ar' => 'المصروفات الدراسية السنوية', 'billing_frequency' => 'annual'],
        );

        /** @var array<int, string> $gradePrices */
        $gradePrices = [];
        if ($scope === 'all_grades') {
            $base = MoneyMath::normalize((string) ($data['base_amount'] ?? '0'));
            $allGradeIds = GradeLevel::query()->pluck('id');
            foreach ($allGradeIds as $gid) {
                $gradePrices[(int) $gid] = $base;
            }
            foreach ((array) ($data['grade_exceptions'] ?? []) as $ex) {
                if (! empty($ex['grade_level_id']) && isset($ex['amount']) && is_numeric($ex['amount']) && (float) $ex['amount'] > 0) {
                    $gradePrices[(int) $ex['grade_level_id']] = MoneyMath::normalize((string) $ex['amount']);
                }
            }
        } elseif ($scope === 'specific_grades') {
            foreach ((array) ($data['grade_prices'] ?? []) as $gp) {
                if (! empty($gp['grade_level_id']) && isset($gp['amount']) && is_numeric($gp['amount']) && (float) $gp['amount'] > 0) {
                    $gradePrices[(int) $gp['grade_level_id']] = MoneyMath::normalize((string) $gp['amount']);
                }
            }
        }

        $targets = [];
        if ($scope === 'specific_students') {
            $studentIds = array_values(array_unique(array_map('intval', (array) ($data['student_ids'] ?? []))));
            $customAmount = MoneyMath::normalize((string) ($data['student_amount'] ?? '0'));
            $students = Student::query()
                ->with(['enrollments' => static fn ($q) => $q->where('academic_year_id', $academicYearId)->latest('id')])
                ->whereIn('id', $studentIds)
                ->get();
            foreach ($students as $stu) {
                $enr = $stu->enrollments->first();
                $targets[] = [
                    'student' => $stu,
                    'branch_id' => (int) ($enr?->branch_id ?? $defaultBranchId),
                    'enrollment_id' => $enr?->id,
                    'amount' => $customAmount,
                ];
            }
        } else {
            $enrollments = StudentEnrollment::query()
                ->with('student')
                ->where('academic_year_id', $academicYearId)
                ->where('enrollment_status', EnrollmentStatus::Active)
                ->whereIn('grade_level_id', array_keys($gradePrices))
                ->get();
            foreach ($enrollments as $enr) {
                if ($enr->student === null) {
                    continue;
                }
                $amt = $gradePrices[(int) $enr->grade_level_id] ?? '0.00';
                if (! MoneyMath::isPositive($amt)) {
                    continue;
                }
                $targets[] = [
                    'student' => $enr->student,
                    'branch_id' => (int) ($enr->branch_id ?? $defaultBranchId),
                    'enrollment_id' => $enr->id,
                    'amount' => $amt,
                ];
            }
        }

        $billed = 0;
        $skipped = 0;

        foreach ($targets as $t) {
            /** @var Student $stu */
            $stu = $t['student'];
            $already = Charge::query()
                ->where('student_id', $stu->id)
                ->where('billable_item_id', $tuitionItem->id)
                ->where('academic_year_id', $academicYearId)
                ->whereNotIn('status', [ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
                ->exists();

            if ($already) {
                $skipped++;

                continue;
            }

            DB::transaction(function () use ($stu, $t, $tuitionItem, $academicYearId, $currency, $gatewayId, $policy, $actorId): void {
                $charge = $this->billingService->createCharge(
                    'tuition_pillar',
                    "tuition_{$academicYearId}_{$stu->id}_".Str::lower(Str::random(6)),
                    $stu->id,
                    null,
                    $tuitionItem->id,
                    [
                        'academic_year_id' => $academicYearId,
                        'branch_id' => $t['branch_id'],
                        'student_enrollment_id' => $t['enrollment_id'],
                        'unit_amount' => $t['amount'],
                        'currency_code' => $currency,
                        'created_by' => $actorId,
                        'bypass_module_check' => true,
                    ],
                );
                if ($charge === null) {
                    return;
                }
                $invoice = $this->billingService->createInvoice([
                    'branch_id' => $t['branch_id'],
                    'academic_year_id' => $academicYearId,
                    'student_id' => $stu->id,
                    'charge_ids' => [$charge->id],
                    'issue_immediately' => true,
                ], $actorId);
                $invoice->update([
                    'fee_pillar' => 'tuition',
                    'payment_gateway_id' => $gatewayId,
                    'allowed_online_methods' => $policy,
                ]);
            });
            $billed++;
        }

        return ['billed_count' => $billed, 'skipped_count' => $skipped];
    }

    /**
     * Pillar 2: Create custom multi-stage Installment Schedule for selected students.
     *
     * @param  array<string, mixed>  $data
     * @return array{created_count: int}
     */
    public function createCustomInstallments(array $data, int $actorId): array
    {
        $academicYearId = (int) $data['academic_year_id'];
        $studentIds = array_values(array_unique(array_map('intval', (array) ($data['student_ids'] ?? []))));
        /** @var list<array{label?: string, amount: string|float|int, due_date: string}> $stages */
        $stages = array_values((array) ($data['stages'] ?? []));
        $gatewayId = ! empty($data['payment_gateway_id']) ? (int) $data['payment_gateway_id'] : null;
        $policy = (string) ($data['allowed_online_methods'] ?? 'both');

        $totalStages = '0.00';
        foreach ($stages as $st) {
            $totalStages = MoneyMath::add($totalStages, MoneyMath::normalize((string) $st['amount']));
        }

        $created = 0;

        foreach ($studentIds as $studentId) {
            $invoice = Invoice::query()
                ->where('student_id', $studentId)
                ->where('academic_year_id', $academicYearId)
                ->where('fee_pillar', 'tuition')
                ->where('outstanding_amount', '>', 0)
                ->latest('id')
                ->first();

            if ($invoice === null || $invoice->student_financial_account_id === null) {
                continue;
            }

            // F-2 (Decision D7): Delegate to unified InstallmentPlanService (exact total match, supersede old active plan, link charge_id & pivot).
            app(InstallmentPlanService::class)->createOrReplaceForInvoice(
                invoice: $invoice,
                stages: $stages,
                actorId: $actorId,
                gatewayId: $gatewayId,
                allowedMethods: $policy,
                nameEn: 'Tuition Installment Schedule',
                nameAr: 'جدول أقساط المصروفات الدراسية',
            );

            if ($gatewayId !== null || $policy !== 'both') {
                $invoice->update([
                    'payment_gateway_id' => $gatewayId ?? $invoice->payment_gateway_id,
                    'allowed_online_methods' => $policy,
                ]);
            }

            $created++;
        }

        return ['created_count' => $created];
    }

    /**
     * Pillar 3: Create Dynamic Other Fee (Mandatory or Optional with Expiry Date).
     *
     * @param  array<string, mixed>  $data
     */
    public function createOtherFee(array $data, int $actorId): SchoolOtherFee
    {
        $academicYearId = (int) $data['academic_year_id'];
        $nameEn = trim((string) ($data['name_en'] ?? ''));
        $nameAr = trim((string) ($data['name_ar'] ?? ''));
        if ($nameEn === '' && $nameAr !== '') {
            $nameEn = $nameAr;
        }
        if ($nameAr === '' && $nameEn !== '') {
            $nameAr = $nameEn;
        }

        $amount = MoneyMath::normalize((string) $data['amount']);
        $obligation = (string) ($data['obligation_type'] ?? SchoolOtherFee::OBLIGATION_MANDATORY);
        $expiresAt = $obligation === SchoolOtherFee::OBLIGATION_OPTIONAL && ! empty($data['expires_at'])
            ? Carbon::parse((string) $data['expires_at'])->endOfDay()
            : null;
        $targetScope = (string) ($data['target_scope'] ?? 'all_grades');
        $targetIds = array_values(array_unique(array_map('intval', (array) ($data['target_ids'] ?? []))));
        $gatewayId = ! empty($data['payment_gateway_id']) ? (int) $data['payment_gateway_id'] : null;
        $policy = (string) ($data['allowed_online_methods'] ?? 'both');
        $currency = FinanceCurrency::defaultCode();
        $defaultBranchId = (int) Branch::query()->orderByDesc('is_default')->value('id');

        return DB::transaction(function () use (
            $academicYearId, $nameEn, $nameAr, $amount, $obligation, $expiresAt,
            $targetScope, $targetIds, $gatewayId, $policy, $currency, $defaultBranchId, $data, $actorId
        ): SchoolOtherFee {
            $otherCategory = BillableCategory::query()->firstOrCreate(
                ['code' => 'OTHER_FEES'],
                ['name_en' => 'Other Fees', 'name_ar' => 'مصروفات أخرى', 'category_type' => 'other', 'sort_order' => 9],
            );
            $billableItem = BillableItem::query()->create([
                'billable_category_id' => $otherCategory->id,
                'code' => 'OTH-'.Str::upper(Str::random(6)),
                'name_en' => $nameEn,
                'name_ar' => $nameAr,
                'billing_frequency' => 'one_time',
            ]);

            $otherFee = SchoolOtherFee::query()->create([
                'branch_id' => ! empty($data['branch_id']) ? (int) $data['branch_id'] : $defaultBranchId,
                'academic_year_id' => $academicYearId,
                'billable_item_id' => $billableItem->id,
                'name_en' => $nameEn,
                'name_ar' => $nameAr,
                'amount' => $amount,
                'currency_code' => $currency,
                'obligation_type' => $obligation,
                'expires_at' => $expiresAt,
                'target_scope' => $targetScope,
                'target_ids' => $targetIds,
                'payment_gateway_id' => $gatewayId,
                'allowed_online_methods' => $policy,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            // ONLY Mandatory Other Fees immediately generate required charges & invoices!
            // Optional fees stay off mandatory debt until a parent chooses to pay them.
            if ($obligation === SchoolOtherFee::OBLIGATION_MANDATORY) {
                $students = $this->resolveStudentsForTargetScope($academicYearId, $targetScope, $targetIds);
                foreach ($students as $stu) {
                    $branchId = (int) ($stu->enrollments->first()?->branch_id ?? $defaultBranchId);
                    $charge = $this->billingService->createCharge(
                        'other_fee_mandatory',
                        "other_{$otherFee->id}_stu_{$stu->id}",
                        $stu->id,
                        null,
                        $billableItem->id,
                        [
                            'academic_year_id' => $academicYearId,
                            'branch_id' => $branchId,
                            'unit_amount' => $amount,
                            'currency_code' => $currency,
                            'created_by' => $actorId,
                            'bypass_module_check' => true,
                        ],
                    );
                    if ($charge !== null) {
                        $invoice = $this->billingService->createInvoice([
                            'branch_id' => $branchId,
                            'academic_year_id' => $academicYearId,
                            'student_id' => $stu->id,
                            'charge_ids' => [$charge->id],
                            'issue_immediately' => true,
                        ], $actorId);
                        $invoice->update([
                            'fee_pillar' => 'other_mandatory',
                            'school_other_fee_id' => $otherFee->id,
                            'payment_gateway_id' => $gatewayId,
                            'allowed_online_methods' => $policy,
                        ]);
                    }
                }
            }

            return $otherFee;
        });
    }

    /**
     * Atomically generate an official Charge + Invoice for an Optional Other Fee when a parent pays it.
     */
    public function materializeOptionalFeeInvoice(SchoolOtherFee $otherFee, Student $student, int $actorId): Invoice
    {
        $existing = Invoice::query()
            ->where('student_id', $student->id)
            ->where('school_other_fee_id', $otherFee->id)
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        $branchId = (int) ($student->enrollments()->latest('id')->value('branch_id')
            ?? $otherFee->branch_id
            ?? Branch::query()->orderByDesc('is_default')->value('id'));

        return DB::transaction(function () use ($otherFee, $student, $branchId, $actorId): Invoice {
            $charge = $this->billingService->createCharge(
                'other_fee_optional',
                "opt_{$otherFee->id}_stu_{$student->id}",
                $student->id,
                null,
                (int) $otherFee->billable_item_id,
                [
                    'academic_year_id' => $otherFee->academic_year_id,
                    'branch_id' => $branchId,
                    'unit_amount' => (string) $otherFee->amount,
                    'currency_code' => $otherFee->currency_code,
                    'created_by' => $actorId,
                    'bypass_module_check' => true,
                ],
            );

            $invoice = $this->billingService->createInvoice([
                'branch_id' => $branchId,
                'academic_year_id' => $otherFee->academic_year_id,
                'student_id' => $student->id,
                'charge_ids' => [$charge?->id],
                'issue_immediately' => true,
            ], $actorId);

            $invoice->update([
                'fee_pillar' => 'other_optional',
                'school_other_fee_id' => $otherFee->id,
                'payment_gateway_id' => $otherFee->payment_gateway_id,
                'allowed_online_methods' => $otherFee->allowed_online_methods,
            ]);

            return $invoice->fresh() ?? $invoice;
        });
    }

    /**
     * Quick Post-Issuance Discount on a student's Tuition Charge/Invoice —
     * atomically recalculates student account balance AND reduces remaining unpaid installments.
     *
     * @param  array{discount_type: 'fixed'|'percentage', value: string|float|int, reason?: string|null}  $data
     */
    public function applyQuickTuitionDiscount(Student $student, array $data, int $actorId): void
    {
        // F-3: Require explicit charge_id OR strictly match a single open tuition charge for the selected academic year.
        if (! empty($data['charge_id'])) {
            $charge = Charge::query()
                ->where('id', (int) $data['charge_id'])
                ->where('student_id', $student->id)
                ->where('remaining_amount', '>', 0)
                ->whereNotIn('status', [ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
                ->first();

            if ($charge === null) {
                throw ValidationException::withMessages([
                    'charge_id' => __('The selected charge was not found or has no remaining balance.'),
                ]);
            }
        } else {
            $academicYearId = ! empty($data['academic_year_id']) ? (int) $data['academic_year_id'] : null;
            $candidates = Charge::query()
                ->where('student_id', $student->id)
                ->where('remaining_amount', '>', 0)
                ->whereNotIn('status', [ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
                ->whereHas('billableItem.category', static fn ($q) => $q->whereRaw('LOWER(code) LIKE ?', ['%tuition%']))
                ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->get();

            if ($candidates->count() !== 1) {
                throw ValidationException::withMessages([
                    'charge_id' => $candidates->isEmpty()
                        ? __('No eligible unpaid tuition charge found for this student and academic year.')
                        : __('Multiple unpaid tuition charges exist; please specify the exact charge_id.'),
                ]);
            }
            $charge = $candidates->first();
        }

        $type = (string) $data['discount_type'];
        $rawVal = MoneyMath::normalize((string) $data['value']);
        $remaining = MoneyMath::normalize((string) $charge->remaining_amount);
        $discountStr = $type === 'percentage'
            ? MoneyMath::min($remaining, MoneyMath::percent($remaining, $rawVal))
            : MoneyMath::min($remaining, $rawVal);

        if (! MoneyMath::isPositive($discountStr)) {
            throw new \InvalidArgumentException(__('Discount amount must be greater than zero.'));
        }

        DB::transaction(function () use ($charge, $discountStr): void {
            $newDiscount = MoneyMath::add((string) $charge->discount_amount, $discountStr);
            $newFinal = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->final_amount, $discountStr));
            $newRemaining = MoneyMath::max('0.00', MoneyMath::sub((string) $charge->remaining_amount, $discountStr));

            // F-3: A charge reduced to 0.00 by discount with 0 paid is Discounted, NEVER Paid.
            $nextStatus = $charge->status;
            if (MoneyMath::isZero($newRemaining)) {
                $nextStatus = MoneyMath::isPositive((string) $charge->paid_amount)
                    ? ChargeStatus::Paid
                    : ChargeStatus::Discounted;
            }

            $charge->update([
                'discount_amount' => $newDiscount,
                'final_amount' => $newFinal,
                'remaining_amount' => $newRemaining,
                'status' => $nextStatus,
            ]);

            // Update linked Invoice totals
            $invoice = Invoice::query()
                ->whereHas('items', static fn ($q) => $q->where('charge_id', $charge->id))
                ->first();
            if ($invoice !== null) {
                $invOutstanding = MoneyMath::max('0.00', MoneyMath::sub((string) $invoice->outstanding_amount, $discountStr));
                $invoice->update([
                    'discount_total' => MoneyMath::add((string) $invoice->discount_total, $discountStr),
                    'total_amount' => MoneyMath::max('0.00', MoneyMath::sub((string) $invoice->total_amount, $discountStr)),
                    'outstanding_amount' => $invOutstanding,
                ]);

                // Reduce unpaid installments from last to first so scheduled totals stay exact
                $leftToDeduct = $discountStr;
                $unpaidInsts = Installment::query()
                    ->whereHas('plan', static fn ($q) => $q->where('invoice_id', $invoice->id))
                    ->where('remaining_amount', '>', 0)
                    ->orderByDesc('sequence_number')
                    ->get();

                foreach ($unpaidInsts as $inst) {
                    if (! MoneyMath::isPositive($leftToDeduct)) {
                        break;
                    }
                    $take = MoneyMath::min($leftToDeduct, (string) $inst->remaining_amount);
                    $nextRem = MoneyMath::sub((string) $inst->remaining_amount, $take);
                    $inst->update([
                        'amount_due' => MoneyMath::max('0.00', MoneyMath::sub((string) $inst->amount_due, $take)),
                        'remaining_amount' => $nextRem,
                        'status' => MoneyMath::isZero($nextRem) ? 'paid' : $inst->status,
                    ]);
                    $leftToDeduct = MoneyMath::sub($leftToDeduct, $take);
                }
            }

            if ($charge->financialAccount !== null) {
                $this->billingService->recalculateAccount($charge->financialAccount);
            }
        });
    }

    /**
     * @param  list<int>  $targetIds
     * @return Collection<int, Student>
     */
    private function resolveStudentsForTargetScope(int $academicYearId, string $scope, array $targetIds): Collection
    {
        if ($scope === 'specific_students') {
            return Student::query()
                ->with(['enrollments' => static fn ($q) => $q->where('academic_year_id', $academicYearId)->latest('id')])
                ->whereIn('id', $targetIds)
                ->get();
        }

        $query = Student::query()
            ->with(['enrollments' => static fn ($q) => $q->where('academic_year_id', $academicYearId)->latest('id')])
            ->whereHas('enrollments', static function ($q) use ($academicYearId, $scope, $targetIds): void {
                $q->where('academic_year_id', $academicYearId)
                    ->where('enrollment_status', EnrollmentStatus::Active);
                if ($scope === 'specific_grades' && $targetIds !== []) {
                    $q->whereIn('grade_level_id', $targetIds);
                }
            });

        return $query->get();
    }
}
