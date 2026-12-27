<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\Question;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\Results\Models\StudentAssessmentScore;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\TeacherPortal\Enums\RequestPriority;
use App\Modules\TeacherPortal\Enums\StudentReferralStatus;
use App\Modules\TeacherPortal\Enums\StudentReferralTarget;
use App\Modules\TeacherPortal\Enums\TeacherNoteCategory;
use App\Modules\TeacherPortal\Enums\TeacherNoteVisibility;
use App\Modules\TeacherPortal\Enums\TeacherRequestCategory;
use App\Modules\TeacherPortal\Enums\TeacherRequestStatus;
use App\Modules\TeacherPortal\Enums\TeacherTaskPriority;
use App\Modules\TeacherPortal\Enums\TeacherTaskStatus;
use App\Modules\TeacherPortal\Models\StudentReferral;
use App\Modules\TeacherPortal\Models\TeacherNote;
use App\Modules\TeacherPortal\Models\TeacherPortalPreference;
use App\Modules\TeacherPortal\Models\TeacherRequest;
use App\Modules\TeacherPortal\Models\TeacherRequestAttachment;
use App\Modules\TeacherPortal\Models\TeacherRequestReview;
use App\Modules\TeacherPortal\Models\TeacherTask;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Aggregates Teacher Portal workspace data by strictly reusing existing
 * Timetable, Attendance, Learning/LMS, Examinations, and Results models.
 */
final class TeacherWorkspaceService
{
    public const int PER_PAGE = 15;

    /** @var list<string> */
    public const array VALID_TABS = [
        'dashboard',
        'schedule',
        'classes',
        'students',
        'notes',
        'referrals',
        'requests',
        'profile',
    ];

    public function __construct(
        private readonly TeacherScopeService $scopeService,
    ) {}

    /**
     * Build the full Inertia payload for the Teacher Portal workspace.
     *
     * @return array<string, mixed>
     */
    public function buildWorkspacePayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $staffProfile = $scope['staff_profile'];
        $teacherProfile = $scope['teacher_profile'];

