<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Contracts\TeacherAbsenceQueryContract;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\HandoverStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Enums\SupervisionStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceDailySummary;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceHandover;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\ClassSupervisionSession;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Attendance\Services\AttendanceCalendarGuard;
use App\Modules\Attendance\Services\AttendancePolicyResolver;
use App\Modules\Attendance\Services\AttendanceReportService;
use App\Modules\Attendance\Services\AttendanceScopeService;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Support\Exports\XlsxExporter;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AttendanceHubController extends Controller
{
    public function __construct(
        private readonly AttendancePolicyResolver $policyResolver,
        private readonly AttendanceCalendarGuard $calendarGuard,
        private readonly AttendanceScopeService $scopeService,
        private readonly AttendanceReportService $reportService,
        private readonly TeacherAbsenceQueryContract $teacherAbsenceQuery,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = $this->policyResolver->today()->toDateString();
        $date = $request->string('date')->toString() ?: $today;
        $tab = $request->string('tab')->toString() ?: 'today';
        $search = trim($request->string('search')->toString());
        $inboxFilter = $request->string('inbox_filter')->toString() ?: 'all';
        $reportType = $request->string('report_type')->toString() ?: 'daily';

        $accessibleBranches = $this->scopeService->accessibleBranchIds($user);
        $branches = Branch::query()
            ->where('status', 'active')
            ->when($accessibleBranches !== null, fn ($q) => $q->whereIn('id', $accessibleBranches))
            ->orderByDesc('is_default')
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar', 'is_default']);

        $selectedBranchId = $request->integer('branch_id') ?: ($branches->first()?->id ?? 0);
        $policy = $this->policyResolver->resolvePolicy($selectedBranchId ?: null, $date);
        $calendarCheck = $selectedBranchId ? $this->calendarGuard->checkDate($selectedBranchId, $date) : ['is_blocked' => false, 'reason' => null];

        $allowedClassIds = $this->scopeService->accessibleClassIds($user, $date);

        $classes = SchoolClass::query()
            ->with(['gradeLevel:id,name_en,name_ar', 'classroom:id,name,code,building,floor'])
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('id', $allowedClassIds))
            ->where('status', 'active')
            ->orderBy('grade_level_id')
            ->orderBy('name_en')
            ->get();

        $selectedClassId = $request->integer('school_class_id') ?: ($classes->first()?->id ?? 0);
        $sessionType = $request->string('session_type')->toString() ?: SessionType::Daily->value;
        $timetableEntryId = $request->integer('timetable_entry_id') ?: null;

        // Mini-dashboard KPIs from materialized attendance_daily_summaries (Addendum v2 §1.6)
        $summariesToday = AttendanceDailySummary::query()
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('school_class_id', $allowedClassIds))
            ->whereDate('summary_date', $date)
            ->get()
            ->keyBy('school_class_id');

        $expectedTotal = (int) $summariesToday->sum('expected');
        $presentTotal = (int) $summariesToday->sum('present');
        $absentTotal = (int) $summariesToday->sum('absent');
        $lateTotal = (int) $summariesToday->sum('late');
        $excusedTotal = (int) $summariesToday->sum('excused');
        $leftEarlyTotal = (int) $summariesToday->sum('left_early');

        $submittedSessionsCount = AttendanceSession::query()
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('school_class_id', $allowedClassIds))
            ->whereDate('session_date', $date)
            ->where('session_type', SessionType::Daily->value)
            ->whereIn('status', ['submitted', 'approved', 'locked'])
            ->count();

        $pendingExcusesCount = AttendanceExcuse::query()
            ->where('status', ExcuseStatus::Submitted->value)
            ->count();
        $pendingDeparturesCount = EarlyDepartureRequest::query()
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->where('status', EarlyDepartureStatus::Requested->value)
            ->count();
        $pendingHandoversCount = AttendanceHandover::query()
            ->where('status', HandoverStatus::Pending->value)
            ->count();
        $pendingCorrectionsCount = AttendanceCorrection::query()
            ->where('status', CorrectionStatus::Pending->value)
            ->count();

        // Today's timetable entries for Teacher "Today" & Supervisor "Now" board (Phase 10 reuse)
        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
        $todayPeriods = TimetableEntry::query()
            ->with([
                'period:id,period_number,period_name_en,period_name_ar,start_time,end_time',
                'subject:id,name_en,name_ar',
                'schoolClass:id,name_en,name_ar,grade_level_id,classroom_id',
                'schoolClass.gradeLevel:id,name_en,name_ar',
                'classroom:id,name,code,floor',
                'entryTeachers.teacherProfile.staffProfile',
            ])
            ->where('day_of_week', $dayOfWeek)
            ->whereIn('school_class_id', $classes->pluck('id'))
            ->whereHas('version', static function ($q) use ($selectedBranchId): void {
                $q->where('status', TimetableVersionStatus::Published->value)
                    ->when($selectedBranchId > 0, fn ($sq) => $sq->where('branch_id', $selectedBranchId));
            })
            ->get()
            ->map(function (TimetableEntry $entry) use ($date): array {
                $teacherIds = $entry->entryTeachers->pluck('teacher_profile_id')->all();
                $teacherAbsentHint = false;
                foreach ($teacherIds as $tid) {
                    if ($this->teacherAbsenceQuery->isTeacherAbsentForSlot((int) $tid, $date, $entry->id)) {
                        $teacherAbsentHint = true;
                        break;
                    }
                }

                return [
                    'id' => $entry->id,
                    'school_class_id' => $entry->school_class_id,
                    'class_name_en' => $entry->schoolClass?->name_en ?? '',
                    'class_name_ar' => $entry->schoolClass?->name_ar ?? '',
                    'grade_name_en' => $entry->schoolClass?->gradeLevel?->name_en ?? '',
                    'grade_name_ar' => $entry->schoolClass?->gradeLevel?->name_ar ?? '',
                    'subject_id' => $entry->subject_id,
                    'subject_name_en' => $entry->subject?->name_en ?? '',
                    'subject_name_ar' => $entry->subject?->name_ar ?? '',
                    'period_number' => $entry->period?->period_number ?? 0,
                    'period_name_en' => $entry->period?->period_name_en ?? '',
                    'period_name_ar' => $entry->period?->period_name_ar ?? '',
                    'start_time' => substr((string) ($entry->period?->start_time ?? ''), 0, 5),
                    'end_time' => substr((string) ($entry->period?->end_time ?? ''), 0, 5),
                    'classroom_name' => $entry->classroom?->name ?? '',
                    'floor' => $entry->classroom?->floor ?? '',
                    'teachers' => $entry->entryTeachers->map(static function ($et): string {
                        $sp = $et->teacherProfile?->staffProfile;
                        if ($sp === null) {
                            return '';
                        }

                        return trim(($sp->first_name_en ?? '').' '.($sp->last_name_en ?? ''));
                    })->filter()->values()->all(),
                    'teacher_absent_hint' => $teacherAbsentHint || $teacherIds === [],
                ];
            })
            ->sortBy('start_time')
            ->values();

        // Register data for selected class + date
        $registerSession = null;
        $registerRoster = [];
        if ($selectedClassId > 0) {
            $selectedClass = $classes->firstWhere('id', $selectedClassId);
            if ($selectedClass !== null) {
                $registerSession = AttendanceSession::query()
                    ->with(['records.approvedExcuse', 'reopens.reopener:id,name', 'handovers'])
                    ->where('school_class_id', $selectedClass->id)
                    ->whereDate('session_date', $date)
                    ->where('session_type', $sessionType)
                    ->when(
                        $timetableEntryId !== null,
                        fn ($q) => $q->where('timetable_entry_id', $timetableEntryId),
                        fn ($q) => $q->whereNull('timetable_entry_id'),
                    )
                    ->first();

                $recordsByStudent = $registerSession ? $registerSession->records->keyBy('student_id') : collect();

                $registerRoster = StudentEnrollment::query()
                    ->with('student:id,student_number,first_name,father_full_name,profile_photo_path')
                    ->where('school_class_id', $selectedClass->id)
                    ->where('academic_year_id', $selectedClass->academic_year_id)
                    ->where('enrollment_status', 'active')
                    ->get()
                    ->map(function (StudentEnrollment $enr) use ($recordsByStudent): array {
                        /** @var AttendanceRecord|null $rec */
                        $rec = $recordsByStudent->get($enr->student_id);
                        $st = $enr->student;

                        return [
                            'student_id' => $enr->student_id,
                            'enrollment_id' => $enr->id,
                            'student_number' => $st?->student_number ?? '',
                            'full_name' => trim(($st?->first_name ?? '').' '.($st?->father_full_name ?? '')) ?: ($st?->student_number ?? ''),
                            'photo_path' => $st?->profile_photo_path,
                            'record_id' => $rec?->id,
                            'recorded_status' => $rec?->recorded_status?->value, // null = not recorded!
                            'effective_status' => $rec?->effective_status,
                            'arrival_time' => $rec?->arrival_time ? substr($rec->arrival_time, 0, 5) : null,
                            'delay_minutes' => $rec?->delay_minutes,
                            'absent_from_period_flag' => (bool) ($rec?->absent_from_period_flag ?? false),
                            'daily_absent_conflict_flag' => (bool) ($rec?->daily_absent_conflict_flag ?? false),
                            'note' => $rec?->note ?? '',
                        ];
                    })
                    ->sortBy('full_name')
                    ->values()
                    ->all();
            }
        }

        // Day Closing class status list (Addendum v2 §1.3)
        $dailySessionsByClass = AttendanceSession::query()
            ->with('handovers')
            ->whereIn('school_class_id', $classes->pluck('id'))
            ->whereDate('session_date', $date)
            ->where('session_type', SessionType::Daily->value)
            ->get()
            ->keyBy('school_class_id');

        $classStatusesToday = $classes->map(function (SchoolClass $cls) use ($dailySessionsByClass, $summariesToday): array {
            /** @var AttendanceSession|null $sess */
            $sess = $dailySessionsByClass->get($cls->id);
            /** @var AttendanceDailySummary|null $sum */
            $sum = $summariesToday->get($cls->id);
            $latestHandover = $sess?->handovers->first();

            return [
                'school_class_id' => $cls->id,
                'name_en' => $cls->name_en,
                'name_ar' => $cls->name_ar,
                'grade_name_en' => $cls->gradeLevel?->name_en ?? '',
                'grade_name_ar' => $cls->gradeLevel?->name_ar ?? '',
                'floor' => $cls->classroom?->floor ?? '',
                'room_name' => $cls->classroom?->name ?? '',
                'session_id' => $sess?->id,
                'session_status' => $sess?->status?->value ?? 'missing',
                'handover_status' => $latestHandover?->status?->value,
                'expected' => $sum?->expected ?? 0,
                'present' => $sum?->present ?? 0,
                'absent' => $sum?->absent ?? 0,
                'late' => $sum?->late ?? 0,
                'excused' => $sum?->excused ?? 0,
                'not_recorded' => $sum?->not_recorded ?? 0,
                'left_early' => $sum?->left_early ?? 0,
                'is_day_closed' => (bool) ($sum?->is_day_closed ?? false),
            ];
        })->values();

        // Active supervision sessions
        $supervisionSessions = ClassSupervisionSession::query()
            ->with(['schoolClass.gradeLevel', 'supervisor:id,name', 'handedOverTo:id,name'])
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->whereDate('session_date', $date)
            ->orderByDesc('id')
            ->get();

        // Unified "Needs Action" Inbox (Addendum v2 §1.1) — 15 rows paginated per filter
        $excuses = AttendanceExcuse::query()
            ->with(['student:id,student_number,first_name,father_full_name', 'record.session.schoolClass', 'submitter:id,name'])
            ->when($search !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('first_name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%")))
            ->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'excuses_page')
            ->withQueryString();

        $earlyDepartures = EarlyDepartureRequest::query()
            ->with(['student:id,student_number,first_name,father_full_name,profile_photo_path', 'schoolClass:id,name_en,name_ar', 'requester:id,name', 'exitRecord'])
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->when($search !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('first_name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%")))
            ->orderByRaw("CASE WHEN status IN ('requested','approved') THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'departures_page')
            ->withQueryString();

        $handovers = AttendanceHandover::query()
            ->with(['session.schoolClass', 'sender:id,name', 'receiver:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'handovers_page')
            ->withQueryString();

        $corrections = AttendanceCorrection::query()
            ->with(['student:id,student_number,first_name,father_full_name', 'session.schoolClass', 'requester:id,name', 'reviewer:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'corrections_page')
            ->withQueryString();

        // 6 P1 Reports (15-row server-side pagination)
        $reportRows = $this->reportService->paginate($reportType, $selectedBranchId, $allowedClassIds, $date, $search);

        $excusableRecords = AttendanceRecord::query()
            ->with(['student:id,student_number,first_name,father_full_name', 'session:id,session_date,branch_id'])
            ->whereIn('recorded_status', ['absent', 'late'])
            ->when($selectedBranchId > 0, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->where('branch_id', $selectedBranchId)))
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $branchStudents = StudentEnrollment::query()
            ->with('student:id,student_number,first_name,father_full_name')
            ->when($selectedBranchId > 0, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->where('enrollment_status', 'active')
            ->limit(150)
            ->get()
            ->map(static fn (StudentEnrollment $e): array => [
                'id' => $e->student_id,
                'student_number' => $e->student?->student_number ?? '',
                'full_name' => trim(($e->student?->first_name ?? '').' '.($e->student?->father_full_name ?? '')),
            ])
            ->unique('id')
            ->values();

        return Inertia::render('attendance/index', [
            'tab' => $tab,
            'date' => $date,
            'today' => $today,
            'branches' => $branches,
            'classes' => $classes,
            'policy' => [
                'mode' => $policy->mode->value,
                'register_default_mode' => $policy->register_default_mode ?: 'prefill_present',
                'grace_period_minutes' => $policy->grace_period_minutes,
                'approval_required' => (bool) $policy->approval_required,
                'auto_mark_missing_as_absent' => (bool) $policy->auto_mark_missing_as_absent,
                'floor_supervisor_handover_required' => (bool) $policy->floor_supervisor_handover_required,
            ],
            'calendarCheck' => $calendarCheck,
            'filters' => [
                'branch_id' => $selectedBranchId ?: null,
                'school_class_id' => $selectedClassId ?: null,
                'session_type' => $sessionType,
                'timetable_entry_id' => $timetableEntryId,
                'search' => $search,
                'inbox_filter' => $inboxFilter,
                'report_type' => $reportType,
            ],
            'kpis' => [
                'expected' => $expectedTotal,
                'present' => $presentTotal,
                'absent' => $absentTotal,
                'late' => $lateTotal,
                'excused' => $excusedTotal,
                'left_early' => $leftEarlyTotal,
                'attendance_rate' => $expectedTotal > 0 ? (int) round((($presentTotal + $lateTotal) / $expectedTotal) * 100) : 0,
                'submitted_registers' => $submittedSessionsCount,
                'total_classes' => $classes->count(),
                'missing_registers' => max(0, $classes->count() - $submittedSessionsCount),
                'pending_excuses' => $pendingExcusesCount,
                'pending_departures' => $pendingDeparturesCount,
                'pending_handovers' => $pendingHandoversCount,
                'pending_corrections' => $pendingCorrectionsCount,
                'active_supervisions' => $supervisionSessions->where('status', SupervisionStatus::Active)->count(),
            ],
            'todayPeriods' => $todayPeriods,
            'classStatusesToday' => $classStatusesToday,
            'registerSession' => $registerSession,
            'registerRoster' => $registerRoster,
            'supervisionSessions' => $supervisionSessions,
            'excuses' => $excuses,
            'earlyDepartures' => $earlyDepartures,
            'handovers' => $handovers,
            'corrections' => $corrections,
            'reportRows' => $reportRows,
            'excusableRecords' => $excusableRecords,
            'branchStudents' => $branchStudents,
        ]);
    }

    public function exportReport(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $date = $request->string('date')->toString() ?: $this->policyResolver->today()->toDateString();
        $branchId = $request->integer('branch_id') ?: 0;
        $reportType = $request->string('report_type')->toString() ?: 'daily';
        $allowedClassIds = $this->scopeService->accessibleClassIds($user, $date);

        $export = $this->reportService->exportRows($reportType, $branchId, $allowedClassIds, $date);

        return XlsxExporter::download("attendance-{$reportType}-{$date}.xlsx", "Attendance {$reportType}", $export['headers'], $export['rows']);
    }

    public function exportPdf(Request $request): HttpResponse
    {
        $user = $request->user();
        $date = $request->string('date')->toString() ?: $this->policyResolver->today()->toDateString();
        $branchId = $request->integer('branch_id') ?: 0;
        $reportType = $request->string('report_type')->toString() ?: 'daily';
        if (! in_array($reportType, ['daily', 'student_history'], true)) {
            $reportType = 'daily';
        }
        $allowedClassIds = $this->scopeService->accessibleClassIds($user, $date);
        $export = $this->reportService->exportRows($reportType, $branchId, $allowedClassIds, $date);
        $locale = app()->getLocale();
        $school = SchoolProfile::query()->first();
        $schoolName = $locale === 'ar' ? ($school !== null ? $school->name_ar : 'المدرسة') : ($school !== null ? $school->name_en : 'School');
        $title = $reportType === 'student_history'
            ? ($locale === 'ar' ? 'تقرير سجل حضور الطالب' : 'Student Attendance History Report')
            : ($locale === 'ar' ? 'تقرير الحضور اليومي' : 'Daily Attendance Report');

        return app(ChromiumPdfService::class)->downloadView(
            'reports.attendance-pdf',
            [
                'locale' => $locale,
                'title' => $title,
                'schoolName' => $schoolName,
                'date' => $date,
                'headers' => $export['headers'],
                'rows' => $export['rows'],
            ],
            "attendance-{$reportType}-{$date}.pdf",
        );
    }
}
