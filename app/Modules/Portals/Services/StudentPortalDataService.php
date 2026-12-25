<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\Results\Services\AcademicHistoryService;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;

final class StudentPortalDataService
{
    public function __construct(
        private readonly PortalAccessService $accessService,
        private readonly AcademicHistoryService $academicHistoryService,
    ) {}

    /**
     * Full Student Portal dashboard payload.
     *
     * @return array<string, mixed>
     */
    public function buildDashboard(User $user, Student $student, ?string $month = null): array
    {
        $sections = $this->buildStudentSections($student, $month, false);
        $preferences = $this->accessService->getOrCreatePreferences($user);

        $notifications = $user->notifications()
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(static fn (DatabaseNotification $n): array => [
                'id' => $n->id,
                'type' => $n->type,
                'data' => $n->data,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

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

        $studentProfile = [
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

        return [
            'student' => $studentProfile,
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
