<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\PayrollRun;
use App\Modules\Finance\Models\SchoolExpensePayment;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\SchoolExpenseService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Executive Real-Time Accounting Dashboard (`GET /finance`).
 * NEVER cached — all inflows, outflows, unpaid balances, and net cash flow are live.
 */
final class FinanceAccountingDashboardController extends Controller
{
    public function __construct(
        private readonly SchoolExpenseService $expenseService,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        // Backwards-compatible redirect for legacy `/finance?tab=...` links
        $legacyTab = is_string($request->query('tab')) ? trim($request->query('tab')) : '';
        if ($legacyTab !== '' && $legacyTab !== 'dashboard') {
            return match ($legacyTab) {
                'payroll' => redirect()->route('finance.payroll.index'),
                'gateways' => redirect()->route('finance.gateways.index'),
                'reports' => redirect()->route('finance.reports.index'),
                default => redirect()->route('finance.students.index'),
            };
        }

        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $request->filled('branch_id') ? $request->integer('branch_id') : null);
        $currency = FinanceCurrency::defaultCode();

        $today = now()->toDateString();
        $year = (int) now()->year;
        $month = (int) now()->month;

        // Row 1: Today's Collections (split Tuition vs Other Fees + 3-Channel breakdown)
        $todayTxs = PaymentTransaction::query()
            ->with('allocations.invoice:id,fee_pillar')
            ->whereIn('status', ['confirmed', 'succeeded'])
            ->whereDate('created_at', $today)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->get(['id', 'amount', 'payment_channel']);

        $tuitionToday = '0.00';
        $otherToday = '0.00';
        $cashToday = '0.00';
        $posToday = '0.00';
        $onlineToday = '0.00';

        foreach ($todayTxs as $tx) {
            $amt = MoneyMath::normalize((string) $tx->amount);
            $ch = (string) ($tx->payment_channel ?? 'cash_at_school');
            if ($ch === 'pos_visa_at_school') {
                $posToday = MoneyMath::add($posToday, $amt);
            } elseif ($ch === 'online_gateway') {
                $onlineToday = MoneyMath::add($onlineToday, $amt);
            } else {
                $cashToday = MoneyMath::add($cashToday, $amt);
            }

            $pillar = $tx->allocations->first()?->invoice?->fee_pillar ?? 'tuition';
            if ($pillar === 'tuition') {
                $tuitionToday = MoneyMath::add($tuitionToday, $amt);
            } else {
                $otherToday = MoneyMath::add($otherToday, $amt);
            }
        }
        $totalToday = MoneyMath::add($tuitionToday, $otherToday);

        $openDrawer = CashDrawerSession::query()
            ->where('status', CashDrawerStatus::Open->value)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->latest('opened_at')
            ->first(['id', 'session_number', 'expected_cash_total']);

        // Row 2: Cumulative Collections / Revenue
        $tuitionCollectedTotal = MoneyMath::normalize((string) Invoice::query()
            ->where('fee_pillar', 'tuition')
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->sum('paid_amount'));

        $otherMandatoryCollected = MoneyMath::normalize((string) Invoice::query()
            ->where('fee_pillar', 'other_mandatory')
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->sum('paid_amount'));

        $otherOptionalCollected = MoneyMath::normalize((string) Invoice::query()
            ->where('fee_pillar', 'other_optional')
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->sum('paid_amount'));

        $otherCollectedTotal = MoneyMath::add($otherMandatoryCollected, $otherOptionalCollected);

        $totalInflows = MoneyMath::normalize((string) PaymentTransaction::query()
            ->whereIn('status', ['confirmed', 'succeeded'])
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->sum('amount'));

        $remainingStudentBalances = MoneyMath::normalize((string) StudentFinancialAccount::query()
            ->where('balance', '>', 0)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->sum('balance'));

        // Row 3: School Outflows (Operating Expenses + Payroll)
        $expensesToday = '0.00';
        $expensesMonth = '0.00';
        $expensesYear = '0.00';
        $expensesTotal = '0.00';
        $unpaidMonthlyBills = 0;

        if (Schema::hasTable('school_expense_payments')) {
            $expensesToday = MoneyMath::normalize((string) SchoolExpensePayment::query()
                ->whereDate('paid_at', $today)
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->sum('amount_paid'));
            $expensesMonth = MoneyMath::normalize((string) SchoolExpensePayment::query()
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->sum('amount_paid'));
            $expensesYear = MoneyMath::normalize((string) SchoolExpensePayment::query()
                ->where('period_year', $year)
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->sum('amount_paid'));
            $expensesTotal = MoneyMath::normalize((string) SchoolExpensePayment::query()
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->sum('amount_paid'));
            $unpaidMonthlyBills = $this->expenseService->countUnpaidMonthlyBills($branchIds, $year, $month);
        }

        $payrollMonth = '0.00';
        $payrollTotal = '0.00';
        if (Schema::hasTable('payroll_runs')) {
            $payrollMonth = MoneyMath::normalize((string) PayrollRun::query()
                ->where('status', 'paid')
                ->where('year', $year)
                ->where('month', $month)
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->sum('total_net'));
            $payrollTotal = MoneyMath::normalize((string) PayrollRun::query()
                ->where('status', 'paid')
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->sum('total_net'));
        }

        // Row 4: True Accounting Net Balance = Total Inflows - (Payroll + Operating Expenses)
        $totalOutflows = MoneyMath::add($payrollTotal, $expensesTotal);
        $netBalance = MoneyMath::sub($totalInflows, $totalOutflows);

        return Inertia::render('finance/dashboard', [
            'currencyCode' => $currency,
            'today' => [
                'date' => $today,
                'tuition' => $tuitionToday,
                'other_fees' => $otherToday,
                'total' => $totalToday,
                'cash' => $cashToday,
                'pos_visa' => $posToday,
                'online' => $onlineToday,
                'cash_drawer_open' => $openDrawer !== null,
                'cash_drawer_session_number' => $openDrawer?->session_number,
            ],
            'revenue' => [
                'tuition_collected' => $tuitionCollectedTotal,
                'other_fees_collected' => $otherCollectedTotal,
                'other_mandatory_collected' => $otherMandatoryCollected,
                'other_optional_collected' => $otherOptionalCollected,
                'total_inflows' => $totalInflows,
                'remaining_student_balances' => $remainingStudentBalances,
            ],
            'outflows' => [
                'expenses_today' => $expensesToday,
                'expenses_month' => $expensesMonth,
                'expenses_year' => $expensesYear,
                'expenses_total' => $expensesTotal,
                'unpaid_monthly_bills' => $unpaidMonthlyBills,
                'payroll_month' => $payrollMonth,
                'payroll_total' => $payrollTotal,
                'total_outflows' => $totalOutflows,
            ],
            'net_balance' => $netBalance,
        ]);
    }
}
