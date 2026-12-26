<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningSetting;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Services\HomeworkGradingService;
use App\Modules\Learning\Services\LearningProgressService;
use App\Modules\Learning\Services\LearningScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Student Learning Portal:
 * Default landing is "This week" home (homework due, new lessons, attendance notes, released feedback),
 * with subject spaces one click away.
 */
final class StudentLearningController extends Controller
{
    public function __construct(
        private readonly LearningScopeService $scopeService,
        private readonly LearningProgressService $progressService,
        private readonly HomeworkGradingService $gradingService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $enrollment = $this->scopeService->activeStudentEnrollmentForUser($user);

        if ($enrollment === null || $enrollment->student === null) {
            return Inertia::render('portals/student/learning/index', [
                'hasActiveEnrollment' => false,
                'spaces' => [],
                'thisWeekHomework' => [],
                'recentLessons' => [],
                'releasedFeedback' => [],
                'attendanceNotes' => [],
            ]);
        }

        $student = $enrollment->student;
        $spaces = LearningSpace::query()
            ->with(['subject', 'schoolClass'])
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('status', 'active')
            ->get();

        $spaceIds = $spaces->pluck('id')->all();

        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $thisWeekHomework = Homework::query()
            ->with(['subject', 'questions.options'])
            ->whereIn('learning_space_id', $spaceIds)
            ->where('status', HomeworkStatus::Published->value)
            ->orderBy('due_at')
            ->limit(25)
            ->get()
            ->map(function (Homework $hw) use ($student): array {
                $latestSub = HomeworkSubmission::query()
                    ->where('homework_id', $hw->id)
                    ->where('student_id', $student->id)
                    ->orderByDesc('attempt_number')
                    ->first();
                $reveal = $this->gradingService->shouldRevealAnswers($hw, $latestSub);

                return [
                    'id' => $hw->id,
                    'learning_space_id' => $hw->learning_space_id,
                    'title' => $hw->title,
                    'instructions' => $hw->instructions,
                    'subject_name_en' => $hw->subject->name_en ?? '',
                    'subject_name_ar' => $hw->subject->name_ar ?? '',
                    'submission_type' => $hw->submission_type->value,
                    'due_at' => $hw->due_at?->format('Y-m-d H:i'),
                    'max_score' => $hw->max_score,
                    'allow_late' => $hw->allow_late,
                    'max_attempts' => $hw->max_attempts,
                    'submission_status' => $latestSub?->status->value ?? 'not_submitted',
                    'earned_score' => ($latestSub !== null && $latestSub->released_at !== null) ? $latestSub->earned_score : null,
                    'feedback' => ($latestSub !== null && $latestSub->released_at !== null) ? $latestSub->feedback : null,
                    'questions' => $hw->questions->map(static fn ($q): array => [
                        'id' => $q->id,
                        'type' => $q->type->value,
                        'text' => $q->text,
                        'points' => $q->pivot->points ?? $q->default_points,
                        'explanation' => $reveal ? $q->explanation : null,
                        'options' => $q->options->map(static fn ($o): array => [
                            'id' => $o->id,
                            'text' => $o->text,
                            // Answer secrecy: NEVER send is_correct before release
                            'is_correct' => $reveal ? $o->is_correct : null,
                        ])->values()->all(),
                    ])->values()->all(),
                ];
            })
            ->values();

        $recentLessons = LessonPublication::query()
            ->with(['lesson', 'learningSpace.subject'])
            ->whereIn('learning_space_id', $spaceIds)
            ->where('status', PublicationStatus::Published->value)
            ->orderByDesc('published_at')
            ->limit(15)
            ->get()
            ->map(static fn (LessonPublication $pub): array => [
                'lesson_id' => $pub->lesson_id,
                'learning_space_id' => $pub->learning_space_id,
                'title' => $pub->lesson->title ?? '',
                'subject_name_en' => $pub->learningSpace->subject->name_en ?? '',
                'subject_name_ar' => $pub->learningSpace->subject->name_ar ?? '',
                'published_at' => $pub->published_at?->format('Y-m-d'),
            ])
            ->values();

        $releasedFeedback = HomeworkSubmission::query()
            ->with(['homework.subject'])
            ->where('student_id', $student->id)
            ->whereNotNull('released_at')
            ->orderByDesc('released_at')
            ->limit(10)
            ->get()
            ->map(static fn (HomeworkSubmission $s): array => [
                'id' => $s->id,
                'homework_title' => $s->homework->title ?? '',
                'subject_name_en' => $s->homework->subject->name_en ?? '',
                'earned_score' => $s->earned_score,
                'max_score' => $s->homework->max_score,
                'feedback' => $s->feedback,
                'released_at' => $s->released_at?->format('Y-m-d H:i'),
            ])
            ->values();

        $attendanceNotes = AttendanceRecord::query()
            ->with('session')
            ->where('student_id', $student->id)
            ->whereHas('session', static fn ($q) => $q->whereDate('session_date', '>=', $weekStart->toDateString())->whereDate('session_date', '<=', $weekEnd->toDateString()))
            ->orderByDesc('id')
            ->limit(7)
            ->get()
            ->map(static fn (AttendanceRecord $r): array => [
                'date' => $r->session->session_date->toDateString(),
                'status' => $r->recorded_status->value,
                'note' => $r->note,
            ])
            ->values();

        return Inertia::render('portals/student/learning/index', [
            'hasActiveEnrollment' => true,
            'spaces' => $spaces->map(fn (LearningSpace $sp): array => [
                'id' => $sp->id,
                'subject_name_en' => $sp->subject->name_en ?? '',
                'subject_name_ar' => $sp->subject->name_ar ?? '',
                'class_name_en' => $sp->schoolClass->name_en ?? '',
                'progress' => $this->progressService->spaceProgressForStudent($sp, $student),
            ])->values(),
            'thisWeekHomework' => $thisWeekHomework,
            'recentLessons' => $recentLessons,
            'releasedFeedback' => $releasedFeedback,
            'attendanceNotes' => $attendanceNotes,
        ]);
    }