        $tab = $request->string('tab')->toString();
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'dashboard';
        }

        $search = trim($request->string('search')->toString());
        $classFilter = $request->integer('school_class_id') ?: null;
        $categoryFilter = trim($request->string('category')->toString()) ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;

        $schedule = $this->buildSchedule($teacherProfile, $scope['school_class_ids'], $scope['subject_ids']);
        $todayDayOfWeek = Carbon::now()->dayOfWeek;
        $todaySessions = array_values(array_filter(
            $schedule,
            static fn (array $entry): bool => $entry['day_of_week'] === $todayDayOfWeek,
        ));

        $homeworkAwaitingGrading = $this->countHomeworkAwaitingGrading($scope['school_class_ids'], $scope['subject_ids']);
        $upcomingExams = $this->buildUpcomingExams($staffProfile, $scope['subject_ids']);
        $pendingGradeEntries = $this->countPendingGradeEntries($scope['student_ids'], $scope['subject_ids']);

        $openRequestsCount = $staffProfile !== null
            ? TeacherRequest::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->whereIn('status', [
                    TeacherRequestStatus::Submitted->value,
                    TeacherRequestStatus::UnderReview->value,
                ])
                ->count()
            : 0;

        $openReferralsCount = $staffProfile !== null
            ? StudentReferral::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->whereIn('status', [
                    StudentReferralStatus::Submitted->value,
                    StudentReferralStatus::UnderReview->value,
                    StudentReferralStatus::InProgress->value,
                ])
                ->count()
            : 0;

        $preferences = $this->getOrDefaultPreferences($user);

        return [
            'active_tab' => $tab,
            'filters' => [
                'search' => $search,
                'school_class_id' => $classFilter,
                'category' => $categoryFilter,
                'status' => $statusFilter,
            ],
            'teacher' => $this->formatTeacherSummary($user, $staffProfile, $teacherProfile),
            'summary' => [
                'today_sessions_count' => count($todaySessions),
                'assigned_subjects_count' => count($scope['subject_ids']),
                'assigned_classes_count' => count($scope['school_class_ids']),
                'assigned_students_count' => count($scope['student_ids']),
                'homework_awaiting_grading_count' => $homeworkAwaitingGrading,
                'upcoming_exams_count' => count($upcomingExams),
                'pending_grade_entries_count' => $pendingGradeEntries,
                'open_requests_count' => $openRequestsCount,
                'open_referrals_count' => $openReferralsCount,
            ],
            'quick_links' => $this->quickLinks(),
            'today_sessions' => $todaySessions,
            'schedule' => $schedule,
            'classes' => $this->buildAssignedClasses($scope['assignments']),
            'students' => $this->paginateStudents($scope['student_ids'], $scope['school_class_ids'], $search, $classFilter),
            'notes' => $this->paginateNotes($staffProfile, $search, $categoryFilter),
            'referrals' => $this->paginateReferrals($staffProfile, $search, $statusFilter),
            'requests' => $this->paginateRequests($staffProfile, $search, $categoryFilter, $statusFilter),
            'upcoming_exams' => $upcomingExams,
            'preferences' => $preferences,
            'options' => $this->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * Dedicated Teacher Dashboard payload (`GET /teacher` -> `teacher/dashboard`).
     *
     * @return array<string, mixed>
     */
    public function buildDashboardPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $staffProfile = $scope['staff_profile'];
        $teacherProfile = $scope['teacher_profile'];

        $schedule = $this->buildSchedule($teacherProfile, $scope['school_class_ids'], $scope['subject_ids']);
        $todayDayOfWeek = Carbon::now()->dayOfWeek;
        $nowTime = Carbon::now()->format('H:i:s');

        $todaySessions = [];
        $currentLesson = null;
        $nextLesson = null;

        foreach ($schedule as $entry) {
            if ($entry['day_of_week'] !== $todayDayOfWeek) {
                continue;
            }

            $startTime = is_string($entry['start_time']) ? $entry['start_time'] : null;
            $endTime = is_string($entry['end_time']) ? $entry['end_time'] : null;
            $isCurrent = $startTime !== null && $endTime !== null && $nowTime >= $startTime && $nowTime <= $endTime;
            $isNext = ! $isCurrent && $nextLesson === null && $startTime !== null && $startTime > $nowTime;

            $enriched = [
                ...$entry,
                'is_current' => $isCurrent,
                'is_next' => $isNext,
            ];

            if ($isCurrent && $currentLesson === null) {
                $currentLesson = $enriched;
            } elseif ($isNext) {
                $nextLesson = $enriched;
            }

            $todaySessions[] = $enriched;
        }

        $todayAttendanceStatus = $this->buildTodayAttendanceStatus($scope);
        $todayAttendanceRecordedCount = count(array_filter(
            $todayAttendanceStatus,
            static fn (array $item): bool => $item['session_id'] !== null,
        ));

        $homeworkAwaitingGrading = $this->countHomeworkAwaitingGrading($scope['school_class_ids'], $scope['subject_ids']);
        $pendingHomework = $this->buildPendingHomeworkList($scope['school_class_ids'], $scope['subject_ids']);
        $pendingQuizzes = $this->buildPendingQuizzesList($user, $scope['school_class_ids'], $scope['subject_ids']);
        $quizzesAwaitingGradingCount = array_sum(array_map(
            static fn (array $q): int => (int) ($q['awaiting_grading_count'] ?? 0),
            $pendingQuizzes,
        ));

        $upcomingExams = $this->buildUpcomingExams($staffProfile, $scope['subject_ids']);
        $pendingGradeEntries = $this->countPendingGradeEntries($scope['student_ids'], $scope['subject_ids']);

        $openTasks = TeacherTask::query()
            ->with(['relatedClass', 'relatedSubject'])
            ->where('teacher_user_id', $user->id)
            ->whereIn('status', [TeacherTaskStatus::Pending->value, TeacherTaskStatus::InProgress->value])
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (TeacherTask $task): array => $this->formatTask($task))
            ->values()
            ->all();

        $openTasksCount = TeacherTask::query()
            ->where('teacher_user_id', $user->id)
            ->whereIn('status', [TeacherTaskStatus::Pending->value, TeacherTaskStatus::InProgress->value])
            ->count();

        $recentNotes = $staffProfile !== null
            ? TeacherNote::query()
                ->with(['student', 'subject'])
                ->where('staff_profile_id', $staffProfile->id)
                ->latest('note_date')
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (TeacherNote $note): array => [
                    'id' => $note->id,
                    'student_id' => $note->student_id,
                    'student_name' => $note->student !== null ? $this->formatStudentName($note->student) : ('Student #'.$note->student_id),
                    'subject_name' => $note->subject !== null ? ($note->subject->name_en ?: $note->subject->name_ar) : null,
                    'category' => $note->category->value,
                    'content' => $note->content,
                    'note_date' => $note->note_date->toDateString(),
                ])
                ->values()
                ->all()
            : [];

        $recentReferrals = $staffProfile !== null
            ? StudentReferral::query()
                ->with(['student', 'subject'])
                ->where('staff_profile_id', $staffProfile->id)
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (StudentReferral $ref): array => [
                    'id' => $ref->id,
                    'referral_number' => $ref->referral_number,
                    'student_id' => $ref->student_id,
                    'student_name' => $ref->student !== null ? $this->formatStudentName($ref->student) : ('Student #'.$ref->student_id),
                    'target_department' => $ref->target_department->value,
                    'priority' => $ref->priority->value,
                    'status' => $ref->status->value,
                    'created_at' => $ref->created_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        $openRequestsCount = $staffProfile !== null
            ? TeacherRequest::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->whereIn('status', [
                    TeacherRequestStatus::Submitted->value,
                    TeacherRequestStatus::UnderReview->value,
                ])
                ->count()
            : 0;

        $openReferralsCount = $staffProfile !== null
            ? StudentReferral::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->whereIn('status', [
                    StudentReferralStatus::Submitted->value,
                    StudentReferralStatus::UnderReview->value,
                    StudentReferralStatus::InProgress->value,
                ])
                ->count()
            : 0;

        return [
            'teacher' => $this->formatTeacherSummary($user, $staffProfile, $teacherProfile),
            'summary' => [
                'today_sessions_count' => count($todaySessions),
                'assigned_subjects_count' => count($scope['subject_ids']),
                'assigned_classes_count' => count($scope['school_class_ids']),
                'assigned_students_count' => count($scope['student_ids']),
                'homework_awaiting_grading_count' => $homeworkAwaitingGrading,
                'quizzes_awaiting_grading_count' => $quizzesAwaitingGradingCount,
                'upcoming_exams_count' => count($upcomingExams),
                'pending_grade_entries_count' => $pendingGradeEntries,
                'open_tasks_count' => $openTasksCount,
                'open_requests_count' => $openRequestsCount,
                'open_referrals_count' => $openReferralsCount,
                'today_attendance_recorded_count' => $todayAttendanceRecordedCount,
            ],
            'today_sessions' => $todaySessions,
            'current_lesson' => $currentLesson,
            'next_lesson' => $nextLesson,
            'today_attendance_status' => $todayAttendanceStatus,
            'pending_homework' => $pendingHomework,
            'pending_quizzes' => $pendingQuizzes,
            'upcoming_exams' => $upcomingExams,
            'open_tasks' => $openTasks,
            'recent_notes' => $recentNotes,
            'recent_referrals' => $recentReferrals,
            'classes' => $this->buildAssignedClasses($scope['assignments']),
            'students' => $this->paginateStudents($scope['student_ids'], $scope['school_class_ids'], '', null),
            'quick_links' => $this->quickLinks(),
            'options' => $this->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * Personal Calendar combining timetable, exam duties, homework due dates, and teacher_tasks.
     *
     * @return array<string, mixed>
     */
    public function buildCalendarPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $staffProfile = $scope['staff_profile'];
        $teacherProfile = $scope['teacher_profile'];

        $monthParam = trim($request->string('month')->toString());
        if (! preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $monthParam = Carbon::now()->format('Y-m');
        }

        $statusFilter = trim($request->string('status')->toString()) ?: null;
        $priorityFilter = trim($request->string('priority')->toString()) ?: null;

        $monthStart = Carbon::createFromFormat('Y-m-d', $monthParam.'-01')?->startOfMonth() ?? Carbon::now()->startOfMonth();
        $monthEnd = (clone $monthStart)->endOfMonth();

        $events = [];

        // 1. Timetable weekly occurrences expanded for the selected month
        $schedule = $this->buildSchedule($teacherProfile, $scope['school_class_ids'], $scope['subject_ids']);
        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $dow = $cursor->dayOfWeek;
            $dateStr = $cursor->toDateString();
            foreach ($schedule as $entry) {
                if ($entry['day_of_week'] === $dow) {
                    $events[] = [
                        'id' => 'tt-'.$entry['id'].'-'.$dateStr,
                        'source' => 'timetable',
                        'title' => trim(($entry['subject_name'] ?: 'Class').' - '.($entry['class_name'] ?: '')),
                        'date' => $dateStr,
                        'start_time' => $entry['start_time'],
                        'end_time' => $entry['end_time'],
                        'meta' => [
                            'school_class_id' => $entry['school_class_id'],
                            'subject_id' => $entry['subject_id'],
                            'classroom_name' => $entry['classroom_name'],
                            'period_name' => $entry['period_name'],
                        ],
                    ];
                }
            }
            $cursor->addDay();
        }

        // 2. Exam & invigilation duties within the selected month
        if ($scope['subject_ids'] !== []) {
            $monthExams = Exam::query()
                ->with(['subject'])
                ->whereIn('subject_id', $scope['subject_ids'])
                ->whereNotNull('window_start_at')
                ->whereBetween('window_start_at', [$monthStart, $monthEnd])
                ->get();

            foreach ($monthExams as $exam) {
                $events[] = [
                    'id' => 'exam-'.$exam->id,
                    'source' => 'exam',
                    'title' => $exam->title,
                    'date' => $exam->window_start_at?->toDateString(),
                    'start_time' => $exam->window_start_at?->format('H:i:s'),
                    'end_time' => $exam->window_end_at?->format('H:i:s'),
                    'meta' => [
                        'exam_id' => $exam->id,
                        'code' => $exam->code,
                        'subject_name' => $exam->subject !== null ? ($exam->subject->name_en ?: $exam->subject->name_ar) : '',
                        'status' => $exam->status->value,
                    ],
                ];
            }
        }

        if ($staffProfile !== null) {
            $invigilations = ExamInvigilatorAssignment::query()
                ->with(['exam.subject'])
                ->where('staff_profile_id', $staffProfile->id)
                ->whereHas('exam', static function (Builder $q) use ($monthStart, $monthEnd): void {
                    $q->whereNotNull('window_start_at')
                        ->whereBetween('window_start_at', [$monthStart, $monthEnd]);
                })
                ->get();

            foreach ($invigilations as $assignment) {
                if ($assignment->exam === null) {
                    continue;
                }
                $events[] = [
                    'id' => 'invig-'.$assignment->id,
                    'source' => 'exam',
                    'title' => '[Invigilation] '.$assignment->exam->title,
                    'date' => $assignment->exam->window_start_at?->toDateString(),
                    'start_time' => $assignment->exam->window_start_at?->format('H:i:s'),
                    'end_time' => $assignment->exam->window_end_at?->format('H:i:s'),
                    'meta' => [
                        'exam_id' => $assignment->exam->id,
                        'role' => $assignment->role,
                        'subject_name' => $assignment->exam->subject !== null ? ($assignment->exam->subject->name_en ?: $assignment->exam->subject->name_ar) : '',
                    ],
                ];
            }
        }

        // 3. Homework due dates within the selected month
        if ($scope['school_class_ids'] !== [] && $scope['subject_ids'] !== []) {
            $monthHomework = Homework::query()
                ->with(['schoolClass', 'subject'])
                ->whereIn('school_class_id', $scope['school_class_ids'])
                ->whereIn('subject_id', $scope['subject_ids'])
                ->whereNotNull('due_at')
                ->whereBetween('due_at', [$monthStart, $monthEnd])
                ->get();

            foreach ($monthHomework as $hw) {
                $events[] = [
                    'id' => 'hw-'.$hw->id,
                    'source' => 'homework',
                    'title' => $hw->title,
                    'date' => $hw->due_at?->toDateString(),
                    'start_time' => $hw->due_at?->format('H:i:s'),
                    'end_time' => null,
                    'meta' => [
                        'homework_id' => $hw->id,
                        'class_name' => $hw->schoolClass !== null ? ($hw->schoolClass->name_en ?: $hw->schoolClass->name_ar) : '',
                        'subject_name' => $hw->subject !== null ? ($hw->subject->name_en ?: $hw->subject->name_ar) : '',
                        'status' => $hw->status->value,
                    ],
                ];
            }
        }

        // 4. Teacher personal tasks with due_date in the selected month
        $monthTasks = TeacherTask::query()
            ->with(['relatedClass', 'relatedSubject'])
            ->where('teacher_user_id', $user->id)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        foreach ($monthTasks as $task) {
            $events[] = [
                'id' => 'task-'.$task->id,
                'source' => 'task',
                'title' => $task->title,
                'date' => $task->due_date?->toDateString(),
                'start_time' => null,
                'end_time' => null,
                'meta' => [
                    'task_id' => $task->id,
                    'priority' => $task->priority->value,
                    'status' => $task->status->value,
                    'class_name' => $task->relatedClass !== null ? ($task->relatedClass->name_en ?: $task->relatedClass->name_ar) : null,
                    'subject_name' => $task->relatedSubject !== null ? ($task->relatedSubject->name_en ?: $task->relatedSubject->name_ar) : null,
                ],
            ];
        }

        usort($events, static function (array $a, array $b): int {
            $dateCmp = strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? ''));
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            return strcmp((string) ($a['start_time'] ?? ''), (string) ($b['start_time'] ?? ''));
        });

        // Paginated tasks list
        $taskBase = TeacherTask::query()->where('teacher_user_id', $user->id);
        $totalTasks = (clone $taskBase)->count();
        $pendingTasks = (clone $taskBase)->where('status', TeacherTaskStatus::Pending->value)->count();
        $inProgressTasks = (clone $taskBase)->where('status', TeacherTaskStatus::InProgress->value)->count();
        $completedTasks = (clone $taskBase)->where('status', TeacherTaskStatus::Completed->value)->count();
        $overdueTasks = (clone $taskBase)
            ->whereIn('status', [TeacherTaskStatus::Pending->value, TeacherTaskStatus::InProgress->value])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', Carbon::today()->toDateString())
            ->count();

        $taskQuery = (clone $taskBase)->with(['relatedClass', 'relatedSubject']);
        if ($statusFilter !== null && TeacherTaskStatus::tryFrom($statusFilter) !== null) {
            $taskQuery->where('status', $statusFilter);
        }
        if ($priorityFilter !== null && TeacherTaskPriority::tryFrom($priorityFilter) !== null) {
            $taskQuery->where('priority', $priorityFilter);
        }

        /** @var LengthAwarePaginator<int, TeacherTask> $taskPaginator */
        $taskPaginator = $taskQuery
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'teacher' => $this->formatTeacherSummary($user, $staffProfile, $teacherProfile),
            'filters' => [
                'month' => $monthParam,
                'status' => $statusFilter,
                'priority' => $priorityFilter,
            ],
            'events' => $events,
            'tasks' => $this->formatPaginator($taskPaginator, fn (TeacherTask $task): array => $this->formatTask($task)),
            'summary' => [
                'total_tasks' => $totalTasks,
                'pending_tasks' => $pendingTasks,
                'in_progress_tasks' => $inProgressTasks,
                'completed_tasks' => $completedTasks,
                'overdue_tasks' => $overdueTasks,
                'upcoming_events_count' => count($events),
            ],
            'options' => $this->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSchedulePayload(User $user): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $schedule = $this->buildSchedule($scope['teacher_profile'], $scope['school_class_ids'], $scope['subject_ids']);
        $todayDayOfWeek = Carbon::now()->dayOfWeek;
        $todaySessions = array_values(array_filter(
            $schedule,
            static fn (array $entry): bool => $entry['day_of_week'] === $todayDayOfWeek,
        ));

        return [
            'teacher' => $this->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'schedule' => $schedule,
            'today_day_of_week' => $todayDayOfWeek,
            'today_sessions' => $todaySessions,
            'summary' => [
                'total_weekly_periods' => count($schedule),
                'today_sessions_count' => count($todaySessions),
                'assigned_classes_count' => count($scope['school_class_ids']),
                'assigned_subjects_count' => count($scope['subject_ids']),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildClassesPayload(User $user): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $classes = $this->buildAssignedClasses($scope['assignments']);

        return [
            'teacher' => $this->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'classes' => $classes,
            'summary' => [
                'total_classes' => count($classes),
                'total_students' => count($scope['student_ids']),
                'total_subjects' => count($scope['subject_ids']),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildStudentsPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $classFilter = $request->integer('school_class_id') ?: null;

        return [
            'teacher' => $this->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'school_class_id' => $classFilter,
            ],
            'students' => $this->paginateStudents($scope['student_ids'], $scope['school_class_ids'], $search, $classFilter),
            'selected_student_profile' => null,
            'options' => $this->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSubjectsPayload(User $user): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $grouped = $scope['assignments']->groupBy('subject_id');
        $subjects = [];
        $totalWeeklyPeriods = 0;

        foreach ($grouped as $subjectId => $subjectAssignments) {
            $first = $subjectAssignments->first();
            $subject = $first?->subject;
            $sid = (int) $subjectId;
            $classIds = $subjectAssignments->pluck('school_class_id')->unique()->map(static fn (mixed $id): int => (int) $id)->values()->all();

            $weeklyPeriods = (int) $subjectAssignments->sum(static fn (TeachingAssignment $a): int => (int) ($a->weekly_periods ?? 0));
            $totalWeeklyPeriods += $weeklyPeriods;

            $lessonsCount = Lesson::query()
                ->whereHas('contentSet', static fn (Builder $q): Builder => $q->where('subject_id', $sid))
                ->count();

            $homeworkCount = Homework::query()
                ->where('subject_id', $sid)
                ->when($classIds !== [], static fn (Builder $q): Builder => $q->whereIn('school_class_id', $classIds))
                ->count();

            $questionsCount = Question::query()->where('subject_id', $sid)->count();
            $resourcesCount = LearningResource::query()->where('subject_id', $sid)->count();

            $subjects[] = [
                'subject_id' => $sid,
                'subject_name' => $subject !== null ? ($subject->name_en ?: $subject->name_ar) : ('Subject #'.$sid),
                'subject_code' => $subject?->code,
                'department_name' => $subject?->academicDepartment !== null ? ($subject->academicDepartment->name_en ?: $subject->academicDepartment->name_ar) : null,
                'total_weekly_periods' => $weeklyPeriods,
                'lessons_count' => $lessonsCount,
                'homework_count' => $homeworkCount,
                'questions_count' => $questionsCount,
                'resources_count' => $resourcesCount,
                'classes' => $subjectAssignments->map(static fn (TeachingAssignment $a): array => [
                    'school_class_id' => (int) $a->school_class_id,
                    'class_name' => $a->schoolClass !== null ? ($a->schoolClass->name_en ?: $a->schoolClass->name_ar) : ('Class #'.$a->school_class_id),
                    'grade_level_name' => $a->schoolClass?->gradeLevel !== null ? ($a->schoolClass->gradeLevel->name_en ?: $a->schoolClass->gradeLevel->name_ar) : '',
                    'branch_name' => $a->schoolClass?->branch !== null ? ($a->schoolClass->branch->name_en ?: $a->schoolClass->branch->name_ar) : '',
                    'academic_year_name' => $a->academicYear !== null ? ($a->academicYear->name_en ?: $a->academicYear->name_ar) : null,
                    'weekly_periods' => $a->weekly_periods,
                    'assignment_role' => $a->assignment_role->value,
                ])->values()->all(),
            ];
        }

        return [
            'teacher' => $this->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'subjects' => $subjects,
            'summary' => [
                'total_subjects' => count($subjects),
                'total_weekly_periods' => $totalWeeklyPeriods,
                'total_classes' => count($scope['school_class_ids']),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildNotesPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $staffProfile = $scope['staff_profile'];
        $search = trim($request->string('search')->toString());
        $categoryFilter = trim($request->string('category')->toString()) ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;
        $tab = $request->string('tab')->toString() === 'referrals' ? 'referrals' : 'notes';

        $notes = $this->paginateNotes($staffProfile, $search, $categoryFilter);
        $referrals = $this->paginateReferrals($staffProfile, $search, $statusFilter);

        $studentsOptions = $scope['student_ids'] !== []
            ? StudentEnrollment::query()
                ->with('student')
                ->whereIn('student_id', $scope['student_ids'])
                ->whereIn('school_class_id', $scope['school_class_ids'])
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->orderBy('id')
                ->limit(300)
                ->get()
                ->unique('student_id')
                ->map(fn (StudentEnrollment $e): array => [
                    'id' => (int) $e->student_id,
                    'student_number' => $e->student?->student_number,
                    'full_name' => $e->student !== null ? $this->formatStudentName($e->student) : ('Student #'.$e->student_id),
                    'school_class_id' => $e->school_class_id,
                ])
                ->values()
                ->all()
            : [];

        $openReferralsCount = $staffProfile !== null
            ? StudentReferral::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->whereIn('status', [
                    StudentReferralStatus::Submitted->value,
                    StudentReferralStatus::UnderReview->value,
                    StudentReferralStatus::InProgress->value,
                ])
                ->count()
            : 0;

        return [
            'teacher' => $this->formatTeacherSummary($user, $staffProfile, $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'category' => $categoryFilter,
                'status' => $statusFilter,
                'tab' => $tab,
            ],
            'notes' => $notes,
            'referrals' => $referrals,
            'students_options' => $studentsOptions,
            'summary' => [
                'total_notes' => $notes['total'],
                'total_referrals' => $referrals['total'],
                'open_referrals_count' => $openReferralsCount,
            ],
            'options' => $this->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildRequestsPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $staffProfile = $scope['staff_profile'];
        $search = trim($request->string('search')->toString());
        $categoryFilter = trim($request->string('category')->toString()) ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;

        $requests = $this->paginateRequests($staffProfile, $search, $categoryFilter, $statusFilter);

        $substitutionRequests = $staffProfile !== null
            ? TeacherRequest::query()
                ->with(['branch'])
                ->where('staff_profile_id', $staffProfile->id)
                ->where('category', TeacherRequestCategory::Substitution->value)
                ->latest('id')
                ->limit(25)
                ->get()
                ->map(static fn (TeacherRequest $req): array => [
                    'id' => $req->id,
                    'request_number' => $req->request_number,
                    'title' => $req->title,
                    'description' => $req->description,
                    'priority' => $req->priority->value,
                    'status' => $req->status->value,
                    'requested_date' => $req->requested_date->toDateString(),
                    'branch_name' => $req->branch !== null ? ($req->branch->name_en ?: $req->branch->name_ar) : null,
                    'can_cancel' => in_array($req->status, [TeacherRequestStatus::Submitted, TeacherRequestStatus::UnderReview], true),
                ])
                ->values()
                ->all()
            : [];

        $openRequestsCount = $staffProfile !== null
            ? TeacherRequest::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->whereIn('status', [
                    TeacherRequestStatus::Submitted->value,
                    TeacherRequestStatus::UnderReview->value,
                ])
                ->count()
            : 0;

        $approvedRequestsCount = $staffProfile !== null
            ? TeacherRequest::query()
                ->where('staff_profile_id', $staffProfile->id)
                ->where('status', TeacherRequestStatus::Approved->value)
                ->count()
            : 0;

        return [
            'teacher' => $this->formatTeacherSummary($user, $staffProfile, $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'category' => $categoryFilter,
                'status' => $statusFilter,
            ],
            'requests' => $requests,
            'substitution_requests' => $substitutionRequests,
            'summary' => [
                'total_requests' => $requests['total'],
                'open_requests_count' => $openRequestsCount,
                'approved_requests_count' => $approvedRequestsCount,
                'substitution_requests_count' => count($substitutionRequests),
            ],
            'options' => $this->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildProfilePayload(User $user): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $staffProfile = $scope['staff_profile'];
        $teacherProfile = $scope['teacher_profile'];

        $assignments = $scope['assignments']->map(static fn (TeachingAssignment $a): array => [
            'id' => $a->id,
            'subject_id' => (int) $a->subject_id,
            'subject_name' => $a->subject !== null ? ($a->subject->name_en ?: $a->subject->name_ar) : ('Subject #'.$a->subject_id),
            'subject_code' => $a->subject?->code,
            'school_class_id' => (int) $a->school_class_id,
            'class_name' => $a->schoolClass !== null ? ($a->schoolClass->name_en ?: $a->schoolClass->name_ar) : ('Class #'.$a->school_class_id),
            'grade_level_name' => $a->schoolClass?->gradeLevel !== null ? ($a->schoolClass->gradeLevel->name_en ?: $a->schoolClass->gradeLevel->name_ar) : '',
            'branch_name' => $a->schoolClass?->branch !== null ? ($a->schoolClass->branch->name_en ?: $a->schoolClass->branch->name_ar) : '',
            'academic_year_name' => $a->academicYear !== null ? ($a->academicYear->name_en ?: $a->academicYear->name_ar) : null,
            'weekly_periods' => $a->weekly_periods,
            'assignment_role' => $a->assignment_role->value,
        ])->values()->all();

        $options = $this->buildOptions($scope['assignments'], $scope['branch_ids']);

        return [
            'teacher' => [
                ...$this->formatTeacherSummary($user, $staffProfile, $teacherProfile),
                'hire_date' => $staffProfile?->hire_date?->toDateString(),
                'status' => $staffProfile?->status->value,
            ],
            'assignments' => $assignments,
            'branches' => $options['branches'],
            'preferences' => $this->getOrDefaultPreferences($user),
            'options' => $options,
        ];
    }

    /**
     * @param  array{title: string, description?: string|null, due_date?: string|null, priority: string, status?: string|null, related_class_id?: int|null, related_subject_id?: int|null, branch_id?: int|null, academic_year_id?: int|null}  $data
     */
    public function createTask(User $user, array $data): TeacherTask
    {
        $scope = $this->scopeService->resolveScope($user);
        $staffProfile = $scope['staff_profile'];

        if (isset($data['related_class_id'])) {
            $this->scopeService->assertCanAccessClass($user, $data['related_class_id']);
        }

        if (isset($data['related_subject_id'])) {
            $this->scopeService->assertCanAccessSubject($user, $data['related_subject_id']);
        }

        $branchId = $data['branch_id'] ?? $staffProfile?->branch_id;
        if ($branchId !== null && $scope['branch_ids'] !== [] && ! in_array((int) $branchId, $scope['branch_ids'], true)) {
            abort(403, 'You are not authorized to assign a task to this branch.');
        }

        $academicYearId = $data['academic_year_id'] ?? ($scope['academic_year_ids'][0] ?? null);

        return TeacherTask::query()->create([
            'teacher_user_id' => $user->id,
            'employee_id' => $staffProfile?->id,
            'branch_id' => $branchId,
            'academic_year_id' => $academicYearId,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'priority' => TeacherTaskPriority::from($data['priority']),
            'status' => isset($data['status']) ? TeacherTaskStatus::from($data['status']) : TeacherTaskStatus::Pending,
            'related_class_id' => $data['related_class_id'] ?? null,
            'related_subject_id' => $data['related_subject_id'] ?? null,
        ]);
    }

    /**
     * @param  array{title?: string, description?: string|null, due_date?: string|null, priority?: string, status?: string, related_class_id?: int|null, related_subject_id?: int|null}  $data
     */
    public function updateTask(User $user, TeacherTask $task, array $data): TeacherTask
    {
        $this->scopeService->assertOwnsTask($user, $task);

        if (array_key_exists('related_class_id', $data) && $data['related_class_id'] !== null) {
            $this->scopeService->assertCanAccessClass($user, $data['related_class_id']);
        }

        if (array_key_exists('related_subject_id', $data) && $data['related_subject_id'] !== null) {
            $this->scopeService->assertCanAccessSubject($user, $data['related_subject_id']);
        }

        $updates = [];
        if (array_key_exists('title', $data)) {
            $updates['title'] = $data['title'];
        }
        if (array_key_exists('description', $data)) {
            $updates['description'] = $data['description'];
        }
        if (array_key_exists('due_date', $data)) {
            $updates['due_date'] = $data['due_date'];
        }
        if (array_key_exists('priority', $data)) {
            $updates['priority'] = TeacherTaskPriority::from($data['priority']);
        }
        if (array_key_exists('status', $data)) {
            $updates['status'] = TeacherTaskStatus::from($data['status']);
        }
        if (array_key_exists('related_class_id', $data)) {
            $updates['related_class_id'] = $data['related_class_id'];
        }
        if (array_key_exists('related_subject_id', $data)) {
            $updates['related_subject_id'] = $data['related_subject_id'];
        }

        if ($updates !== []) {
            $task->update($updates);
        }

        return $task->fresh(['relatedClass', 'relatedSubject']) ?? $task;
    }

    public function deleteTask(User $user, TeacherTask $task): void
    {
        $this->scopeService->assertOwnsTask($user, $task);
        $task->delete();
    }

    /**
     * @param  array{
     *     staff_profile: StaffProfile|null,
     *     teacher_profile: TeacherProfile|null,
     *     branch_ids: list<int>,
     *     academic_year_ids: list<int>,
     *     subject_ids: list<int>,
     *     school_class_ids: list<int>,
     *     student_ids: list<int>,
     *     assignments: Collection<int, TeachingAssignment>
     * }  $scope
     * @return list<array<string, mixed>>
     */
    public function buildTodayAttendanceStatus(array $scope): array
    {
        $todayDate = Carbon::today()->toDateString();
        $result = [];

        foreach ($scope['assignments'] as $assignment) {
            $clsId = (int) $assignment->school_class_id;
            $subId = (int) $assignment->subject_id;
            $key = $clsId.'-'.$subId;
            if (isset($result[$key])) {
                continue;
            }

            $session = AttendanceSession::query()
                ->withCount('records')
                ->where('school_class_id', $clsId)
                ->whereDate('session_date', $todayDate)
                ->where(static function (Builder $q) use ($subId): void {
                    $q->where('subject_id', $subId)->orWhereNull('subject_id');
                })
                ->latest('id')
                ->first();

            $totalStudents = StudentEnrollment::query()
                ->where('school_class_id', $clsId)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->count();

            $result[$key] = [
                'school_class_id' => $clsId,
                'class_name' => $assignment->schoolClass !== null ? ($assignment->schoolClass->name_en ?: $assignment->schoolClass->name_ar) : ('Class #'.$clsId),
                'subject_id' => $subId,
                'subject_name' => $assignment->subject !== null ? ($assignment->subject->name_en ?: $assignment->subject->name_ar) : ('Subject #'.$subId),
                'session_id' => $session?->id,
                'status' => $session?->status->value ?? 'not_started',
                'recorded_count' => $session !== null ? (int) ($session->getAttribute('records_count') ?? 0) : 0,
                'total_students' => $totalStudents,
            ];
        }

        return array_values($result);
    }

    /**
     * Scoped student academic profile — strictly academic info only.
     * ZERO finance, medical, national ID, or confidential family records.
     *
     * @return array<string, mixed>
     */
    public function buildScopedStudentProfile(User $user, Student $student): array
    {
        $scope = $this->scopeService->assertCanAccessStudent($user, (int) $student->id);
        $staffProfile = $scope['staff_profile'];

        $enrollment = StudentEnrollment::query()
            ->with(['schoolClass.gradeLevel', 'branch'])
            ->where('student_id', $student->id)
            ->whereIn('school_class_id', $scope['school_class_ids'])
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->latest('id')
            ->first();

        $studentClassId = $enrollment?->school_class_id;

        $subjectsTaught = $scope['assignments']
            ->filter(static fn (TeachingAssignment $a): bool => $studentClassId === null || (int) $a->school_class_id === (int) $studentClassId)
            ->map(static fn (TeachingAssignment $a): array => [
                'id' => (int) $a->subject_id,
                'name' => $a->subject !== null ? ($a->subject->name_en ?: $a->subject->name_ar) : ('Subject #'.$a->subject_id),
                'code' => $a->subject?->code,
            ])
            ->unique('id')
            ->values()
            ->all();

        $classSubjectIds = array_values(array_map(static fn (array $s): int => (int) $s['id'], $subjectsTaught));
        $effectiveSubjectIds = $classSubjectIds !== [] ? $classSubjectIds : $scope['subject_ids'];

        $grades = $effectiveSubjectIds !== []
            ? StudentAssessmentScore::query()
                ->with(['subject', 'academicTerm'])
                ->where('student_id', $student->id)
                ->whereIn('subject_id', $effectiveSubjectIds)
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(static fn (StudentAssessmentScore $score): array => [
                    'id' => $score->id,
                    'subject_id' => $score->subject_id,
                    'subject_name' => $score->subject !== null ? ($score->subject->name_en ?: $score->subject->name_ar) : '',
                    'score' => $score->score,
                    'max_score' => $score->max_score,
                    'status' => $score->status->value,
                    'source_type' => $score->source_type->value,
                ])
                ->all()
            : [];

        $homework = $effectiveSubjectIds !== []
            ? HomeworkSubmission::query()
                ->with(['homework.subject'])
                ->where('student_id', $student->id)
                ->whereHas('homework', static function (Builder $query) use ($effectiveSubjectIds): void {
                    $query->whereIn('subject_id', $effectiveSubjectIds);
                })
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(static fn (HomeworkSubmission $sub): array => [
                    'id' => $sub->id,
                    'homework_id' => $sub->homework_id,
                    'homework_title' => $sub->homework !== null ? $sub->homework->title : '',
                    'subject_name' => $sub->homework?->subject !== null ? ($sub->homework->subject->name_en ?: $sub->homework->subject->name_ar) : '',
                    'status' => $sub->status->value,
                    'earned_score' => $sub->earned_score,
                    'max_score' => $sub->homework?->max_score,
                    'is_late' => $sub->is_late,
                    'submitted_at' => $sub->submitted_at?->toIso8601String(),
                ])
                ->all()
            : [];

        $attendance = AttendanceRecord::query()
            ->with(['session.subject'])
            ->where('student_id', $student->id)
            ->whereHas('session', static function (Builder $query) use ($scope): void {
                $query->whereIn('school_class_id', $scope['school_class_ids']);
                if ($scope['subject_ids'] !== []) {
                    $query->where(static function (Builder $sub) use ($scope): void {
                        $sub->whereIn('subject_id', $scope['subject_ids'])
                            ->orWhereNull('subject_id');
                    });
                }
            })
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(static fn (AttendanceRecord $record): array => [
                'id' => $record->id,
                'session_date' => $record->session?->session_date->toDateString(),
                'subject_name' => $record->session?->subject !== null ? ($record->session->subject->name_en ?: $record->session->subject->name_ar) : null,
                'recorded_status' => $record->recorded_status->value,
                'effective_status' => $record->effective_status,
                'delay_minutes' => $record->delay_minutes,
            ])
            ->all();

        $notes = $staffProfile !== null
            ? TeacherNote::query()
                ->with(['subject', 'schoolClass'])
                ->where('student_id', $student->id)
                ->where(static function (Builder $query) use ($staffProfile): void {
                    $query->where('staff_profile_id', $staffProfile->id)
                        ->orWhere('visibility', TeacherNoteVisibility::AcademicStaff->value);
                })
                ->latest('note_date')
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(static fn (TeacherNote $note): array => [
                    'id' => $note->id,
                    'category' => $note->category->value,
                    'visibility' => $note->visibility->value,
                    'content' => $note->content,
                    'note_date' => $note->note_date->toDateString(),
                    'subject_name' => $note->subject !== null ? ($note->subject->name_en ?: $note->subject->name_ar) : null,
                    'is_own' => (int) $note->staff_profile_id === (int) $staffProfile->id,
                ])
                ->all()
            : [];

        $referrals = $staffProfile !== null
            ? StudentReferral::query()
                ->with(['subject'])
                ->where('student_id', $student->id)
                ->where('staff_profile_id', $staffProfile->id)
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(static fn (StudentReferral $ref): array => [
                    'id' => $ref->id,
                    'referral_number' => $ref->referral_number,
                    'target_department' => $ref->target_department->value,
                    'priority' => $ref->priority->value,
                    'status' => $ref->status->value,
                    'reason' => $ref->reason,
                    'decision_note' => $ref->decision_note,
                    'created_at' => $ref->created_at?->toIso8601String(),
                ])
                ->all()
            : [];

        return [
            'student' => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'full_name' => $this->formatStudentName($student),
                'gender' => $student->gender,
                'status' => $student->status->value,
                'school_class_id' => $enrollment?->school_class_id,
                'class_name' => $enrollment?->schoolClass !== null ? ($enrollment->schoolClass->name_en ?: $enrollment->schoolClass->name_ar) : null,
                'grade_level_name' => $enrollment?->schoolClass?->gradeLevel !== null ? ($enrollment->schoolClass->gradeLevel->name_en ?: $enrollment->schoolClass->gradeLevel->name_ar) : null,
                'branch_name' => $enrollment?->branch !== null ? ($enrollment->branch->name_en ?: $enrollment->branch->name_ar) : null,
            ],
            'subjects_taught' => $subjectsTaught,
            'grades' => $grades,
            'homework' => $homework,
            'attendance' => $attendance,
            'notes' => $notes,
            'referrals' => $referrals,
        ];
    }

    /**
     * @param  array{student_id: int, subject_id?: int|null, school_class_id?: int|null, category: string, content: string, visibility: string, note_date?: string|null}  $data
     */
    public function createNote(User $user, array $data): TeacherNote
    {
        $staffProfile = $this->scopeService->requireStaffProfile($user);
        $this->scopeService->assertCanAccessStudent($user, $data['student_id']);

        if (isset($data['subject_id'])) {
            $this->scopeService->assertCanAccessSubject($user, $data['subject_id']);
        }

        if (isset($data['school_class_id'])) {
            $this->scopeService->assertCanAccessClass($user, $data['school_class_id']);
        }

        return TeacherNote::query()->create([
            'staff_profile_id' => $staffProfile->id,
            'student_id' => $data['student_id'],
            'subject_id' => $data['subject_id'] ?? null,
            'school_class_id' => $data['school_class_id'] ?? null,
            'category' => TeacherNoteCategory::from($data['category']),
            'content' => $data['content'],
            'visibility' => TeacherNoteVisibility::from($data['visibility']),
            'note_date' => $data['note_date'] ?? Carbon::today()->toDateString(),
        ]);
    }

    public function deleteNote(User $user, TeacherNote $note): void
    {
        $this->scopeService->assertOwnsNote($user, $note);
        $note->delete();
    }

    /**
     * @param  array{student_id: int, subject_id?: int|null, school_class_id?: int|null, target_department: string, reason: string, priority: string}  $data
     */
    public function createReferral(User $user, array $data): StudentReferral
    {
        $staffProfile = $this->scopeService->requireStaffProfile($user);
        $this->scopeService->assertCanAccessStudent($user, $data['student_id']);

        if (isset($data['subject_id'])) {
            $this->scopeService->assertCanAccessSubject($user, $data['subject_id']);
        }

        if (isset($data['school_class_id'])) {
            $this->scopeService->assertCanAccessClass($user, $data['school_class_id']);
        }

        return StudentReferral::query()->create([
            'referral_number' => $this->generateUniqueNumber('REF', StudentReferral::class, 'referral_number'),
            'staff_profile_id' => $staffProfile->id,
            'student_id' => $data['student_id'],
            'subject_id' => $data['subject_id'] ?? null,
            'school_class_id' => $data['school_class_id'] ?? null,
            'target_department' => StudentReferralTarget::from($data['target_department']),
            'reason' => $data['reason'],
            'priority' => RequestPriority::from($data['priority']),
            'status' => StudentReferralStatus::Submitted,
        ]);
    }

    /**
     * @param  array{branch_id?: int|null, category: string, title: string, description: string, priority: string, requested_date?: string|null}  $data
     * @param  list<UploadedFile>  $files
     */
    public function createRequest(User $user, array $data, array $files = []): TeacherRequest
    {
        $staffProfile = $this->scopeService->requireStaffProfile($user);
        $scope = $this->scopeService->resolveScope($user);

        $branchId = $data['branch_id'] ?? $staffProfile->branch_id;
        if ($scope['branch_ids'] !== [] && ! in_array((int) $branchId, $scope['branch_ids'], true)) {
            abort(403, 'You are not authorized to submit a request for this branch.');
        }

        return DB::transaction(function () use ($user, $staffProfile, $branchId, $data, $files): TeacherRequest {
            $teacherRequest = TeacherRequest::query()->create([
                'request_number' => $this->generateUniqueNumber('TRQ', TeacherRequest::class, 'request_number'),
                'staff_profile_id' => $staffProfile->id,
                'branch_id' => $branchId,
                'category' => TeacherRequestCategory::from($data['category']),
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => RequestPriority::from($data['priority']),
                'status' => TeacherRequestStatus::Submitted,
                'requested_date' => $data['requested_date'] ?? Carbon::today()->toDateString(),
            ]);

            TeacherRequestReview::query()->create([
                'teacher_request_id' => $teacherRequest->id,
                'reviewer_user_id' => $user->id,
                'action' => 'submitted',
                'comment' => null,
                'created_at' => Carbon::now(),
            ]);

            foreach ($files as $file) {
                $storedPath = $file->store('teacher-requests/'.$teacherRequest->id, 'local');
                if ($storedPath === false) {
                    continue;
                }

                TeacherRequestAttachment::query()->create([
                    'teacher_request_id' => $teacherRequest->id,
                    'file_path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'file_size' => (int) ($file->getSize() ?: 0),
                    'uploaded_by' => $user->id,
                ]);
            }

            return $teacherRequest->load(['attachments', 'reviews']);
        });
    }

    public function cancelRequest(User $user, TeacherRequest $teacherRequest, ?string $comment = null): TeacherRequest
    {
        $this->scopeService->assertOwnsRequest($user, $teacherRequest);

        if (! in_array($teacherRequest->status, [TeacherRequestStatus::Submitted, TeacherRequestStatus::UnderReview], true)) {
            abort(422, 'Only submitted or under-review requests can be cancelled.');
        }

        return DB::transaction(static function () use ($user, $teacherRequest, $comment): TeacherRequest {
            $teacherRequest->update([
                'status' => TeacherRequestStatus::Cancelled,
                'decision_note' => $comment ?? $teacherRequest->decision_note,
                'decided_at' => Carbon::now(),
            ]);

            TeacherRequestReview::query()->create([
                'teacher_request_id' => $teacherRequest->id,
                'reviewer_user_id' => $user->id,
                'action' => 'cancelled',
                'comment' => $comment,
                'created_at' => Carbon::now(),
            ]);

            return $teacherRequest->fresh(['attachments', 'reviews']) ?? $teacherRequest;
        });
    }

    /**
     * @param  array{default_branch_id?: int|null, calendar_view: string, notification_digest: bool}  $data
     */
    public function updatePreferences(User $user, array $data): TeacherPortalPreference
    {
        $scope = $this->scopeService->resolveScope($user);
        $branchId = $data['default_branch_id'] ?? null;

        if ($branchId !== null && $scope['branch_ids'] !== [] && ! in_array($branchId, $scope['branch_ids'], true)) {
            abort(403, 'You are not authorized to select this default branch.');
        }

        return TeacherPortalPreference::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'default_branch_id' => $branchId,
                'calendar_view' => $data['calendar_view'],
                'notification_digest' => $data['notification_digest'],
            ],
        );
    }

    /**
     * @param  list<int>  $schoolClassIds
     * @param  list<int>  $subjectIds
     * @return list<array<string, mixed>>
     */
    private function buildSchedule(?TeacherProfile $teacherProfile, array $schoolClassIds, array $subjectIds): array
    {
        if ($teacherProfile === null && $schoolClassIds === []) {
            return [];
        }

        $query = TimetableEntry::query()
            ->with(['period', 'schoolClass.gradeLevel', 'subject', 'classroom'])
            ->whereHas('version', static function (Builder $versionQuery): void {
                $versionQuery->where('status', TimetableVersionStatus::Published->value);
            });

        if ($teacherProfile !== null) {
            $query->whereHas('entryTeachers', static function (Builder $teacherQuery) use ($teacherProfile): void {
                $teacherQuery->where('teacher_profile_id', $teacherProfile->id);
            });
        } else {
            $query->whereIn('school_class_id', $schoolClassIds);
            if ($subjectIds !== []) {
                $query->whereIn('subject_id', $subjectIds);
            }
        }

        $entries = $query
            ->orderBy('day_of_week')
            ->orderBy('timetable_template_period_id')
            ->get();

        $result = [];
        foreach ($entries as $entry) {
            $result[] = [
                'id' => $entry->id,
                'day_of_week' => $entry->day_of_week,
                'period_id' => $entry->timetable_template_period_id,
                'period_name' => $entry->period !== null ? ($entry->period->period_name_en ?: $entry->period->period_name_ar) : ('Period #'.$entry->timetable_template_period_id),
                'start_time' => $entry->period?->start_time,
                'end_time' => $entry->period?->end_time,
                'school_class_id' => $entry->school_class_id,
                'class_name' => $entry->schoolClass !== null ? ($entry->schoolClass->name_en ?: $entry->schoolClass->name_ar) : '',
                'grade_level_name' => $entry->schoolClass?->gradeLevel !== null ? ($entry->schoolClass->gradeLevel->name_en ?: $entry->schoolClass->gradeLevel->name_ar) : '',
                'subject_id' => $entry->subject_id,
                'subject_name' => $entry->subject !== null ? ($entry->subject->name_en ?: $entry->subject->name_ar) : '',
                'classroom_name' => $entry->classroom?->name,
                'delivery_mode' => $entry->delivery_mode->value,
            ];
        }

        return $result;
    }

    /**
     * @param  Collection<int, TeachingAssignment>  $assignments
     * @return list<array<string, mixed>>
     */
    private function buildAssignedClasses(Collection $assignments): array
    {
        $grouped = $assignments->groupBy('school_class_id');
        $result = [];

        foreach ($grouped as $classId => $classAssignments) {
            $first = $classAssignments->first();
            $schoolClass = $first?->schoolClass;
            $subjectIds = $classAssignments->pluck('subject_id')->unique()->map(static fn (mixed $id): int => (int) $id)->values()->all();

            $studentCount = StudentEnrollment::query()
                ->where('school_class_id', (int) $classId)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->count();

            $attendanceSessionsCount = AttendanceSession::query()
                ->where('school_class_id', (int) $classId)
                ->when($subjectIds !== [], static fn (Builder $q): Builder => $q->whereIn('subject_id', $subjectIds))
                ->count();

            $homeworkCount = Homework::query()
                ->where('school_class_id', (int) $classId)
                ->when($subjectIds !== [], static fn (Builder $q): Builder => $q->whereIn('subject_id', $subjectIds))
                ->count();

            $lessonProgressCount = LessonProgress::query()
                ->whereNotNull('completed_at')
                ->whereHas('student.enrollments', static function (Builder $q) use ($classId): void {
                    $q->where('school_class_id', (int) $classId)
                        ->where('enrollment_status', EnrollmentStatus::Active->value);
                })
                ->count();

            $result[] = [
                'school_class_id' => (int) $classId,
                'class_name' => $schoolClass !== null ? ($schoolClass->name_en ?: $schoolClass->name_ar) : ('Class #'.$classId),
                'grade_level_name' => $schoolClass?->gradeLevel !== null ? ($schoolClass->gradeLevel->name_en ?: $schoolClass->gradeLevel->name_ar) : '',
                'branch_name' => $schoolClass?->branch !== null ? ($schoolClass->branch->name_en ?: $schoolClass->branch->name_ar) : '',
                'academic_year_name' => $first?->academicYear !== null ? ($first->academicYear->name_en ?: $first->academicYear->name_ar) : null,
                'student_count' => $studentCount,
                'attendance_sessions_count' => $attendanceSessionsCount,
                'homework_count' => $homeworkCount,
                'lesson_progress_count' => $lessonProgressCount,
                'subjects' => $classAssignments->map(static fn (TeachingAssignment $a): array => [
                    'id' => (int) $a->subject_id,
                    'name' => $a->subject !== null ? ($a->subject->name_en ?: $a->subject->name_ar) : ('Subject #'.$a->subject_id),
                    'weekly_periods' => $a->weekly_periods,
                ])->unique('id')->values()->all(),
            ];
        }

        return $result;
    }

    /**
     * @param  list<int>  $studentIds
     * @param  list<int>  $schoolClassIds
     * @return array<string, mixed>
     */
    private function paginateStudents(array $studentIds, array $schoolClassIds, string $search, ?int $classFilter): array
    {
        if ($studentIds === []) {
            return $this->emptyPaginator();
        }

        $query = StudentEnrollment::query()
            ->with(['student', 'schoolClass.gradeLevel', 'branch'])
            ->whereIn('student_id', $studentIds)
            ->whereIn('school_class_id', $schoolClassIds)
            ->where('enrollment_status', EnrollmentStatus::Active->value);

        if ($classFilter !== null && in_array($classFilter, $schoolClassIds, true)) {
            $query->where('school_class_id', $classFilter);
        }

        if ($search !== '') {
            $query->whereHas('student', static function (Builder $q) use ($search): void {
                $q->where('student_number', 'like', '%'.$search.'%')
                    ->orWhere('first_name_en', 'like', '%'.$search.'%')
                    ->orWhere('last_name_en', 'like', '%'.$search.'%')
                    ->orWhere('first_name_ar', 'like', '%'.$search.'%')
                    ->orWhere('last_name_ar', 'like', '%'.$search.'%');
            });
        }

        /** @var LengthAwarePaginator<int, StudentEnrollment> $paginator */
        $paginator = $query->orderBy('id')->paginate(self::PER_PAGE, ['*'], 'students_page')->withQueryString();

        return $this->formatPaginator($paginator, fn (StudentEnrollment $enrollment): array => [
            'id' => (int) $enrollment->student_id,
            'student_number' => $enrollment->student?->student_number,
            'full_name' => $enrollment->student !== null ? $this->formatStudentName($enrollment->student) : ('Student #'.$enrollment->student_id),
            'school_class_id' => $enrollment->school_class_id,
            'class_name' => $enrollment->schoolClass !== null ? ($enrollment->schoolClass->name_en ?: $enrollment->schoolClass->name_ar) : '',
            'grade_level_name' => $enrollment->schoolClass?->gradeLevel !== null ? ($enrollment->schoolClass->gradeLevel->name_en ?: $enrollment->schoolClass->gradeLevel->name_ar) : '',
            'branch_name' => $enrollment->branch !== null ? ($enrollment->branch->name_en ?: $enrollment->branch->name_ar) : '',
            'enrollment_status' => $enrollment->enrollment_status->value,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function paginateNotes(?StaffProfile $staffProfile, string $search, ?string $categoryFilter): array
    {
        if ($staffProfile === null) {
            return $this->emptyPaginator();
        }

        $query = TeacherNote::query()
            ->with(['student', 'subject', 'schoolClass'])
            ->where('staff_profile_id', $staffProfile->id);

        if ($categoryFilter !== null && TeacherNoteCategory::tryFrom($categoryFilter) !== null) {
            $query->where('category', $categoryFilter);
        }

        if ($search !== '') {
            $query->where('content', 'like', '%'.$search.'%');
        }

        /** @var LengthAwarePaginator<int, TeacherNote> $paginator */
        $paginator = $query->latest('note_date')->latest('id')->paginate(self::PER_PAGE, ['*'], 'notes_page')->withQueryString();

        return $this->formatPaginator($paginator, fn (TeacherNote $note): array => [
            'id' => $note->id,
            'student_id' => $note->student_id,
            'student_name' => $note->student !== null ? $this->formatStudentName($note->student) : ('Student #'.$note->student_id),
            'subject_name' => $note->subject !== null ? ($note->subject->name_en ?: $note->subject->name_ar) : null,
            'class_name' => $note->schoolClass !== null ? ($note->schoolClass->name_en ?: $note->schoolClass->name_ar) : null,
            'category' => $note->category->value,
            'visibility' => $note->visibility->value,
            'content' => $note->content,
            'note_date' => $note->note_date->toDateString(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function paginateReferrals(?StaffProfile $staffProfile, string $search, ?string $statusFilter): array
    {
        if ($staffProfile === null) {
            return $this->emptyPaginator();
        }

        $query = StudentReferral::query()
            ->with(['student', 'subject', 'schoolClass'])
            ->where('staff_profile_id', $staffProfile->id);

        if ($statusFilter !== null && StudentReferralStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $q->where('referral_number', 'like', '%'.$search.'%')
                    ->orWhere('reason', 'like', '%'.$search.'%');
            });
        }

        /** @var LengthAwarePaginator<int, StudentReferral> $paginator */
        $paginator = $query->latest('id')->paginate(self::PER_PAGE, ['*'], 'referrals_page')->withQueryString();

        return $this->formatPaginator($paginator, fn (StudentReferral $referral): array => [
            'id' => $referral->id,
            'referral_number' => $referral->referral_number,
            'student_id' => $referral->student_id,
            'student_name' => $referral->student !== null ? $this->formatStudentName($referral->student) : ('Student #'.$referral->student_id),
            'subject_name' => $referral->subject !== null ? ($referral->subject->name_en ?: $referral->subject->name_ar) : null,
            'class_name' => $referral->schoolClass !== null ? ($referral->schoolClass->name_en ?: $referral->schoolClass->name_ar) : null,
            'target_department' => $referral->target_department->value,
            'priority' => $referral->priority->value,
            'status' => $referral->status->value,
            'reason' => $referral->reason,
            'decision_note' => $referral->decision_note,
            'created_at' => $referral->created_at?->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function paginateRequests(?StaffProfile $staffProfile, string $search, ?string $categoryFilter, ?string $statusFilter): array
    {
        if ($staffProfile === null) {
            return $this->emptyPaginator();
        }

        $query = TeacherRequest::query()
            ->with(['branch', 'attachments', 'reviews'])
            ->where('staff_profile_id', $staffProfile->id);

        if ($categoryFilter !== null && TeacherRequestCategory::tryFrom($categoryFilter) !== null) {
            $query->where('category', $categoryFilter);
        }

        if ($statusFilter !== null && TeacherRequestStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $q->where('request_number', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%');
            });
        }

        /** @var LengthAwarePaginator<int, TeacherRequest> $paginator */
        $paginator = $query->latest('id')->paginate(self::PER_PAGE, ['*'], 'requests_page')->withQueryString();

        return $this->formatPaginator($paginator, static fn (TeacherRequest $req): array => [
            'id' => $req->id,
            'request_number' => $req->request_number,
            'category' => $req->category->value,
            'title' => $req->title,
            'description' => $req->description,
            'priority' => $req->priority->value,
            'status' => $req->status->value,
            'requested_date' => $req->requested_date->toDateString(),
            'branch_name' => $req->branch !== null ? ($req->branch->name_en ?: $req->branch->name_ar) : null,
            'decision_note' => $req->decision_note,
            'can_cancel' => in_array($req->status, [TeacherRequestStatus::Submitted, TeacherRequestStatus::UnderReview], true),
            'attachments' => $req->attachments->map(static fn (TeacherRequestAttachment $att): array => [
                'id' => $att->id,
                'original_name' => $att->original_name,
                'mime_type' => $att->mime_type,
                'file_size' => $att->file_size,
            ])->values()->all(),
            'reviews_count' => $req->reviews->count(),
            'created_at' => $req->created_at?->toIso8601String(),
        ]);
    }

    /**
     * @param  list<int>  $schoolClassIds
     * @param  list<int>  $subjectIds
     */
    private function countHomeworkAwaitingGrading(array $schoolClassIds, array $subjectIds): int
    {
        if ($schoolClassIds === [] || $subjectIds === []) {
            return 0;
        }

        return HomeworkSubmission::query()
            ->whereIn('status', [
                SubmissionStatus::Submitted->value,
                SubmissionStatus::LateSubmitted->value,
                SubmissionStatus::UnderReview->value,
            ])
            ->whereHas('homework', static function (Builder $query) use ($schoolClassIds, $subjectIds): void {
                $query->whereIn('school_class_id', $schoolClassIds)
                    ->whereIn('subject_id', $subjectIds);
            })
            ->count();
    }

    /**
     * @param  list<int>  $studentIds
     * @param  list<int>  $subjectIds
     */
    private function countPendingGradeEntries(array $studentIds, array $subjectIds): int
    {
        if ($studentIds === [] || $subjectIds === []) {
            return 0;
        }

        return StudentAssessmentScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereIn('subject_id', $subjectIds)
            ->where('status', AssessmentScoreStatus::Draft->value)
            ->count();
    }

    /**
     * @param  list<int>  $subjectIds
     * @return list<array<string, mixed>>
     */
    private function buildUpcomingExams(?StaffProfile $staffProfile, array $subjectIds): array
    {
        $now = Carbon::now();
        $items = [];

        if ($subjectIds !== []) {
            $exams = Exam::query()
                ->with(['subject'])
                ->whereIn('subject_id', $subjectIds)
                ->whereNotNull('window_start_at')
                ->where('window_start_at', '>=', $now)
                ->orderBy('window_start_at')
                ->limit(10)
                ->get();

            foreach ($exams as $exam) {
                $items[] = [
                    'id' => $exam->id,
                    'type' => 'exam',
                    'code' => $exam->code,
                    'title' => $exam->title,
                    'subject_name' => $exam->subject !== null ? ($exam->subject->name_en ?: $exam->subject->name_ar) : '',
                    'window_start_at' => $exam->window_start_at?->toIso8601String(),
                    'status' => $exam->status->value,
                ];
            }
        }

        if ($staffProfile !== null) {
            $invigilations = ExamInvigilatorAssignment::query()
                ->with(['exam.subject'])
                ->where('staff_profile_id', $staffProfile->id)
                ->whereHas('exam', static function (Builder $q) use ($now): void {
                    $q->whereNotNull('window_start_at')
                        ->where('window_start_at', '>=', $now);
                })
                ->limit(10)
                ->get();

            foreach ($invigilations as $assignment) {
                if ($assignment->exam === null) {
                    continue;
                }

                $items[] = [
                    'id' => $assignment->exam->id,
                    'type' => 'invigilation',
                    'code' => $assignment->exam->code,
                    'title' => $assignment->exam->title,
                    'subject_name' => $assignment->exam->subject !== null ? ($assignment->exam->subject->name_en ?: $assignment->exam->subject->name_ar) : '',
                    'window_start_at' => $assignment->exam->window_start_at?->toIso8601String(),
                    'role' => $assignment->role,
                    'status' => $assignment->exam->status->value,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function getOrDefaultPreferences(User $user): array
    {
        $pref = TeacherPortalPreference::query()->where('user_id', $user->id)->first();

        return [
            'default_branch_id' => $pref?->default_branch_id,
            'calendar_view' => $pref !== null ? $pref->calendar_view : 'week',
            'notification_digest' => $pref !== null ? $pref->notification_digest : true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatTeacherSummary(User $user, ?StaffProfile $staffProfile, ?TeacherProfile $teacherProfile): array
    {
        return [
            'user_id' => $user->id,
            'name' => $staffProfile !== null ? $staffProfile->fullName() : $user->name,
            'email' => $user->email,
            'employee_number' => $staffProfile?->employee_number,
            'job_title' => $staffProfile !== null ? ($staffProfile->job_title_en ?? $staffProfile->job_title_ar) : null,
            'branch_name' => $staffProfile?->branch !== null ? ($staffProfile->branch->name_en ?: $staffProfile->branch->name_ar) : null,
            'teacher_code' => $teacherProfile?->teacher_code,
            'department_name' => $teacherProfile?->academicDepartment !== null ? ($teacherProfile->academicDepartment->name_en ?: $teacherProfile->academicDepartment->name_ar) : null,
            'years_of_experience' => $teacherProfile?->years_of_experience,
            'specialization' => $teacherProfile !== null ? ($teacherProfile->specialization_en ?? $teacherProfile->specialization_ar) : null,
        ];
    }

    /**
     * @return list<array{key: string, label: string, href: string}>
     */
    private function quickLinks(): array
    {
        return [
            ['key' => 'attendance', 'label' => 'Attendance', 'href' => '/teacher/attendance'],
            ['key' => 'lessons', 'label' => 'Lessons & Planning', 'href' => '/teacher/lessons'],
            ['key' => 'homework', 'label' => 'Homework & Grading', 'href' => '/teacher/homework'],
            ['key' => 'quizzes', 'label' => 'Quizzes & Assessments', 'href' => '/teacher/quizzes'],
            ['key' => 'question_bank', 'label' => 'Question Bank', 'href' => '/teacher/question-bank'],
            ['key' => 'examinations', 'label' => 'Examinations', 'href' => '/teacher/examinations'],
            ['key' => 'gradebook', 'label' => 'Gradebook', 'href' => '/teacher/gradebook'],
            ['key' => 'calendar', 'label' => 'Calendar & Tasks', 'href' => '/teacher/calendar'],
        ];
    }

    /**
     * @param  Collection<int, TeachingAssignment>  $assignments
     * @param  list<int>  $branchIds
     * @return array<string, mixed>
     */
    public function buildOptions(Collection $assignments, array $branchIds): array
    {
        $classes = $assignments
            ->map(static fn (TeachingAssignment $a): array => [
                'id' => (int) $a->school_class_id,
                'name' => $a->schoolClass !== null ? ($a->schoolClass->name_en ?: $a->schoolClass->name_ar) : ('Class #'.$a->school_class_id),
            ])
            ->unique('id')
            ->values()
            ->all();

        $subjects = $assignments
            ->map(static fn (TeachingAssignment $a): array => [
                'id' => (int) $a->subject_id,
                'name' => $a->subject !== null ? ($a->subject->name_en ?: $a->subject->name_ar) : ('Subject #'.$a->subject_id),
            ])
            ->unique('id')
            ->values()
            ->all();

        $branches = $branchIds !== []
            ? Branch::query()
                ->whereIn('id', $branchIds)
                ->get(['id', 'name_en', 'name_ar'])
                ->map(static fn (Branch $b): array => [
                    'id' => $b->id,
                    'name' => $b->name_en ?: ($b->name_ar ?: ('Branch #'.$b->id)),
                ])
                ->values()
                ->all()
            : [];

        return [
            'note_categories' => array_map(static fn (TeacherNoteCategory $c): string => $c->value, TeacherNoteCategory::cases()),
            'note_visibilities' => array_map(static fn (TeacherNoteVisibility $c): string => $c->value, TeacherNoteVisibility::cases()),
            'referral_targets' => array_map(static fn (StudentReferralTarget $c): string => $c->value, StudentReferralTarget::cases()),
            'referral_statuses' => array_map(static fn (StudentReferralStatus $c): string => $c->value, StudentReferralStatus::cases()),
            'request_categories' => array_map(static fn (TeacherRequestCategory $c): string => $c->value, TeacherRequestCategory::cases()),
            'request_statuses' => array_map(static fn (TeacherRequestStatus $c): string => $c->value, TeacherRequestStatus::cases()),
            'priorities' => array_map(static fn (RequestPriority $c): string => $c->value, RequestPriority::cases()),
            'task_priorities' => array_map(static fn (TeacherTaskPriority $c): string => $c->value, TeacherTaskPriority::cases()),
            'task_statuses' => array_map(static fn (TeacherTaskStatus $c): string => $c->value, TeacherTaskStatus::cases()),
            'classes' => $classes,
            'subjects' => $subjects,
            'branches' => $branches,
        ];
    }

    public function formatStudentName(Student $student): string
    {
        $en = trim(($student->first_name_en ?? '').' '.($student->last_name_en ?? ''));
        if ($en !== '') {
            return $en;
        }

        $ar = trim(($student->first_name_ar ?? '').' '.($student->last_name_ar ?? ''));
        if ($ar !== '') {
            return $ar;
        }

        return $student->student_number ?? ('Student #'.$student->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTask(TeacherTask $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'due_date' => $task->due_date?->toDateString(),
            'priority' => $task->priority->value,
            'status' => $task->status->value,
            'related_class_id' => $task->related_class_id,
            'related_class_name' => $task->relatedClass !== null ? ($task->relatedClass->name_en ?: $task->relatedClass->name_ar) : null,
            'related_subject_id' => $task->related_subject_id,
            'related_subject_name' => $task->relatedSubject !== null ? ($task->relatedSubject->name_en ?: $task->relatedSubject->name_ar) : null,
            'branch_id' => $task->branch_id,
            'academic_year_id' => $task->academic_year_id,
            'created_at' => $task->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  list<int>  $schoolClassIds
     * @param  list<int>  $subjectIds
     * @return list<array<string, mixed>>
     */
    private function buildPendingHomeworkList(array $schoolClassIds, array $subjectIds): array
    {
        if ($schoolClassIds === [] || $subjectIds === []) {
            return [];
        }

        return array_values(Homework::query()
            ->with(['schoolClass', 'subject'])
            ->withCount([
                'submissions',
                'submissions as awaiting_grading_count' => static fn (Builder $q): Builder => $q->whereIn('status', [
                    SubmissionStatus::Submitted->value,
                    SubmissionStatus::LateSubmitted->value,
                    SubmissionStatus::UnderReview->value,
                ]),
            ])
            ->whereIn('school_class_id', $schoolClassIds)
            ->whereIn('subject_id', $subjectIds)
            ->whereHas('submissions', static fn (Builder $q): Builder => $q->whereIn('status', [
                SubmissionStatus::Submitted->value,
                SubmissionStatus::LateSubmitted->value,
                SubmissionStatus::UnderReview->value,
            ]))
            ->orderBy('due_at')
            ->limit(8)
            ->get()
            ->map(static fn (Homework $hw): array => [
                'id' => $hw->id,
                'title' => $hw->title,
                'class_name' => $hw->schoolClass !== null ? ($hw->schoolClass->name_en ?: $hw->schoolClass->name_ar) : '',
                'subject_name' => $hw->subject !== null ? ($hw->subject->name_en ?: $hw->subject->name_ar) : '',
                'due_at' => $hw->due_at?->toIso8601String(),
                'submissions_count' => (int) ($hw->getAttribute('submissions_count') ?? 0),
                'awaiting_grading_count' => (int) ($hw->getAttribute('awaiting_grading_count') ?? 0),
            ])
            ->all());
    }

    /**
     * Safely queries `lms_quizzes` if table exists via `Schema::hasTable('lms_quizzes')`.
     *
     * @param  list<int>  $schoolClassIds
     * @param  list<int>  $subjectIds
     * @return list<array<string, mixed>>
     */
    private function buildPendingQuizzesList(User $user, array $schoolClassIds, array $subjectIds): array
    {
        if (! Schema::hasTable('lms_quizzes')) {
            return [];
        }

        $hasClassCol = Schema::hasColumn('lms_quizzes', 'school_class_id');
        $hasSubjectCol = Schema::hasColumn('lms_quizzes', 'subject_id');
        $hasCreatedByCol = Schema::hasColumn('lms_quizzes', 'created_by');

        $query = DB::table('lms_quizzes')
            ->where(static function ($q) use ($user, $schoolClassIds, $subjectIds, $hasClassCol, $hasSubjectCol, $hasCreatedByCol): void {
                $applied = false;
                if ($hasClassCol && $schoolClassIds !== []) {
                    $q->whereIn('school_class_id', $schoolClassIds);
                    $applied = true;
                }
                if ($hasSubjectCol && $subjectIds !== []) {
                    $q->whereIn('subject_id', $subjectIds);
                    $applied = true;
                }
                if ($hasCreatedByCol) {
                    if ($applied) {
                        $q->orWhere('created_by', $user->id);
                    } else {
                        $q->where('created_by', $user->id);
                        $applied = true;
                    }
                }
                if (! $applied) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $hasAttemptsTable = Schema::hasTable('lms_quiz_attempts') && Schema::hasColumn('lms_quiz_attempts', 'status');
        $items = [];

        foreach ($query as $row) {
            /** @var object $row */
            $quizId = (int) ($row->id ?? 0);
            $awaiting = $hasAttemptsTable
                ? DB::table('lms_quiz_attempts')
                    ->where('lms_quiz_id', $quizId)
                    ->whereIn('status', ['submitted', 'needs_grading', 'under_review'])
                    ->count()
                : 0;

            $items[] = [
                'id' => $quizId,
                'title' => (string) ($row->title ?? ''),
                'status' => (string) ($row->status ?? 'draft'),
                'due_at' => isset($row->due_at) ? (string) $row->due_at : (isset($row->available_until) ? (string) $row->available_until : null),
                'awaiting_grading_count' => $awaiting,
            ];
        }

        return $items;
    }

    /**
     * @param  class-string<StudentReferral|TeacherRequest>  $modelClass
     */
    private function generateUniqueNumber(string $prefix, string $modelClass, string $column): string
    {
        $datePart = Carbon::now()->format('Ymd');

        do {
            $candidate = sprintf('%s-%s-%s', $prefix, $datePart, strtoupper(Str::random(4)));
        } while ($modelClass::query()->where($column, $candidate)->exists());

        return $candidate;
    }

    /**
     * @return array{data: list<mixed>, current_page: int, last_page: int, per_page: int, total: int}
     */
    public function emptyPaginator(): array
    {
        return [
            'data' => [],
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => self::PER_PAGE,
            'total' => 0,
        ];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  LengthAwarePaginator<int, TModel>  $paginator
     * @param  callable(TModel): array<string, mixed>  $mapper
     * @return array{data: list<array<string, mixed>>, current_page: int, last_page: int, per_page: int, total: int}
     */
    public function formatPaginator(LengthAwarePaginator $paginator, callable $mapper): array
    {
        $items = [];
        foreach ($paginator->items() as $item) {
            $items[] = $mapper($item);
        }

        return [
            'data' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
