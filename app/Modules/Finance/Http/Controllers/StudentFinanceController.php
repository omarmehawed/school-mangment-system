<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\EnvPaymentGatewaySyncService;
use App\Modules\Finance\Services\ThreePillarFinanceService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dedicated Student Finance & Collections Hub (`/finance/students`),
 * Finance-Only Student Profile (`/finance/students/{student}`),
 * Dedicated Other Fees (`/finance/other-fees` & `/finance/other-fees/{otherFee}`),
 * plus the 3-Pillar mutations & Quick Discount.
 */
final class StudentFinanceController extends Controller
{
    public function __construct(
        private readonly ThreePillarFinanceService $threePillar,
        private readonly EnvPaymentGatewaySyncService $gatewaySync,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $request->filled('branch_id') ? $request->integer('branch_id') : null);
        $currency = FinanceCurrency::defaultCode();

        $onlineGateways = $this->gatewaySync->onlineGateways()->map(static fn ($g): array => [
            'id' => $g->id,
            'code' => $g->code,
            'name' => $g->name_en,
            'driver' => (string) ($g->config['driver'] ?? 'generic_http'),
            'is_active' => $g->is_active,
        ])->values()->all();

        $studentsQuery = Student::query()
            ->with([
                'enrollments' => static fn ($q) => $q->with('gradeLevel:id,name_en,name_ar')->latest('id'),
                'guardians' => static fn ($q) => $q->select(['guardians.id', 'guardians.first_name_en', 'guardians.last_name_en', 'guardians.first_name_ar', 'guardians.last_name_ar', 'guardians.primary_phone']),
            ])
            ->orderByDesc('id')
            ->limit(250);

        if ($branchIds !== null) {
            $studentsQuery->whereHas('enrollments', static fn ($q) => $q->whereIn('branch_id', $branchIds));
        }

        $studentModels = $studentsQuery->get();
        $studentIds = $studentModels->pluck('id');
        $accounts = StudentFinancialAccount::query()
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $todayStr = now()->toDateString();
        $overdueAccountIds = Installment::query()
            ->where('installments.remaining_amount', '>', 0)
            ->where(static fn ($q) => $q->where('installments.status', 'overdue')->orWhereDate('installments.due_date', '<', $todayStr))
            ->join('installment_plans', 'installment_plans.id', '=', 'installments.installment_plan_id')
            ->pluck('installment_plans.student_financial_account_id')
            ->unique()
            ->flip();

        $tuitionByStudent = Invoice::query()
            ->whereIn('student_id', $studentIds)
            ->where('fee_pillar', 'tuition')
            ->selectRaw('student_id, SUM(total_amount) as total_amt')
            ->groupBy('student_id')
            ->pluck('total_amt', 'student_id');

        $otherByStudent = Invoice::query()
            ->whereIn('student_id', $studentIds)
            ->where('fee_pillar', 'other_mandatory')
            ->selectRaw('student_id, SUM(total_amount) as total_amt')
            ->groupBy('student_id')
            ->pluck('total_amt', 'student_id');

        // Single aggregate query for Previous Academic Year Arrears (zero N+1)
        $activeYearId = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->value('id');
        $prevArrearsByStudent = $activeYearId !== null
            ? Invoice::query()
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('academic_year_id')
                ->where('academic_year_id', '!=', $activeYearId)
                ->where('outstanding_amount', '>', 0)
                ->whereNotIn('status', ['void', 'cancelled', 'paid'])
                ->whereDoesntHave('schoolOtherFee', static fn ($q) => $q->where('obligation_type', 'optional'))
                ->selectRaw('student_id, SUM(outstanding_amount) as arrears_total')
                ->groupBy('student_id')
                ->pluck('arrears_total', 'student_id')
            : collect();

