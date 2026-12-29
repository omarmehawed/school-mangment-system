<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LearningUnit;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Portals\Models\LostAndFoundItem;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\Results\Services\AcademicHistoryService;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class StudentPortalDataService
{
    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly AcademicHistoryService $academicHistoryService,
    ) {}

    /**
     * Full Student Portal dashboard payload (legacy combined format).
     *
     * @return array<string, mixed>
     */
    public function buildDashboard(User $user, Student $student, ?string $month = null): array
    {
        $sections = $this->buildStudentSections($student, $month, false);
        $preferences = $this->accessService->getOrCreatePreferences($user);
        $notifications = $this->mapNotifications($user);

        return [
            'student' => $sections['student'],
            'home' => $sections['home'],
            'learning' => $sections['learning'],
            'attendance' => $sections['attendance'],
            'results' => $sections['results'],
            'more' => [
                'academic_history' => $sections['academic_history'],
                'profile' => $sections['student'],
                'preferences' => [
                    'digest_enabled' => $preferences->digest_enabled,
                    'attendance_alerts' => $preferences->attendance_alerts,
                    'homework_alerts' => $preferences->homework_alerts,
                    'exam_alerts' => $preferences->exam_alerts,
                    'result_alerts' => $preferences->result_alerts,
                ],
                'notifications' => $notifications,
            ],
        ];
    }

    /**
     * Dedicated Student Portal Home page payload.
     *
     * @return array<string, mixed>
     */
    public function buildHomePage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $studentProfile = $this->mapStudentProfile($student, $enrollment);
        $todaySchedule = $this->buildTodayTimetable($enrollment);
        $attendance = $this->buildAttendance($student, now()->format('Y-m'));
        $onlineExams = $this->buildOnlineExams($enrollment);
        $homeworkItems = $this->collectStudentHomework($student, $enrollment);

        $todayStr = now()->toDateString();
        $todayAttendance = null;
        foreach ($attendance['records'] as $rec) {
            if ($rec['date'] === $todayStr) {
                $todayAttendance = $rec;
                break;
            }
        }

        $upcomingHomework = array_values(array_filter(
            $homeworkItems,
            static fn (array $hw): bool => $hw['bucket'] === 'todo',
        ));

        $recentSubmissions = HomeworkSubmission::query()
            ->with(['homework.subject'])
            ->where('student_id', $student->id)
            ->whereNotNull('submitted_at')
            ->orderByDesc('submitted_at')
            ->limit(6)
            ->get()
            ->map(static fn (HomeworkSubmission $sub): array => [
                'id' => $sub->id,
                'homework_id' => $sub->homework_id,
                'homework_title' => $sub->homework->title ?? '',
                'subject_name_en' => $sub->homework->subject->name_en ?? '',
                'subject_name_ar' => $sub->homework->subject->name_ar ?? '',
                'status' => $sub->status->value,
                'submitted_at' => $sub->submitted_at?->toIso8601String(),
                'earned_score' => $sub->released_at !== null ? $sub->earned_score : null,
                'max_score' => $sub->homework->max_score ?? null,
            ])
            ->values()
            ->all();

        return [
            'student' => $studentProfile,
            'today_schedule' => $todaySchedule,
            'today_attendance' => $todayAttendance,
            'attendance_summary' => $attendance['summary'],
            'upcoming_homework' => array_slice($upcomingHomework, 0, 8),
            'upcoming_online_exams' => array_slice($onlineExams, 0, 6),
            'recent_submissions' => $recentSubmissions,
            'shortcuts' => [
                ['key' => 'subjects', 'href' => route('portal.student.subjects')],
                ['key' => 'homework', 'href' => route('portal.student.homework')],
                ['key' => 'timetable', 'href' => route('portal.student.timetable')],
                ['key' => 'attendance', 'href' => route('portal.student.attendance')],
                ['key' => 'online_exams', 'href' => '/examinations/online'],
                ['key' => 'exam_card', 'href' => route('portal.student.exam-card')],
                ['key' => 'results', 'href' => route('portal.student.results')],
                ['key' => 'teachers', 'href' => route('portal.student.teachers')],
            ],
        ];
    }

    /**
     * SP-2: Latest published learning resources for the student's current active class & subjects only.
     *
     * @return list<array{id: int, title: string, type: string, subject_name_en: string, subject_name_ar: string, lesson_title: string, external_url: string|null, download_url: string|null, created_at: string|null}>
     */
    public function buildRecentLearningResources(Student $student, int $limit = 8): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        if ($enrollment === null || $enrollment->school_class_id === null) {
            return [];
        }

        $spaceIds = LearningSpace::query()
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('status', 'active')
            ->pluck('id')
            ->all();

        if ($spaceIds === []) {
            return [];
        }

        $publishedLessonIds = LessonPublication::query()
            ->whereIn('learning_space_id', $spaceIds)
            ->where('status', PublicationStatus::Published->value)
            ->pluck('lesson_id')
            ->unique()
            ->all();

        if ($publishedLessonIds === []) {
            return [];
        }

        return array_values(LearningResource::query()
            ->with([
                'lessons' => static fn ($q) => $q->whereIn('lessons.id', $publishedLessonIds)->select('lessons.id', 'lessons.title'),
                'subject:id,name_en,name_ar',
            ])
            ->whereHas('lessons', static fn ($q) => $q->whereIn('lessons.id', $publishedLessonIds))
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 20)))
            ->get()
            ->map(static fn (LearningResource $res): array => [
                'id' => $res->id,
                'title' => (string) $res->title,
                'type' => (string) $res->type,
                'subject_name_en' => $res->subject->name_en ?? '',
                'subject_name_ar' => $res->subject->name_ar ?? '',
                'lesson_title' => $res->lessons->first()?->title ?? '',
                'external_url' => $res->external_url,
                'download_url' => $res->disk_path !== null
                    ? route('learning.resources.download', ['resource' => $res->id])
                    : null,
                'created_at' => $res->created_at?->toIso8601String(),
            ])
            ->all());
    }

    /**
     * Assigned subjects for active enrollment with teacher, units, lessons, pending homework & progress %.
     *
     * @return array<string, mixed>
     */
    public function buildSubjectsPage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $studentProfile = $this->mapStudentProfile($student, $enrollment);

        if ($enrollment === null || $enrollment->school_class_id === null) {
            return [
                'student' => $studentProfile,
                'subjects' => [],
            ];
        }

        $spaces = LearningSpace::query()
            ->with(['subject', 'contentSet'])
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('status', 'active')
            ->get()
            ->keyBy('subject_id');

        $assignments = TeachingAssignment::query()
            ->with(['subject', 'teacherProfile.staffProfile'])
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('is_active', true)
            ->get();

        $subjectIds = array_values(array_unique(array_merge(
            $spaces->keys()->map(static fn (int|string $id): int => (int) $id)->all(),
            $assignments->pluck('subject_id')->map(static fn (mixed $id): int => (int) $id)->all(),
        )));

        if ($subjectIds === []) {
            return [
                'student' => $studentProfile,
                'subjects' => [],
            ];
        }

        $subjectsMap = Subject::query()
            ->whereIn('id', $subjectIds)
            ->orderBy('name_en')
            ->get()
            ->keyBy('id');

        $assignmentsBySubject = $assignments->groupBy('subject_id');

        $completedLessonIds = LessonProgress::query()
            ->where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->pluck('lesson_id')
            ->all();

        $submittedHomeworkIds = HomeworkSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('status', [
                SubmissionStatus::Submitted->value,
                SubmissionStatus::Graded->value,
                SubmissionStatus::Returned->value,
            ])
            ->pluck('homework_id')
            ->all();

        $result = [];
        foreach ($subjectsMap as $subjectId => $subject) {
            /** @var LearningSpace|null $space */
            $space = $spaces->get($subjectId);

            /** @var Collection<int, TeachingAssignment>|null $subjectAssignments */
            $subjectAssignments = $assignmentsBySubject->get($subjectId);
            $primaryAssignment = $subjectAssignments?->first();
            $teacherName = $this->formatStaffName($primaryAssignment?->teacherProfile?->staffProfile);

            $unitsCount = 0;
            $publishedLessonIds = [];
            $pendingHomeworkCount = 0;

            if ($space !== null) {
                $unitsCount = LearningUnit::query()
                    ->where('learning_content_set_id', $space->learning_content_set_id)
                    ->count();

                $publishedLessonIds = LessonPublication::query()
                    ->where('learning_space_id', $space->id)
                    ->where('status', PublicationStatus::Published->value)
                    ->pluck('lesson_id')
                    ->all();

                $publishedHwIds = Homework::query()
                    ->where('learning_space_id', $space->id)
                    ->where('status', HomeworkStatus::Published->value)
                    ->pluck('id')
                    ->all();

                $pendingHomeworkCount = count(array_diff($publishedHwIds, $submittedHomeworkIds));
            }

            $publishedCount = count($publishedLessonIds);
            $completedCount = count(array_intersect($publishedLessonIds, $completedLessonIds));
            $progressPercent = $publishedCount > 0 ? round(($completedCount / $publishedCount) * 100, 1) : 0.0;

            $result[] = [
                'id' => $subject->id,
                'code' => $subject->code,
                'name_en' => $subject->name_en,
                'name_ar' => $subject->name_ar,
                'teacher_name_en' => $teacherName['en'],
                'teacher_name_ar' => $teacherName['ar'],
                'units_count' => $unitsCount,
                'published_lessons_count' => $publishedCount,
                'completed_lessons_count' => $completedCount,
                'pending_homework_count' => $pendingHomeworkCount,
                'progress_percent' => $progressPercent,
                'workspace_url' => route('portal.student.subjects.show', ['subject' => $subject->id]),
            ];
        }

        return [
            'student' => $studentProfile,
            'subjects' => $result,
        ];
    }

    /**
     * Subject Workspace: strictly checks student enrollment in subject (403 otherwise).
     * Returns Subject -> Units -> Lessons (with resources/links + lesson/unit/subject homework).
     *
     * @return array<string, mixed>
     */
    public function buildSubjectWorkspacePage(Student $student, Subject $subject): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        if ($enrollment === null || $enrollment->school_class_id === null) {
            abort(403, 'You are not enrolled in this subject.');
        }

        $space = LearningSpace::query()
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('subject_id', $subject->id)
            ->where('status', 'active')
            ->first();

        $assignment = TeachingAssignment::query()
            ->with(['teacherProfile.staffProfile'])
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('subject_id', $subject->id)
            ->where('is_active', true)
            ->first();

        if ($space === null && $assignment === null) {
            abort(403, 'You are not enrolled in this subject.');
        }

        $teacherName = $this->formatStaffName($assignment?->teacherProfile?->staffProfile);

        $unitsPayload = [];
        $unassignedLessons = [];
        $subjectHomework = [];

        if ($space !== null) {
            $publications = LessonPublication::query()
                ->with(['lesson.resources'])
                ->where('learning_space_id', $space->id)
                ->where('status', PublicationStatus::Published->value)
                ->get()
                ->keyBy('lesson_id');

            $publishedLessonIds = $publications->keys()->map(static fn (int|string $id): int => (int) $id)->all();

            $progressMap = LessonProgress::query()
                ->where('student_id', $student->id)
                ->whereIn('lesson_id', $publishedLessonIds)
                ->get()
                ->keyBy('lesson_id');

            $allHomework = Homework::query()
                ->where('learning_space_id', $space->id)
                ->whereIn('status', [HomeworkStatus::Published->value, HomeworkStatus::Closed->value])
                ->orderBy('due_at')
                ->get();

            $submissionsByHomework = HomeworkSubmission::query()
                ->where('student_id', $student->id)
                ->whereIn('homework_id', $allHomework->pluck('id')->all())
                ->orderByDesc('attempt_number')
                ->get()
                ->unique('homework_id')
                ->keyBy('homework_id');

            $hwByLesson = [];
            $hwByUnit = [];
            foreach ($allHomework as $hw) {
                /** @var HomeworkSubmission|null $sub */
                $sub = $submissionsByHomework->get($hw->id);
                $mappedHw = $this->mapHomeworkItem($hw, $sub);

                if ($hw->lesson_id !== null) {
                    $hwByLesson[$hw->lesson_id][] = $mappedHw;
                } elseif ($hw->learning_unit_id !== null) {
                    $hwByUnit[$hw->learning_unit_id][] = $mappedHw;
                } else {
                    $subjectHomework[] = $mappedHw;
                }
            }

            $units = LearningUnit::query()
                ->where('learning_content_set_id', $space->learning_content_set_id)
                ->orderBy('display_order')
                ->get();

            $unitIds = $units->pluck('id')->all();

            foreach ($units as $unit) {
                $unitLessons = [];
                foreach ($publications as $pub) {
                    $lesson = $pub->lesson;
                    if ($lesson->learning_unit_id !== $unit->id) {
                        continue;
                    }
                    /** @var LessonProgress|null $prog */
                    $prog = $progressMap->get($lesson->id);
                    $unitLessons[] = $this->mapWorkspaceLesson($lesson, $pub, $prog, $hwByLesson[$lesson->id] ?? []);
                }

                usort($unitLessons, static fn (array $a, array $b): int => $a['display_order'] <=> $b['display_order']);

                $unitsPayload[] = [
                    'id' => $unit->id,
                    'title' => $unit->title,
                    'description' => $unit->description,
                    'objectives' => $unit->objectives,
                    'display_order' => $unit->display_order,
                    'lessons' => $unitLessons,
                    'homework' => $hwByUnit[$unit->id] ?? [],
                ];
            }

            foreach ($publications as $pub) {
                $lesson = $pub->lesson;
                if ($lesson->learning_unit_id !== null && in_array($lesson->learning_unit_id, $unitIds, true)) {
                    continue;
                }
                /** @var LessonProgress|null $prog */
                $prog = $progressMap->get($lesson->id);
                $unassignedLessons[] = $this->mapWorkspaceLesson($lesson, $pub, $prog, $hwByLesson[$lesson->id] ?? []);
            }

            usort($unassignedLessons, static fn (array $a, array $b): int => $a['display_order'] <=> $b['display_order']);
        }

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'subject' => [
                'id' => $subject->id,
                'code' => $subject->code,
                'name_en' => $subject->name_en,
                'name_ar' => $subject->name_ar,
            ],
            'teacher' => [
                'name_en' => $teacherName['en'],
                'name_ar' => $teacherName['ar'],
                'email' => $assignment?->teacherProfile?->staffProfile?->personal_email,
            ],
            'units' => $unitsPayload,
            'unassigned_lessons' => $unassignedLessons,
            'subject_homework' => $subjectHomework,
        ];
    }

    /**
     * Global homework page with All/To Do/Submitted/Closed counts, filter, and subject grouping.
     *
     * @return array<string, mixed>
     */
    public function buildHomeworkPage(Student $student, string $filter = 'all'): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $allowedFilters = ['all', 'todo', 'submitted', 'closed'];
        $activeFilter = in_array($filter, $allowedFilters, true) ? $filter : 'all';

        $allItems = $this->collectStudentHomework($student, $enrollment);

        $counts = [
            'all' => count($allItems),
            'todo' => 0,
            'submitted' => 0,
            'closed' => 0,
        ];

        $bySubjectMap = [];

        foreach ($allItems as $item) {
            $bucket = (string) $item['bucket'];
            if (isset($counts[$bucket])) {
                $counts[$bucket]++;
            }

            $sid = (int) $item['subject_id'];
            if (! isset($bySubjectMap[$sid])) {
                $bySubjectMap[$sid] = [
                    'subject_id' => $sid,
                    'subject_name_en' => $item['subject_name_en'],
                    'subject_name_ar' => $item['subject_name_ar'],
                    'total' => 0,
                    'submitted' => 0,
                    'todo' => 0,
                    'closed' => 0,
                    'progress_percent' => 0.0,
                ];
            }

            $bySubjectMap[$sid]['total']++;
            if ($bucket === 'submitted') {
                $bySubjectMap[$sid]['submitted']++;
            } elseif ($bucket === 'todo') {
                $bySubjectMap[$sid]['todo']++;
            } else {
                $bySubjectMap[$sid]['closed']++;
            }
        }

        foreach ($bySubjectMap as &$group) {
            $group['progress_percent'] = round(($group['submitted'] / $group['total']) * 100, 1);
        }
        unset($group);

        $filtered = $activeFilter === 'all'
            ? $allItems
            : array_values(array_filter(
                $allItems,
                static fn (array $item): bool => $item['bucket'] === $activeFilter,
            ));

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'filter' => $activeFilter,
            'counts' => $counts,
            'homework' => $filtered,
            'by_subject' => array_values($bySubjectMap),
        ];
    }

    /**
     * Read-only daily/weekly timetable from active class enrollment.
     *
     * @return array<string, mixed>
     */
    public function buildTimetablePage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $todayDayOfWeek = now()->dayOfWeek;

        if ($enrollment === null || $enrollment->school_class_id === null) {
            return [
                'student' => $this->mapStudentProfile($student, $enrollment),
                'today_day_of_week' => $todayDayOfWeek,
                'days' => [],
                'today_entries' => [],
            ];
        }

        $publishedVersion = TimetableVersion::query()
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('branch_id', $enrollment->branch_id)
            ->where('status', TimetableVersionStatus::Published->value)
            ->latest('id')
            ->first();

        if ($publishedVersion === null) {
            return [
                'student' => $this->mapStudentProfile($student, $enrollment),
                'today_day_of_week' => $todayDayOfWeek,
                'days' => [],
                'today_entries' => [],
            ];
        }

        $entries = TimetableEntry::query()
            ->with(['period', 'subject', 'classroom'])
            ->where('timetable_version_id', $publishedVersion->id)
            ->where('school_class_id', $enrollment->school_class_id)
            ->get();

        $daysMap = [];
        foreach ($entries as $entry) {
            $day = $entry->day_of_week;
            $daysMap[$day][] = [
                'id' => $entry->id,
                'day_of_week' => $day,
                'period_order' => $entry->period->period_order ?? 0,
                'period_name_en' => $entry->period->label_en ?? ('Period '.($entry->period->period_order ?? '')),
                'period_name_ar' => $entry->period->label_ar ?? ('الحصة '.($entry->period->period_order ?? '')),
                'start_time' => $entry->period->start_time ?? null,
                'end_time' => $entry->period->end_time ?? null,
                'subject_id' => $entry->subject_id,
                'subject_name_en' => $entry->subject->name_en ?? null,
                'subject_name_ar' => $entry->subject->name_ar ?? null,
                'classroom_name_en' => $entry->classroom->name_en ?? null,
                'classroom_name_ar' => $entry->classroom->name_ar ?? null,
                'entry_type' => $entry->entry_type->value,
            ];
        }

        ksort($daysMap);
        $days = [];
        foreach ($daysMap as $day => $dayEntries) {
            usort($dayEntries, static fn (array $a, array $b): int => $a['period_order'] <=> $b['period_order']);
            $days[] = [
                'day_of_week' => $day,
                'entries' => $dayEntries,
            ];
        }

        $todayEntries = $daysMap[$todayDayOfWeek] ?? [];
        usort($todayEntries, static fn (array $a, array $b): int => $a['period_order'] <=> $b['period_order']);

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'today_day_of_week' => $todayDayOfWeek,
            'days' => $days,
            'today_entries' => $todayEntries,
        ];
    }

    /**
     * Daily + per-subject period attendance breakdown, monthly summary, history.
     *
     * @return array<string, mixed>
     */
    public function buildAttendancePage(Student $student, ?string $month = null): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $targetMonth = $month !== null && preg_match('/^\d{4}-\d{2}$/', $month) === 1
            ? $month
            : now()->format('Y-m');

        $daily = $this->buildAttendance($student, $targetMonth);

        $monthStart = Carbon::parse($targetMonth.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $periodRecordsRaw = AttendanceRecord::query()
            ->with(['session.subject'])
            ->where('student_id', $student->id)
            ->whereHas('session', static function ($q) use ($monthStart, $monthEnd): void {
                $q->where('session_type', SessionType::Period->value)
                    ->whereDate('session_date', '>=', $monthStart->toDateString())
                    ->whereDate('session_date', '<=', $monthEnd->toDateString());
            })
            ->orderByDesc('id')
            ->get();

        $subjectBreakdownMap = [];
        $periodRecords = [];

        foreach ($periodRecordsRaw as $record) {
            $session = $record->session;
            $subjectId = $session->subject_id ?? 0;
            $subjectNameEn = $session->subject->name_en ?? 'General';
            $subjectNameAr = $session->subject->name_ar ?? 'عام';

            if (! isset($subjectBreakdownMap[$subjectId])) {
                $subjectBreakdownMap[$subjectId] = [
                    'subject_id' => $subjectId,
                    'subject_name_en' => $subjectNameEn,
                    'subject_name_ar' => $subjectNameAr,
                    'present' => 0,
                    'absent' => 0,
                    'late' => 0,
                    'total' => 0,
                    'rate' => 100.0,
                ];
            }

            match ($record->recorded_status) {
                RecordedStatus::Present => $subjectBreakdownMap[$subjectId]['present']++,
                RecordedStatus::Absent => $subjectBreakdownMap[$subjectId]['absent']++,
                RecordedStatus::Late => $subjectBreakdownMap[$subjectId]['late']++,
            };
            $subjectBreakdownMap[$subjectId]['total']++;

            $periodRecords[] = [
                'id' => $record->id,
                'date' => $session->session_date->toDateString(),
                'subject_id' => $session->subject_id,
                'subject_name_en' => $subjectNameEn,
                'subject_name_ar' => $subjectNameAr,
                'status' => $record->recorded_status->value,
                'remarks' => $record->note,
            ];
        }

        foreach ($subjectBreakdownMap as &$item) {
            $item['rate'] = round((($item['present'] + $item['late']) / $item['total']) * 100, 1);
        }
        unset($item);

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'month' => $daily['month'],
            'summary' => $daily['summary'],
            'calendar_days' => $daily['calendar_days'],
            'daily_records' => $daily['records'],
            'subject_breakdown' => array_values($subjectBreakdownMap),
            'period_records' => $periodRecords,
        ];
    }

    /**
     * Exam Card: student info, exam period, instructions, per-subject committee/room/seat/time table,
     * pending state if not issued.
     *
     * @return array<string, mixed>
     */
    public function buildExamCardPage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        $allocationsQuery = ExamSeatAllocation::query()
            ->with(['exam.subject', 'exam.examPeriod', 'committee', 'classroom'])
            ->where('student_id', $student->id);

        if ($enrollment !== null) {
            $allocationsQuery->whereHas('exam', static function ($q) use ($enrollment): void {
                $q->where('academic_year_id', $enrollment->academic_year_id);
            });
        }

        $allocations = $allocationsQuery->get();

        $examPeriodData = null;
        $instructions = [];
        $rows = [];

        foreach ($allocations as $allocation) {
            $exam = $allocation->exam;
            if ($examPeriodData === null && $exam->examPeriod !== null) {
                $examPeriodData = [
                    'id' => $exam->examPeriod->id,
                    'name_en' => $exam->examPeriod->name_en,
                    'name_ar' => $exam->examPeriod->name_ar,
                    'start_date' => $exam->examPeriod->start_date->toDateString(),
                    'end_date' => $exam->examPeriod->end_date->toDateString(),
                    'status' => $exam->examPeriod->status->value,
                ];
            }

            if ($exam->instructions !== null && trim($exam->instructions) !== '') {
                $instructions[] = $exam->instructions;
            }

            $rows[] = [
                'id' => $allocation->id,
                'exam_id' => $exam->id,
                'exam_code' => $exam->code,
                'exam_title' => $exam->title,
                'subject_name_en' => $exam->subject->name_en ?? '',
                'subject_name_ar' => $exam->subject->name_ar ?? '',
                'committee_name_en' => $allocation->committee->name_en ?? '',
                'committee_name_ar' => $allocation->committee->name_ar ?? '',
                'room_name_en' => $allocation->classroom->name_en ?? '',
                'room_name_ar' => $allocation->classroom->name_ar ?? '',
                'seat_number' => $allocation->seat_number,
                'window_start_at' => $exam->window_start_at?->toIso8601String(),
                'window_end_at' => $exam->window_end_at?->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => strcmp((string) ($a['window_start_at'] ?? ''), (string) ($b['window_start_at'] ?? '')));

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'is_issued' => $rows !== [],
            'exam_period' => $examPeriodData,
            'instructions' => array_values(array_unique($instructions)),
            'allocations' => $rows,
        ];
    }

    /**
     * Results page separated into quiz_results, examination_results, and academic_results + report cards.
     *
     * @return array<string, mixed>
     */
    public function buildResultsPage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $onlineExams = $this->buildOnlineExams($enrollment);
        $academicResults = $this->buildResults($student, $onlineExams, false);

        $scores = ExamScore::query()
            ->with(['exam.subject', 'exam.examType'])
            ->where('student_id', $student->id)
            ->whereIn('status', [ExamScoreStatus::Approved->value, ExamScoreStatus::Moderated->value, ExamScoreStatus::Graded->value])
            ->whereHas('exam', static function ($q) use ($enrollment): void {
                $q->whereNotNull('published_at')
                    ->when($enrollment !== null, static fn ($bq) => $bq->where('branch_id', $enrollment->branch_id));
            })
            ->orderByDesc('graded_at')
            ->limit(60)
            ->get();

        $quizResults = [];
        $examinationResults = [];

        foreach ($scores as $score) {
            $exam = $score->exam;
            $typeCode = strtolower($exam->examType->code ?? '');
            $typeName = strtolower($exam->examType->name_en ?? '');
            $isQuiz = str_contains($typeCode, 'quiz') || str_contains($typeName, 'quiz');

            $numericScore = (float) ($score->normalized_score ?? $score->raw_score ?? 0);
            $maxScore = (float) $exam->max_score;
            $percentage = $maxScore > 0 ? round(($numericScore / $maxScore) * 100, 1) : 0.0;

            $item = [
                'id' => $score->id,
                'exam_id' => $exam->id,
                'exam_title' => $exam->title,
                'exam_type_en' => $exam->examType->name_en ?? '',
                'exam_type_ar' => $exam->examType->name_ar ?? '',
                'subject_name_en' => $exam->subject->name_en ?? '',
                'subject_name_ar' => $exam->subject->name_ar ?? '',
                'score' => $numericScore,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'passed' => $numericScore >= (float) $exam->pass_mark,
                'graded_at' => $score->graded_at?->toIso8601String(),
            ];

            if ($isQuiz) {
                $quizResults[] = $item;
            } else {
                $examinationResults[] = $item;
            }
        }

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'quiz_results' => $quizResults,
            'examination_results' => $examinationResults,
            'academic_results' => [
                'term_results' => $academicResults['term_results'],
                'annual_results' => $academicResults['annual_results'],
                'subject_results' => $academicResults['subject_results'],
            ],
            'documents' => $academicResults['documents'],
        ];
    }

    /**
     * ONLY teachers assigned to student's active class & subjects.
     *
     * @return array<string, mixed>
     */
    public function buildTeachersPage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        if ($enrollment === null || $enrollment->school_class_id === null) {
            return [
                'student' => $this->mapStudentProfile($student, $enrollment),
                'teachers' => [],
            ];
        }

        $today = now()->toDateString();
        $assignments = TeachingAssignment::query()
            ->with(['teacherProfile.staffProfile', 'subject'])
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('is_active', true)
            ->where('status', 'active')
            ->where(static fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today))
            ->where(static fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $today))
            ->get();

        $teachersMap = [];

        foreach ($assignments as $assignment) {
            $tp = $assignment->teacherProfile;
            $staff = $tp->staffProfile;
            $key = $tp->id;

            if (! isset($teachersMap[$key])) {
                $name = $this->formatStaffName($staff);
                // SP-7: Never expose private contact details (personal_email, phone) to students
                $teachersMap[$key] = [
                    'id' => $tp->id,
                    'name_en' => $name['en'],
                    'name_ar' => $name['ar'],
                    'job_title_en' => $staff->job_title_en,
                    'job_title_ar' => $staff->job_title_ar,
                    'specialization_en' => $tp->specialization_en,
                    'specialization_ar' => $tp->specialization_ar,
                    'photo_url' => $staff->photo_url,
                    'subjects' => [],
                ];
            }

            $teachersMap[$key]['subjects'][] = [
                'id' => $assignment->subject->id,
                'name_en' => $assignment->subject->name_en,
                'name_ar' => $assignment->subject->name_ar,
                'is_co_teacher' => $assignment->is_co_teacher,
            ];
        }

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'teachers' => array_values($teachersMap),
        ];
    }

    /**
     * Class transfer requests page (read + eligible classes for request form).
     *
     * @return array<string, mixed>
     */
    public function buildTransfersPage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);

        $currentClass = null;
        $availableClasses = [];

        if ($enrollment !== null && $enrollment->school_class_id !== null && $enrollment->schoolClass !== null) {
            $currentClass = [
                'id' => $enrollment->schoolClass->id,
                'name_en' => $enrollment->schoolClass->name_en,
                'name_ar' => $enrollment->schoolClass->name_ar,
                'code' => $enrollment->schoolClass->code,
            ];

            $availableClasses = SchoolClass::query()
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('grade_level_id', $enrollment->grade_level_id)
                ->where('branch_id', $enrollment->branch_id)
                ->where('id', '!=', $enrollment->school_class_id)
                ->orderBy('name_en')
                ->get()
                ->map(static fn (SchoolClass $c): array => [
                    'id' => $c->id,
                    'name_en' => $c->name_en,
                    'name_ar' => $c->name_ar,
                    'code' => $c->code,
                ])
                ->values()
                ->all();
        }

        $requests = StudentTransferRequest::query()
            ->with(['fromSchoolClass', 'requestedSchoolClass'])
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(static fn (StudentTransferRequest $req): array => [
                'id' => $req->id,
                'from_class_en' => $req->fromSchoolClass->name_en ?? '',
                'from_class_ar' => $req->fromSchoolClass->name_ar ?? '',
                'requested_class_en' => $req->requestedSchoolClass->name_en ?? '',
                'requested_class_ar' => $req->requestedSchoolClass->name_ar ?? '',
                'reason' => $req->reason,
                'status' => $req->status,
                'review_note' => $req->review_note,
                'reviewed_at' => $req->reviewed_at?->toIso8601String(),
                'created_at' => $req->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'current_class' => $currentClass,
            'available_classes' => $availableClasses,
            'requests' => $requests,
        ];
    }

    /**
     * Read-only published Lost & Found items for student's branch.
     *
     * @return array<string, mixed>
     */
    public function buildLostAndFoundPage(Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $branchId = $enrollment?->branch_id;

        if ($branchId === null) {
            return [
                'student' => $this->mapStudentProfile($student, $enrollment),
                'items' => [],
            ];
        }

        $items = LostAndFoundItem::query()
            ->where('branch_id', $branchId)
            ->where('status', LostAndFoundItem::STATUS_PUBLISHED)
            ->orderByDesc('found_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(static fn (LostAndFoundItem $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'image_path' => $item->image_path,
                'found_date' => $item->found_date->toDateString(),
                'location_found' => $item->location_found,
                'status' => $item->status,
            ])
            ->values()
            ->all();

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'items' => $items,
        ];
    }

    /**
     * Notifications page.
     *
     * @return array<string, mixed>
     */
    public function buildNotificationsPage(User $user, Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $notifications = $this->mapNotifications($user, 50);

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications()->count(),
        ];
    }

    /**
     * Read-only profile + notification preferences page.
     *
     * @return array<string, mixed>
     */
    public function buildProfilePage(User $user, Student $student): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $preferences = $this->accessService->getOrCreatePreferences($user);

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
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
     * Reusable student data aggregator used by both Student Portal and Parent Portal.
     *
     * @return array{
     *     student: array<string, mixed>,
     *     home: array<string, mixed>,
     *     learning: array<string, mixed>,
     *     attendance: array<string, mixed>,
     *     results: array<string, mixed>,
     *     academic_history: array<string, mixed>
     * }
     */
    public function buildStudentSections(Student $student, ?string $month = null, bool $forParent = false): array
    {
        $enrollment = $this->accessService->resolveActiveEnrollment($student);
        $targetMonth = $month !== null && preg_match('/^\d{4}-\d{2}$/', $month) === 1
            ? $month
            : now()->format('Y-m');

        $learning = $this->buildLearning($student, $enrollment);
        $attendance = $this->buildAttendance($student, $targetMonth);
        $timetable = $this->buildTodayTimetable($enrollment);
        $onlineExams = $this->buildOnlineExams($enrollment);
        $results = $this->buildResults($student, $onlineExams, $forParent);
        $academicHistory = $this->academicHistoryService->forStudent($student);

        $upcomingHomework = array_values(array_filter(
            $learning['homework'],
            static fn (array $hw): bool => $hw['submission_status'] === 'not_submitted'
                && ($hw['due_at'] === null || $hw['due_at'] >= now()->subDay()->format('Y-m-d H:i')),
        ));

        return [
            'student' => $this->mapStudentProfile($student, $enrollment),
            'home' => [
                'upcoming_homework' => array_slice($upcomingHomework, 0, 8),
                'upcoming_exams' => array_slice($onlineExams, 0, 6),
                'today_timetable' => $timetable,
                'recent_attendance_summary' => $attendance['summary'],
                'newly_published_results' => array_slice($results['term_results'], 0, 4),
            ],
            'learning' => $learning,
            'attendance' => $attendance,
            'results' => $results,
            'academic_history' => $academicHistory,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapStudentProfile(Student $student, ?StudentEnrollment $enrollment): array
    {
        return [
            'id' => $student->id,
            'student_number' => $student->student_number,
            'full_name_en' => $student->fullName('en'),
            'full_name_ar' => $student->fullName('ar'),
            'date_of_birth' => $student->date_of_birth?->toDateString(),
            'gender' => $student->gender,
            'preferred_locale' => $student->preferred_locale,
            'academic_year_en' => $enrollment?->academicYear->name_en,
            'academic_year_ar' => $enrollment?->academicYear->name_ar,
            'stage_name_en' => $enrollment?->gradeLevel->stage->name_en,
            'stage_name_ar' => $enrollment?->gradeLevel->stage->name_ar,
            'grade_level_en' => $enrollment?->gradeLevel->name_en,
            'grade_level_ar' => $enrollment?->gradeLevel->name_ar,
            'class_name_en' => $enrollment?->schoolClass?->name_en,
            'class_name_ar' => $enrollment?->schoolClass?->name_ar,
        ];
    }

    /**
     * @return array{en: string, ar: string}
     */
    private function formatStaffName(?StaffProfile $staff): array
    {
        if ($staff === null) {
            return ['en' => '', 'ar' => ''];
        }

        $en = trim(($staff->first_name_en ?? $staff->first_name ?? '').' '.($staff->last_name_en ?? $staff->last_name ?? ''));
        $ar = trim(($staff->first_name_ar ?? $staff->first_name ?? '').' '.($staff->last_name_ar ?? $staff->last_name ?? ''));

        return [
            'en' => $en !== '' ? $en : $ar,
            'ar' => $ar !== '' ? $ar : $en,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $lessonHomework
     * @return array<string, mixed>
     */
    private function mapWorkspaceLesson(
        Lesson $lesson,
        LessonPublication $pub,
        ?LessonProgress $progress,
        array $lessonHomework,
    ): array {
        $resources = $lesson->resources
            ->map(static fn (LearningResource $res): array => [
                'id' => $res->id,
                'title' => $res->title,
                'description' => $res->description,
                'category' => $res->category,
                'type' => $res->type,
                'external_url' => $res->external_url,
                'original_name' => $res->original_name,
                'mime_type' => $res->mime_type,
            ])
            ->values()
            ->all();

        return [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'summary' => $lesson->summary,
            'body' => $lesson->body,
            'objectives' => $lesson->objectives,
            'estimated_minutes' => $lesson->estimated_minutes,
            'display_order' => $lesson->display_order,
            'published_at' => $pub->published_at?->toIso8601String(),
            'completed' => $progress?->completed_at !== null,
            'completed_at' => $progress?->completed_at?->toIso8601String(),
            'resources' => $resources,
            'homework' => $lessonHomework,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function collectStudentHomework(Student $student, ?StudentEnrollment $enrollment): array
    {
        if ($enrollment === null || $enrollment->school_class_id === null) {
            return [];
        }

        $spaceIds = LearningSpace::query()
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('status', 'active')
            ->pluck('id')
            ->all();

        if ($spaceIds === []) {
            return [];
        }

        $homeworks = Homework::query()
            ->with(['subject'])
            ->whereIn('learning_space_id', $spaceIds)
            ->whereIn('status', [HomeworkStatus::Published->value, HomeworkStatus::Closed->value])
            ->orderBy('due_at')
            ->limit(100)
            ->get();

        $submissions = HomeworkSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('homework_id', $homeworks->pluck('id')->all())
            ->orderByDesc('attempt_number')
            ->get()
            ->unique('homework_id')
            ->keyBy('homework_id');

        $items = [];
        foreach ($homeworks as $hw) {
            /** @var HomeworkSubmission|null $sub */
            $sub = $submissions->get($hw->id);
            $items[] = $this->mapHomeworkItem($hw, $sub);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapHomeworkItem(Homework $hw, ?HomeworkSubmission $latestSub): array
    {
        $submissionStatus = $latestSub !== null ? $latestSub->status->value : 'not_submitted';
        $isSubmitted = in_array($submissionStatus, [
            SubmissionStatus::Submitted->value,
            SubmissionStatus::Graded->value,
            SubmissionStatus::Returned->value,
        ], true);

        $now = now();
        $isClosed = $hw->status === HomeworkStatus::Closed;
        $isOverdue = $hw->due_at !== null && $hw->due_at->lt($now);
        $isDueSoon = $hw->due_at !== null && ! $isOverdue && $hw->due_at->lte($now->copy()->addHours(48));

        if ($isClosed) {
            $deadlineStatus = 'closed';
        } elseif ($isOverdue) {
            $deadlineStatus = 'overdue';
        } elseif ($isDueSoon) {
            $deadlineStatus = 'due_soon';
        } else {
            $deadlineStatus = 'open';
        }

        if ($isSubmitted) {
            $bucket = 'submitted';
        } elseif ($isClosed || ($isOverdue && ! $hw->allow_late)) {
            $bucket = 'closed';
        } else {
            $bucket = 'todo';
        }

        return [
            'id' => $hw->id,
            'subject_id' => $hw->subject_id,
            'subject_name_en' => $hw->subject->name_en ?? '',
            'subject_name_ar' => $hw->subject->name_ar ?? '',
            'title' => $hw->title,
            'instructions' => $hw->instructions,
            'due_at' => $hw->due_at?->toIso8601String(),
            'max_score' => $hw->max_score,
            'allow_late' => $hw->allow_late,
            'homework_status' => $hw->status->value,
            'deadline_status' => $deadlineStatus,
            'submission_status' => $submissionStatus,
            'bucket' => $bucket,
            'submitted_at' => $latestSub?->submitted_at?->toIso8601String(),
            'earned_score' => ($latestSub !== null && $latestSub->released_at !== null) ? $latestSub->earned_score : null,
            'feedback' => ($latestSub !== null && $latestSub->released_at !== null) ? $latestSub->feedback : null,
        ];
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

    /**
     * @return array{lessons: list<array<string, mixed>>, homework: list<array<string, mixed>>}
     */
    private function buildLearning(Student $student, ?StudentEnrollment $enrollment): array
    {
        if ($enrollment === null || $enrollment->school_class_id === null) {
            return ['lessons' => [], 'homework' => []];
        }

        $spaceIds = LearningSpace::query()
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('status', 'active')
            ->pluck('id')
            ->all();

        if ($spaceIds === []) {
            return ['lessons' => [], 'homework' => []];
        }

        $lessons = array_values(LessonPublication::query()
            ->with(['lesson', 'learningSpace.subject'])
            ->whereIn('learning_space_id', $spaceIds)
            ->where('status', PublicationStatus::Published->value)
            ->orderByDesc('published_at')
            ->limit(30)
            ->get()
            ->map(static fn (LessonPublication $pub): array => [
                'id' => $pub->id,
                'lesson_id' => $pub->lesson_id,
                'title' => $pub->lesson->title ?? '',
                'subject_name_en' => $pub->learningSpace->subject->name_en ?? '',
                'subject_name_ar' => $pub->learningSpace->subject->name_ar ?? '',
                'published_at' => $pub->published_at?->toIso8601String(),
            ])
            ->all());

        $homework = array_values(Homework::query()
            ->with(['subject'])
            ->whereIn('learning_space_id', $spaceIds)
            ->where('status', HomeworkStatus::Published->value)
            ->orderBy('due_at')
            ->limit(30)
            ->get()
            ->map(static function (Homework $hw) use ($student): array {
                $latestSub = HomeworkSubmission::query()
                    ->where('homework_id', $hw->id)
                    ->where('student_id', $student->id)
                    ->orderByDesc('attempt_number')
                    ->first();

                return [
                    'id' => $hw->id,
                    'title' => $hw->title,
                    'subject_name_en' => $hw->subject->name_en ?? '',
                    'subject_name_ar' => $hw->subject->name_ar ?? '',
                    'due_at' => $hw->due_at?->format('Y-m-d H:i'),
                    'max_score' => $hw->max_score,
                    'submission_status' => $latestSub?->status->value ?? 'not_submitted',
                    'earned_score' => ($latestSub !== null && $latestSub->released_at !== null) ? $latestSub->earned_score : null,
                ];
            })
            ->all());

        return [
            'lessons' => $lessons,
            'homework' => $homework,
        ];
    }

    /**
     * @return array{
     *     month: string,
     *     calendar_days: list<array<string, mixed>>,
     *     summary: array{present: int, absent: int, late: int, excused: int, total: int, rate: float},
     *     records: list<array<string, mixed>>
     * }
     */
    private function buildAttendance(Student $student, string $month): array
    {
        $monthStart = Carbon::parse($month.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $records = AttendanceRecord::query()
            ->with(['session'])
            ->where('student_id', $student->id)
            ->whereHas('session', static function ($q) use ($monthStart, $monthEnd): void {
                $q->where('session_type', SessionType::Daily->value)
                    ->whereDate('session_date', '>=', $monthStart->toDateString())
                    ->whereDate('session_date', '<=', $monthEnd->toDateString());
            })
            ->orderByDesc('id')
            ->get();

        $present = 0;
        $absent = 0;
        $late = 0;
        $excused = 0;
        $byDate = [];
        $recordItems = [];

        foreach ($records as $record) {
            $date = $record->session->session_date->toDateString();
            $status = $record->recorded_status;

            match ($status) {
                RecordedStatus::Present => $present++,
                RecordedStatus::Absent => $absent++,
                RecordedStatus::Late => $late++,
            };

            $byDate[$date] = [
                'date' => $date,
                'status' => $status->value,
                'record_id' => $record->id,
                'remarks' => $record->note,
            ];

            $recordItems[] = [
                'id' => $record->id,
                'date' => $date,
                'status' => $status->value,
                'remarks' => $record->note,
            ];
        }

        $calendarDays = [];
        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $dateStr = $cursor->toDateString();
            $calendarDays[] = $byDate[$dateStr] ?? [
                'date' => $dateStr,
                'status' => null,
                'record_id' => null,
                'remarks' => null,
            ];
            $cursor->addDay();
        }

        $total = $present + $absent + $late + $excused;
        $rate = $total > 0 ? round((($present + $late) / $total) * 100, 1) : 100.0;

        return [
            'month' => $month,
            'calendar_days' => $calendarDays,
            'summary' => [
                'present' => $present,
                'absent' => $absent,
                'late' => $late,
                'excused' => $excused,
                'total' => $total,
                'rate' => $rate,
            ],
            'records' => $recordItems,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildTodayTimetable(?StudentEnrollment $enrollment): array
    {
        if ($enrollment === null || $enrollment->school_class_id === null) {
            return [];
        }

        $publishedVersion = TimetableVersion::query()
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('branch_id', $enrollment->branch_id)
            ->where('status', TimetableVersionStatus::Published->value)
            ->latest('id')
            ->first();

        if ($publishedVersion === null) {
            return [];
        }

        $dayOfWeek = now()->dayOfWeek;

        return array_values(TimetableEntry::query()
            ->with(['period', 'subject'])
            ->where('timetable_version_id', $publishedVersion->id)
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('day_of_week', $dayOfWeek)
            ->get()
            ->sortBy(static fn (TimetableEntry $e): int => $e->period->period_order ?? 0)
            ->map(static fn (TimetableEntry $entry): array => [
                'id' => $entry->id,
                'period_name_en' => $entry->period->label_en ?? ('Period '.($entry->period->period_order ?? '')),
                'period_name_ar' => $entry->period->label_ar ?? ('الحصة '.($entry->period->period_order ?? '')),
                'start_time' => $entry->period->start_time ?? null,
                'end_time' => $entry->period->end_time ?? null,
                'subject_name_en' => $entry->subject->name_en ?? null,
                'subject_name_ar' => $entry->subject->name_ar ?? null,
                'entry_type' => $entry->entry_type->value,
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildOnlineExams(?StudentEnrollment $enrollment): array
    {
        if ($enrollment === null) {
            return [];
        }

        return array_values(Exam::query()
            ->with(['subject'])
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('grade_level_id', $enrollment->grade_level_id)
            ->where('delivery_mode', ExamDeliveryMode::Online->value)
            ->whereIn('status', [
                ExamLifecycleStatus::Scheduled->value,
                ExamLifecycleStatus::Ready->value,
                ExamLifecycleStatus::InProgress->value,
            ])
            ->orderBy('window_start_at')
            ->limit(15)
            ->get()
            ->map(static fn (Exam $exam): array => [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'subject_name_en' => $exam->subject->name_en ?? '',
                'subject_name_ar' => $exam->subject->name_ar ?? '',
                'duration_minutes' => $exam->duration_minutes,
                'window_start_at' => $exam->window_start_at?->toIso8601String(),
                'window_end_at' => $exam->window_end_at?->toIso8601String(),
                'status' => $exam->status->value,
                'readiness_url' => route('examinations.online.readiness', ['exam' => $exam->id]),
            ])
            ->all());
    }

    /**
     * @param  list<array<string, mixed>>  $onlineExams
     * @return array<string, mixed>
     */
    private function buildResults(Student $student, array $onlineExams, bool $forParent): array
    {
        $termResults = TermResult::query()
            ->with(['academicTerm', 'academicYear'])
            ->where('student_id', $student->id)
            ->where('is_current', true)
            ->where('status', ResultStatus::Published->value)
            ->orderByDesc('academic_year_id')
            ->orderByDesc('academic_term_id')
            ->limit(12)
            ->get()
            ->map(static fn (TermResult $t): array => [
                'id' => $t->id,
                'academic_year_en' => $t->academicYear->name_en ?? '',
                'academic_year_ar' => $t->academicYear->name_ar ?? '',
                'term_name_en' => $t->academicTerm->name_en ?? '',
                'term_name_ar' => $t->academicTerm->name_ar ?? '',
                'percentage' => (float) $t->percentage,
                'grade_label' => $t->grade_label,
                'passed' => $t->passed,
                'class_rank' => $t->class_rank,
            ])
            ->values()
            ->all();

        $annualResults = AnnualResult::query()
            ->with(['academicYear'])
            ->where('student_id', $student->id)
            ->where('is_current', true)
            ->where('status', ResultStatus::Published->value)
            ->orderByDesc('academic_year_id')
            ->limit(6)
            ->get()
            ->map(static fn (AnnualResult $a): array => [
                'id' => $a->id,
                'academic_year_en' => $a->academicYear->name_en ?? '',
                'academic_year_ar' => $a->academicYear->name_ar ?? '',
                'percentage' => (float) $a->percentage,
                'grade_label' => $a->grade_label,
                'passed' => $a->passed,
                'academic_decision' => $a->academic_decision,
                'class_rank' => $a->class_rank,
            ])
            ->values()
            ->all();

        $subjectResults = SubjectResult::query()
            ->with(['subject', 'academicTerm'])
            ->where('student_id', $student->id)
            ->where('is_current', true)
            ->where('status', ResultStatus::Published->value)
            ->orderByDesc('academic_year_id')
            ->orderBy('subject_id')
            ->limit(50)
            ->get()
            ->map(static fn (SubjectResult $s): array => [
                'id' => $s->id,
                'subject_name_en' => $s->subject->name_en ?? '',
                'subject_name_ar' => $s->subject->name_ar ?? '',
                'term_name_en' => $s->academicTerm->name_en ?? null,
                'term_name_ar' => $s->academicTerm->name_ar ?? null,
                'final_score' => (float) $s->final_score,
                'max_score' => (float) $s->max_score,
                'percentage' => (float) $s->percentage,
                'grade_label' => $s->grade_label,
                'passed' => $s->passed,
            ])
            ->values()
            ->all();

        $downloadRoute = $forParent ? 'portal.parent.documents.download' : 'portal.student.documents.download';

        $documents = IssuedAcademicDocument::query()
            ->with(['template', 'academicYear'])
            ->where('student_id', $student->id)
            ->where('status', IssuedDocumentStatus::Issued->value)
            ->orderByDesc('issued_at')
            ->limit(20)
            ->get()
            ->map(static fn (IssuedAcademicDocument $doc): array => [
                'id' => $doc->id,
                'document_number' => $doc->document_number,
                'document_type' => $doc->document_type->value,
                'title_en' => $doc->template->name_en ?? $doc->document_type->value,
                'title_ar' => $doc->template->name_ar ?? $doc->document_type->value,
                'academic_year_en' => $doc->academicYear->name_en ?? '',
                'academic_year_ar' => $doc->academicYear->name_ar ?? '',
                'issued_at' => $doc->issued_at->toIso8601String(),
                'download_url' => route($downloadRoute, ['document' => $doc->id]),
            ])
            ->values()
            ->all();

        return [
            'term_results' => $termResults,
            'annual_results' => $annualResults,
            'subject_results' => $subjectResults,
            'documents' => $documents,
            'online_exams' => $onlineExams,
        ];
    }
}
