<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\ReconciliationItem;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\Students\Models\Student;
use App\Support\Exports\XlsxExporter;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class FinanceReportService
{
    public const array REPORT_TYPES = [
        'collections',
        'outstanding',
        'overdue',
        'installments',
        'discounts',
        'refunds',
        'daily_cash',
        'student_statement',
        'reconciliation',
    ];

    public function __construct(
        private readonly ChromiumPdfService $pdfService,
    ) {}

    /**
     * Role/branch-scoped dashboard metrics strictly separating collected cash vs outstanding receivables.
     *
     * @param  int|list<int>|null  $branchScope
     * @return array{
     *     collected_cash: string,
     *     outstanding_receivables: string,
     *     overdue_receivables: string,
     *     total_discounts: string,
     *     total_refunds: string,
     *     pending_verifications_count: int,
     *     open_cash_drawers_count: int,
     *     under_review_payments_count: int
     * }
     */
    public function dashboardMetrics(int|array|null $branchScope = null, ?int $academicYearId = null): array
    {
        $branchIds = $this->normalizeBranchScope($branchScope);

        $txQuery = PaymentTransaction::query()
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value]);
        FinanceBranchScope::applyToQuery($txQuery, $branchIds);

        $collectedCash = '0.00';
        foreach ($txQuery->get(['amount', 'refunded_amount']) as $tx) {
            $net = MoneyMath::sub((string) $tx->amount, (string) $tx->refunded_amount);
            $collectedCash = MoneyMath::add($collectedCash, $net);
        }

        $chargeQuery = Charge::query()
            ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value]);
        FinanceBranchScope::applyToQuery($chargeQuery, $branchIds);
        if ($academicYearId !== null) {
            $chargeQuery->where('academic_year_id', $academicYearId);
        }

        $outstanding = '0.00';
        $overdue = '0.00';
        $today = now()->toDateString();
        foreach ($chargeQuery->get(['remaining_amount', 'due_date']) as $charge) {
            $rem = (string) $charge->remaining_amount;
            $outstanding = MoneyMath::add($outstanding, $rem);
            if ($charge->due_date !== null && $charge->due_date->toDateString() < $today) {
                $overdue = MoneyMath::add($overdue, $rem);
            }
        }

        $discountQuery = ChargeDiscount::query()->where('status', DiscountStatus::Approved->value);
        if ($branchIds !== null) {
            $discountQuery->whereHas('charge', static fn ($q) => FinanceBranchScope::applyToQuery($q, $branchIds));
        }
        $totalDiscounts = '0.00';
        foreach ($discountQuery->get(['calculated_amount']) as $d) {
            $totalDiscounts = MoneyMath::add($totalDiscounts, (string) $d->calculated_amount);
        }

        $refundQuery = Refund::query()->where('status', RefundStatus::Completed->value);
        FinanceBranchScope::applyToQuery($refundQuery, $branchIds);
        $totalRefunds = '0.00';
        foreach ($refundQuery->get(['amount']) as $r) {
            $totalRefunds = MoneyMath::add($totalRefunds, (string) $r->amount);
        }

        $pendingVerificationsQuery = PaymentTransaction::query()
            ->where('status', PaymentStatus::Pending->value);
        FinanceBranchScope::applyToQuery($pendingVerificationsQuery, $branchIds);
        $pendingVerifications = $pendingVerificationsQuery->count();

        $underReviewQuery = PaymentTransaction::query()
            ->where('status', PaymentStatus::UnderReview->value);
        FinanceBranchScope::applyToQuery($underReviewQuery, $branchIds);
        $underReview = $underReviewQuery->count();

        $openDrawersQuery = CashDrawerSession::query()
            ->where('status', CashDrawerStatus::Open->value);
        FinanceBranchScope::applyToQuery($openDrawersQuery, $branchIds);
        $openDrawers = $openDrawersQuery->count();

        return [
            'collected_cash' => $collectedCash,
            'outstanding_receivables' => $outstanding,
            'overdue_receivables' => $overdue,
            'total_discounts' => $totalDiscounts,
            'total_refunds' => $totalRefunds,
            'pending_verifications_count' => $pendingVerifications,
            'open_cash_drawers_count' => $openDrawers,
            'under_review_payments_count' => $underReview,
        ];
    }

    /**
     * Returns paginated operational report rows + headers for UI or export.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     report_type: string,
     *     title: string,
     *     headers: list<string>,
     *     rows: list<list<string>>,
     *     pagination: array{current_page: int, last_page: int, per_page: int, total: int}
     * }
     */
    public function reportData(string $reportType, array $filters = [], int $perPage = 15): array
    {
        $type = in_array($reportType, self::REPORT_TYPES, true) ? $reportType : 'collections';
        $branchIds = $this->extractBranchIdsFromFilters($filters);
        $page = isset($filters['page']) && is_numeric($filters['page']) ? max(1, (int) $filters['page']) : 1;

        return match ($type) {
            'collections' => $this->collectionsReport($branchIds, $perPage, $page),
            'outstanding' => $this->outstandingReport($branchIds, $perPage, $page),
            'overdue' => $this->overdueReport($branchIds, $perPage, $page),
            'installments' => $this->installmentsReport($branchIds, $perPage, $page),
            'discounts' => $this->discountsReport($branchIds, $perPage, $page),
            'refunds' => $this->refundsReport($branchIds, $perPage, $page),
            'daily_cash' => $this->dailyCashReport($branchIds, $perPage, $page),
            'student_statement' => $this->studentStatementReport($branchIds, $perPage, $page),
            'reconciliation' => $this->reconciliationReport($branchIds, $perPage, $page),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportXlsx(string $reportType, array $filters = []): BinaryFileResponse
    {
        $data = $this->reportData($reportType, $filters, 500);

        return XlsxExporter::download(
            'finance-'.$data['report_type'].'-'.now()->format('Ymd').'.xlsx',
            $data['title'],
            $data['headers'],
            $data['rows']
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportPdf(string $reportType, array $filters = []): Response
    {
        $data = $this->reportData($reportType, $filters, 500);

        return $this->pdfService->downloadView(
            'pdf.finance.report',
            [
                'title' => $data['title'],
                'headers' => $data['headers'],
                'rows' => $data['rows'],
                'reportType' => $data['report_type'],
            ],
            'finance-'.$data['report_type'].'-'.now()->format('Ymd').'.pdf',
            false
        );
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function collectionsReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = PaymentTransaction::query()
            ->with(['financialAccount.student', 'paymentMethod'])
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value]);
        FinanceBranchScope::applyToQuery($query, $branchIds);
        $paginator = $query->orderByDesc('confirmed_at')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $tx) {
            $method = $tx->paymentMethod;
            $rows[] = [
                $tx->reference,
                $this->studentName($tx->financialAccount?->student),
                $method !== null ? $method->name_en : $tx->gateway_code,
                (string) $tx->amount,
                (string) $tx->refunded_amount,
                $tx->currency_code,
                $tx->status->value,
                $tx->confirmed_at !== null ? $tx->confirmed_at->format('Y-m-d H:i') : '-',
            ];
        }

        return $this->formatReport('collections', 'Collections Report', ['Reference', 'Student', 'Method', 'Amount', 'Refunded', 'Currency', 'Status', 'Confirmed At'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function outstandingReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = Invoice::query()
            ->with('student')
            ->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value, InvoiceStatus::Overdue->value]);
        FinanceBranchScope::applyToQuery($query, $branchIds);
        $paginator = $query->orderByDesc('issue_date')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $inv) {
            $rows[] = [
                $inv->invoice_number,
                $this->studentName($inv->student),
                $inv->issue_date->toDateString(),
                $inv->due_date?->toDateString() ?? '-',
                (string) $inv->total_amount,
                (string) $inv->paid_amount,
                (string) $inv->outstanding_amount,
                $inv->status->value,
            ];
        }

        return $this->formatReport('outstanding', 'Outstanding Receivables', ['Invoice #', 'Student', 'Issue Date', 'Due Date', 'Total', 'Paid', 'Outstanding', 'Status'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function overdueReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = Charge::query()
            ->with('student')
            ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value])
            ->whereDate('due_date', '<', now()->toDateString());
        FinanceBranchScope::applyToQuery($query, $branchIds);
        $paginator = $query->orderBy('due_date')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $c) {
            $rows[] = [
                $c->charge_number,
                $this->studentName($c->student),
                $c->description_en_snapshot,
                $c->due_date?->toDateString() ?? '-',
                (string) $c->final_amount,
                (string) $c->remaining_amount,
                $c->status->value,
            ];
        }

        return $this->formatReport('overdue', 'Overdue Charges', ['Charge #', 'Student', 'Description', 'Due Date', 'Final Amount', 'Remaining', 'Status'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function installmentsReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = Installment::query()
            ->with('plan.financialAccount.student');
        if ($branchIds !== null) {
            $query->whereHas('plan.financialAccount', static fn ($aq) => FinanceBranchScope::applyToQuery($aq, $branchIds));
        }
        $paginator = $query->orderBy('due_date')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $inst) {
            $plan = $inst->plan;
            $rows[] = [
                $plan !== null ? $plan->plan_number : '-',
                (string) $inst->sequence_number,
                $this->studentName($plan?->financialAccount?->student),
                $inst->due_date->toDateString(),
                (string) $inst->amount_due,
                (string) $inst->paid_amount,
                (string) $inst->remaining_amount,
                $inst->status->value,
            ];
        }

        return $this->formatReport('installments', 'Installments Schedule', ['Plan #', 'Seq', 'Student', 'Due Date', 'Amount Due', 'Paid', 'Remaining', 'Status'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function discountsReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = ChargeDiscount::query()
            ->with('charge.student');
        if ($branchIds !== null) {
            $query->whereHas('charge', static fn ($cq) => FinanceBranchScope::applyToQuery($cq, $branchIds));
        }
        $paginator = $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $cd) {
            $charge = $cd->charge;
            $rows[] = [
                $charge !== null ? $charge->charge_number : '-',
                $this->studentName($charge?->student),
                $cd->discount_name_en_snapshot,
                $cd->discount_type_snapshot->value,
                (string) $cd->calculated_amount,
                $cd->status->value,
            ];
        }

        return $this->formatReport('discounts', 'Discounts Report', ['Charge #', 'Student', 'Discount', 'Type', 'Amount', 'Status'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function refundsReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = Refund::query()
            ->with(['transaction', 'financialAccount.student']);
        FinanceBranchScope::applyToQuery($query, $branchIds);
        $paginator = $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $r) {
            $tx = $r->transaction;
            $rows[] = [
                $r->refund_number,
                $tx !== null ? $tx->reference : '-',
                $this->studentName($r->financialAccount?->student),
                (string) $r->amount,
                $r->currency_code,
                $r->refund_type,
                $r->status->value,
            ];
        }

        return $this->formatReport('refunds', 'Refunds Report', ['Refund #', 'Payment Ref', 'Student', 'Amount', 'Currency', 'Type', 'Status'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function dailyCashReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = CashDrawerSession::query()
            ->with('cashier');
        FinanceBranchScope::applyToQuery($query, $branchIds);
        $paginator = $query->orderByDesc('opened_at')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $s) {
            $cashier = $s->cashier;
            $rows[] = [
                $s->session_number,
                $cashier !== null ? $cashier->name : '-',
                (string) $s->opening_float,
                (string) $s->expected_cash_total,
                (string) ($s->counted_cash_total ?? '-'),
                (string) ($s->variance_amount ?? '-'),
                $s->status->value,
            ];
        }

        return $this->formatReport('daily_cash', 'Daily Cash Drawer Sessions', ['Session #', 'Cashier', 'Opening Float', 'Expected', 'Counted', 'Variance', 'Status'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function studentStatementReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = StudentFinancialAccount::query()
            ->with('student');
        FinanceBranchScope::applyToQuery($query, $branchIds);
        $paginator = $query->orderByDesc('balance')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $acc) {
            $rows[] = [
                $acc->account_number,
                $this->studentName($acc->student),
                (string) $acc->total_charged,
                (string) $acc->total_discounted,
                (string) $acc->total_paid,
                (string) $acc->total_refunded,
                (string) $acc->balance,
            ];
        }

        return $this->formatReport('student_statement', 'Student Account Statements', ['Account #', 'Student', 'Charged', 'Discounted', 'Paid', 'Refunded', 'Balance'], $rows, $paginator);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function reconciliationReport(?array $branchIds, int $perPage, int $page): array
    {
        $query = ReconciliationItem::query()
            ->with(['run', 'transaction']);
        if ($branchIds !== null) {
            $query->whereHas('transaction', static fn ($tq) => FinanceBranchScope::applyToQuery($tq, $branchIds));
        }
        $paginator = $query->orderByDesc('checked_at')->paginate($perPage, ['*'], 'page', $page);

        $rows = [];
        foreach ($paginator->items() as $item) {
            $run = $item->run;
            $tx = $item->transaction;
            $rows[] = [
                $run !== null ? $run->run_number : '-',
                $tx !== null ? $tx->reference : '-',
                $item->local_status,
                $item->gateway_status ?? '-',
                (string) $item->local_amount,
                (string) ($item->gateway_amount ?? '-'),
                $item->resolution_action,
            ];
        }

        return $this->formatReport('reconciliation', 'Gateway Reconciliation Log', ['Run #', 'Payment Ref', 'Local Status', 'Gateway Status', 'Local Amount', 'Gateway Amount', 'Action'], $rows, $paginator);
    }

    /**
     * @param  int|list<int>|null  $branchScope
     * @return list<int>|null
     */
    private function normalizeBranchScope(int|array|null $branchScope): ?array
    {
        if ($branchScope === null) {
            return null;
        }

        if (is_int($branchScope)) {
            return [$branchScope];
        }

        return $branchScope;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<int>|null
     */
    private function extractBranchIdsFromFilters(array $filters): ?array
    {
        if (array_key_exists('branch_ids', $filters)) {
            if ($filters['branch_ids'] === null) {
                return null;
            }
            if (is_array($filters['branch_ids'])) {
                $ids = [];
                foreach ($filters['branch_ids'] as $id) {
                    if (is_numeric($id)) {
                        $ids[] = (int) $id;
                    }
                }

                return array_values(array_unique($ids));
            }
        }

        if (isset($filters['branch_id']) && is_numeric($filters['branch_id'])) {
            return [(int) $filters['branch_id']];
        }

        return null;
    }

    private function studentName(?Student $student): string
    {
        if ($student === null) {
            return '-';
        }

        $name = trim(($student->first_name_en ?? $student->first_name ?? '').' '.($student->last_name_en ?? $student->last_name ?? ''));

        return $name !== '' ? $name : '-';
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function formatReport(string $type, string $title, array $headers, array $rows, LengthAwarePaginator $paginator): array
    {
        return [
            'report_type' => $type,
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }
}
