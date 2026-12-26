<?php

declare(strict_types=1);

namespace App\Modules\Core\Services;

use App\Models\AdminAnnouncement;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\PayrollRun;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\Schema;

/**
 * 100% Permission-Driven Dynamic Dashboard Service (Widget Registry Architecture).
 *
 * STRICT RULES:
 * - Never hardcodes role names — resolves every Quick Action, KPI, and Widget strictly
 *   from `$user->can(...)` effective permissions.
 * - Never runs DB queries or emits Inertia keys for unauthorized modules (zero data leakage).
 * - Enforces branch isolation for branch-scoped staff accounts.
 * - Zero lazy loading (100% compatible with Model::preventLazyLoading()).
 */
final class DynamicDashboardService
{
    /**
     * Resolve allowed branch IDs for the authenticated user.
     * Returns `null` for school-wide authority, or a list of branch IDs for branch-scoped staff.
     *
     * @return list<int>|null
     */
    public function resolveAllowedBranchIds(User $user): ?array
    {
        if ($user->isSchoolAdministrator()) {
            return null;
        }

        $hasSchoolWideRole = $user->roles()
            ->where('scope', AuthorizationScope::SchoolWide->value)
            ->exists();

        if ($hasSchoolWideRole) {
            return null;
        }

        if (! Schema::hasTable('staff_profiles')) {
            return null;
        }

        $staff = StaffProfile::query()
            ->where('user_id', $user->id)
            ->first(['id', 'branch_id']);

        if ($staff === null) {
            return null;
        }

        $branchIds = [];
        if ($staff->branch_id !== null) {
            $branchIds[] = (int) $staff->branch_id;
        }

        if (Schema::hasTable('staff_branch_assignments')) {
            $assigned = \Illuminate\Support\Facades\DB::table('staff_branch_assignments')
                ->where('staff_profile_id', $staff->id)
                ->where('status', 'active')
                ->pluck('branch_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            $branchIds = array_values(array_unique([...$branchIds, ...$assigned]));
        }

        return $branchIds !== [] ? $branchIds : null;
    }

    /**
     * Fast primary payload rendered immediately on page load:
     * header context, dynamic quick_actions, and permission-gated KPIs.
     *
     * @return array<string, mixed>
     */
    public function primaryPayload(User $user): array
    {
        $branchIds = $this->resolveAllowedBranchIds($user);
        $currency = FinanceCurrency::defaultCode();

        $activeBranch = null;
        if ($branchIds !== null && count($branchIds) === 1 && Schema::hasTable('branches')) {
            $b = Branch::query()->find($branchIds[0], ['id', 'name_en', 'name_ar']);
            if ($b !== null) {
                $activeBranch = ['id' => $b->id, 'name_en' => $b->name_en, 'name_ar' => $b->name_ar];
            }
        }

        return [
            'context' => [
                'today_iso' => now()->toDateString(),
                'currency_code' => $currency,
                'branch_scoped' => $branchIds !== null,
                'branch' => $activeBranch,
            ],
            'quick_actions' => $this->buildQuickActions($user),
            'kpis' => $this->buildKpis($user, $branchIds, $currency),
            'announcements_widget' => $this->buildAnnouncementsWidget($user),
        ];
    }

    /**
     * Heavy secondary widgets wrapped in `Inertia::defer()` so the shell paints instantly.
     * Only executes queries and returns keys for modules the user is permitted to view.
     *
     * @return array<string, mixed>
     */
    public function deferredWidgets(User $user): array
    {
        $branchIds = $this->resolveAllowedBranchIds($user);
        $currency = FinanceCurrency::defaultCode();
        $widgets = [];

        if ($this->canStudentsOrAdmissions($user)) {
            $widgets['student_affairs'] = $this->buildStudentAffairsWidget($user, $branchIds);
        }

        if ($this->canFinance($user)) {
            $widgets['finance'] = $this->buildFinanceWidget($branchIds, $currency);
        }

        if ($this->canExams($user)) {
            $widgets['examinations'] = $this->buildExaminationsWidget($branchIds);
        }

        if ($this->canAttendance($user)) {
            $widgets['attendance'] = $this->buildAttendanceWidget($branchIds);
        }

        if ($this->canStaffOrUsers($user)) {
            $widgets['staff_access'] = $this->buildStaffAccessWidget($branchIds);
        }

        return $widgets;
    }

    /**
     * @return list<array{id: string, label_en: string, label_ar: string, href: string, icon: string, variant?: string}>
     */
    private function buildQuickActions(User $user): array
    {
        $actions = [];

        if ($user->can('students.create') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'register_student', 'label_en' => 'Register Student', 'label_ar' => 'تسجيل طالب', 'href' => '/students', 'icon' => 'user-plus'];
        }
        if ($user->can('admission_applications.view') || $user->can('admission.applications.view') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'review_admissions', 'label_en' => 'Review Admissions', 'label_ar' => 'مراجعة طلبات القبول', 'href' => '/students/applications', 'icon' => 'clipboard-list'];
        }
        if ($user->can('attendance.record') || $user->can('attendance.view') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'take_attendance', 'label_en' => 'Take Attendance', 'label_ar' => 'تسجيل الحضور', 'href' => '/attendance', 'icon' => 'user-check'];
        }
        if ($user->can('finance.payments.record') || $user->can('finance.create_payment') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'collect_payment', 'label_en' => 'Collect Payment', 'label_ar' => 'تحصيل دفعة', 'href' => '/finance?tab=payments', 'icon' => 'credit-card'];
        }
        if ($user->can('finance.charges.manage') || $user->can('finance.invoices.manage') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'assign_fees', 'label_en' => 'Assign Fees', 'label_ar' => 'إسناد المصروفات', 'href' => '/finance?tab=invoices', 'icon' => 'wallet'];
        }
        if ($user->can('examinations.view') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'exam_timetable', 'label_en' => 'Exam Timetable', 'label_ar' => 'جدول الامتحانات', 'href' => '/examinations/timetable', 'icon' => 'calendar'];
        }
        if ($user->can('students.platform_access.manage') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'platform_holds', 'label_en' => 'Platform Holds', 'label_ar' => 'إيقافات المنصة', 'href' => '/students?financial_filter=suspended', 'icon' => 'shield-alert'];
        }
        if ($user->can('users.view') || $user->isSchoolAdministrator()) {
            $actions[] = ['id' => 'announcements', 'label_en' => 'Send Announcement', 'label_ar' => 'إرسال إعلان', 'href' => '/admin/announcements', 'icon' => 'megaphone'];
        }

        return array_slice($actions, 0, 6);
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return list<array{id: string, module: string, label_en: string, label_ar: string, value: string, sub_en?: string, sub_ar?: string, icon: string, tone: string, href: string}>
     */
    private function buildKpis(User $user, ?array $branchIds, string $currency): array
    {
        $kpis = [];

        // 1. Students & Admissions
        if ($this->canStudentsOrAdmissions($user) && Schema::hasTable('students')) {
            $studentQuery = Student::query()->where('status', 'active');
            $this->scopeStudentsByBranch($studentQuery, $branchIds);
            $activeStudents = $studentQuery->count();

            $suspendedQuery = Student::query()->where('is_platform_suspended', true);
            $this->scopeStudentsByBranch($suspendedQuery, $branchIds);
            $suspendedCount = $suspendedQuery->count();

            $pendingAdmissions = Schema::hasTable('admission_applications')
                ? AdmissionApplication::query()
                    ->whereIn('status', ['submitted', 'under_review', 'pending'])
                    ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                    ->count()
                : 0;

            $kpis[] = [
                'id' => 'active_students',
                'module' => 'students',
                'label_en' => 'Active Students',
                'label_ar' => 'الطلاب النشطون',
                'value' => number_format($activeStudents),
                'sub_en' => $suspendedCount > 0 ? "{$suspendedCount} on platform hold" : 'All active on platform',
                'sub_ar' => $suspendedCount > 0 ? "{$suspendedCount} موقوف على المنصة" : 'جميعهم مفعلون على المنصة',
                'icon' => 'graduation-cap',
                'tone' => 'primary',
                'href' => '/students',
            ];

            if ($user->can('admission_applications.view') || $user->can('admission.applications.view') || $user->isSchoolAdministrator()) {
                $kpis[] = [
                    'id' => 'pending_admissions',
                    'module' => 'admissions',
                    'label_en' => 'Pending Admissions',
                    'label_ar' => 'طلبات قبول معلقة',
                    'value' => number_format($pendingAdmissions),
                    'sub_en' => 'Awaiting review',
                    'sub_ar' => 'بانتظار المراجعة',
                    'icon' => 'clipboard-list',
                    'tone' => $pendingAdmissions > 0 ? 'amber' : 'neutral',
                    'href' => '/students/applications',
                ];
            }
        }

        // 2. Attendance
        if ($this->canAttendance($user) && Schema::hasTable('attendance_records') && Schema::hasTable('attendance_sessions')) {
            $today = now()->toDateString();
            $todayRecords = AttendanceRecord::query()
                ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
                ->whereDate('attendance_sessions.session_date', $today)
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('attendance_sessions.branch_id', $branchIds))
                ->selectRaw("COUNT(*) as total_cnt, SUM(CASE WHEN attendance_records.recorded_status IN ('present','late') THEN 1 ELSE 0 END) as present_cnt, SUM(CASE WHEN attendance_records.recorded_status = 'absent' THEN 1 ELSE 0 END) as absent_cnt")
                ->first();

            $totalRec = (int) ($todayRecords->total_cnt ?? 0);
            $presentRec = (int) ($todayRecords->present_cnt ?? 0);
            $absentRec = (int) ($todayRecords->absent_cnt ?? 0);
            $rate = $totalRec > 0 ? round(($presentRec / $totalRec) * 100, 1) : 0.0;

            $kpis[] = [
                'id' => 'attendance_today',
                'module' => 'attendance',
                'label_en' => "Today's Attendance",
                'label_ar' => 'نسبة حضور اليوم',
                'value' => $totalRec > 0 ? "{$rate}%" : '—',
                'sub_en' => $totalRec > 0 ? "{$absentRec} absent today" : 'No registers submitted yet',
                'sub_ar' => $totalRec > 0 ? "{$absentRec} غياب اليوم" : 'لم تُرصد كشوف بعد',
                'icon' => 'user-check',
                'tone' => 'emerald',
                'href' => '/attendance',
            ];
        }

        // 3. Finance (Real-time — NEVER cached)
        if ($this->canFinance($user) && Schema::hasTable('payment_transactions') && Schema::hasTable('student_financial_accounts')) {
            $todayCollections = (float) PaymentTransaction::query()
                ->whereIn('status', ['confirmed', 'succeeded'])
                ->whereDate('created_at', now()->toDateString())
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->sum('amount');

            $acctQuery = StudentFinancialAccount::query()->where('balance', '>', 0);
            if ($branchIds !== null) {
                $acctQuery->whereHas('student.enrollments', static fn ($q) => $q->whereIn('branch_id', $branchIds));
            }
            $totalOutstanding = (float) $acctQuery->sum('balance');

            $overdueCount = Schema::hasTable('installments')
                ? Installment::query()
                    ->where('remaining_amount', '>', 0)
                    ->where(static fn ($q) => $q->where('status', 'overdue')->orWhereDate('due_date', '<', now()->toDateString()))
                    ->when($branchIds !== null, static fn ($q) => $q->whereHas('plan.account.student.enrollments', static fn ($sq) => $sq->whereIn('branch_id', $branchIds)))
                    ->count()
                : 0;

            $kpis[] = [
                'id' => 'finance_today_collections',
                'module' => 'finance',
                'label_en' => "Today's Collections",
                'label_ar' => 'تحصيلات اليوم',
                'value' => number_format($todayCollections, 2)." {$currency}",
                'sub_en' => 'Real-time across all 3 channels',
                'sub_ar' => 'مباشر عبر جميع قنوات التحصيل',
                'icon' => 'credit-card',
                'tone' => 'emerald',
                'href' => '/finance?tab=payments',
            ];

            $kpis[] = [
                'id' => 'finance_outstanding',
                'module' => 'finance',
                'label_en' => 'Total Outstanding',
                'label_ar' => 'إجمالي المتبقي',
                'value' => number_format($totalOutstanding, 2)." {$currency}",
                'sub_en' => "{$overdueCount} overdue installment(s)",
                'sub_ar' => "{$overdueCount} قسط متأخر",
                'icon' => 'wallet',
                'tone' => $overdueCount > 0 ? 'amber' : 'primary',
                'href' => '/finance?tab=student_balances',
            ];
        }

        // 4. Payroll
        if ($this->canPayroll($user) && Schema::hasTable('payroll_runs')) {
            $run = PayrollRun::query()
                ->where('year', (int) now()->year)
                ->where('month', (int) now()->month)
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->latest('id')
                ->first();

            $kpis[] = [
                'id' => 'payroll_current_month',
                'module' => 'payroll',
                'label_en' => 'Monthly Payroll',
                'label_ar' => 'مرتبات الشهر الحالي',
                'value' => $run !== null ? number_format((float) $run->total_net, 2)." {$currency}" : '—',
                'sub_en' => $run !== null ? 'Status: '.ucfirst($run->status) : 'Not generated yet',
                'sub_ar' => $run !== null ? 'الحالة: '.$run->status : 'لم يُنشأ كشف بعد',
                'icon' => 'banknote',
                'tone' => 'primary',
                'href' => '/finance?tab=payroll',
            ];
        }

        // 5. Examinations
        if ($this->canExams($user) && Schema::hasTable('exam_timetable_entries')) {
            $upcomingExams = ExamTimetableEntry::query()
                ->where('status', 'published')
                ->whereDate('exam_date', '>=', now()->toDateString())
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->count();

            $kpis[] = [
                'id' => 'upcoming_exams',
                'module' => 'examinations',
                'label_en' => 'Upcoming Exams',
                'label_ar' => 'الامتحانات القادمة',
                'value' => number_format($upcomingExams),
                'sub_en' => 'Published schedule entries',
                'sub_ar' => 'امتحانات مجدولة ومنشورة',
                'icon' => 'calendar',
                'tone' => 'primary',
                'href' => '/examinations/timetable',
            ];
        }

        // 6. Staff & Users
        if ($this->canStaffOrUsers($user) && Schema::hasTable('staff_profiles')) {
            $activeStaff = StaffProfile::query()
                ->where('status', 'active')
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->count();

            $kpis[] = [
                'id' => 'active_staff',
                'module' => 'staff',
                'label_en' => 'Active Staff & Teachers',
                'label_ar' => 'المعلمون والموظفون النشطون',
                'value' => number_format($activeStaff),
                'sub_en' => 'Active school personnel',
                'sub_ar' => 'الكادر التعليمي والإداري',
                'icon' => 'users',
                'tone' => 'neutral',
                'href' => '/staff',
            ];
        }

        return $kpis;
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array<string, mixed>
     */
    private function buildStudentAffairsWidget(User $user, ?array $branchIds): array
    {
        $recentStudentsQuery = Student::query()
            ->with(['updater:id,name,avatar_path', 'creator:id,name,avatar_path'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5);
        $this->scopeStudentsByBranch($recentStudentsQuery, $branchIds);

        $recentStudents = $recentStudentsQuery->get()->map(static fn (Student $s): array => [
            'id' => $s->id,
            'student_number' => $s->student_number,
            'name_en' => $s->fullName('en'),
            'name_ar' => $s->fullName('ar'),
            'avatar_url' => $s->avatar_thumb_url ?? $s->avatar_url,
            'status' => is_object($s->status) ? $s->status->value : (string) $s->status,
            'is_platform_suspended' => (bool) $s->is_platform_suspended,
            'unblock_requested_at' => $s->unblock_requested_at?->toIso8601String(),
            'updated_at' => $s->updated_at?->toIso8601String(),
            'actor' => $s->updater !== null
                ? ['id' => $s->updater->id, 'name' => $s->updater->name, 'avatar_url' => $s->updater->avatar_thumb_url]
                : ($s->creator !== null ? ['id' => $s->creator->id, 'name' => $s->creator->name, 'avatar_url' => $s->creator->avatar_thumb_url] : null),
        ])->values()->all();

        $unblockRequestsQuery = Student::query()
            ->where('is_platform_suspended', true)
            ->whereNotNull('unblock_requested_at')
            ->orderByDesc('unblock_requested_at')
            ->limit(5);
        $this->scopeStudentsByBranch($unblockRequestsQuery, $branchIds);

        $unblockRequests = $unblockRequestsQuery->get()->map(static fn (Student $s): array => [
            'id' => $s->id,
            'name_en' => $s->fullName('en'),
            'name_ar' => $s->fullName('ar'),
            'avatar_url' => $s->avatar_thumb_url ?? $s->avatar_url,
            'suspension_type' => $s->platform_suspension_type,
            'note' => $s->unblock_request_note,
            'requested_at' => $s->unblock_requested_at?->toIso8601String(),
        ])->values()->all();

        return [
            'recent_students' => $recentStudents,
            'unblock_requests' => $unblockRequests,
            'can_admissions' => $user->can('admission_applications.view') || $user->can('admission.applications.view') || $user->isSchoolAdministrator(),
        ];
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array<string, mixed>
     */
    private function buildFinanceWidget(?array $branchIds, string $currency): array
    {
        $openDrawer = Schema::hasTable('cash_drawer_sessions')
            ? CashDrawerSession::query()
                ->where('status', CashDrawerStatus::Open->value)
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->latest('opened_at')
                ->first(['id', 'session_number', 'expected_cash_total', 'opened_at'])
            : null;

        $today = now()->toDateString();
        $channelTotals = PaymentTransaction::query()
            ->whereIn('status', ['confirmed', 'succeeded'])
            ->whereDate('created_at', $today)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->selectRaw('payment_channel, SUM(amount) as total_amt, COUNT(*) as cnt')
            ->groupBy('payment_channel')
            ->get()
            ->keyBy('payment_channel');

        $latestPayments = PaymentTransaction::query()
            ->with(['financialAccount.student:id,first_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar,photo_path,profile_photo_path'])
            ->whereIn('status', ['confirmed', 'succeeded'])
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(static function (PaymentTransaction $tx) use ($currency): array {
                $stu = $tx->financialAccount?->student;

                return [
                    'id' => $tx->id,
                    'reference' => $tx->reference,
                    'amount' => number_format((float) $tx->amount, 2),
                    'currency_code' => $tx->currency_code ?: $currency,
                    'channel' => $tx->payment_channel ?? 'cash_at_school',
                    'student_name_en' => $stu?->fullName('en') ?? '—',
                    'student_name_ar' => $stu?->fullName('ar') ?? '—',
                    'receipt_url' => "/finance/payments/{$tx->id}/receipt.pdf",
                    'created_at' => $tx->created_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        return [
            'currency_code' => $currency,
            'cash_drawer_open' => $openDrawer !== null,
            'cash_drawer_session_number' => $openDrawer?->session_number,
            'channels_today' => [
                'cash' => number_format((float) ($channelTotals->get('cash_at_school')->total_amt ?? 0), 2),
                'pos_visa' => number_format((float) ($channelTotals->get('pos_visa_at_school')->total_amt ?? 0), 2),
                'online' => number_format((float) ($channelTotals->get('online_gateway')->total_amt ?? 0), 2),
            ],
            'latest_payments' => $latestPayments,
        ];
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array<string, mixed>
     */
    private function buildExaminationsWidget(?array $branchIds): array
    {
        if (! Schema::hasTable('exam_timetable_entries')) {
            return ['upcoming' => []];
        }

        $entries = ExamTimetableEntry::query()
            ->with(['gradeLevel:id,name_en,name_ar', 'subject:id,name_en,name_ar'])
            ->where('status', 'published')
            ->whereDate('exam_date', '>=', now()->toDateString())
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get()
            ->map(static fn (ExamTimetableEntry $e): array => [
                'id' => $e->id,
                'exam_date' => $e->exam_date ? $e->exam_date->toDateString() : null,
                'start_time' => $e->start_time,
                'end_time' => $e->end_time,
                'room' => $e->room_or_committee,
                'grade_en' => $e->gradeLevel?->name_en ?? '—',
                'grade_ar' => $e->gradeLevel?->name_ar ?? '—',
                'subject_en' => $e->subject?->name_en ?? '—',
                'subject_ar' => $e->subject?->name_ar ?? '—',
            ])
            ->values()
            ->all();

        return ['upcoming' => $entries];
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array<string, mixed>
     */
    private function buildAttendanceWidget(?array $branchIds): array
    {
        if (! Schema::hasTable('attendance_sessions')) {
            return ['sessions_today' => 0, 'submitted_today' => 0];
        }

        $today = now()->toDateString();
        $base = AttendanceSession::query()
            ->whereDate('session_date', $today)
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds));

        return [
            'sessions_today' => (clone $base)->count(),
            'submitted_today' => (clone $base)->whereIn('status', ['submitted', 'approved', 'locked'])->count(),
        ];
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return array<string, mixed>
     */
    private function buildStaffAccessWidget(?array $branchIds): array
    {
        $recentStaff = Schema::hasTable('staff_profiles')
            ? StaffProfile::query()
                ->where('status', 'active')
                ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'employee_number', 'first_name', 'last_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'job_title_en', 'job_title_ar', 'photo_path'])
                ->map(static fn (StaffProfile $st): array => [
                    'id' => $st->id,
                    'employee_number' => $st->employee_number,
                    'name_en' => $st->fullName('en'),
                    'name_ar' => $st->fullName('ar'),
                    'job_title_en' => $st->job_title_en,
                    'job_title_ar' => $st->job_title_ar,
                    'avatar_url' => $st->photo_url,
                ])
                ->values()
                ->all()
            : [];

        return ['recent_staff' => $recentStaff];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAnnouncementsWidget(User $user): array
    {
        $announcements = Schema::hasTable('admin_announcements')
            ? AdminAnnouncement::query()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(4)
                ->get(['id', 'title_en', 'title_ar', 'priority', 'published_at'])
                ->map(static fn (AdminAnnouncement $a): array => [
                    'id' => $a->id,
                    'title_en' => $a->title_en,
                    'title_ar' => $a->title_ar,
                    'priority' => $a->priority,
                    'published_at' => $a->published_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        return [
            'unread_notifications' => $user->unreadNotifications()->count(),
            'announcements' => $announcements,
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Student>  $query
     * @param  list<int>|null  $branchIds
     */
    private function scopeStudentsByBranch(\Illuminate\Database\Eloquent\Builder $query, ?array $branchIds): void
    {
        if ($branchIds === null) {
            return;
        }
        $studentIds = StudentEnrollment::query()
            ->whereIn('branch_id', $branchIds)
            ->pluck('student_id')
            ->unique()
            ->all();
        $query->whereIn('id', $studentIds !== [] ? $studentIds : [-1]);
    }

    private function canStudentsOrAdmissions(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('students.view')
            || $user->can('admission_applications.view')
            || $user->can('admission.applications.view')
            || $user->can('student_affairs.view');
    }

    private function canFinance(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('finance.view')
            || $user->can('finance.dashboard.view')
            || $user->can('finance.payments.view')
            || $user->can('finance.invoices.view');
    }

    private function canPayroll(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('finance.payroll.view')
            || $user->can('finance.payroll.manage');
    }

    private function canExams(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('examinations.view');
    }

    private function canAttendance(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('attendance.view');
    }

    private function canStaffOrUsers(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('staff.view')
            || $user->can('users.view');
    }
}
