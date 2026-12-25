<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Adapters\FakeSandboxGatewayAdapter;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\PriceList;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Services\FinanceReportService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class FinanceHubController extends Controller
{
    public const array TABS = [
        'dashboard',
        'catalog',
        'invoices',
        'payments',
        'discounts_refunds',
        'reports',
    ];

    public function __construct(
        private readonly FinanceReportService $reportService,
    ) {}

    public function index(Request $request): Response
    {
        $tab = is_string($request->query('tab')) && in_array($request->query('tab'), self::TABS, true)
            ? $request->query('tab')
            : 'dashboard';

        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $branchId = is_numeric($request->query('branch_id')) ? (int) $request->query('branch_id') : null;
        $academicYearId = is_numeric($request->query('academic_year_id')) ? (int) $request->query('academic_year_id') : null;
        $status = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $reportType = is_string($request->query('report_type')) && in_array($request->query('report_type'), FinanceReportService::REPORT_TYPES, true)
            ? $request->query('report_type')
            : 'collections';
        $page = is_numeric($request->query('page')) ? max(1, (int) $request->query('page')) : 1;

        $metrics = $this->reportService->dashboardMetrics($branchId, $academicYearId);

        $categories = BillableCategory::query()->orderBy('sort_order')->get();
        $billableItems = BillableItem::query()->with('category')->orderBy('code')->get();
        $priceLists = PriceList::query()
            ->with(['academicYear', 'branch', 'items.billableItem'])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($search !== '', static fn ($q) => $q->where(static function ($sq) use ($search): void {
                $sq->where('code', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%");
            }))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $invoices = Invoice::query()
            ->with(['student', 'items'])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static fn ($q) => $q->where('invoice_number', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $charges = Charge::query()
            ->with(['student', 'billableItem'])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static fn ($q) => $q->where(static function ($sq) use ($search): void {
                $sq->where('charge_number', 'like', "%{$search}%")
                    ->orWhere('description_en_snapshot', 'like', "%{$search}%")
                    ->orWhere('description_ar_snapshot', 'like', "%{$search}%");
            }))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $installmentPlans = InstallmentPlan::query()
            ->with(['financialAccount.student', 'installments'])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $payments = PaymentTransaction::query()
            ->with(['financialAccount.student', 'paymentMethod', 'cashDrawerSession'])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static fn ($q) => $q->where(static function ($sq) use ($search): void {
                $sq->where('reference', 'like', "%{$search}%")
                    ->orWhere('provider_reference', 'like', "%{$search}%")
                    ->orWhere('external_bank_reference', 'like', "%{$search}%");
            }))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $cashDrawers = CashDrawerSession::query()
            ->with('cashier')
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $chargeDiscounts = ChargeDiscount::query()
            ->with(['charge.student', 'discount'])
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $refunds = Refund::query()
            ->with(['transaction', 'financialAccount.student'])
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $report = $this->reportService->reportData($reportType, [
            'branch_id' => $branchId,
            'page' => $page,
        ], 15);

        return Inertia::render('finance/index', [
            'activeTab' => $tab,
            'filters' => [
                'search' => $search,
                'branch_id' => $branchId,
                'academic_year_id' => $academicYearId,
                'status' => $status,
                'report_type' => $reportType,
            ],
            'metrics' => $metrics,
            'lookups' => [
                'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'academic_years' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
                'categories' => $categories,
                'billable_items' => $billableItems,
                'payment_methods' => PaymentMethod::query()->where('is_active', true)->orderBy('id')->get(),
                'discounts' => Discount::query()->where('is_active', true)->orderBy('code')->get(),
                'students' => Student::query()->orderByDesc('id')->limit(100)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'student_number']),
                'sandbox_scenarios' => FakeSandboxGatewayAdapter::SUPPORTED_SCENARIOS,
                'report_types' => FinanceReportService::REPORT_TYPES,
            ],
            'catalog' => [
                'categories' => $categories,
                'items' => $billableItems,
                'price_lists' => $priceLists,
            ],
            'invoices' => $invoices,
            'charges' => $charges,
            'installment_plans' => $installmentPlans,
            'payments' => $payments,
            'cash_drawers' => $cashDrawers,
            'charge_discounts' => $chargeDiscounts,
            'refunds' => $refunds,
            'report' => $report,
        ]);
    }
}
