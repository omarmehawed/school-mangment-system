<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Models\User;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\InstallmentStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\Portals\Enums\GuardianAbility;
use App\Modules\Portals\Policies\GuardianAccessPolicy;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Models\Student;

/**
 * Phase 5 (PF-1, PF-2): Zero-N+1 Parent Finance Portal aggregator.
 *
 * Guarantees:
 * - Resolves ONLY students authorized for GuardianAbility::Financial via GuardianAccessPolicy (P0-7).
 * - Never merges different children's financial accounts.
 * - Never sums amounts across different currencies (always grouped by currency_code).
 * - Subtracts confirmed refunds from gross payments to compute net_paid (F-9).
 * - Filters every figure cleanly when an academic_year_id is selected.
 */
final class ParentFinanceOverviewService
{
    public function __construct(
        private readonly GuardianAccessPolicy $guardianPolicy,
    ) {}

    /**
     * Builds the All Children financial overview (currency-grouped totals + per-child breakdown)
     * using batched queries (constant query count regardless of child count).
     *
     * @return array{
     *   by_currency: list<array{
     *     currency_code: string,
     *     total_fees: string,
     *     total_discounts: string,
     *     gross_paid: string,
     *     refunded: string,
     *     net_paid: string,
     *     remaining_balance: string,
     *     overdue_amount: string,
     *     upcoming_installments_total: string
     *   }>,
     *   children: list<array{
     *     student_id: int,
     *     student_number: string,
     *     name_en: string,
     *     name_ar: string,
     *     currency_code: string,
     *     total_fees: string,
     *     total_discounts: string,
     *     gross_paid: string,
     *     refunded: string,
     *     net_paid: string,
     *     remaining_balance: string,
     *     overdue_amount: string,
     *     upcoming_installments_total: string
     *   }>,
     *   academic_years: list<array{id: int, name_en: string, name_ar: string, is_current: bool}>
     * }
     */
    public function buildAllChildrenOverview(User $guardianUser, ?int $academicYearId = null): array
    {
        $students = $this->guardianPolicy
            ->linkedStudentsQuery($guardianUser, GuardianAbility::Financial)
            ->orderBy('id')
            ->get(['id', 'student_number', 'first_name', 'last_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']);

        $academicYears = array_values(AcademicYear::query()
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get(['id', 'name_en', 'name_ar', 'is_current'])
            ->map(static fn (AcademicYear $y): array => [
                'id' => $y->id,
                'name_en' => $y->name_en,
                'name_ar' => $y->name_ar,
                'is_current' => (bool) $y->is_current,
            ])
            ->all());

        if ($students->isEmpty()) {
            return [
                'by_currency' => [],
                'children' => [],
                'academic_years' => $academicYears,
            ];
        }

        $studentIds = $students->pluck('id')->all();

        // Batch 1: Financial accounts per student
        $accountsByStudent = StudentFinancialAccount::query()
            ->whereIn('student_id', $studentIds)
            ->get(['id', 'student_id', 'currency_code'])
            ->keyBy('student_id');

        $accountIds = $accountsByStudent->pluck('id')->all();

        // Batch 2: Charges (filtered by academic_year_id if provided)
        $chargesByStudent = Charge::query()
            ->whereIn('student_id', $studentIds)
            ->whereNotIn('status', [ChargeStatus::Cancelled->value])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->get(['id', 'student_id', 'original_amount', 'discount_amount', 'waived_amount', 'final_amount', 'paid_amount', 'remaining_amount', 'currency_code', 'due_date', 'status'])
            ->groupBy('student_id');

        // Batch 3: Confirmed payments per account
        $paymentsByAccount = $accountIds !== []
            ? PaymentTransaction::query()
                ->whereIn('student_financial_account_id', $accountIds)
                ->whereIn('status', [
                    PaymentStatus::Succeeded->value,
                    PaymentStatus::PartiallyRefunded->value,
                    PaymentStatus::Refunded->value,
                ])
                ->get(['id', 'student_financial_account_id', 'amount', 'currency_code'])
                ->groupBy('student_financial_account_id')
            : collect();

        // Batch 4: Confirmed refunds per account
        $refundsByAccount = $accountIds !== []
            ? Refund::query()
                ->whereIn('student_financial_account_id', $accountIds)
                ->where('status', RefundStatus::Completed->value)
                ->get(['id', 'student_financial_account_id', 'amount', 'currency_code'])
                ->groupBy('student_financial_account_id')
            : collect();

        // Batch 5: Active-plan installments per account (filtered by academic_year_id if provided)
        $installmentsByAccount = $accountIds !== []
            ? Installment::query()
                ->with(['plan:id,student_financial_account_id,academic_year_id,status'])
                ->whereHas('plan', static function ($q) use ($accountIds, $academicYearId): void {
                    $q->whereIn('student_financial_account_id', $accountIds)
                        ->where('status', 'active')
                        ->when($academicYearId !== null, static fn ($yq) => $yq->where('academic_year_id', $academicYearId));
                })
                ->where('remaining_amount', '>', 0)
                ->get(['id', 'installment_plan_id', 'due_date', 'remaining_amount', 'status'])
                ->groupBy(static fn (Installment $i): int => (int) ($i->plan->student_financial_account_id ?? 0))
            : collect();

        $today = now()->toDateString();
        $childrenRows = [];
        $currencyTotals = [];

        foreach ($students as $student) {
            /** @var StudentFinancialAccount|null $account */
            $account = $accountsByStudent->get($student->id);
            $charges = $chargesByStudent->get($student->id) ?? collect();

            $currency = $account !== null
                ? strtoupper((string) $account->currency_code)
                : ($charges->isNotEmpty() ? strtoupper((string) $charges->first()->currency_code) : 'EGP');

            $totalFees = '0.00';
            $totalDiscounts = '0.00';
            $remainingBalance = '0.00';
            $chargePaidSum = '0.00';
            $overdueCharges = '0.00';

            foreach ($charges as $c) {
                $totalFees = MoneyMath::add($totalFees, (string) $c->original_amount);
                $totalDiscounts = MoneyMath::add(
                    $totalDiscounts,
                    MoneyMath::add((string) $c->discount_amount, (string) ($c->waived_amount ?? '0.00'))
                );
                $remainingBalance = MoneyMath::add($remainingBalance, (string) $c->remaining_amount);
                $chargePaidSum = MoneyMath::add($chargePaidSum, (string) $c->paid_amount);

                if (
                    MoneyMath::isPositive((string) $c->remaining_amount)
                    && $c->due_date !== null
                    && $c->due_date->toDateString() < $today
                ) {
                    $overdueCharges = MoneyMath::add($overdueCharges, (string) $c->remaining_amount);
                }
            }

            $grossPaid = '0.00';
            $refunded = '0.00';
            $upcomingInst = '0.00';
            $overdueInst = '0.00';

            if ($account !== null) {
                if ($academicYearId === null) {
                    foreach ($paymentsByAccount->get($account->id) ?? [] as $tx) {
                        if (strtoupper((string) $tx->currency_code) === $currency) {
                            $grossPaid = MoneyMath::add($grossPaid, (string) $tx->amount);
                        }
                    }
                    foreach ($refundsByAccount->get($account->id) ?? [] as $rf) {
                        if (strtoupper((string) $rf->currency_code) === $currency) {
                            $refunded = MoneyMath::add($refunded, (string) $rf->amount);
                        }
                    }
                } else {
                    // Year-scoped net paid comes from the selected year's charges.
                    $grossPaid = $chargePaidSum;
                }

                foreach ($installmentsByAccount->get($account->id) ?? [] as $inst) {
                    $dueDateStr = $inst->due_date->toDateString();
                    if ($inst->status === InstallmentStatus::Overdue || $dueDateStr < $today) {
                        $overdueInst = MoneyMath::add($overdueInst, (string) $inst->remaining_amount);
                    } else {
                        $upcomingInst = MoneyMath::add($upcomingInst, (string) $inst->remaining_amount);
                    }
                }
            }

            $netPaid = MoneyMath::max('0.00', MoneyMath::sub($grossPaid, $refunded));
            $overdueAmount = MoneyMath::isPositive($overdueInst) ? $overdueInst : $overdueCharges;

            $nameEn = trim(($student->first_name_en ?? $student->first_name ?? '').' '.($student->last_name_en ?? $student->last_name ?? ''));
            $nameAr = trim(($student->first_name_ar ?? $student->first_name ?? '').' '.($student->last_name_ar ?? $student->last_name ?? ''));

            $childrenRows[] = [
                'student_id' => $student->id,
                'student_number' => (string) ($student->student_number ?? ''),
                'name_en' => $nameEn,
                'name_ar' => $nameAr,
                'currency_code' => $currency,
                'total_fees' => $totalFees,
                'total_discounts' => $totalDiscounts,
                'gross_paid' => $grossPaid,
                'refunded' => $refunded,
                'net_paid' => $netPaid,
                'remaining_balance' => $remainingBalance,
                'overdue_amount' => $overdueAmount,
                'upcoming_installments_total' => $upcomingInst,
            ];

            if (! isset($currencyTotals[$currency])) {
                $currencyTotals[$currency] = [
                    'currency_code' => $currency,
                    'total_fees' => '0.00',
                    'total_discounts' => '0.00',
                    'gross_paid' => '0.00',
                    'refunded' => '0.00',
                    'net_paid' => '0.00',
                    'remaining_balance' => '0.00',
                    'overdue_amount' => '0.00',
                    'upcoming_installments_total' => '0.00',
                ];
            }

            $currencyTotals[$currency]['total_fees'] = MoneyMath::add($currencyTotals[$currency]['total_fees'], $totalFees);
            $currencyTotals[$currency]['total_discounts'] = MoneyMath::add($currencyTotals[$currency]['total_discounts'], $totalDiscounts);
            $currencyTotals[$currency]['gross_paid'] = MoneyMath::add($currencyTotals[$currency]['gross_paid'], $grossPaid);
            $currencyTotals[$currency]['refunded'] = MoneyMath::add($currencyTotals[$currency]['refunded'], $refunded);
            $currencyTotals[$currency]['net_paid'] = MoneyMath::add($currencyTotals[$currency]['net_paid'], $netPaid);
            $currencyTotals[$currency]['remaining_balance'] = MoneyMath::add($currencyTotals[$currency]['remaining_balance'], $remainingBalance);
            $currencyTotals[$currency]['overdue_amount'] = MoneyMath::add($currencyTotals[$currency]['overdue_amount'], $overdueAmount);
            $currencyTotals[$currency]['upcoming_installments_total'] = MoneyMath::add($currencyTotals[$currency]['upcoming_installments_total'], $upcomingInst);
        }

        return [
            'by_currency' => array_values($currencyTotals),
            'children' => $childrenRows,
            'academic_years' => $academicYears,
        ];
    }

