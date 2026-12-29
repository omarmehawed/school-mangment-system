<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\MoneyMath;

/**
 * F-6, F-9 & F-13: Single authoritative MoneyMath totals model.
 *
 * - Never sums across different currencies (always grouped by currency_code).
 * - Separates gross_paid, refunded (confirmed/completed only), net_paid, allocated, and unallocated/credit.
 * - Produces per-branch outstanding charge breakdown (flagging previous-branch balances per Decision D8).
 */
final class AccountTotalsService
{
    /**
     * @return array<string, array{
     *   currency_code: string,
     *   gross_paid: string,
     *   refunded: string,
     *   net_paid: string,
     *   allocated: string,
     *   unallocated: string
     * }>
     */
    public function paymentTotalsByCurrency(StudentFinancialAccount $account): array
    {
        $payments = PaymentTransaction::query()
            ->where('student_financial_account_id', $account->id)
            ->whereIn('status', [
                PaymentStatus::Succeeded->value,
                PaymentStatus::PartiallyRefunded->value,
                PaymentStatus::Refunded->value,
            ])
            ->get(['id', 'currency_code', 'amount', 'allocated_amount', 'refunded_amount']);

        $confirmedRefundsByCurrency = Refund::query()
            ->where('student_financial_account_id', $account->id)
            ->where('status', RefundStatus::Completed->value)
            ->get(['currency_code', 'amount'])
            ->groupBy(static fn (Refund $r): string => strtoupper((string) $r->currency_code));

        $result = [];
        foreach ($payments as $tx) {
            $ccy = strtoupper((string) $tx->currency_code);
            if (! isset($result[$ccy])) {
                $result[$ccy] = [
                    'currency_code' => $ccy,
                    'gross_paid' => '0.00',
                    'refunded' => '0.00',
                    'net_paid' => '0.00',
                    'allocated' => '0.00',
                    'unallocated' => '0.00',
                ];
            }

            $result[$ccy]['gross_paid'] = MoneyMath::add($result[$ccy]['gross_paid'], (string) $tx->amount);
            $result[$ccy]['allocated'] = MoneyMath::add($result[$ccy]['allocated'], (string) $tx->allocated_amount);
        }

        foreach ($confirmedRefundsByCurrency as $ccy => $refunds) {
            if (! isset($result[$ccy])) {
                $result[$ccy] = [
                    'currency_code' => $ccy,
                    'gross_paid' => '0.00',
                    'refunded' => '0.00',
                    'net_paid' => '0.00',
                    'allocated' => '0.00',
                    'unallocated' => '0.00',
                ];
            }

            foreach ($refunds as $ref) {
                $result[$ccy]['refunded'] = MoneyMath::add($result[$ccy]['refunded'], (string) $ref->amount);
            }
        }

        foreach ($result as $ccy => $row) {
            $netPaid = MoneyMath::max('0.00', MoneyMath::sub($row['gross_paid'], $row['refunded']));
            $unallocated = MoneyMath::max('0.00', MoneyMath::sub($netPaid, $row['allocated']));
            $result[$ccy]['net_paid'] = $netPaid;
            $result[$ccy]['unallocated'] = $unallocated;
        }

        return $result;
    }

    /**
     * F-13 (Decision D8): Groups outstanding charges by their originating branch,
     * marking charges from a previous branch after a student branch transfer.
     *
     * @return list<array{
     *   branch_id: int,
     *   branch_name_en: string,
     *   branch_name_ar: string,
     *   is_previous_branch: bool,
     *   currency_code: string,
     *   outstanding: string,
     *   charge_count: int
     * }>
     */
    public function branchOutstandingBreakdown(StudentFinancialAccount $account): array
    {
        $charges = Charge::query()
            ->with('branch:id,name_en,name_ar')
            ->where('student_financial_account_id', $account->id)
            ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value])
            ->where('remaining_amount', '>', 0)
            ->get(['id', 'branch_id', 'currency_code', 'remaining_amount']);

        $grouped = [];
        foreach ($charges as $charge) {
            $ccy = strtoupper((string) $charge->currency_code);
            $key = $charge->branch_id.'|'.$ccy;

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'branch_id' => (int) $charge->branch_id,
                    'branch_name_en' => $charge->branch !== null ? (string) $charge->branch->name_en : 'Branch #'.$charge->branch_id,
                    'branch_name_ar' => $charge->branch !== null ? (string) $charge->branch->name_ar : 'فرع #'.$charge->branch_id,
                    'is_previous_branch' => (int) $charge->branch_id !== (int) $account->branch_id,
                    'currency_code' => $ccy,
                    'outstanding' => '0.00',
                    'charge_count' => 0,
                ];
            }

            $grouped[$key]['outstanding'] = MoneyMath::add($grouped[$key]['outstanding'], (string) $charge->remaining_amount);
            $grouped[$key]['charge_count']++;
        }

        return array_values($grouped);
    }
}
