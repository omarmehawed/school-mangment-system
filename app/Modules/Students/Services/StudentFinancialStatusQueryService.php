<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 8 (SA-1): Year-scoped financial status filtering and batched status computation
 * for the Student Directory.
 *
 * Statuses:
 * - paid_in_full: has account + charges in selected year, remaining <= 0, paid > 0
 * - settled:      has account + charges in selected year, remaining <= 0, paid <= 0 (settled by discount/waiver)
 * - overdue:      has account + remaining > 0 in selected year AND at least one overdue installment or overdue charge
 * - outstanding:  has account + remaining > 0 in selected year, nothing overdue
 * - no_charges:   has account, no active charges in selected year
 * - no_account:   no financial account record at all
 */
final class StudentFinancialStatusQueryService
{
    public const STATUS_PAID_IN_FULL = 'paid_in_full';

    public const STATUS_SETTLED = 'settled';

    public const STATUS_OUTSTANDING = 'outstanding';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_NO_CHARGES = 'no_charges';

    public const STATUS_NO_ACCOUNT = 'no_account';

    /**
     * Applies the selected-year financial status filter to a Student query builder.
     *
     * @param  Builder<Student>  $query
     */
    public function applyFilter(
        Builder $query,
        string $filter,
        ?int $academicYearId = null,
        ?int $unpaidCategoryId = null,
    ): void {
        if ($filter === '' || $filter === 'all') {
            return;
        }

        if (! Schema::hasTable('student_financial_accounts') || ! Schema::hasTable('charges')) {
            return;
        }

        // Normalize legacy filter aliases
        $normalized = match ($filter) {
            'fully_paid' => self::STATUS_PAID_IN_FULL,
            'unpaid_balance' => self::STATUS_OUTSTANDING,
            'overdue_installment' => self::STATUS_OVERDUE,
            default => $filter,
        };

        $today = now()->toDateString();

        if ($normalized === self::STATUS_NO_ACCOUNT) {
            $query->whereNotExists(static function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('student_financial_accounts')
                    ->whereColumn('student_financial_accounts.student_id', 'students.id');
            });

            return;
        }

        if ($normalized === self::STATUS_NO_CHARGES) {
            $query->whereExists(static function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('student_financial_accounts')
                    ->whereColumn('student_financial_accounts.student_id', 'students.id');
            })->whereNotExists(static function ($sub) use ($academicYearId): void {
                $sub->select(DB::raw(1))
                    ->from('charges')
                    ->whereColumn('charges.student_id', 'students.id')
                    ->whereNotIn('charges.status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value])
                    ->when($academicYearId !== null, static fn ($q) => $q->where('charges.academic_year_id', $academicYearId));
            });

            return;
        }

