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
    public function dashboardMetrics(?int $branchId = null, ?int $academicYearId = null): array
    {
        $txQuery = PaymentTransaction::query()
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value]);
        if ($branchId !== null) {
            $txQuery->where('branch_id', $branchId);
        }

        $collectedCash = '0.00';
        foreach ($txQuery->get(['amount', 'refunded_amount']) as $tx) {
            $net = MoneyMath::sub((string) $tx->amount, (string) $tx->refunded_amount);
            $collectedCash = MoneyMath::add($collectedCash, $net);
        }

        $chargeQuery = Charge::query()
            ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value]);
        if ($branchId !== null) {
            $chargeQuery->where('branch_id', $branchId);
        }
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
        if ($branchId !== null) {
            $discountQuery->whereHas('charge', static fn ($q) => $q->where('branch_id', $branchId));
        }
        $totalDiscounts = '0.00';
        foreach ($discountQuery->get(['calculated_amount']) as $d) {
            $totalDiscounts = MoneyMath::add($totalDiscounts, (string) $d->calculated_amount);
        }

        $refundQuery = Refund::query()->where('status', RefundStatus::Completed->value);
        if ($branchId !== null) {
            $refundQuery->where('branch_id', $branchId);
        }
        $totalRefunds = '0.00';
        foreach ($refundQuery->get(['amount']) as $r) {
            $totalRefunds = MoneyMath::add($totalRefunds, (string) $r->amount);
        }

        $pendingVerifications = PaymentTransaction::query()
            ->where('status', PaymentStatus::Pending->value)
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        $underReview = PaymentTransaction::query()
            ->where('status', PaymentStatus::UnderReview->value)
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        $openDrawers = CashDrawerSession::query()
            ->where('status', CashDrawerStatus::Open->value)
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->count();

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
        $branchId = isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        $page = isset($filters['page']) && is_numeric($filters['page']) ? max(1, (int) $filters['page']) : 1;

        return match ($type) {
            'collections' => $this->collectionsReport($branchId, $perPage, $page),
            'outstanding' => $this->outstandingReport($branchId, $perPage, $page),
            'overdue' => $this->overdueReport($branchId, $perPage, $page),
            'installments' => $this->installmentsReport($branchId, $perPage, $page),
            'discounts' => $this->discountsReport($branchId, $perPage, $page),
            'refunds' => $this->refundsReport($branchId, $perPage, $page),
            'daily_cash' => $this->dailyCashReport($branchId, $perPage, $page),
            'student_statement' => $this->studentStatementReport($branchId, $perPage, $page),
            'reconciliation' => $this->reconciliationReport($perPage, $page),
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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function collectionsReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = PaymentTransaction::query()
            ->with(['financialAccount.student', 'paymentMethod'])
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('confirmed_at')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function outstandingReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = Invoice::query()
            ->with('student')
            ->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value, InvoiceStatus::Overdue->value])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('issue_date')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function overdueReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = Charge::query()
            ->with('student')
            ->whereIn('status', [ChargeStatus::Open->value, ChargeStatus::PartiallyPaid->value])
            ->whereDate('due_date', '<', now()->toDateString())
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('due_date')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function installmentsReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = Installment::query()
            ->with('plan.financialAccount.student')
            ->when($branchId !== null, static fn ($q) => $q->whereHas('plan.financialAccount', static fn ($aq) => $aq->where('branch_id', $branchId)))
            ->orderBy('due_date')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function discountsReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = ChargeDiscount::query()
            ->with('charge.student')
            ->when($branchId !== null, static fn ($q) => $q->whereHas('charge', static fn ($cq) => $cq->where('branch_id', $branchId)))
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function refundsReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = Refund::query()
            ->with(['transaction', 'financialAccount.student'])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function dailyCashReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = CashDrawerSession::query()
            ->with('cashier')
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('opened_at')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function studentStatementReport(?int $branchId, int $perPage, int $page): array
    {
        $paginator = StudentFinancialAccount::query()
            ->with('student')
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('balance')
            ->paginate($perPage, ['*'], 'page', $page);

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
     * @return array{report_type: string, title: string, headers: list<string>, rows: list<list<string>>, pagination: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    private function reconciliationReport(int $perPage, int $page): array
    {
        $paginator = ReconciliationItem::query()
            ->with(['run', 'transaction'])
            ->orderByDesc('checked_at')
            ->paginate($perPage, ['*'], 'page', $page);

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