        $rows = $studentModels->map(static function (Student $s) use ($accounts, $overdueAccountIds, $tuitionByStudent, $otherByStudent, $prevArrearsByStudent): array {
            $acc = $accounts->get($s->id);
            $enr = $s->enrollments->first();
            $guardian = $s->guardians->first();
            $balance = (string) ($acc?->balance ?? '0.00');
            $remainingDue = MoneyMath::max('0.00', $balance);
            $credit = (string) ($acc?->unallocated_credit ?? '0.00');
            $prevArrears = MoneyMath::normalize((string) ($prevArrearsByStudent[$s->id] ?? '0'));

            return [
                'id' => $s->id,
                'account_id' => $acc?->id,
                'student_number' => $s->student_number,
                'name_en' => $s->fullName('en'),
                'name_ar' => $s->fullName('ar'),
                'avatar_url' => $s->avatar_thumb_url ?? $s->avatar_url,
                'grade_level_id' => $enr?->grade_level_id,
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'guardian_name_en' => $guardian?->fullName('en'),
                'guardian_name_ar' => $guardian?->fullName('ar'),
                'guardian_phone' => $guardian?->primary_phone,
                'tuition_total' => MoneyMath::normalize((string) ($tuitionByStudent[$s->id] ?? '0')),
                'other_mandatory_total' => MoneyMath::normalize((string) ($otherByStudent[$s->id] ?? '0')),
                'total_fees' => MoneyMath::normalize((string) ($acc?->total_charged ?? '0')),
                'discounts' => MoneyMath::normalize((string) ($acc?->total_discounted ?? '0')),
                'paid_amount' => MoneyMath::normalize((string) ($acc?->total_paid ?? '0')),
                'remaining_due' => $remainingDue,
                'credit_balance' => MoneyMath::normalize($credit),
                'has_overdue' => $acc !== null && $overdueAccountIds->has($acc->id),
                'has_previous_arrears' => (float) $prevArrears > 0.0,
                'previous_arrears_total' => $prevArrears,
                'is_platform_suspended' => (bool) $s->is_platform_suspended,
                'platform_suspension_type' => $s->platform_suspension_type,
            ];
        })->values()->all();

        $openDrawer = CashDrawerSession::query()
            ->where('status', CashDrawerStatus::Open->value)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->latest('opened_at')
            ->first(['id', 'session_number']);

        $refCache = app(ReferenceDataCacheService::class);