        if ($normalized === self::STATUS_PAID_IN_FULL) {
            $studentIds = DB::table('charges')
                ->join('student_financial_accounts', 'student_financial_accounts.student_id', '=', 'charges.student_id')
                ->whereNotIn('charges.status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value])
                ->when($academicYearId !== null, static fn ($q) => $q->where('charges.academic_year_id', $academicYearId))
                ->groupBy('charges.student_id')
                ->havingRaw('SUM(charges.remaining_amount) <= 0 AND SUM(charges.paid_amount) > 0')
                ->pluck('charges.student_id')
                ->all();

            $query->whereIn('students.id', $studentIds !== [] ? $studentIds : [-1]);

            return;
        }

        if ($normalized === self::STATUS_SETTLED) {
            $studentIds = DB::table('charges')
                ->join('student_financial_accounts', 'student_financial_accounts.student_id', '=', 'charges.student_id')
                ->whereNotIn('charges.status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value])
                ->when($academicYearId !== null, static fn ($q) => $q->where('charges.academic_year_id', $academicYearId))
                ->groupBy('charges.student_id')
                ->havingRaw('SUM(charges.remaining_amount) <= 0 AND SUM(charges.paid_amount) <= 0 AND (SUM(charges.discount_amount) + SUM(COALESCE(charges.waived_amount, 0))) > 0')
                ->pluck('charges.student_id')
                ->all();

            $query->whereIn('students.id', $studentIds !== [] ? $studentIds : [-1]);

            return;
        }

        if ($normalized === self::STATUS_OVERDUE) {
            $overdueIds = $this->overdueStudentIds($academicYearId, $today);
            $query->whereIn('students.id', $overdueIds !== [] ? $overdueIds : [-1]);

            return;
        }

        if ($normalized === self::STATUS_OUTSTANDING) {
            $unpaidIds = DB::table('charges')
                ->whereNotIn('status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value])
                ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->where('remaining_amount', '>', 0)
                ->distinct()
                ->pluck('student_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            if ($filter === 'unpaid_balance') {
                // Legacy alias: any student with remaining > 0 in the selected year
                $query->whereIn('students.id', $unpaidIds !== [] ? $unpaidIds : [-1]);

                return;
            }

            // Strict SA-1 "outstanding": remaining > 0 AND nothing overdue
            $overdueIds = $this->overdueStudentIds($academicYearId, $today);
            $outstandingOnly = array_values(array_diff($unpaidIds, $overdueIds));
            $query->whereIn('students.id', $outstandingOnly !== [] ? $outstandingOnly : [-1]);

            return;
        }

        if ($normalized === 'unpaid_category' && $unpaidCategoryId !== null) {
            $studentIds = Charge::query()
                ->where('remaining_amount', '>', 0)
                ->whereNotIn('status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value, ChargeStatus::Waived->value])
                ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->whereHas('billableItem', static fn ($iq) => $iq->where('billable_category_id', $unpaidCategoryId))
                ->distinct()
                ->pluck('student_id')
                ->all();

            $query->whereIn('students.id', $studentIds !== [] ? $studentIds : [-1]);
        }
    }

    /**
     * Batched zero-N+1 financial status resolution for a page of student IDs in the selected academic year.
     *
     * @param  list<int>  $studentIds
     * @return array<int, string>
     */
    public function resolveStatusesForStudents(array $studentIds, ?int $academicYearId = null): array
    {
        if ($studentIds === [] || ! Schema::hasTable('student_financial_accounts') || ! Schema::hasTable('charges')) {
            return [];
        }

        $accountStudentIds = StudentFinancialAccount::query()
            ->whereIn('student_id', $studentIds)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip();

        $chargeAggs = DB::table('charges')
            ->selectRaw('student_id, COUNT(*) as cnt, SUM(remaining_amount) as rem, SUM(paid_amount) as paid, SUM(discount_amount) as disc, SUM(COALESCE(waived_amount, 0)) as waived')
            ->whereIn('student_id', $studentIds)
            ->whereNotIn('status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        $overdueSet = array_flip($this->overdueStudentIds($academicYearId, now()->toDateString(), $studentIds));

        $result = [];
        foreach ($studentIds as $sid) {
            if (! $accountStudentIds->has($sid)) {
                $result[$sid] = self::STATUS_NO_ACCOUNT;

                continue;
            }

            $agg = $chargeAggs->get($sid);
            if ($agg === null || (int) $agg->cnt === 0) {
                $result[$sid] = self::STATUS_NO_CHARGES;

                continue;
            }

            if ((float) $agg->rem > 0.0001) {
                $result[$sid] = isset($overdueSet[$sid]) ? self::STATUS_OVERDUE : self::STATUS_OUTSTANDING;

                continue;
            }

            if ((float) $agg->paid > 0.0001) {
                $result[$sid] = self::STATUS_PAID_IN_FULL;
            } else {
                $result[$sid] = self::STATUS_SETTLED;
            }
        }

        return $result;
    }

    /**
     * @param  list<int>|null  $onlyStudentIds
     * @return list<int>
     */
    private function overdueStudentIds(?int $academicYearId, string $today, ?array $onlyStudentIds = null): array
    {
        $overdueFromCharges = DB::table('charges')
            ->whereNotIn('status', [ChargeStatus::Draft->value, ChargeStatus::Cancelled->value])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($onlyStudentIds !== null, static fn ($q) => $q->whereIn('student_id', $onlyStudentIds))
            ->where('remaining_amount', '>', 0)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->distinct()
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $overdueFromInstallments = [];
        if (Schema::hasTable('installments') && Schema::hasTable('installment_plans')) {
            $overdueFromInstallments = Installment::query()
                ->join('installment_plans', 'installment_plans.id', '=', 'installments.installment_plan_id')
                ->join('student_financial_accounts', 'student_financial_accounts.id', '=', 'installment_plans.student_financial_account_id')
                ->where('installment_plans.status', 'active')
                ->when($academicYearId !== null, static fn ($q) => $q->where('installment_plans.academic_year_id', $academicYearId))
                ->when($onlyStudentIds !== null, static fn ($q) => $q->whereIn('student_financial_accounts.student_id', $onlyStudentIds))
                ->where('installments.remaining_amount', '>', 0)
                ->where(static fn ($sq) => $sq->where('installments.status', InstallmentStatus::Overdue->value)->orWhereDate('installments.due_date', '<', $today))
                ->distinct()
                ->pluck('student_financial_accounts.student_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        return array_values(array_unique(array_merge($overdueFromCharges, $overdueFromInstallments)));
    }
}
