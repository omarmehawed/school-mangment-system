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
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceReportService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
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
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $tab = is_string($request->query('tab')) && in_array($request->query('tab'), self::TABS, true)
            ? $request->query('tab')
            : 'dashboard';

        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $requestedBranchId = is_numeric($request->query('branch_id')) ? (int) $request->query('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $requestedBranchId);
        $allowedBranchIds = FinanceBranchScope::allowedBranchIds($user);

        $academicYearId = is_numeric($request->query('academic_year_id')) ? (int) $request->query('academic_year_id') : null;
        $status = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $reportType = is_string($request->query('report_type')) && in_array($request->query('report_type'), FinanceReportService::REPORT_TYPES, true)
            ? $request->query('report_type')
            : 'collections';
        $page = is_numeric($request->query('page')) ? max(1, (int) $request->query('page')) : 1;

        $metrics = $this->reportService->dashboardMetrics($branchIds, $academicYearId);

        $categories = BillableCategory::query()->orderBy('sort_order')->get();
        $billableItems = BillableItem::query()->with('category')->orderBy('code')->get();

        $priceListsQuery = PriceList::query()
            ->with(['academicYear', 'branch', 'items.billableItem'])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($search !== '', static fn ($q) => $q->where(static function ($sq) use ($search): void {
                $sq->where('code', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%");
            }));
        FinanceBranchScope::applyToQuery($priceListsQuery, $branchIds);
        $priceLists = $priceListsQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $invoicesQuery = Invoice::query()
            ->with(['student', 'items'])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static fn ($q) => $q->where('invoice_number', 'like', "%{$search}%"));
        FinanceBranchScope::applyToQuery($invoicesQuery, $branchIds);
        $invoices = $invoicesQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $chargesQuery = Charge::query()
            ->with(['student', 'billableItem'])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static fn ($q) => $q->where(static function ($sq) use ($search): void {
                $sq->where('charge_number', 'like', "%{$search}%")
                    ->orWhere('description_en_snapshot', 'like', "%{$search}%")
                    ->orWhere('description_ar_snapshot', 'like', "%{$search}%");
            }));
        FinanceBranchScope::applyToQuery($chargesQuery, $branchIds);
        $charges = $chargesQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $installmentPlansQuery = InstallmentPlan::query()
            ->with(['financialAccount.student', 'installments'])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId));
        if ($branchIds !== null) {
            $installmentPlansQuery->whereHas('financialAccount', static fn ($q) => FinanceBranchScope::applyToQuery($q, $branchIds));
        }
        $installmentPlans = $installmentPlansQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $paymentsQuery = PaymentTransaction::query()
            ->with(['financialAccount.student', 'paymentMethod', 'cashDrawerSession'])
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static fn ($q) => $q->where(static function ($sq) use ($search): void {
                $sq->where('reference', 'like', "%{$search}%")
                    ->orWhere('provider_reference', 'like', "%{$search}%")
                    ->orWhere('external_bank_reference', 'like', "%{$search}%");
            }));
        FinanceBranchScope::applyToQuery($paymentsQuery, $branchIds);
        $payments = $paymentsQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $cashDrawersQuery = CashDrawerSession::query()
            ->with('cashier');
        FinanceBranchScope::applyToQuery($cashDrawersQuery, $branchIds);
        $cashDrawers = $cashDrawersQuery
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $chargeDiscountsQuery = ChargeDiscount::query()
            ->with(['charge.student', 'discount'])
            ->when($status !== '', static fn ($q) => $q->where('status', $status));
        if ($branchIds !== null) {
            $chargeDiscountsQuery->whereHas('charge', static fn ($q) => FinanceBranchScope::applyToQuery($q, $branchIds));
        }
        $chargeDiscounts = $chargeDiscountsQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $refundsQuery = Refund::query()
            ->with(['transaction', 'financialAccount.student'])
            ->when($status !== '', static fn ($q) => $q->where('status', $status));
        FinanceBranchScope::applyToQuery($refundsQuery, $branchIds);
        $refunds = $refundsQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();

        $report = $this->reportService->reportData($reportType, [
            'branch_ids' => $branchIds,
            'page' => $page,
        ], 15);

        $branchesQuery = Branch::query()->orderBy('name_en');
        FinanceBranchScope::applyToQuery($branchesQuery, $allowedBranchIds, 'id');

        $studentsQuery = Student::query()->orderByDesc('id');
        $this->applyStudentBranchScope($studentsQuery, $branchIds);

        return Inertia::render('finance/index', [
            'activeTab' => $tab,
            'filters' => [
                'search' => $search,
                'branch_id' => $requestedBranchId,
                'academic_year_id' => $academicYearId,
                'status' => $status,
                'report_type' => $reportType,
            ],
            'metrics' => $metrics,
            'lookups' => [
                'branches' => $branchesQuery->get(['id', 'name_en', 'name_ar']),
                'academic_years' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
                'categories' => $categories,
                'billable_items' => $billableItems,
                'payment_methods' => PaymentMethod::query()->where('is_active', true)->orderBy('id')->get(),
                'discounts' => Discount::query()->where('is_active', true)->orderBy('code')->get(),
                'students' => $studentsQuery->limit(100)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'student_number']),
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

    public function searchStudents(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $search = is_string($request->query('search'))
            ? trim($request->query('search'))
            : (is_string($request->query('q')) ? trim($request->query('q')) : '');
        $requestedBranchId = is_numeric($request->query('branch_id')) ? (int) $request->query('branch_id') : null;
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $requestedBranchId);

        $query = Student::query()
            ->select(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar'])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sq) use ($search): void {
                    $sq->where('student_number', 'like', "%{$search}%")
                        ->orWhere('first_name_en', 'like', "%{$search}%")
                        ->orWhere('last_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id');

        $this->applyStudentBranchScope($query, $branchIds);

        return response()->json($query->paginate(15)->withQueryString());
    }

    /**
     * @param  Builder<Student>  $query
     * @param  list<int>|null  $branchIds
     */
    private function applyStudentBranchScope(Builder $query, ?array $branchIds): void
    {
        if ($branchIds === null) {
            return;
        }

        if ($branchIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(static function (Builder $sub) use ($branchIds): void {
            $sub->whereHas('enrollments', static fn (Builder $e) => $e->whereIn('branch_id', $branchIds))
                ->orWhereHas('admissionApplications', static fn (Builder $a) => $a->whereIn('branch_id', $branchIds))
                ->orWhereIn('id', StudentFinancialAccount::query()->select('student_id')->whereIn('branch_id', $branchIds))
                ->orWhereIn('id', Charge::query()->select('student_id')->whereIn('branch_id', $branchIds)->whereNotNull('student_id'));
        });
    }
}