    public function showSpace(Request $request, LearningSpace $space): Response
    {
        /** @var User $user */
        $user = $request->user();
        $enrollment = $this->scopeService->activeStudentEnrollmentForUser($user);
        if ($enrollment === null || $enrollment->student === null
            || $enrollment->school_class_id !== $space->school_class_id
            || $enrollment->academic_year_id !== $space->academic_year_id) {
            abort(403, 'You are not enrolled in this learning space.');
        }

        $student = $enrollment->student;
        $publishedLessonIds = LessonPublication::query()
            ->where('learning_space_id', $space->id)
            ->where('status', PublicationStatus::Published->value)
            ->pluck('lesson_id')
            ->all();

        $lessons = Lesson::query()
            ->with(['unit', 'resources'])
            ->whereIn('id', $publishedLessonIds)
            ->orderBy('display_order')
            ->get();

        $progressByLesson = LessonProgress::query()
            ->where('student_id', $student->id)
            ->whereIn('lesson_id', $publishedLessonIds)
            ->get()
            ->keyBy('lesson_id');

        return Inertia::render('portals/student/learning/space-show', [
            'space' => [
                'id' => $space->id,
                'subject_name_en' => $space->subject->name_en ?? '',
                'subject_name_ar' => $space->subject->name_ar ?? '',
                'class_name_en' => $space->schoolClass->name_en ?? '',
            ],
            'progress' => $this->progressService->spaceProgressForStudent($space, $student),
            'lessons' => $lessons->map(static function (Lesson $l) use ($progressByLesson): array {
                $p = $progressByLesson->get($l->id);

                return [
                    'id' => $l->id,
                    'unit_title' => $l->unit?->title,
                    'title' => $l->title,
                    'summary' => $l->summary,
                    'estimated_minutes' => $l->estimated_minutes,
                    'viewed' => $p !== null && $p->first_viewed_at !== null,
                    'completed' => $p !== null && $p->completed_at !== null,
                ];
            })->values(),
        ]);
    }