        return Inertia::render('finance/students', [
            'currencyCode' => $currency,
            'students' => $rows,
            'onlineGateways' => $onlineGateways,
            'hasOpenCashDrawer' => $openDrawer !== null,
            'openCashDrawerNumber' => $openDrawer?->session_number,
            'lookups' => [
                'branches' => $refCache->activeBranches(),
                'grade_levels' => $refCache->gradeLevels(),
                'academic_years' => AcademicYear::query()
                    ->orderByDesc('is_current')
                    ->orderByDesc('id')
                    ->get(['id', 'name_en', 'name_ar', 'is_current']),
            ],
        ]);
    }

    /**
     * Dedicated Other Fees Page (`GET /finance/other-fees`).
     */
    public function otherFeesIndex(Request $request): Response
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));
        $academicYearId = $request->filled('academic_year_id') ? $request->integer('academic_year_id') : null;
        $obligationType = trim((string) $request->query('obligation_type', 'all'));
        $gradeLevelId = $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null;
        $search = trim((string) $request->query('search', ''));
        $currency = FinanceCurrency::defaultCode();

        $refCache = app(ReferenceDataCacheService::class);
        $gradeLevels = collect($refCache->gradeLevels());
        $gradeMap = $gradeLevels->keyBy('id');

        $query = SchoolOtherFee::query()
            ->with([
                'academicYear:id,name_en,name_ar,is_current',
                'gateway:id,code,name_en,name_ar',
                'creator:id,name,avatar_path',
                'updater:id,name,avatar_path',
            ]);

        if ($academicYearId !== null) {
            $query->where('academic_year_id', $academicYearId);
        }
        if (in_array($obligationType, ['mandatory', 'optional'], true)) {
            $query->where('obligation_type', $obligationType);
        }
        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $like = "%{$search}%";
                $q->where('name_en', 'like', $like)->orWhere('name_ar', 'like', $like);
            });
        }
        if ($gradeLevelId !== null) {
            $query->where(static function (Builder $q) use ($gradeLevelId): void {
                $q->where('target_scope', 'all_grades')
                    ->orWhere(static function (Builder $sub) use ($gradeLevelId): void {
                        $sub->where('target_scope', 'specific_grades')
                            ->whereJsonContains('target_ids', $gradeLevelId);
                    });
            });
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(static function (SchoolOtherFee $f) use ($gradeMap): array {
            $ids = is_array($f->target_ids) ? array_map('intval', $f->target_ids) : [];
            $targetGradeNamesEn = [];
            $targetGradeNamesAr = [];
            if ($f->target_scope === 'specific_grades') {
                foreach ($ids as $gid) {
                    $g = $gradeMap->get($gid);
                    if ($g !== null) {
                        $targetGradeNamesEn[] = is_array($g) ? ($g['name_en'] ?? "#{$gid}") : ($g->name_en ?? "#{$gid}");
                        $targetGradeNamesAr[] = is_array($g) ? ($g['name_ar'] ?? $g['name_en'] ?? "#{$gid}") : ($g->name_ar ?? $g->name_en ?? "#{$gid}");
                    }
                }
            }

            return [
                'id' => $f->id,
                'academic_year_id' => $f->academic_year_id,
                'academic_year_en' => $f->academicYear?->name_en ?? '—',
                'academic_year_ar' => $f->academicYear?->name_ar ?? '—',
                'name_en' => $f->name_en,
                'name_ar' => $f->name_ar,
                'amount' => MoneyMath::normalize((string) $f->amount),
                'currency_code' => $f->currency_code,
                'obligation_type' => $f->obligation_type,
                'expires_at' => $f->expires_at?->toDateString(),
                'is_expired' => $f->isExpired(),
                'target_scope' => $f->target_scope,
                'target_ids' => $ids,
                'target_grade_names_en' => $targetGradeNamesEn,
                'target_grade_names_ar' => $targetGradeNamesAr,
                'payment_gateway_id' => $f->payment_gateway_id,
                'gateway_name_en' => $f->gateway?->name_en,
                'gateway_name_ar' => $f->gateway?->name_ar,
                'allowed_online_methods' => $f->allowed_online_methods,
                'notes' => $f->notes,
                'actor' => $f->primaryAuditActor(),
                'updated_at' => $f->updated_at?->toIso8601String(),
            ];
        });

        $onlineGateways = $this->gatewaySync->onlineGateways()->map(static fn ($g): array => [
            'id' => $g->id,
            'code' => $g->code,
            'name' => $g->name_en,
            'driver' => (string) ($g->config['driver'] ?? 'generic_http'),
            'is_active' => $g->is_active,
        ])->values()->all();

        $studentsLookup = Student::query()
            ->orderBy('id')
            ->limit(300)
            ->get(['id', 'student_number', 'first_name', 'father_full_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar'])
            ->map(static fn (Student $s): array => [
                'id' => $s->id,
                'student_number' => $s->student_number,
                'name_en' => $s->fullName('en'),
                'name_ar' => $s->fullName('ar'),
            ])->values()->all();

        return Inertia::render('finance/other-fees', [
            'currencyCode' => $currency,
            'otherFees' => $paginator,
            'onlineGateways' => $onlineGateways,
            'filters' => [
                'academic_year_id' => $academicYearId ? (string) $academicYearId : '',
                'obligation_type' => $obligationType,
                'grade_level_id' => $gradeLevelId ? (string) $gradeLevelId : '',
                'search' => $search,
            ],
            'lookups' => [
                'grade_levels' => $gradeLevels->values()->all(),
                'academic_years' => AcademicYear::query()
                    ->orderByDesc('is_current')
                    ->orderByDesc('id')
                    ->get(['id', 'name_en', 'name_ar', 'is_current']),
                'students' => $studentsLookup,
            ],
        ]);
    }

    /**
     * Dedicated Other Fee Details & Tracking Mini-Dashboard (`GET /finance/other-fees/{otherFee}`).
     */
    public function otherFeeShow(Request $request, SchoolOtherFee $otherFee): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchIds = FinanceBranchScope::resolveFilterBranchIds($user, $request->filled('branch_id') ? $request->integer('branch_id') : null);
        $perPage = max(1, min((int) $request->integer('per_page', 25), 100));
        $search = trim((string) $request->query('search', ''));
        $gradeLevelId = $request->filled('grade_level_id') ? $request->integer('grade_level_id') : null;
        $statusFilter = trim((string) $request->query('status', 'all'));

        $otherFee->load(['academicYear:id,name_en,name_ar', 'gateway:id,code,name_en,name_ar', 'creator:id,name,avatar_path', 'updater:id,name,avatar_path']);

        $refCache = app(ReferenceDataCacheService::class);
        $gradeLevels = collect($refCache->gradeLevels());
        $gradeMap = $gradeLevels->keyBy('id');

        $targetIds = is_array($otherFee->target_ids) ? array_map('intval', $otherFee->target_ids) : [];
        $targetGradeNamesEn = [];
        $targetGradeNamesAr = [];
        if ($otherFee->target_scope === 'specific_grades') {
            foreach ($targetIds as $gid) {
                $g = $gradeMap->get($gid);
                if ($g !== null) {
                    $targetGradeNamesEn[] = is_array($g) ? ($g['name_en'] ?? "#{$gid}") : ($g->name_en ?? "#{$gid}");
                    $targetGradeNamesAr[] = is_array($g) ? ($g['name_ar'] ?? $g['name_en'] ?? "#{$gid}") : ($g->name_ar ?? $g->name_en ?? "#{$gid}");
                }
            }
        }

        // Resolve all targeted active students cleanly (zero N+1)
        $studentsQuery = Student::query()
            ->with([
                'enrollments' => static fn ($q) => $q->with('gradeLevel:id,name_en,name_ar')->latest('id'),
            ])
            ->where('status', 'active');

        if ($branchIds !== null) {
            $studentsQuery->whereHas('enrollments', static fn ($q) => $q->whereIn('branch_id', $branchIds));
        }

        if ($otherFee->target_scope === 'specific_students') {
            $studentsQuery->whereIn('id', $targetIds !== [] ? $targetIds : [0]);
        } elseif ($otherFee->target_scope === 'specific_grades') {
            $studentsQuery->whereHas('enrollments', static function (Builder $eq) use ($targetIds, $otherFee): void {
                $eq->whereIn('grade_level_id', $targetIds !== [] ? $targetIds : [0])
                    ->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->when($otherFee->academic_year_id !== null, static fn ($q) => $q->where('academic_year_id', $otherFee->academic_year_id));
            });
        } else {
            $studentsQuery->whereHas('enrollments', static function (Builder $eq) use ($otherFee): void {
                $eq->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->when($otherFee->academic_year_id !== null, static fn ($q) => $q->where('academic_year_id', $otherFee->academic_year_id));
            });
        }

        $targetedStudents = $studentsQuery->orderBy('id')->get([
            'id', 'student_number', 'first_name', 'father_full_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'photo_path', 'user_id',
        ]);

        // Load all invoices & allocations linked to this Other Fee in 1 eager query
        $invoicesByStudent = Invoice::query()
            ->with(['allocations.transaction' => static fn ($q) => $q->select(['id', 'reference', 'amount', 'payment_channel', 'gateway_code', 'confirmed_at', 'created_at'])])
            ->where('school_other_fee_id', $otherFee->id)
            ->whereNotIn('status', ['void', 'cancelled'])
            ->get()
            ->keyBy('student_id');

        $feeAmount = MoneyMath::normalize((string) $otherFee->amount);
        $paidCount = 0;
        $unpaidCount = 0;
        $collectedTotal = '0.00';
        $remainingTotal = '0.00';

        $allRows = $targetedStudents->map(static function (Student $s) use ($invoicesByStudent, $feeAmount, &$paidCount, &$unpaidCount, &$collectedTotal, &$remainingTotal): array {
            $enr = $s->enrollments->first();
            $inv = $invoicesByStudent->get($s->id);
            $paidAmt = MoneyMath::normalize((string) ($inv?->paid_amount ?? '0'));
            $isPaid = $inv !== null && ((float) $inv->outstanding_amount <= 0.009 && (float) $paidAmt > 0.0);
            $latestTx = $inv?->allocations?->sortByDesc('id')->first()?->transaction;

            if ($isPaid) {
                $paidCount++;
                $collectedTotal = MoneyMath::add($collectedTotal, $paidAmt);
            } else {
                $unpaidCount++;
                $rem = $inv !== null ? MoneyMath::max('0.00', (string) $inv->outstanding_amount) : $feeAmount;
                $remainingTotal = MoneyMath::add($remainingTotal, $rem);
            }

            return [
                'student_id' => $s->id,
                'student_number' => $s->student_number ?? '—',
                'name_en' => $s->fullName('en'),
                'name_ar' => $s->fullName('ar'),
                'avatar_url' => $s->avatar_thumb_url ?? $s->avatar_url,
                'grade_level_id' => $enr?->grade_level_id,
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'payment_status' => $isPaid ? 'paid' : 'unpaid',
                'amount_paid' => $paidAmt,
                'paid_at' => ($latestTx?->confirmed_at ?? $latestTx?->created_at)?->toIso8601String(),
                'payment_channel' => $latestTx?->payment_channel,
                'gateway_code' => $latestTx?->gateway_code,
                'receipt_url' => $latestTx !== null ? "/finance/payments/{$latestTx->id}/receipt.pdf" : null,
                'profile_url' => "/finance/students/{$s->id}",
            ];
        });

        $totalTargeted = $targetedStudents->count();
        $collectionRate = $totalTargeted > 0 ? round(($paidCount / $totalTargeted) * 100, 1) : 0.0;

        // Filter & server-side paginate
        $filtered = $allRows->filter(static function (array $row) use ($search, $gradeLevelId, $statusFilter): bool {
            if ($gradeLevelId !== null && (int) ($row['grade_level_id'] ?? 0) !== $gradeLevelId) {
                return false;
            }
            if ($statusFilter === 'paid' && $row['payment_status'] !== 'paid') {
                return false;
            }
            if ($statusFilter === 'unpaid' && $row['payment_status'] !== 'unpaid') {
                return false;
            }
            if ($search !== '') {
                $q = mb_strtolower($search);
                $hay = mb_strtolower("{$row['name_en']} {$row['name_ar']} {$row['student_number']}");
                if (! str_contains($hay, $q)) {
                    return false;
                }
            }

            return true;
        })->values();

        $page = max(1, (int) $request->integer('page', 1));
        $paginator = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $onlineGateways = $this->gatewaySync->onlineGateways()->map(static fn ($g): array => [
            'id' => $g->id,
            'code' => $g->code,
            'name' => $g->name_en,
            'driver' => (string) ($g->config['driver'] ?? 'generic_http'),
            'is_active' => $g->is_active,
        ])->values()->all();

        return Inertia::render('finance/other-fee-show', [
            'currencyCode' => $otherFee->currency_code ?: FinanceCurrency::defaultCode(),
            'otherFee' => [
                'id' => $otherFee->id,
                'academic_year_id' => $otherFee->academic_year_id,
                'academic_year_en' => $otherFee->academicYear?->name_en ?? '—',
                'academic_year_ar' => $otherFee->academicYear?->name_ar ?? '—',
                'name_en' => $otherFee->name_en,
                'name_ar' => $otherFee->name_ar,
                'amount' => $feeAmount,
                'currency_code' => $otherFee->currency_code,
                'obligation_type' => $otherFee->obligation_type,
                'expires_at' => $otherFee->expires_at?->toDateString(),
                'is_expired' => $otherFee->isExpired(),
                'target_scope' => $otherFee->target_scope,
                'target_ids' => $targetIds,
                'target_grade_names_en' => $targetGradeNamesEn,
                'target_grade_names_ar' => $targetGradeNamesAr,
                'payment_gateway_id' => $otherFee->payment_gateway_id,
                'gateway_name_en' => $otherFee->gateway?->name_en,
                'gateway_name_ar' => $otherFee->gateway?->name_ar,
                'allowed_online_methods' => $otherFee->allowed_online_methods,
                'notes' => $otherFee->notes,
                'actor' => $otherFee->primaryAuditActor(),
                'updated_at' => $otherFee->updated_at?->toIso8601String(),
            ],
            'kpis' => [
                'total_targeted' => $totalTargeted,
                'paid_count' => $paidCount,
                'collected_amount' => $collectedTotal,
                'unpaid_count' => $unpaidCount,
                'remaining_amount' => $remainingTotal,
                'collection_rate' => $collectionRate,
            ],
            'students' => $paginator,
            'onlineGateways' => $onlineGateways,
            'filters' => [
                'search' => $search,
                'grade_level_id' => $gradeLevelId ? (string) $gradeLevelId : '',
                'status' => $statusFilter,
            ],
            'lookups' => [
                'grade_levels' => $gradeLevels->values()->all(),
                'academic_years' => AcademicYear::query()
                    ->orderByDesc('is_current')
                    ->orderByDesc('id')
                    ->get(['id', 'name_en', 'name_ar', 'is_current']),
            ],
        ]);
    }

    /**
     * Dedicated Finance-Only Student Profile (`GET /finance/students/{student}`).
     */
    public function show(Request $request, Student $student): Response
    {
        $student->load([
            'enrollments' => static fn ($q) => $q->with(['gradeLevel:id,name_en,name_ar', 'branch:id,name_en,name_ar'])->latest('id'),
            'guardians' => static fn ($q) => $q->select(['guardians.id', 'guardians.first_name_en', 'guardians.last_name_en', 'guardians.first_name_ar', 'guardians.last_name_ar', 'guardians.primary_phone', 'guardians.email']),
        ]);

        $account = StudentFinancialAccount::query()->where('student_id', $student->id)->first();
        $currency = $account?->currency_code ?? FinanceCurrency::defaultCode();
        $activeYearId = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->value('id');

        $invoiceModels = Invoice::query()
            ->with(['items', 'academicYear:id,name_en,name_ar,is_current', 'paymentGateway:id,name_en,name_ar', 'schoolOtherFee:id,obligation_type,expires_at'])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        $invoices = $invoiceModels->map(static fn (Invoice $inv): array => [
            'id' => $inv->id,
            'invoice_number' => $inv->invoice_number,
            'academic_year_id' => $inv->academic_year_id,
            'academic_year_en' => $inv->academicYear?->name_en,
            'academic_year_ar' => $inv->academicYear?->name_ar,
            'fee_pillar' => $inv->fee_pillar ?? 'tuition',
            'total_amount' => (string) $inv->total_amount,
            'discount_total' => (string) $inv->discount_total,
            'paid_amount' => (string) $inv->paid_amount,
            'outstanding_amount' => (string) $inv->outstanding_amount,
            'status' => $inv->status->value,
            'due_date' => $inv->due_date?->toDateString(),
            'gateway_name' => $inv->paymentGateway?->name_en,
            'allowed_online_methods' => $inv->allowed_online_methods,
            'items' => $inv->items->map(static fn ($it): array => [
                'id' => $it->id,
                'description_en' => $it->description,
                'description_ar' => $it->description_ar ?? $it->description,
                'line_total' => (string) $it->line_total,
            ])->values()->all(),
        ])->values()->all();

        // Previous Academic Years Arrears — STRICTLY mandatory obligations only (excludes optional other fees)
        $previousArrearsTotal = '0.00';
        $previousYearArrears = $invoiceModels
            ->filter(static fn (Invoice $inv): bool => $activeYearId !== null
                && $inv->academic_year_id !== null
                && $inv->academic_year_id !== (int) $activeYearId
                && (float) $inv->outstanding_amount > 0.0
                && ! in_array($inv->status->value, ['void', 'cancelled', 'paid'], true)
                && $inv->schoolOtherFee?->obligation_type !== 'optional')
            ->map(static function (Invoice $inv) use (&$previousArrearsTotal): array {
                $rem = MoneyMath::normalize((string) $inv->outstanding_amount);
                $previousArrearsTotal = MoneyMath::add($previousArrearsTotal, $rem);

                return [
                    'invoice_id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'academic_year_id' => $inv->academic_year_id,
                    'academic_year_en' => $inv->academicYear?->name_en ?? 'Prior Year',
                    'academic_year_ar' => $inv->academicYear?->name_ar ?? 'سنة سابقة',
                    'description_en' => $inv->items->pluck('description')->filter()->implode(', ') ?: $inv->invoice_number,
                    'description_ar' => $inv->items->map(static fn ($it) => $it->description_ar ?? $it->description)->filter()->implode('، ') ?: $inv->invoice_number,
                    'total_amount' => MoneyMath::normalize((string) $inv->total_amount),
                    'paid_amount' => MoneyMath::normalize((string) $inv->paid_amount),
                    'remaining_amount' => $rem,
                    'due_date' => $inv->due_date?->toDateString(),
                ];
            })
            ->values()
            ->all();

        $installments = $account !== null
            ? Installment::query()
                ->with('plan:id,plan_number,name_en,name_ar,invoice_id')
                ->whereHas('plan', static fn ($q) => $q->where('student_financial_account_id', $account->id))
                ->orderBy('due_date')
                ->orderBy('sequence_number')
                ->get()
                ->map(static fn (Installment $inst): array => [
                    'id' => $inst->id,
                    'sequence_number' => $inst->sequence_number,
                    'due_date' => $inst->due_date->toDateString(),
                    'amount_due' => (string) $inst->amount_due,
                    'paid_amount' => (string) $inst->paid_amount,
                    'remaining_amount' => (string) $inst->remaining_amount,
                    'status' => $inst->status->value,
                    'is_overdue' => $inst->due_date->isPast() && (float) $inst->remaining_amount > 0,
                    'paid_at' => $inst->paid_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        $payments = $account !== null
            ? PaymentTransaction::query()
                ->with(['recorder:id,name,avatar_path', 'allocations.invoice:id,invoice_number,fee_pillar'])
                ->where('student_financial_account_id', $account->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(static fn (PaymentTransaction $tx): array => [
                    'id' => $tx->id,
                    'reference' => $tx->reference,
                    'amount' => (string) $tx->amount,
                    'currency_code' => $tx->currency_code,
                    'payment_channel' => $tx->payment_channel ?? 'cash_at_school',
                    'status' => $tx->status->value,
                    'has_pos_slip' => ! empty($tx->pos_receipt_path),
                    'pos_slip_url' => ! empty($tx->pos_receipt_path) ? "/finance/payments/{$tx->id}/pos-slip" : null,
                    'pos_reference_number' => $tx->pos_reference_number,
                    'receipt_url' => "/finance/payments/{$tx->id}/receipt.pdf",
                    'invoice_numbers' => $tx->allocations->map(static fn ($a) => $a->invoice?->invoice_number)->filter()->unique()->values()->all(),
                    'paid_at' => ($tx->confirmed_at ?? $tx->created_at)?->toIso8601String(),
                    'actor' => $tx->recorder !== null
                        ? ['id' => $tx->recorder->id, 'name' => $tx->recorder->name, 'avatar_url' => $tx->recorder->avatar_thumb_url ?? $tx->recorder->avatar_url]
                        : null,
                ])
                ->values()
                ->all()
            : [];

        $enr = $student->enrollments->first();
        $guardian = $student->guardians->first();

        return Inertia::render('finance/student-profile', [
            'currencyCode' => $currency,
            'student' => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'name_en' => $student->fullName('en'),
                'name_ar' => $student->fullName('ar'),
                'avatar_url' => $student->avatar_url,
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'branch_id' => $enr?->branch_id,
                'branch_en' => $enr?->branch?->name_en ?? '—',
                'branch_ar' => $enr?->branch?->name_ar ?? '—',
                'guardian_name_en' => $guardian?->fullName('en'),
                'guardian_name_ar' => $guardian?->fullName('ar'),
                'guardian_phone' => $guardian?->primary_phone,
                'is_platform_suspended' => (bool) $student->is_platform_suspended,
                'platform_suspension_type' => $student->platform_suspension_type,
                'account_id' => $account?->id,
                'statement_url' => $account !== null ? "/finance/accounts/{$account->id}/statement.pdf" : null,
            ],
            'summary' => [
                'total_charged' => MoneyMath::normalize((string) ($account?->total_charged ?? '0')),
                'total_discounted' => MoneyMath::normalize((string) ($account?->total_discounted ?? '0')),
                'total_paid' => MoneyMath::normalize((string) ($account?->total_paid ?? '0')),
                'remaining_due' => MoneyMath::max('0.00', (string) ($account?->balance ?? '0')),
                'previous_arrears_total' => $previousArrearsTotal,
            ],
            'previousYearArrears' => $previousYearArrears,
            'invoices' => $invoices,
            'installments' => $installments,
            'payments' => $payments,
        ]);
    }

    public function assignTuition(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'scope' => ['required', 'string', 'in:all_grades,specific_grades,specific_students'],
            'base_amount' => ['nullable', 'numeric', 'gt:0'],
            'grade_exceptions' => ['nullable', 'array'],
            'grade_prices' => ['nullable', 'array'],
            'student_ids' => ['nullable', 'array'],
            'student_amount' => ['nullable', 'numeric', 'gt:0'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $res = $this->threePillar->assignTuitionFees($validated, $actor->id);

        return back()->with('success', __('Tuition fees assigned to :billed student(s), skipped :skipped.', [
            'billed' => $res['billed_count'],
            'skipped' => $res['skipped_count'],
        ]));
    }

    public function createInstallments(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'stages' => ['required', 'array', 'min:2', 'max:24'],
            'stages.*.label' => ['nullable', 'string', 'max:100'],
            'stages.*.amount' => ['required', 'numeric', 'gt:0'],
            'stages.*.due_date' => ['required', 'date'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $res = $this->threePillar->createCustomInstallments($validated, $actor->id);

        return back()->with('success', __('Installment schedule created for :count student(s).', ['count' => $res['created_count']]));
    }

    public function storeOtherFee(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name_en' => ['nullable', 'string', 'max:180', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:180', 'required_without:name_en'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'obligation_type' => ['required', 'string', 'in:mandatory,optional'],
            'expires_at' => ['nullable', 'date', 'required_if:obligation_type,optional'],
            'target_scope' => ['required', 'string', 'in:all_grades,specific_grades,specific_students'],
            'target_ids' => ['nullable', 'array'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->threePillar->createOtherFee($validated, $actor->id);

        return back()->with('success', __('Other fee created successfully.'));
    }

    public function updateOtherFee(Request $request, SchoolOtherFee $otherFee): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'name_en' => ['nullable', 'string', 'max:180'],
            'name_ar' => ['nullable', 'string', 'max:180'],
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'obligation_type' => ['sometimes', 'string', 'in:mandatory,optional'],
            'expires_at' => ['nullable', 'date'],
            'target_scope' => ['sometimes', 'string', 'in:all_grades,specific_grades,specific_students'],
            'target_ids' => ['nullable', 'array'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        if ($nameEn === '' && $nameAr !== '') {
            $validated['name_en'] = $nameAr;
        } elseif ($nameAr === '' && $nameEn !== '') {
            $validated['name_ar'] = $nameEn;
        } elseif ($nameEn === '' && $nameAr === '') {
            unset($validated['name_en'], $validated['name_ar']);
        }

        if (($validated['obligation_type'] ?? $otherFee->obligation_type) === 'mandatory') {
            $validated['expires_at'] = null;
        }

        if (isset($validated['target_scope']) && $validated['target_scope'] === 'all_grades') {
            $validated['target_ids'] = [];
        }

        $otherFee->update(array_merge($validated, ['updated_by' => $actor->id]));

        return back()->with('success', __('Other fee updated successfully.'));
    }

    public function destroyOtherFee(Request $request, SchoolOtherFee $otherFee): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $otherFee->update(['deleted_by' => $actor->id]);
        $otherFee->delete();

        return back()->with('success', __('Other fee deleted.'));
    }

    public function quickDiscount(Request $request, Student $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'discount_type' => ['required', 'string', 'in:fixed,percentage'],
            'value' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->threePillar->applyQuickTuitionDiscount($student, $validated, $actor->id);
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->withErrors(['discount' => $e->getMessage()]);
        }

        return back()->with('success', __('Discount applied and student balance recalculated.'));
    }
}
