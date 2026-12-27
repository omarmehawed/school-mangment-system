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
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dedicated Student Finance & Collections Hub (`/finance/students`)
 * and Finance-Only Student Profile (`/finance/students/{student}`),
 * plus the 3-Pillar mutations (Tuition, Custom Installments, Other Fees) & Quick Discount.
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
        $accounts = StudentFinancialAccount::query()
            ->whereIn('student_id', $studentModels->pluck('id'))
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
            ->whereIn('student_id', $studentModels->pluck('id'))
            ->where('fee_pillar', 'tuition')
            ->selectRaw('student_id, SUM(total_amount) as total_amt')
            ->groupBy('student_id')
            ->pluck('total_amt', 'student_id');

        $otherByStudent = Invoice::query()
            ->whereIn('student_id', $studentModels->pluck('id'))
            ->where('fee_pillar', 'other_mandatory')
            ->selectRaw('student_id, SUM(total_amount) as total_amt')
            ->groupBy('student_id')
            ->pluck('total_amt', 'student_id');

        $rows = $studentModels->map(static function (Student $s) use ($accounts, $overdueAccountIds, $tuitionByStudent, $otherByStudent): array {
            $acc = $accounts->get($s->id);
            $enr = $s->enrollments->first();
            $guardian = $s->guardians->first();
            $balance = (string) ($acc?->balance ?? '0.00');
            $remainingDue = MoneyMath::max('0.00', $balance);
            $credit = (string) ($acc?->unallocated_credit ?? '0.00');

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
                'is_platform_suspended' => (bool) $s->is_platform_suspended,
                'platform_suspension_type' => $s->platform_suspension_type,
            ];
        })->values()->all();

        $otherFees = Schema::hasTable('school_other_fees')
            ? SchoolOtherFee::query()
                ->with(['gateway:id,code,name_en,name_ar', 'creator:id,name,avatar_path', 'updater:id,name,avatar_path'])
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->map(static fn (SchoolOtherFee $f): array => [
                    'id' => $f->id,
                    'academic_year_id' => $f->academic_year_id,
                    'name_en' => $f->name_en,
                    'name_ar' => $f->name_ar,
                    'amount' => (string) $f->amount,
                    'currency_code' => $f->currency_code,
                    'obligation_type' => $f->obligation_type,
                    'expires_at' => $f->expires_at?->toDateString(),
                    'is_expired' => $f->isExpired(),
                    'target_scope' => $f->target_scope,
                    'target_ids' => $f->target_ids ?? [],
                    'payment_gateway_id' => $f->payment_gateway_id,
                    'gateway_name' => $f->gateway?->name_en,
                    'allowed_online_methods' => $f->allowed_online_methods,
                    'actor' => $f->primaryAuditActor(),
                    'updated_at' => $f->updated_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        $openDrawer = CashDrawerSession::query()
            ->where('status', CashDrawerStatus::Open->value)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->latest('opened_at')
            ->first(['id', 'session_number']);

        $refCache = app(ReferenceDataCacheService::class);

        return Inertia::render('finance/students', [
            'currencyCode' => $currency,
            'students' => $rows,
            'otherFees' => $otherFees,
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
     * Dedicated Finance-Only Student Profile (`GET /finance/students/{student}`).
     * Strictly accounting/finance ONLY (zero academic/attendance clutter).
     */
    public function show(Request $request, Student $student): Response
    {
        $student->load([
            'enrollments' => static fn ($q) => $q->with(['gradeLevel:id,name_en,name_ar', 'branch:id,name_en,name_ar'])->latest('id'),
            'guardians' => static fn ($q) => $q->select(['guardians.id', 'guardians.first_name_en', 'guardians.last_name_en', 'guardians.first_name_ar', 'guardians.last_name_ar', 'guardians.primary_phone', 'guardians.email']),
        ]);

        $account = StudentFinancialAccount::query()->where('student_id', $student->id)->first();
        $currency = $account?->currency_code ?? FinanceCurrency::defaultCode();

        $invoices = Invoice::query()
            ->with(['items', 'paymentGateway:id,name_en,name_ar', 'schoolOtherFee:id,obligation_type,expires_at'])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Invoice $inv): array => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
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
            ])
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
            ],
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
            'name_en' => ['sometimes', 'string', 'max:180'],
            'name_ar' => ['sometimes', 'string', 'max:180'],
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'expires_at' => ['nullable', 'date'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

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