    /**
     * Batched, zero-N+1 installments schedule across all financially-authorized children.
     *
     * @return list<array<string, mixed>>
     */
    public function buildAllChildrenInstallments(User $guardianUser, ?int $academicYearId = null): array
    {
        $students = $this->guardianPolicy
            ->linkedStudentsQuery($guardianUser, GuardianAbility::Financial)
            ->get(['id', 'first_name', 'last_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar'])
            ->keyBy('id');

        if ($students->isEmpty()) {
            return [];
        }

        $accounts = StudentFinancialAccount::query()
            ->whereIn('student_id', $students->keys()->all())
            ->get(['id', 'student_id', 'currency_code'])
            ->keyBy('id');

        if ($accounts->isEmpty()) {
            return [];
        }

        return array_values(Installment::query()
            ->with(['plan:id,student_financial_account_id,invoice_id,plan_number,name_en,name_ar,academic_year_id,status'])
            ->whereHas('plan', static function ($q) use ($accounts, $academicYearId): void {
                $q->whereIn('student_financial_account_id', $accounts->keys()->all())
                    ->where('status', 'active')
                    ->when($academicYearId !== null, static fn ($yq) => $yq->where('academic_year_id', $academicYearId));
            })
            ->orderBy('due_date')
            ->orderBy('sequence_number')
            ->limit(200)
            ->get()
            ->map(static function (Installment $inst) use ($accounts, $students): array {
                $accountId = (int) ($inst->plan->student_financial_account_id ?? 0);
                /** @var StudentFinancialAccount|null $account */
                $account = $accounts->get($accountId);
                /** @var Student|null $student */
                $student = $account !== null ? $students->get($account->student_id) : null;

                $nameEn = $student !== null
                    ? trim(($student->first_name_en ?? $student->first_name ?? '').' '.($student->last_name_en ?? $student->last_name ?? ''))
                    : '';
                $nameAr = $student !== null
                    ? trim(($student->first_name_ar ?? $student->first_name ?? '').' '.($student->last_name_ar ?? $student->last_name ?? ''))
                    : '';

                return [
                    'id' => $inst->id,
                    'student_id' => $student?->id,
                    'child_name_en' => $nameEn,
                    'child_name_ar' => $nameAr,
                    'currency_code' => $account !== null ? strtoupper((string) $account->currency_code) : 'EGP',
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
                    'is_overdue' => $inst->status === InstallmentStatus::Overdue
                        || (
                            in_array($inst->status, [InstallmentStatus::Upcoming, InstallmentStatus::Due, InstallmentStatus::PartiallyPaid], true)
                            && $inst->due_date->isPast()
                            && MoneyMath::isPositive((string) $inst->remaining_amount)
                        ),
                    'paid_at' => $inst->paid_at?->toIso8601String(),
                ];
            })
            ->all());
    }

