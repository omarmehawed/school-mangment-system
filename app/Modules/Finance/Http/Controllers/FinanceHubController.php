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
            ->with(['financialAccount.student', 'paymentMethod', 'cashDrawerSession', 'recorder:id,name'])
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

        $studentsQuery = Student::query()
            ->with([
                'enrollments' => static fn ($q) => $q->with(['gradeLevel:id,name_en,name_ar', 'schoolClass:id,name_en,name_ar'])->orderByDesc('id'),
            ])
            ->orderByDesc('id');
        $this->applyStudentBranchScope($studentsQuery, $branchIds);

        $studentRows = $studentsQuery->limit(200)->get();
        $accountBalances = StudentFinancialAccount::query()
            ->whereIn('student_id', $studentRows->pluck('id'))
            ->pluck('balance', 'student_id');

        $serializedStudents = $studentRows->map(
            static fn (Student $s): array => self::serializeStudentLookup($s, (string) ($accountBalances[$s->id] ?? '0.00'))
        )->values();

        $gradeLevels = \App\Modules\Academic\Models\GradeLevel::query()
            ->orderBy('display_order')
            ->orderBy('id')
            ->get(['id', 'educational_stage_id', 'name_en', 'name_ar']);

        $schoolClasses = \App\Modules\Academic\Models\SchoolClass::query()
            ->orderBy('name_en')
            ->get(['id', 'grade_level_id', 'branch_id', 'name_en', 'name_ar']);

        // Pre-loaded grade price matrix map: { "{academic_year_id}:{billable_item_id}": { "{grade_level_id}": "price" } }
        $gradeFeeMatrix = [];
        $gradePriceLists = PriceList::query()
            ->with('items:id,price_list_id,billable_item_id,price,student_category_code')
            ->whereNotNull('grade_level_id')
            ->get(['id', 'academic_year_id', 'branch_id', 'grade_level_id']);

        foreach ($gradePriceLists as $pl) {
            foreach ($pl->items as $pli) {
                if ($pli->student_category_code !== null) {
                    continue;
                }
                $key = "{$pl->academic_year_id}:{$pli->billable_item_id}";
                $gradeFeeMatrix[$key][(string) $pl->grade_level_id] = (string) $pli->price;
            }
        }

        \App\Modules\Finance\Models\PaymentGateway::ensureDefaultsExist();

        $gateways = \App\Modules\Finance\Models\PaymentGateway::query()
            ->orderBy('provider_type')
            ->orderBy('id')
            ->get()
            ->map(static fn (\App\Modules\Finance\Models\PaymentGateway $g): array => [
                'id' => $g->id,
                'code' => $g->code,
                'name_en' => $g->name_en,
                'name_ar' => $g->name_ar,
                'provider_type' => $g->provider_type,
                'is_active' => $g->is_active,
                'is_default' => $g->is_default,
                'allowed_methods' => $g->allowed_methods,
                'has_live_credentials' => $g->hasLiveCredentials(),
                'masked_credentials' => $g->maskedCredentials(),
            ])
            ->values();

        $categoryRoutes = \App\Modules\Finance\Models\PaymentGatewayCategoryRoute::query()
            ->get(['billable_category_id', 'payment_gateway_id'])
            ->keyBy('billable_category_id')
            ->map(static fn ($r): int => (int) $r->payment_gateway_id)
            ->all();

        $paymentAttempts = \App\Modules\Finance\Models\PaymentAttempt::query()
            ->with(['transaction.financialAccount.student:id,first_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar,student_number', 'initiator:id,name,email', 'gateway:id,code,name_en,name_ar'])
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(static function (\App\Modules\Finance\Models\PaymentAttempt $a): array {
                $events = \App\Modules\Finance\Models\PaymentEvent::query()
                    ->where('payment_transaction_id', $a->payment_transaction_id)
                    ->orderByDesc('id')
                    ->limit(15)
                    ->get(['id', 'event_type', 'source', 'reason', 'payload_snapshot', 'occurred_at', 'created_at'])
                    ->map(static fn ($ev): array => [
                        'id' => $ev->id,
                        'event_type' => $ev->event_type,
                        'signature_verified' => $ev->source === 'webhook',
                        'payload' => $ev->payload_snapshot,
                        'processed_at' => $ev->occurred_at?->toIso8601String(),
                        'created_at' => $ev->created_at?->toIso8601String(),
                    ]);

                return [
                    'id' => $a->id,
                    'attempt_reference' => $a->attempt_reference,
                    'gateway_code' => $a->gateway_code,
                    'payment_channel' => $a->payment_channel,
                    'status' => $a->status->value,
                    'failure_reason' => $a->failure_reason,
                    'provider_reference' => $a->provider_reference,
                    'initiated_at' => $a->initiated_at?->toIso8601String(),
                    'completed_at' => $a->completed_at?->toIso8601String(),
                    'initiator' => $a->initiator ? ['id' => $a->initiator->id, 'name' => $a->initiator->name, 'email' => $a->initiator->email] : null,
                    'transaction' => $a->transaction ? [
                        'id' => $a->transaction->id,
                        'reference' => $a->transaction->reference,
                        'amount' => (string) $a->transaction->amount,
                        'currency_code' => $a->transaction->currency_code,
                        'student' => $a->transaction->financialAccount?->student,
                    ] : null,
                    'events' => $events,
                ];
            })
            ->values();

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
            'daily_closing' => FinancePaymentController::buildDailyClosingSummary(now()->toDateString(), $branchIds, $user->name),
            'gateways' => $gateways,
            'category_routes' => $categoryRoutes,
            'payment_attempts' => $paymentAttempts,
            'lookups' => [
                'default_currency' => \App\Modules\Finance\Support\FinanceCurrency::defaultCode(),
                'branches' => $branchesQuery->get(['id', 'name_en', 'name_ar']),
                'academic_years' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
                'grade_levels' => $gradeLevels,
                'school_classes' => $schoolClasses,
                'grade_fee_matrix' => $gradeFeeMatrix,
                'categories' => $categories,
                'billable_items' => $billableItems,
                'payment_methods' => PaymentMethod::query()->where('is_active', true)->orderBy('id')->get(),
                'discounts' => Discount::query()->where('is_active', true)->orderBy('code')->get(),
                'students' => $serializedStudents,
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
            ->with([
                'enrollments' => static fn ($q) => $q->with(['gradeLevel:id,name_en,name_ar', 'schoolClass:id,name_en,name_ar'])->orderByDesc('id'),
            ])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sq) use ($search): void {
                    $sq->where('student_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('father_full_name', 'like', "%{$search}%")
                        ->orWhere('full_four_part_name', 'like', "%{$search}%")
                        ->orWhere('first_name_en', 'like', "%{$search}%")
                        ->orWhere('last_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id');

        $this->applyStudentBranchScope($query, $branchIds);

        $paginated = $query->paginate(15)->withQueryString();
        $balances = StudentFinancialAccount::query()
            ->whereIn('student_id', $paginated->getCollection()->pluck('id'))
            ->pluck('balance', 'student_id');
        $paginated->setCollection(
            $paginated->getCollection()->map(
                static fn (Student $s): array => self::serializeStudentLookup($s, (string) ($balances[$s->id] ?? '0.00'))
            )
        );

        return response()->json($paginated);
    }

    /**
     * @return array<string, mixed>
     */
    private static function serializeStudentLookup(Student $s, string $outstandingBalance = '0.00'): array
    {
        $enParts = trim(implode(' ', array_filter([$s->first_name_en, $s->last_name_en])));
        $arParts = trim(implode(' ', array_filter([$s->first_name_ar, $s->last_name_ar])));
        $primaryName = trim(implode(' ', array_filter([$s->first_name, $s->father_full_name])));
        $fallback = $s->full_four_part_name ?: ($primaryName !== '' ? $primaryName : ($s->student_number ?: "#{$s->id}"));

        $displayEn = $enParts !== '' ? $enParts : ($arParts !== '' ? $arParts : $fallback);
        $displayAr = $arParts !== '' ? $arParts : ($enParts !== '' ? $enParts : $fallback);

        $latestEnrollment = $s->enrollments->first();
        $gradeEn = $latestEnrollment?->gradeLevel?->name_en;
        $gradeAr = $latestEnrollment?->gradeLevel?->name_ar;
        $classEn = $latestEnrollment?->schoolClass?->name_en;
        $classAr = $latestEnrollment?->schoolClass?->name_ar;

        return [
            'id' => $s->id,
            'student_number' => $s->student_number,
            'first_name_en' => $s->first_name_en ?? $displayEn,
            'last_name_en' => $s->last_name_en ?? '',
            'first_name_ar' => $s->first_name_ar ?? $displayAr,
            'last_name_ar' => $s->last_name_ar ?? '',
            'display_name_en' => $displayEn,
            'display_name_ar' => $displayAr,
            'grade_level_id' => $latestEnrollment?->grade_level_id,
            'school_class_id' => $latestEnrollment?->school_class_id,
            'grade_label_en' => trim(implode(' / ', array_filter([$gradeEn, $classEn]))),
            'grade_label_ar' => trim(implode(' / ', array_filter([$gradeAr, $classAr]))),
            'outstanding_balance' => $outstandingBalance,
        ];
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
