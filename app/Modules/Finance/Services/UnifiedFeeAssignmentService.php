<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Enums\DiscountType;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UnifiedFeeAssignmentService
{
    public function __construct(
        private readonly FinanceBillingService $billingService,
        private readonly PriceResolutionService $priceResolution,
    ) {}

    /**
     * Atomically assigns fees (Charge + optional Discount + Invoice + optional InstallmentPlan)
     * to either a single student or all active enrolled students in a Grade Level (and optional Class).
     *
     * @param  array{
     *     scope: 'single'|'grade',
     *     student_id?: ?int,
     *     grade_level_id?: ?int,
     *     school_class_id?: ?int,
     *     academic_year_id: int,
     *     branch_id?: ?int,
     *     billable_item_id: int,
     *     override_amount?: ?string,
     *     due_date?: ?string,
     *     discount_mode?: 'none'|'rule'|'custom',
     *     discount_id?: ?int,
     *     custom_discount_type?: 'fixed'|'percentage'|null,
     *     custom_discount_value?: ?string,
     *     discount_reason?: ?string,
     *     payment_plan?: 'full'|'installments',
     *     installment_count?: ?int,
     *     first_due_date?: ?string,
     *     interval_days?: ?int,
     *     notes?: ?string,
     * }  $payload
     * @return array{billed_count: int, skipped_count: int, invoices: list<Invoice>}
     */
    public function assignFees(array $payload, int $actorId): array
    {
        $academicYearId = (int) $payload['academic_year_id'];
        $billableItem = BillableItem::query()->findOrFail((int) $payload['billable_item_id']);
        $defaultBranchId = isset($payload['branch_id']) && is_numeric($payload['branch_id'])
            ? (int) $payload['branch_id']
            : (int) Branch::query()->orderByDesc('is_default')->value('id');
        $currency = FinanceCurrency::defaultCode();

        $targets = $this->resolveTargets($payload, $academicYearId, $defaultBranchId);

        $billedCount = 0;
        $skippedCount = 0;
        /** @var list<Invoice> $invoices */
        $invoices = [];

        foreach ($targets as $target) {
            /** @var Student $student */
            $student = $target['student'];
            $branchId = (int) $target['branch_id'];
            $gradeLevelId = $target['grade_level_id'];
            $enrollmentId = $target['enrollment_id'];

            // Guardrail #2: Bulk billing idempotency — skip if already billed for same item + year (ignoring cancelled/waived)
            if ($payload['scope'] === 'grade') {
                $alreadyBilled = Charge::query()
                    ->where('student_id', $student->id)
                    ->where('billable_item_id', $billableItem->id)
                    ->where('academic_year_id', $academicYearId)
                    ->whereNotIn('status', [ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
                    ->exists();

                if ($alreadyBilled) {
                    $skippedCount++;

                    continue;
                }
            }

            // Resolve amount: admin override or Grade Price List lookup
            $unitAmount = null;
            if (isset($payload['override_amount']) && is_numeric($payload['override_amount']) && MoneyMath::isPositive((string) $payload['override_amount'])) {
                $unitAmount = MoneyMath::normalize((string) $payload['override_amount']);
            } else {
                $resolved = $this->priceResolution->resolve($billableItem->id, [
                    'academic_year_id' => $academicYearId,
                    'branch_id' => $branchId,
                    'grade_level_id' => $gradeLevelId,
                ]);
                if ($resolved['resolved'] && $resolved['price'] !== null) {
                    $unitAmount = $resolved['price'];
                }
            }

            if ($unitAmount === null || ! MoneyMath::isPositive($unitAmount)) {
                throw new \RuntimeException(
                    __('No price found for :item. Please set a grade price or enter a custom amount.', [
                        'item' => $billableItem->name_en,
                    ])
                );
            }

            // Guardrail #4: Validate inline fixed discount does not exceed charge amount
            $discountMode = $payload['discount_mode'] ?? 'none';
            if (
                $discountMode === 'custom'
                && ($payload['custom_discount_type'] ?? null) === 'fixed'
                && isset($payload['custom_discount_value'])
                && is_numeric($payload['custom_discount_value'])
                && MoneyMath::cmp((string) $payload['custom_discount_value'], $unitAmount) > 0
            ) {
                throw new \InvalidArgumentException(__('Fixed discount cannot exceed the fee amount.'));
            }

            $invoice = DB::transaction(function () use (
                $student,
                $branchId,
                $academicYearId,
                $enrollmentId,
                $billableItem,
                $unitAmount,
                $currency,
                $payload,
                $discountMode,
                $actorId,
            ): Invoice {
                $sourceId = 'unified_'.Str::uuid()->toString();

                $charge = $this->billingService->createCharge(
                    sourceType: 'unified_fee_assignment',
                    sourceId: $sourceId,
                    studentId: $student->id,
                    guardianId: null,
                    billableItemId: $billableItem->id,
                    context: [
                        'academic_year_id' => $academicYearId,
                        'branch_id' => $branchId,
                        'student_enrollment_id' => $enrollmentId,
                        'quantity' => 1,
                        'unit_amount' => $unitAmount,
                        'currency_code' => $currency,
                        'due_date' => $payload['due_date'] ?? null,
                        'created_by' => $actorId,
                        'bypass_module_check' => true,
                    ],
                );

                if ($charge === null) {
                    throw new \RuntimeException('Failed to create fee charge.');
                }

                // Apply optional discount (rule or inline custom)
                if ($discountMode === 'rule' && ! empty($payload['discount_id'])) {
                    $discount = Discount::query()->findOrFail((int) $payload['discount_id']);
                    $this->billingService->applyDiscount($charge, $discount, $actorId, $payload['discount_reason'] ?? null);
                    $charge = $charge->fresh() ?? $charge;
                } elseif (
                    $discountMode === 'custom'
                    && ! empty($payload['custom_discount_type'])
                    && isset($payload['custom_discount_value'])
                    && is_numeric($payload['custom_discount_value'])
                    && MoneyMath::isPositive((string) $payload['custom_discount_value'])
                ) {
                    $this->applyInlineCustomDiscount(
                        $charge,
                        (string) $payload['custom_discount_type'],
                        (string) $payload['custom_discount_value'],
                        $actorId,
                        $payload['discount_reason'] ?? null,
                    );
                    $charge = $charge->fresh() ?? $charge;
                }

                $invoice = $this->billingService->createInvoice([
                    'branch_id' => $branchId,
                    'academic_year_id' => $academicYearId,
                    'student_id' => $student->id,
                    'charge_ids' => [$charge->id],
                    'due_date' => $payload['due_date'] ?? ($payload['first_due_date'] ?? null),
                    'notes' => $payload['notes'] ?? null,
                    'issue_immediately' => true,
                ], $actorId);

                if (! empty($payload['payment_gateway_id']) || ! empty($payload['allowed_online_methods'])) {
                    $invoice->update([
                        'payment_gateway_id' => ! empty($payload['payment_gateway_id']) ? (int) $payload['payment_gateway_id'] : null,
                        'allowed_online_methods' => ! empty($payload['allowed_online_methods']) ? (string) $payload['allowed_online_methods'] : null,
                    ]);
                }

                // Optional inline Installment Plan (Guardrail #3: exact MoneyMath split with remainder on last installment)
                if (
                    ($payload['payment_plan'] ?? 'full') === 'installments'
                    && MoneyMath::isPositive((string) $charge->final_amount)
                    && $charge->student_financial_account_id !== null
                ) {
                    $count = max(2, min(24, (int) ($payload['installment_count'] ?? 3)));
                    $firstDueDate = ! empty($payload['first_due_date'])
                        ? (string) $payload['first_due_date']
                        : now()->toDateString();
                    $intervalDays = max(1, (int) ($payload['interval_days'] ?? 30));

                    $this->billingService->createInstallmentPlan([
                        'student_financial_account_id' => $charge->student_financial_account_id,
                        'invoice_id' => $invoice->id,
                        'charge_id' => $charge->id,
                        'academic_year_id' => $academicYearId,
                        'name_en' => "{$billableItem->name_en} ({$count} Installments)",
                        'name_ar' => "{$billableItem->name_ar} ({$count} أقساط)",
                        'total_planned_amount' => MoneyMath::normalize((string) $charge->final_amount),
                        'installment_count' => $count,
                        'first_due_date' => $firstDueDate,
                        'interval_days' => $intervalDays,
                        'grace_period_days' => 0,
                    ], $actorId);
                }

                return $invoice;
            });

            $invoices[] = $invoice;
            $billedCount++;
        }

        return [
            'billed_count' => $billedCount,
            'skipped_count' => $skippedCount,
            'invoices' => $invoices,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return Collection<int, array{student: Student, branch_id: int, grade_level_id: ?int, enrollment_id: ?int}>
     */
    private function resolveTargets(array $payload, int $academicYearId, int $defaultBranchId): Collection
    {
        if ($payload['scope'] === 'single') {
            $student = Student::query()->findOrFail((int) $payload['student_id']);
            $enrollment = StudentEnrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $academicYearId)
                ->orderByDesc('id')
                ->first()
                ?? StudentEnrollment::query()->where('student_id', $student->id)->orderByDesc('id')->first();

            return collect([[
                'student' => $student,
                'branch_id' => (int) ($enrollment?->branch_id ?? $defaultBranchId),
                'grade_level_id' => $enrollment?->grade_level_id,
                'enrollment_id' => $enrollment?->id,
            ]]);
        }

        $gradeLevelId = (int) $payload['grade_level_id'];
        GradeLevel::query()->findOrFail($gradeLevelId);

        $enrollments = StudentEnrollment::query()
            ->with('student')
            ->where('academic_year_id', $academicYearId)
            ->where('grade_level_id', $gradeLevelId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->when(! empty($payload['school_class_id']), static fn ($q) => $q->where('school_class_id', (int) $payload['school_class_id']))
            ->when(! empty($payload['branch_id']), static fn ($q) => $q->where('branch_id', (int) $payload['branch_id']))
            ->get()
            ->unique('student_id');

        return $enrollments
            ->filter(static fn (StudentEnrollment $e): bool => $e->student !== null)
            ->map(static fn (StudentEnrollment $e): array => [
                'student' => $e->student,
                'branch_id' => (int) ($e->branch_id ?? $defaultBranchId),
                'grade_level_id' => $e->grade_level_id,
                'enrollment_id' => $e->id,
            ])
            ->values();
    }

    private function applyInlineCustomDiscount(
        Charge $charge,
        string $type,
        string $value,
        int $actorId,
        ?string $reason,
    ): void {
        $discountType = $type === 'percentage' ? DiscountType::Percentage : DiscountType::Fixed;
        $rawCalculated = $discountType === DiscountType::Percentage
            ? MoneyMath::percent((string) $charge->original_amount, $value)
            : MoneyMath::normalize($value);

        // Guardrail #4: Clamp strictly to [0.00, charge.original_amount]
        $cappedAmount = MoneyMath::min(MoneyMath::max('0.00', $rawCalculated), (string) $charge->original_amount);

        if (! MoneyMath::isPositive($cappedAmount)) {
            return;
        }

        $inlineRule = Discount::query()->firstOrCreate(
            ['code' => 'CUSTOM-INLINE'],
            [
                'name_en' => 'Custom Inline Discount',
                'name_ar' => 'خصم مخصص مباشر',
                'discount_type' => DiscountType::Fixed,
                'value' => '0.00',
                'is_stackable' => true,
                'requires_approval' => false,
                'is_active' => true,
            ],
        );

        ChargeDiscount::query()->create([
            'charge_id' => $charge->id,
            'discount_id' => $inlineRule->id,
            'discount_name_en_snapshot' => $reason ?: 'Custom Discount',
            'discount_name_ar_snapshot' => $reason ?: 'خصم مخصص',
            'discount_type_snapshot' => $discountType,
            'value_snapshot' => MoneyMath::normalize($value),
            'calculated_amount' => $cappedAmount,
            'status' => DiscountStatus::Approved,
            'reason' => $reason,
            'requested_by' => $actorId,
            'approved_by' => $actorId,
            'approved_at' => now(),
        ]);

        $this->billingService->recalculateChargeDiscounts($charge);
    }
}