    public function showLesson(Request $request, Lesson $lesson): Response
    {
        /** @var User $user */
        $user = $request->user();
        $enrollment = $this->scopeService->activeStudentEnrollmentForUser($user);
        if ($enrollment === null || $enrollment->student === null) {
            abort(403);
        }

        // Unpublished content is strictly invisible to students even by direct URL
        $isPublishedForClass = LessonPublication::query()
            ->where('lesson_id', $lesson->id)
            ->where('status', PublicationStatus::Published->value)
            ->whereHas('learningSpace', static function ($q) use ($enrollment): void {
                $q->where('school_class_id', $enrollment->school_class_id)
                    ->where('academic_year_id', $enrollment->academic_year_id);
            })
            ->exists();

        if (! $isPublishedForClass) {
            abort(403, 'This lesson is not published to your class.');
        }

        $progress = $this->progressService->recordLessonView($enrollment->student, $lesson);
        $lesson->load('resources');

        return Inertia::render('portals/student/learning/lesson-show', [
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'summary' => $lesson->summary,
                'body' => $lesson->body,
                'objectives' => $lesson->objectives,
                'estimated_minutes' => $lesson->estimated_minutes,
                'completed' => $progress->completed_at !== null,
                'resources' => $lesson->resources->map(static fn ($r): array => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'type' => $r->type,
                    'external_url' => $r->external_url,
                ])->values()->all(),
            ],
        ]);
    }

    public function completeLesson(Request $request, Lesson $lesson): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $enrollment = $this->scopeService->activeStudentEnrollmentForUser($user);
        if ($enrollment === null || $enrollment->student === null) {
            abort(403);
        }

        $isPublishedForClass = LessonPublication::query()
            ->where('lesson_id', $lesson->id)
            ->where('status', PublicationStatus::Published->value)
            ->whereHas('learningSpace', static function ($q) use ($enrollment): void {
                $q->where('school_class_id', $enrollment->school_class_id)
                    ->where('academic_year_id', $enrollment->academic_year_id);
            })
            ->exists();

        if (! $isPublishedForClass) {
            abort(403);
        }

        $this->progressService->markLessonCompleted($enrollment->student, $lesson, 'student');

        return back()->with('success', 'Lesson marked as completed.');
    }

    public function submitHomework(Request $request, Homework $homework): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $enrollment = $this->scopeService->activeStudentEnrollmentForUser($user);
        if ($enrollment === null || $enrollment->student === null
            || $enrollment->school_class_id !== $homework->school_class_id
            || $enrollment->academic_year_id !== $homework->academic_year_id) {
            abort(403, 'You are not enrolled in the class for this homework.');
        }

        $maxKb = LearningSetting::current()->max_upload_mb * 1024;
        $validated = $request->validate([
            'text_answer' => ['nullable', 'string', 'max:20000'],
            'answers' => ['nullable', 'array'],
            'answers.*.question_id' => ['required_with:answers', 'integer', 'exists:questions,id'],
            'answers.*.selected_option_id' => ['nullable', 'integer', 'exists:question_options,id'],
            'answers.*.text_answer' => ['nullable', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', "max:{$maxKb}", 'mimes:jpg,jpeg,png,webp,pdf,doc,docx'],
        ]);

        $uploadedFiles = $request->file('files', []);
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = [$uploadedFiles];
        }

        $this->gradingService->submitByStudent(
            $homework,
            $enrollment->student,
            [
                'text_answer' => $validated['text_answer'] ?? null,
                'answers' => $validated['answers'] ?? [],
            ],
            array_values($uploadedFiles),
        );

        return back()->with('success', 'Homework submitted successfully.');
    }
}