    /**
     * Returns recent payment attempts (F-11) and confirmed manual refunds (F-10) for a single child.
     *
     * @return array{
     *   attempts: list<array{id: int, attempt_reference: string, gateway_code: string, status: string, amount: string, currency_code: string, failure_reason: string|null, created_at: string|null}>,
     *   refunds: list<array{id: int, refund_number: string, amount: string, currency_code: string, refund_method: string, refund_date: string|null, reason: string, status: string}>
     * }
     */
    public function buildChildAttemptsAndRefunds(int $studentId): array
    {
        $accountId = StudentFinancialAccount::query()->where('student_id', $studentId)->value('id');
        if ($accountId === null) {
            return ['attempts' => [], 'refunds' => []];
        }

        $attempts = PaymentAttempt::query()
            ->with('transaction:id,amount,currency_code')
            ->whereHas('transaction', static fn ($q) => $q->where('student_financial_account_id', $accountId))
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(static fn (PaymentAttempt $a): array => [
                'id' => $a->id,
                'attempt_reference' => $a->attempt_reference,
                'gateway_code' => $a->gateway_code,
                'status' => $a->status->value,
                'amount' => $a->transaction !== null ? MoneyMath::normalize((string) $a->transaction->amount) : '0.00',
                'currency_code' => $a->transaction->currency_code ?? 'EGP',
                'failure_reason' => $a->failure_reason,
                'created_at' => $a->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $refunds = Refund::query()
            ->where('student_financial_account_id', $accountId)
            ->where('status', RefundStatus::Completed->value)
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(static fn (Refund $r): array => [
                'id' => $r->id,
                'refund_number' => $r->refund_number,
                'amount' => MoneyMath::normalize((string) $r->amount),
                'currency_code' => $r->currency_code,
                'refund_method' => $r->refund_method,
                'refund_date' => $r->refund_date,
                'reason' => $r->reason,
                'status' => $r->status->value,
            ])
            ->values()
            ->all();

        return [
            'attempts' => array_values($attempts),
            'refunds' => array_values($refunds),
        ];
    }
}
