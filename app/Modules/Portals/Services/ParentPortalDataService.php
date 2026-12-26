<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Results\Models\GradeAppeal;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentAffairsSetting;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;

final class ParentPortalDataService
{
    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly StudentPortalDataService $studentDataService,
        private readonly PortalUnifiedRequestService $requestService,
        private readonly ParentFinanceDataService $financeDataService,
    ) {}

    /**
     * Parent Portal Home page (`/portal/parent` -> `portals/parent/home`).
     *
     * @return array<string, mixed>
     */
    public function buildHomePage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        if ($selectedLink === null) {
            return [
                ...$context,
                'today_schedule' => [],
                'today_attendance' => null,
                'attendance_summary' => null,
                'upcoming_homework' => [],
                'upcoming_exams' => [],
                'financial_summary' => null,
                'latest_result' => null,
                'open_summons_count' => 0,
                'recent_notifications' => $this->mapNotifications($user, 8),
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $homeData = $this->studentDataService->buildHomePage($student);
        $sections = $this->studentDataService->buildStudentSections($student, now()->format('Y-m'), true);

        $latestResult = $sections['results']['term_results'][0] ?? null;
        $openSummonsCount = $this->countOpenSummons($student->id);

        $financialSummary = ($context['financeEnabled'] && (bool) $selectedLink->can_view_financial)
            ? $this->financeDataService->buildChildFinancialSummary($student)
            : null;

        return [
            ...$context,
            'today_schedule' => $homeData['today_schedule'],
            'today_attendance' => $homeData['today_attendance'],
            'attendance_summary' => $homeData['attendance_summary'],
            'upcoming_homework' => $homeData['upcoming_homework'],
            'upcoming_exams' => $homeData['upcoming_online_exams'],
            'financial_summary' => $financialSummary,
            'latest_result' => $latestResult,
            'open_summons_count' => $openSummonsCount,
            'recent_notifications' => $this->mapNotifications($user, 8),
        ];
    }

    /**
     * My Children overview page (`/portal/parent/children` -> `portals/parent/children`).
     *
     * @return array<string, mixed>
     */
    public function buildChildrenPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'links' => $links] = $this->resolveContext($user, $guardian, $selectedChildId);

        $financeModuleEnabled = (bool) $context['financeEnabled'];
        $cards = [];

        foreach ($links as $link) {
            /** @var Student $child */
            $child = $link->student;
            $enrollment = $this->accessService->resolveActiveEnrollment($child);
            $enrollment?->loadMissing('branch');

            $sections = $this->studentDataService->buildStudentSections($child, now()->format('Y-m'), true);
            $latestTerm = $sections['results']['term_results'][0] ?? null;
            $canViewFinance = $financeModuleEnabled && (bool) $link->can_view_financial;

            $cards[] = [
                'id' => $child->id,
                'student_number' => $child->student_number,
                'full_name_en' => $child->fullName('en'),
                'full_name_ar' => $child->fullName('ar'),
                'photo_url' => $child->profile_photo_path,
                'relationship_type' => $link->relationship_type,
                'grade_level_en' => $enrollment?->gradeLevel->name_en,
                'grade_level_ar' => $enrollment?->gradeLevel->name_ar,
                'class_name_en' => $enrollment?->schoolClass?->name_en,
                'class_name_ar' => $enrollment?->schoolClass?->name_ar,
                'branch_name_en' => $enrollment?->branch?->name_en,
                'branch_name_ar' => $enrollment?->branch?->name_ar,
                'can_view_financial' => (bool) $link->can_view_financial,
                'can_receive_notifications' => (bool) $link->can_receive_school_communications,
                'attendance_rate' => $sections['attendance']['summary']['rate'],
                'attendance_summary' => $sections['attendance']['summary'],
                'pending_homework_count' => count($sections['home']['upcoming_homework']),
                'upcoming_exams_count' => count($sections['home']['upcoming_exams']),
                'latest_result_percentage' => $latestTerm !== null ? $latestTerm['percentage'] : null,
                'open_summons_count' => $this->countOpenSummons($child->id),
                'financial_summary' => $canViewFinance
                    ? $this->financeDataService->buildChildFinancialSummary($child)
                    : null,
                'switch_url' => route('portal.parent.home', ['child_id' => $child->id]),
            ];
        }

        return [
            ...$context,
            'children_cards' => $cards,
        ];
    }

    /**
     * Attendance page (`/portal/parent/attendance` -> `portals/parent/attendance`).
     *
     * @return array<string, mixed>
     */
    public function buildAttendancePage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
        ?string $month = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        $targetMonth = $month !== null && preg_match('/^\d{4}-\d{2}$/', $month) === 1
            ? $month
            : now()->format('Y-m');

        if ($selectedLink === null) {
            return [
                ...$context,
                'month' => $targetMonth,
                'summary' => ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0, 'rate' => 100.0],
                'calendar_days' => [],
                'daily_records' => [],
                'subject_breakdown' => [],
                'period_records' => [],
                'excuses' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $attendanceData = $this->studentDataService->buildAttendancePage($student, $targetMonth);

        $excuses = AttendanceExcuse::query()
            ->with(['record.session'])
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(static fn (AttendanceExcuse $excuse): array => [
                'id' => $excuse->id,
                'attendance_record_id' => $excuse->attendance_record_id,
                'session_date' => $excuse->record->session->session_date->toDateString(),
                'reason' => $excuse->reason,
                'status' => $excuse->status->value,
                'review_note' => $excuse->review_note,
                'created_at' => $excuse->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            ...$context,
            'month' => $attendanceData['month'],
            'summary' => $attendanceData['summary'],
            'calendar_days' => $attendanceData['calendar_days'],
            'daily_records' => $attendanceData['daily_records'],
            'subject_breakdown' => $attendanceData['subject_breakdown'],
            'period_records' => $attendanceData['period_records'],
            'excuses' => $excuses,
        ];
    }

    /**
     * Timetable page (`/portal/parent/timetable` -> `portals/parent/timetable`).
     *
     * @return array<string, mixed>
     */
    public function buildTimetablePage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        if ($selectedLink === null) {
            return [
                ...$context,
                'today_day_of_week' => now()->dayOfWeek,
                'days' => [],
                'today_entries' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $timetableData = $this->studentDataService->buildTimetablePage($student);

        return [
            ...$context,
            'today_day_of_week' => $timetableData['today_day_of_week'],
            'days' => $timetableData['days'],
            'today_entries' => $timetableData['today_entries'],
        ];
    }

    /**
     * Homework page (`/portal/parent/homework` -> `portals/parent/homework`).
     *
     * @return array<string, mixed>
     */
    public function buildHomeworkPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
        string $status = 'all',
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        $allowedFilters = ['all', 'todo', 'submitted', 'closed'];
        $activeFilter = in_array($status, $allowedFilters, true) ? $status : 'all';

        if ($selectedLink === null) {
            return [
                ...$context,
                'filter' => $activeFilter,
                'counts' => ['all' => 0, 'todo' => 0, 'submitted' => 0, 'closed' => 0],
                'homework' => [],
                'by_subject' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $homeworkData = $this->studentDataService->buildHomeworkPage($student, $activeFilter);

        return [
            ...$context,
            'filter' => $homeworkData['filter'],
            'counts' => $homeworkData['counts'],
            'homework' => $homeworkData['homework'],
            'by_subject' => $homeworkData['by_subject'],
        ];
    }

    /**
     * Read-only Online Exams page (`/portal/parent/online-exams` -> `portals/parent/online-exams`).
     *
     * @return array<string, mixed>
     */
    public function buildOnlineExamsPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        if ($selectedLink === null) {
            return [
                ...$context,
                'online_exams' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        if ($enrollment === null) {
            return [
                ...$context,
                'online_exams' => [],
            ];
        }

        $exams = Exam::query()
            ->with(['subject', 'examType'])
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('grade_level_id', $enrollment->grade_level_id)
            ->where('delivery_mode', ExamDeliveryMode::Online->value)
            ->whereIn('status', [
                ExamLifecycleStatus::Scheduled->value,
                ExamLifecycleStatus::Ready->value,
                ExamLifecycleStatus::InProgress->value,
                ExamLifecycleStatus::Completed->value,
            ])
            ->orderByDesc('window_start_at')
            ->limit(40)
            ->get();

        $examIds = $exams->pluck('id')->all();
        $attemptsByExam = ExamAttempt::query()
            ->with(['score'])
            ->where('student_id', $student->id)
            ->whereIn('exam_id', $examIds)
            ->orderByDesc('attempt_number')
            ->get()
            ->unique('exam_id')
            ->keyBy('exam_id');

        $onlineExams = $exams->map(static function (Exam $exam) use ($attemptsByExam): array {
            /** @var ExamAttempt|null $attempt */
            $attempt = $attemptsByExam->get($exam->id);
            $score = $attempt?->score;
            $isPublished = $exam->published_at !== null;

            return [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'exam_type_en' => $exam->examType->name_en ?? '',
                'exam_type_ar' => $exam->examType->name_ar ?? '',
                'subject_name_en' => $exam->subject->name_en ?? '',
                'subject_name_ar' => $exam->subject->name_ar ?? '',
                'duration_minutes' => $exam->duration_minutes,
                'max_score' => (float) $exam->max_score,
                'pass_mark' => (float) $exam->pass_mark,
                'window_start_at' => $exam->window_start_at?->toIso8601String(),
                'window_end_at' => $exam->window_end_at?->toIso8601String(),
                'status' => $exam->status->value,
                'attempt_status' => $attempt?->status->value ?? 'not_started',
                'submitted_at' => $attempt?->submitted_at?->toIso8601String(),
                'score' => ($isPublished && $score !== null)
                    ? (float) ($score->normalized_score ?? $score->raw_score ?? 0)
                    : null,
                'is_published' => $isPublished,
            ];
        })->values()->all();

        return [
            ...$context,
            'online_exams' => $onlineExams,
        ];
    }

    /**
     * Exam Schedule & Exam Card page (`/portal/parent/exam-schedule` -> `portals/parent/exam-schedule`).
     *
     * @return array<string, mixed>
     */
    public function buildExamSchedulePage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        if ($selectedLink === null) {
            return [
                ...$context,
                'exam_card' => [
                    'is_issued' => false,
                    'exam_period' => null,
                    'instructions' => [],
                    'allocations' => [],
                ],
                'scheduled_exams' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $examCardData = $this->studentDataService->buildExamCardPage($student);
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        $scheduledExams = [];
        if ($enrollment !== null) {
            $scheduledExams = Exam::query()
                ->with(['subject', 'examType', 'examPeriod'])
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('grade_level_id', $enrollment->grade_level_id)
                ->whereIn('status', [
                    ExamLifecycleStatus::Scheduled->value,
                    ExamLifecycleStatus::Ready->value,
                    ExamLifecycleStatus::InProgress->value,
                ])
                ->orderBy('window_start_at')
                ->limit(50)
                ->get()
                ->map(static fn (Exam $exam): array => [
                    'id' => $exam->id,
                    'code' => $exam->code,
                    'title' => $exam->title,
                    'delivery_mode' => $exam->delivery_mode->value,
                    'exam_type_en' => $exam->examType->name_en ?? '',
                    'exam_type_ar' => $exam->examType->name_ar ?? '',
                    'exam_period_en' => $exam->examPeriod->name_en ?? null,
                    'exam_period_ar' => $exam->examPeriod->name_ar ?? null,
                    'subject_name_en' => $exam->subject->name_en ?? '',
                    'subject_name_ar' => $exam->subject->name_ar ?? '',
                    'window_start_at' => $exam->window_start_at?->toIso8601String(),
                    'window_end_at' => $exam->window_end_at?->toIso8601String(),
                    'duration_minutes' => $exam->duration_minutes,
                    'max_score' => (float) $exam->max_score,
                    'status' => $exam->status->value,
                ])
                ->values()
                ->all();
        }

        return [
            ...$context,
            'exam_card' => [
                'is_issued' => $examCardData['is_issued'],
                'exam_period' => $examCardData['exam_period'],
                'instructions' => $examCardData['instructions'],
                'allocations' => $examCardData['allocations'],
            ],
            'scheduled_exams' => $scheduledExams,
        ];
    }

    /**
     * Results page (`/portal/parent/results` -> `portals/parent/results`).
     *
     * @return array<string, mixed>
     */
    public function buildResultsPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        if ($selectedLink === null) {
            return [
                ...$context,
                'quiz_results' => [],
                'examination_results' => [],
                'academic_results' => [
                    'term_results' => [],
                    'annual_results' => [],
                    'subject_results' => [],
                ],
                'documents' => [],
                'appeals' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $resultsData = $this->studentDataService->buildResultsPage($student);

        // Rewrite document download URLs to parent portal endpoint
        $documents = array_map(
            static fn (array $doc): array => [
                ...$doc,
                'download_url' => route('portal.parent.documents.download', ['document' => $doc['id']]),
            ],
            is_array($resultsData['documents']) ? $resultsData['documents'] : [],
        );

        $appeals = GradeAppeal::query()
            ->with(['subjectResult.subject'])
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(static fn (GradeAppeal $appeal): array => [
                'id' => $appeal->id,
                'subject_result_id' => $appeal->subject_result_id,
                'subject_name_en' => $appeal->subjectResult->subject->name_en ?? 'Subject',
                'subject_name_ar' => $appeal->subjectResult->subject->name_ar ?? 'مادة',
                'reason' => $appeal->reason,
                'status' => $appeal->status->value,
                'decision_note' => $appeal->decision_note,
                'created_at' => $appeal->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            ...$context,
            'quiz_results' => $resultsData['quiz_results'],
            'examination_results' => $resultsData['examination_results'],
            'academic_results' => $resultsData['academic_results'],
            'documents' => $documents,
            'appeals' => $appeals,
        ];
    }

    /**
     * My Fees page (`/portal/parent/fees` -> `portals/parent/fees`).
     *
     * @return array<string, mixed>
     */
    public function buildFeesPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'links' => $links, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        $feesData = $this->financeDataService->buildFeesPageData($guardian, $links, $selectedLink);

        return [
            ...$context,
            ...$feesData,
        ];
    }

    /**
     * Payments & Receipts page (`/portal/parent/payments` -> `portals/parent/payments`).
     *
     * @return array<string, mixed>
     */
    public function buildPaymentsPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
        string $scope = 'child',
    ): array {
        ['context' => $context, 'links' => $links, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        $paymentsData = $this->financeDataService->buildPaymentsPageData($guardian, $links, $selectedLink, $scope);

        return [
            ...$context,
            ...$paymentsData,
        ];
    }

    /**
     * Requests & Early Departure page (`/portal/parent/requests` -> `portals/parent/requests`).
     *
     * @return array<string, mixed>
     */
    public function buildRequestsPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        $requestTypes = StudentRequestType::query()
            ->where('status', 'active')
            ->orderBy('name_en')
            ->get()
            ->map(static fn (StudentRequestType $t): array => [
                'id' => $t->id,
                'name_en' => $t->name_en,
                'name_ar' => $t->name_ar,
            ])
            ->values()
            ->all();

        $requests = $selectedLink !== null
            ? $this->requestService->listForGuardian($guardian, $selectedLink->student_id)
            : [];

        $attendanceRecords = [];
        if ($selectedLink !== null) {
            /** @var Student $student */
            $student = $selectedLink->student;
            $att = $this->studentDataService->buildAttendancePage($student, now()->format('Y-m'));
            $attendanceRecords = $att['daily_records'];
        }

        return [
            ...$context,
            'requests' => $requests,
            'request_types' => $requestTypes,
            'attendance_records' => $attendanceRecords,
        ];
    }

    /**
     * Transfer Requests page (`/portal/parent/transfers` -> `portals/parent/transfers`).
     *
     * @return array<string, mixed>
     */
    public function buildTransfersPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        if ($selectedLink === null) {
            return [
                ...$context,
                'current_class' => null,
                'available_classes' => [],
                'requests' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $transfersData = $this->studentDataService->buildTransfersPage($student);

        return [
            ...$context,
            'current_class' => $transfersData['current_class'],
            'available_classes' => $transfersData['available_classes'],
            'requests' => $transfersData['requests'],
        ];
    }

    /**
     * Parent Summons page (`/portal/parent/summons` -> `portals/parent/summons`).
     *
     * @return array<string, mixed>
     */
    public function buildSummonsPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        $rescheduleAllowed = StudentAffairsSetting::current()->guardian_reschedule_allowed;

        if ($selectedLink === null) {
            return [
                ...$context,
                'summons' => [],
                'reschedule_allowed' => $rescheduleAllowed,
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;

        return [
            ...$context,
            'summons' => $this->buildSummons($student),
            'reschedule_allowed' => $rescheduleAllowed,
        ];
    }

    /**
     * Lost & Found page (`/portal/parent/lost-and-found` -> `portals/parent/lost-and-found`).
     *
     * @return array<string, mixed>
     */
    public function buildLostAndFoundPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        if ($selectedLink === null) {
            return [
                ...$context,
                'items' => [],
            ];
        }

        /** @var Student $student */
        $student = $selectedLink->student;
        $lostAndFoundData = $this->studentDataService->buildLostAndFoundPage($student);

        return [
            ...$context,
            'items' => $lostAndFoundData['items'],
        ];
    }

    /**
     * Notifications page (`/portal/parent/notifications` -> `portals/parent/notifications`).
     *
     * @return array<string, mixed>
     */
    public function buildNotificationsPage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context] = $this->resolveContext($user, $guardian, $selectedChildId);

        return [
            ...$context,
            'notifications' => $this->mapNotifications($user, 50),
            'unread_count' => $context['unreadNotificationsCount'],
        ];
    }

    /**
     * Guardian Profile & Notification Preferences page (`/portal/parent/profile` -> `portals/parent/profile`).
     *
     * @return array<string, mixed>
     */
    public function buildProfilePage(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        ['context' => $context] = $this->resolveContext($user, $guardian, $selectedChildId);

        $preferences = $this->accessService->getOrCreatePreferences($user);

        return [
            ...$context,
            'preferences' => [
                'digest_enabled' => $preferences->digest_enabled,
                'attendance_alerts' => $preferences->attendance_alerts,
                'homework_alerts' => $preferences->homework_alerts,
                'exam_alerts' => $preferences->exam_alerts,
                'result_alerts' => $preferences->result_alerts,
            ],
        ];
    }

    /**
     * Legacy combined dashboard payload (kept for backwards compatibility).
     *
     * @return array<string, mixed>
     */
    public function buildDashboard(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
        ?string $month = null,
    ): array {
        ['context' => $context, 'selectedLink' => $selectedLink] = $this->resolveContext($user, $guardian, $selectedChildId);

        $selectedChildData = null;
        if ($selectedLink !== null) {
            /** @var Student $selectedStudent */
            $selectedStudent = $selectedLink->student;
            $sections = $this->studentDataService->buildStudentSections($selectedStudent, $month, true);
            $summons = $this->buildSummons($selectedStudent);

            $selectedChildData = [
                'student' => $sections['student'],
                'home' => $sections['home'],
                'learning' => $sections['learning'],
                'attendance' => $sections['attendance'],
                'results' => $sections['results'],
                'academic_history' => $sections['academic_history'],
                'summons' => $summons,
                'finance_enabled' => $this->accessService->isFinanceEnabledForLink($selectedLink),
            ];
        }

        $preferences = $this->accessService->getOrCreatePreferences($user);
        $requestTypes = StudentRequestType::query()
            ->where('status', 'active')
            ->orderBy('name_en')
            ->get()
            ->map(static fn (StudentRequestType $t): array => [
                'id' => $t->id,
                'name_en' => $t->name_en,
                'name_ar' => $t->name_ar,
            ])
            ->values()
            ->all();

        return [
            ...$context,
            'selected_child' => $selectedChildData,
            'requests' => $this->requestService->listForGuardian($guardian, $selectedLink?->student_id),
            'request_types' => $requestTypes,
            'preferences' => [
                'digest_enabled' => $preferences->digest_enabled,
                'attendance_alerts' => $preferences->attendance_alerts,
                'homework_alerts' => $preferences->homework_alerts,
                'exam_alerts' => $preferences->exam_alerts,
                'result_alerts' => $preferences->result_alerts,
            ],
            'notifications' => $this->mapNotifications($user, 20),
        ];
    }

    /**
     * Resolves and strictly authorizes the selected child and builds the persistent Child Switcher payload.
     *
     * @return array{
     *     context: array<string, mixed>,
     *     links: Collection<int, StudentGuardian>,
     *     selectedLink: StudentGuardian|null
     * }
     */
    private function resolveContext(
        User $user,
        Guardian $guardian,
        ?int $selectedChildId = null,
    ): array {
        $links = $this->accessService->unblockedGuardianLinks($guardian);

        if ($selectedChildId !== null) {
            $selectedLink = $this->accessService->assertGuardianCanAccessStudent($guardian, $selectedChildId);
        } else {
            /** @var StudentGuardian|null $selectedLink */
            $selectedLink = $links->first();
        }

        $financeEnabled = $this->financeDataService->isFinanceModuleEnabled();
        $childrenList = [];
        $selectedChildPayload = null;

        foreach ($links as $link) {
            $mapped = $this->mapChildSwitcherItem($link, $financeEnabled);
            $childrenList[] = $mapped;

            if ($selectedLink !== null && $link->student_id === $selectedLink->student_id) {
                $selectedChildPayload = $mapped;
            }
        }

        if ($selectedLink !== null && $selectedChildPayload === null) {
            $selectedChildPayload = $this->mapChildSwitcherItem($selectedLink, $financeEnabled);
        }

        $canViewFinancial = $selectedLink !== null && $financeEnabled && (bool) $selectedLink->can_view_financial;

        return [
            'context' => [
                'guardian' => [
                    'id' => $guardian->id,
                    'full_name_en' => $guardian->fullName('en'),
                    'full_name_ar' => $guardian->fullName('ar'),
                    'email' => $guardian->email,
                    'primary_phone' => $guardian->primary_phone,
                    'secondary_phone' => $guardian->secondary_phone,
                    'photo_url' => $guardian->profile_photo_path,
                    'occupation' => $guardian->occupation,
                    'workplace' => $guardian->workplace,
                    'address' => $guardian->address,
                    'city' => $guardian->city,
                    'country' => $guardian->country,
                    'preferred_locale' => $guardian->preferred_locale,
                ],
                'children' => $childrenList,
                'selected_child_id' => $selectedLink?->student_id,
                'selectedChild' => $selectedChildPayload,
                'financeEnabled' => $financeEnabled,
                'canViewFinancial' => $canViewFinancial,
                'unreadNotificationsCount' => $user->unreadNotifications()->count(),
            ],
            'links' => $links,
            'selectedLink' => $selectedLink,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapChildSwitcherItem(StudentGuardian $link, bool $financeEnabled): array
    {
        /** @var Student $child */
        $child = $link->student;
        $enrollment = $this->accessService->resolveActiveEnrollment($child);
        $enrollment?->loadMissing('branch');

        return [
            'id' => $child->id,
            'student_number' => $child->student_number,
            'full_name_en' => $child->fullName('en'),
            'full_name_ar' => $child->fullName('ar'),
            'is_platform_suspended' => (bool) $child->is_platform_suspended,
            'platform_suspension_type' => $child->platform_suspension_type,
            'platform_suspended_reason' => $child->platform_suspended_reason,
            'platform_suspended_until' => $child->platform_suspended_until?->toIso8601String(),
            'unblock_requested_at' => $child->unblock_requested_at?->toIso8601String(),
            'photo_url' => $child->profile_photo_path,
            'relationship_type' => $link->relationship_type,
            'grade_level_en' => $enrollment?->gradeLevel->name_en,
            'grade_level_ar' => $enrollment?->gradeLevel->name_ar,
            'class_name_en' => $enrollment?->schoolClass?->name_en,
            'class_name_ar' => $enrollment?->schoolClass?->name_ar,
            'branch_id' => $enrollment?->branch_id,
            'branch_name_en' => $enrollment?->branch?->name_en,
            'branch_name_ar' => $enrollment?->branch?->name_ar,
            'academic_year_en' => $enrollment?->academicYear->name_en,
            'academic_year_ar' => $enrollment?->academicYear->name_ar,
            'can_view_academic' => (bool) $link->can_view_academic,
            'can_view_financial' => (bool) $link->can_view_financial,
            'can_receive_notifications' => (bool) $link->can_receive_school_communications,
            'is_primary_contact' => (bool) $link->is_primary_contact,
            'finance_enabled' => $financeEnabled && (bool) $link->can_view_financial,
        ];
    }

    /**
     * Strict privacy whitelist: NEVER expose internal_notes, behavioral_incident_id, or staff notes.
     *
     * @return list<array<string, mixed>>
     */
    private function buildSummons(Student $student): array
    {
        return array_values(ParentSummons::query()
            ->where('student_id', $student->id)
            ->whereIn('summons_status', [
                SummonsStatus::Scheduled->value,
                SummonsStatus::Sent->value,
                SummonsStatus::Acknowledged->value,
                SummonsStatus::Rescheduled->value,
                SummonsStatus::Attended->value,
                SummonsStatus::NoShow->value,
                SummonsStatus::Closed->value,
            ])
            ->orderByDesc('scheduled_date')
            ->limit(30)
            ->get()
            ->map(static fn (ParentSummons $s): array => [
                'id' => $s->id,
                'summons_number' => $s->summons_number,
                'reason' => $s->summons_reason,
                'priority' => $s->priority,
                'scheduled_date' => $s->scheduled_date->toDateString(),
                'scheduled_time' => $s->scheduled_time,
                'location' => $s->location,
                'instructions' => $s->instructions_to_guardian,
                'status' => $s->summons_status->value,
                'acknowledged_at' => $s->acknowledged_at?->toIso8601String(),
                'is_overdue' => $s->isOverdue(),
                'can_acknowledge' => in_array($s->summons_status, [SummonsStatus::Sent, SummonsStatus::Scheduled], true),
                'can_reschedule' => in_array($s->summons_status, [SummonsStatus::Sent, SummonsStatus::Scheduled, SummonsStatus::Acknowledged], true),
            ])
            ->all());
    }

    private function countOpenSummons(int $studentId): int
    {
        return ParentSummons::query()
            ->where('student_id', $studentId)
            ->whereIn('summons_status', [
                SummonsStatus::Sent->value,
                SummonsStatus::Scheduled->value,
                SummonsStatus::Acknowledged->value,
            ])
            ->count();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mapNotifications(User $user, int $limit = 20): array
    {
        return array_values($user->notifications()
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(static fn (DatabaseNotification $n): array => [
                'id' => $n->id,
                'type' => $n->type,
                'data' => $n->data,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ])
            ->all());
    }
}
