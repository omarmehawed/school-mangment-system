<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LearningUnit;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Models\Question;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\Results\Models\StudentAssessmentScore;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builds scoped academic workspace payloads for the dedicated Teacher Portal pages:
 * Attendance, Lessons, Resources, Homework, Question Bank, Quizzes, Examinations,
 * Gradebook (readiness/scores only — never independent final result publication), and Progress.
 */
final class TeacherAcademicWorkspaceService
{
    public const int PER_PAGE = 15;

    public function __construct(
        private readonly TeacherScopeService $scopeService,
        private readonly TeacherWorkspaceService $workspaceService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildAttendancePayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $classFilter = $request->integer('school_class_id') ?: null;
        $subjectFilter = $request->integer('subject_id') ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;
        $dateFrom = trim($request->string('date_from')->toString()) ?: null;
        $dateTo = trim($request->string('date_to')->toString()) ?: null;

        $schoolClassIds = $scope['school_class_ids'];
        $subjectIds = $scope['subject_ids'];

        $todaySessions = $this->workspaceService->buildTodayAttendanceStatus($scope);

        if ($schoolClassIds === []) {
            return [
                'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
                'filters' => [
                    'school_class_id' => $classFilter,
                    'subject_id' => $subjectFilter,
                    'status' => $statusFilter,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
                'sessions' => $this->workspaceService->emptyPaginator(),
                'today_sessions' => $todaySessions,
                'summary' => [
                    'total_sessions' => 0,
                    'open_sessions' => 0,
                    'submitted_sessions' => 0,
                    'locked_sessions' => 0,
                    'today_recorded_count' => 0,
                ],
                'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
            ];
        }

        $baseQuery = AttendanceSession::query()
            ->whereIn('school_class_id', $schoolClassIds)
            ->when($subjectIds !== [], static function (Builder $q) use ($subjectIds): void {
                $q->where(static function (Builder $sub) use ($subjectIds): void {
                    $sub->whereIn('subject_id', $subjectIds)->orWhereNull('subject_id');
                });
            });

        $totalSessions = (clone $baseQuery)->count();
        $openSessions = (clone $baseQuery)->where('status', SessionStatus::Open->value)->count();
        $submittedSessions = (clone $baseQuery)->where('status', SessionStatus::Submitted->value)->count();
        $lockedSessions = (clone $baseQuery)->where('status', SessionStatus::Locked->value)->count();
        $todayRecordedCount = (clone $baseQuery)->whereDate('session_date', Carbon::today()->toDateString())->count();

        $query = (clone $baseQuery)
            ->with(['schoolClass.gradeLevel', 'subject', 'branch'])
            ->withCount([
                'records',
                'records as present_count' => static fn (Builder $q): Builder => $q->where('recorded_status', RecordedStatus::Present->value),
                'records as absent_count' => static fn (Builder $q): Builder => $q->where('recorded_status', RecordedStatus::Absent->value),
                'records as late_count' => static fn (Builder $q): Builder => $q->where('recorded_status', RecordedStatus::Late->value),
            ]);

        if ($classFilter !== null && in_array($classFilter, $schoolClassIds, true)) {
            $query->where('school_class_id', $classFilter);
        }

        if ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $query->where('subject_id', $subjectFilter);
        }

        if ($statusFilter !== null && SessionStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($dateFrom !== null) {
            $query->whereDate('session_date', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->whereDate('session_date', '<=', $dateTo);
        }

        /** @var LengthAwarePaginator<int, AttendanceSession> $paginator */
        $paginator = $query->latest('session_date')->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'school_class_id' => $classFilter,
                'subject_id' => $subjectFilter,
                'status' => $statusFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'sessions' => $this->workspaceService->formatPaginator($paginator, static fn (AttendanceSession $session): array => [
                'id' => $session->id,
                'session_date' => $session->session_date->toDateString(),
                'session_type' => $session->session_type->value,
                'status' => $session->status->value,
                'school_class_id' => $session->school_class_id,
                'class_name' => $session->schoolClass !== null ? ($session->schoolClass->name_en ?: $session->schoolClass->name_ar) : '',
                'grade_level_name' => $session->schoolClass?->gradeLevel !== null ? ($session->schoolClass->gradeLevel->name_en ?: $session->schoolClass->gradeLevel->name_ar) : '',
                'subject_id' => $session->subject_id,
                'subject_name' => $session->subject !== null ? ($session->subject->name_en ?: $session->subject->name_ar) : null,
                'branch_name' => $session->branch !== null ? ($session->branch->name_en ?: $session->branch->name_ar) : null,
                'records_count' => (int) ($session->getAttribute('records_count') ?? 0),
                'present_count' => (int) ($session->getAttribute('present_count') ?? 0),
                'absent_count' => (int) ($session->getAttribute('absent_count') ?? 0),
                'late_count' => (int) ($session->getAttribute('late_count') ?? 0),
                'is_editable' => $session->isEditableDirectly(),
                'notes' => $session->notes,
            ]),
            'today_sessions' => $todaySessions,
            'summary' => [
                'total_sessions' => $totalSessions,
                'open_sessions' => $openSessions,
                'submitted_sessions' => $submittedSessions,
                'locked_sessions' => $lockedSessions,
                'today_recorded_count' => $todayRecordedCount,
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildLessonsPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $subjectFilter = $request->integer('subject_id') ?: null;
        $classFilter = $request->integer('school_class_id') ?: null;

        $schoolClassIds = $scope['school_class_ids'];
        $subjectIds = $scope['subject_ids'];

        $spacesQuery = LearningSpace::query()
            ->with(['schoolClass.gradeLevel', 'subject', 'contentSet'])
            ->when($schoolClassIds !== [], static fn (Builder $q): Builder => $q->whereIn('school_class_id', $schoolClassIds))
            ->when($subjectIds !== [], static fn (Builder $q): Builder => $q->whereIn('subject_id', $subjectIds));

        if ($schoolClassIds === [] || $subjectIds === []) {
            return [
                'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
                'filters' => [
                    'search' => $search,
                    'subject_id' => $subjectFilter,
                    'school_class_id' => $classFilter,
                ],
                'spaces' => [],
                'units' => [],
                'lessons' => $this->workspaceService->emptyPaginator(),
                'summary' => [
                    'total_spaces' => 0,
                    'total_units' => 0,
                    'total_lessons' => 0,
                    'published_count' => 0,
                ],
                'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
            ];
        }

        if ($classFilter !== null && in_array($classFilter, $schoolClassIds, true)) {
            $spacesQuery->where('school_class_id', $classFilter);
        }

        if ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $spacesQuery->where('subject_id', $subjectFilter);
        }

        $spaces = $spacesQuery->get();
        $spaceIds = $spaces->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $contentSetIds = $spaces->pluck('learning_content_set_id')->unique()->map(static fn (mixed $id): int => (int) $id)->values()->all();

        $formattedSpaces = $spaces->map(static fn (LearningSpace $space): array => [
            'id' => $space->id,
            'school_class_id' => $space->school_class_id,
            'class_name' => $space->schoolClass !== null ? ($space->schoolClass->name_en ?: $space->schoolClass->name_ar) : '',
            'grade_level_name' => $space->schoolClass?->gradeLevel !== null ? ($space->schoolClass->gradeLevel->name_en ?: $space->schoolClass->gradeLevel->name_ar) : '',
            'subject_id' => $space->subject_id,
            'subject_name' => $space->subject !== null ? ($space->subject->name_en ?: $space->subject->name_ar) : '',
            'content_set_id' => $space->learning_content_set_id,
            'content_set_title' => $space->contentSet?->title,
            'status' => $space->status->value,
        ])->values()->all();

        $units = $contentSetIds !== []
            ? LearningUnit::query()
                ->with(['contentSet.subject'])
                ->withCount('lessons')
                ->whereIn('learning_content_set_id', $contentSetIds)
                ->orderBy('display_order')
                ->get()
                ->map(static fn (LearningUnit $unit): array => [
                    'id' => $unit->id,
                    'learning_content_set_id' => $unit->learning_content_set_id,
                    'title' => $unit->title,
                    'description' => $unit->description,
                    'status' => $unit->status,
                    'display_order' => $unit->display_order,
                    'subject_name' => $unit->contentSet?->subject !== null ? ($unit->contentSet->subject->name_en ?: $unit->contentSet->subject->name_ar) : null,
                    'lessons_count' => (int) ($unit->getAttribute('lessons_count') ?? 0),
                ])
                ->values()
                ->all()
            : [];

        $publishedCount = $spaceIds !== []
            ? LessonPublication::query()
                ->whereIn('learning_space_id', $spaceIds)
                ->where('status', PublicationStatus::Published->value)
                ->count()
            : 0;

        if ($contentSetIds === []) {
            $lessonsPaginator = $this->workspaceService->emptyPaginator();
            $totalLessons = 0;
        } else {
            $lessonQuery = Lesson::query()
                ->with(['unit', 'contentSet.subject', 'publications' => static function ($q) use ($spaceIds): void {
                    $q->with('learningSpace.schoolClass')->whereIn('learning_space_id', $spaceIds);
                }])
                ->withCount('resources')
                ->whereIn('learning_content_set_id', $contentSetIds);

            $totalLessons = (clone $lessonQuery)->count();

            if ($search !== '') {
                $lessonQuery->where(static function (Builder $q) use ($search): void {
                    $q->where('title', 'like', '%'.$search.'%')
                        ->orWhere('summary', 'like', '%'.$search.'%');
                });
            }

            /** @var LengthAwarePaginator<int, Lesson> $paginator */
            $paginator = $lessonQuery->orderBy('display_order')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();

            $lessonsPaginator = $this->workspaceService->formatPaginator($paginator, static fn (Lesson $lesson): array => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'summary' => $lesson->summary,
                'estimated_minutes' => $lesson->estimated_minutes,
                'unit_id' => $lesson->learning_unit_id,
                'unit_title' => $lesson->unit?->title,
                'subject_name' => $lesson->contentSet?->subject !== null ? ($lesson->contentSet->subject->name_en ?: $lesson->contentSet->subject->name_ar) : null,
                'resources_count' => (int) ($lesson->getAttribute('resources_count') ?? 0),
                'publications' => $lesson->publications->map(static fn (LessonPublication $pub): array => [
                    'id' => $pub->id,
                    'learning_space_id' => $pub->learning_space_id,
                    'class_name' => $pub->learningSpace?->schoolClass !== null ? ($pub->learningSpace->schoolClass->name_en ?: $pub->learningSpace->schoolClass->name_ar) : '',
                    'status' => $pub->status->value,
                    'published_at' => $pub->published_at?->toIso8601String(),
                ])->values()->all(),
            ]);
        }

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'subject_id' => $subjectFilter,
                'school_class_id' => $classFilter,
            ],
            'spaces' => $formattedSpaces,
            'units' => $units,
            'lessons' => $lessonsPaginator,
            'summary' => [
                'total_spaces' => count($formattedSpaces),
                'total_units' => count($units),
                'total_lessons' => $totalLessons,
                'published_count' => $publishedCount,
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildResourcesPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $subjectFilter = $request->integer('subject_id') ?: null;
        $typeFilter = trim($request->string('type')->toString()) ?: null;
        $categoryFilter = trim($request->string('category')->toString()) ?: null;

        $subjectIds = $scope['subject_ids'];

        $baseQuery = LearningResource::query()
            ->where(static function (Builder $q) use ($user, $subjectIds): void {
                $q->where('owner_id', $user->id);
                if ($subjectIds !== []) {
                    $q->orWhereIn('subject_id', $subjectIds);
                }
            });

        $totalResources = (clone $baseQuery)->count();
        $ownResourcesCount = (clone $baseQuery)->where('owner_id', $user->id)->count();

        $query = (clone $baseQuery)->with(['subject', 'owner']);

        if ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $query->where('subject_id', $subjectFilter);
        }

        if ($typeFilter !== null) {
            $query->where('type', $typeFilter);
        }

        if ($categoryFilter !== null) {
            $query->where('category', $categoryFilter);
        }

        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        /** @var LengthAwarePaginator<int, LearningResource> $paginator */
        $paginator = $query->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'subject_id' => $subjectFilter,
                'type' => $typeFilter,
                'category' => $categoryFilter,
            ],
            'resources' => $this->workspaceService->formatPaginator($paginator, static fn (LearningResource $resource): array => [
                'id' => $resource->id,
                'title' => $resource->title,
                'description' => $resource->description,
                'category' => $resource->category,
                'type' => $resource->type,
                'external_url' => $resource->external_url,
                'original_name' => $resource->original_name,
                'mime_type' => $resource->mime_type,
                'size_bytes' => $resource->size_bytes,
                'status' => $resource->status,
                'subject_id' => $resource->subject_id,
                'subject_name' => $resource->subject !== null ? ($resource->subject->name_en ?: $resource->subject->name_ar) : null,
                'is_own' => (int) $resource->owner_id === (int) $user->id,
                'created_at' => $resource->created_at?->toIso8601String(),
            ]),
            'summary' => [
                'total_resources' => $totalResources,
                'own_resources_count' => $ownResourcesCount,
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildHomeworkPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $classFilter = $request->integer('school_class_id') ?: null;
        $subjectFilter = $request->integer('subject_id') ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;

        $schoolClassIds = $scope['school_class_ids'];
        $subjectIds = $scope['subject_ids'];

        if ($schoolClassIds === [] || $subjectIds === []) {
            return [
                'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
                'filters' => [
                    'search' => $search,
                    'school_class_id' => $classFilter,
                    'subject_id' => $subjectFilter,
                    'status' => $statusFilter,
                ],
                'homework' => $this->workspaceService->emptyPaginator(),
                'summary' => [
                    'total_homework' => 0,
                    'published_count' => 0,
                    'awaiting_grading_count' => 0,
                ],
                'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
            ];
        }

        $baseQuery = Homework::query()
            ->whereIn('school_class_id', $schoolClassIds)
            ->whereIn('subject_id', $subjectIds);

        $totalHomework = (clone $baseQuery)->count();
        $publishedCount = (clone $baseQuery)->where('status', HomeworkStatus::Published->value)->count();
        $awaitingGradingCount = HomeworkSubmission::query()
            ->whereIn('status', [
                SubmissionStatus::Submitted->value,
                SubmissionStatus::LateSubmitted->value,
                SubmissionStatus::UnderReview->value,
            ])
            ->whereHas('homework', static function (Builder $q) use ($schoolClassIds, $subjectIds): void {
                $q->whereIn('school_class_id', $schoolClassIds)->whereIn('subject_id', $subjectIds);
            })
            ->count();

        $query = (clone $baseQuery)
            ->with(['schoolClass.gradeLevel', 'subject', 'lesson'])
            ->withCount([
                'submissions',
                'submissions as awaiting_grading_count' => static fn (Builder $q): Builder => $q->whereIn('status', [
                    SubmissionStatus::Submitted->value,
                    SubmissionStatus::LateSubmitted->value,
                    SubmissionStatus::UnderReview->value,
                ]),
                'submissions as graded_count' => static fn (Builder $q): Builder => $q->where('status', SubmissionStatus::Graded->value),
            ]);

        if ($classFilter !== null && in_array($classFilter, $schoolClassIds, true)) {
            $query->where('school_class_id', $classFilter);
        }

        if ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $query->where('subject_id', $subjectFilter);
        }

        if ($statusFilter !== null && HomeworkStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where('title', 'like', '%'.$search.'%');
        }

        /** @var LengthAwarePaginator<int, Homework> $paginator */
        $paginator = $query->latest('due_at')->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'school_class_id' => $classFilter,
                'subject_id' => $subjectFilter,
                'status' => $statusFilter,
            ],
            'homework' => $this->workspaceService->formatPaginator($paginator, static fn (Homework $hw): array => [
                'id' => $hw->id,
                'title' => $hw->title,
                'school_class_id' => $hw->school_class_id,
                'class_name' => $hw->schoolClass !== null ? ($hw->schoolClass->name_en ?: $hw->schoolClass->name_ar) : '',
                'subject_id' => $hw->subject_id,
                'subject_name' => $hw->subject !== null ? ($hw->subject->name_en ?: $hw->subject->name_ar) : '',
                'lesson_title' => $hw->lesson?->title,
                'submission_type' => $hw->submission_type->value,
                'status' => $hw->status->value,
                'max_score' => $hw->max_score,
                'due_at' => $hw->due_at?->toIso8601String(),
                'submissions_count' => (int) ($hw->getAttribute('submissions_count') ?? 0),
                'awaiting_grading_count' => (int) ($hw->getAttribute('awaiting_grading_count') ?? 0),
                'graded_count' => (int) ($hw->getAttribute('graded_count') ?? 0),
            ]),
            'summary' => [
                'total_homework' => $totalHomework,
                'published_count' => $publishedCount,
                'awaiting_grading_count' => $awaitingGradingCount,
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildQuestionBankPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $subjectFilter = $request->integer('subject_id') ?: null;
        $typeFilter = trim($request->string('type')->toString()) ?: null;
        $difficultyFilter = trim($request->string('difficulty')->toString()) ?: null;

        $subjectIds = $scope['subject_ids'];

        $baseQuery = Question::query()
            ->where(static function (Builder $q) use ($user, $subjectIds): void {
                $q->where('created_by', $user->id);
                if ($subjectIds !== []) {
                    $q->orWhereIn('subject_id', $subjectIds);
                }
            });

        $totalQuestions = (clone $baseQuery)->count();
        $ownQuestionsCount = (clone $baseQuery)->where('created_by', $user->id)->count();

        $query = (clone $baseQuery)->with(['subject', 'learningUnit', 'lesson']);

        if ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $query->where('subject_id', $subjectFilter);
        }

        if ($typeFilter !== null && QuestionType::tryFrom($typeFilter) !== null) {
            $query->where('type', $typeFilter);
        }

        if ($difficultyFilter !== null && QuestionDifficulty::tryFrom($difficultyFilter) !== null) {
            $query->where('difficulty', $difficultyFilter);
        }

        if ($search !== '') {
            $query->where('text', 'like', '%'.$search.'%');
        }

        /** @var LengthAwarePaginator<int, Question> $paginator */
        $paginator = $query->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'subject_id' => $subjectFilter,
                'type' => $typeFilter,
                'difficulty' => $difficultyFilter,
            ],
            'questions' => $this->workspaceService->formatPaginator($paginator, static fn (Question $question): array => [
                'id' => $question->id,
                'text' => $question->text,
                'type' => $question->type->value,
                'difficulty' => $question->difficulty->value,
                'default_points' => $question->default_points,
                'status' => $question->status,
                'subject_id' => $question->subject_id,
                'subject_name' => $question->subject !== null ? ($question->subject->name_en ?: $question->subject->name_ar) : '',
                'unit_title' => $question->learningUnit?->title,
                'lesson_title' => $question->lesson?->title,
                'is_own' => (int) $question->created_by === (int) $user->id,
            ]),
            'summary' => [
                'total_questions' => $totalQuestions,
                'own_questions_count' => $ownQuestionsCount,
            ],
            'options' => [
                ...$this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
                'question_types' => array_map(static fn (QuestionType $t): string => $t->value, QuestionType::cases()),
                'question_difficulties' => array_map(static fn (QuestionDifficulty $d): string => $d->value, QuestionDifficulty::cases()),
            ],
        ];
    }

    /**
     * Safely queries `lms_quizzes` only if the table exists via `Schema::hasTable('lms_quizzes')`.
     * Zero race condition with Batch 3 LMS Quizzes.
     *
     * @return array<string, mixed>
     */
    public function buildQuizzesPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $classFilter = $request->integer('school_class_id') ?: null;
        $subjectFilter = $request->integer('subject_id') ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;

        if (! Schema::hasTable('lms_quizzes')) {
            return [
                'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
                'filters' => [
                    'search' => $search,
                    'school_class_id' => $classFilter,
                    'subject_id' => $subjectFilter,
                    'status' => $statusFilter,
                ],
                'quizzes' => $this->workspaceService->emptyPaginator(),
                'quizzes_module_ready' => false,
                'summary' => [
                    'total_quizzes' => 0,
                    'published_count' => 0,
                    'awaiting_grading_count' => 0,
                ],
                'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
            ];
        }

        $schoolClassIds = $scope['school_class_ids'];
        $subjectIds = $scope['subject_ids'];
        $hasClassCol = Schema::hasColumn('lms_quizzes', 'school_class_id');
        $hasSubjectCol = Schema::hasColumn('lms_quizzes', 'subject_id');
        $hasStatusCol = Schema::hasColumn('lms_quizzes', 'status');
        $hasCreatedByCol = Schema::hasColumn('lms_quizzes', 'created_by');

        $baseQuery = DB::table('lms_quizzes')
            ->where(static function ($q) use ($user, $schoolClassIds, $subjectIds, $hasClassCol, $hasSubjectCol, $hasCreatedByCol): void {
                $applied = false;
                if ($hasClassCol && $schoolClassIds !== []) {
                    $q->whereIn('school_class_id', $schoolClassIds);
                    $applied = true;
                }
                if ($hasSubjectCol && $subjectIds !== []) {
                    if ($applied) {
                        $q->whereIn('subject_id', $subjectIds);
                    } else {
                        $q->whereIn('subject_id', $subjectIds);
                        $applied = true;
                    }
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
            });

        $totalQuizzes = (clone $baseQuery)->count();
        $publishedCount = $hasStatusCol
            ? (clone $baseQuery)->where('status', 'published')->count()
            : $totalQuizzes;

        $awaitingGradingCount = 0;
        if (Schema::hasTable('lms_quiz_attempts') && Schema::hasColumn('lms_quiz_attempts', 'status')) {
            $quizIds = (clone $baseQuery)->pluck('id')->all();
            if ($quizIds !== []) {
                $awaitingGradingCount = DB::table('lms_quiz_attempts')
                    ->whereIn('lms_quiz_id', $quizIds)
                    ->whereIn('status', ['submitted', 'needs_grading', 'under_review'])
                    ->count();
            }
        }

        $query = clone $baseQuery;
        if ($hasClassCol && $classFilter !== null && in_array($classFilter, $schoolClassIds, true)) {
            $query->where('school_class_id', $classFilter);
        }
        if ($hasSubjectCol && $subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $query->where('subject_id', $subjectFilter);
        }
        if ($hasStatusCol && $statusFilter !== null) {
            $query->where('status', $statusFilter);
        }
        if ($search !== '' && Schema::hasColumn('lms_quizzes', 'title')) {
            $query->where('title', 'like', '%'.$search.'%');
        }

        $paginator = $query->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();

        $items = [];
        foreach ($paginator->items() as $row) {
            /** @var object $row */
            $items[] = [
                'id' => (int) ($row->id ?? 0),
                'title' => (string) ($row->title ?? ''),
                'school_class_id' => isset($row->school_class_id) ? (int) $row->school_class_id : null,
                'subject_id' => isset($row->subject_id) ? (int) $row->subject_id : null,
                'status' => (string) ($row->status ?? 'draft'),
                'max_score' => $row->max_score ?? ($row->total_points ?? null),
                'time_limit_minutes' => isset($row->time_limit_minutes) ? (int) $row->time_limit_minutes : null,
                'due_at' => isset($row->due_at) ? (string) $row->due_at : (isset($row->available_until) ? (string) $row->available_until : null),
            ];
        }

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'school_class_id' => $classFilter,
                'subject_id' => $subjectFilter,
                'status' => $statusFilter,
            ],
            'quizzes' => [
                'data' => $items,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'quizzes_module_ready' => true,
            'summary' => [
                'total_quizzes' => $totalQuizzes,
                'published_count' => $publishedCount,
                'awaiting_grading_count' => $awaitingGradingCount,
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildExaminationsPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $subjectFilter = $request->integer('subject_id') ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;

        $staffProfile = $scope['staff_profile'];
        $subjectIds = $scope['subject_ids'];
        $schoolClassIds = $scope['school_class_ids'];

        $invigilations = $staffProfile !== null
            ? ExamInvigilatorAssignment::query()
                ->with(['exam.subject', 'exam.gradeLevel'])
                ->where('staff_profile_id', $staffProfile->id)
                ->latest('id')
                ->limit(30)
                ->get()
                ->filter(static fn (ExamInvigilatorAssignment $a): bool => $a->exam !== null)
                ->map(static fn (ExamInvigilatorAssignment $a): array => [
                    'id' => $a->id,
                    'exam_id' => $a->exam_id,
                    'exam_code' => $a->exam?->code,
                    'exam_title' => $a->exam?->title,
                    'subject_name' => $a->exam?->subject !== null ? ($a->exam->subject->name_en ?: $a->exam->subject->name_ar) : '',
                    'role' => $a->role,
                    'window_start_at' => $a->exam?->window_start_at?->toIso8601String(),
                    'window_end_at' => $a->exam?->window_end_at?->toIso8601String(),
                    'status' => $a->exam?->status->value,
                ])
                ->values()
                ->all()
            : [];

        $invigilatedExamIds = array_values(array_unique(array_map(
            static fn (array $item): int => (int) $item['exam_id'],
            $invigilations,
        )));

        if ($subjectIds === [] && $invigilatedExamIds === []) {
            return [
                'teacher' => $this->workspaceService->formatTeacherSummary($user, $staffProfile, $scope['teacher_profile']),
                'filters' => [
                    'search' => $search,
                    'subject_id' => $subjectFilter,
                    'status' => $statusFilter,
                ],
                'exams' => $this->workspaceService->emptyPaginator(),
                'invigilations' => $invigilations,
                'summary' => [
                    'total_exams' => 0,
                    'upcoming_exams_count' => 0,
                    'invigilation_duties_count' => count($invigilations),
                ],
                'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
            ];
        }

        $baseQuery = Exam::query()
            ->where(static function (Builder $q) use ($subjectIds, $schoolClassIds, $invigilatedExamIds): void {
                if ($subjectIds !== []) {
                    $q->where(static function (Builder $sub) use ($subjectIds, $schoolClassIds): void {
                        $sub->whereIn('subject_id', $subjectIds);
                        if ($schoolClassIds !== []) {
                            $sub->where(static function (Builder $cls) use ($schoolClassIds): void {
                                $cls->whereDoesntHave('targetClasses')
                                    ->orWhereHas('targetClasses', static fn (Builder $tc): Builder => $tc->whereIn('school_classes.id', $schoolClassIds));
                            });
                        }
                    });
                }
                if ($invigilatedExamIds !== []) {
                    $q->orWhereIn('id', $invigilatedExamIds);
                }
            });

        $totalExams = (clone $baseQuery)->count();
        $upcomingExamsCount = (clone $baseQuery)
            ->whereNotNull('window_start_at')
            ->where('window_start_at', '>=', Carbon::now())
            ->count();

        $query = (clone $baseQuery)
            ->with(['subject', 'gradeLevel', 'examType'])
            ->withCount(['participations', 'attempts']);

        if ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $query->where('subject_id', $subjectFilter);
        }

        if ($statusFilter !== null && ExamLifecycleStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        /** @var LengthAwarePaginator<int, Exam> $paginator */
        $paginator = $query->orderByDesc('window_start_at')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $staffProfile, $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'subject_id' => $subjectFilter,
                'status' => $statusFilter,
            ],
            'exams' => $this->workspaceService->formatPaginator($paginator, static fn (Exam $exam): array => [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'subject_id' => $exam->subject_id,
                'subject_name' => $exam->subject !== null ? ($exam->subject->name_en ?: $exam->subject->name_ar) : '',
                'grade_level_name' => $exam->gradeLevel !== null ? ($exam->gradeLevel->name_en ?: $exam->gradeLevel->name_ar) : '',
                'exam_type_name' => $exam->examType !== null ? ($exam->examType->name_en ?: $exam->examType->name_ar) : null,
                'delivery_mode' => $exam->delivery_mode->value,
                'status' => $exam->status->value,
                'grading_status' => $exam->grading_status->value,
                'max_score' => $exam->max_score,
                'duration_minutes' => $exam->duration_minutes,
                'window_start_at' => $exam->window_start_at?->toIso8601String(),
                'window_end_at' => $exam->window_end_at?->toIso8601String(),
                'participations_count' => (int) ($exam->getAttribute('participations_count') ?? 0),
                'attempts_count' => (int) ($exam->getAttribute('attempts_count') ?? 0),
            ]),
            'invigilations' => $invigilations,
            'summary' => [
                'total_exams' => $totalExams,
                'upcoming_exams_count' => $upcomingExamsCount,
                'invigilation_duties_count' => count($invigilations),
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * Integrated Gradebook reusing Phase 14 assessment scores/readiness.
     * NEVER allows independent final result publication (`can_publish_final_results` is always false).
     *
     * @return array<string, mixed>
     */
    public function buildGradebookPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $classFilter = $request->integer('school_class_id') ?: null;
        $subjectFilter = $request->integer('subject_id') ?: null;
        $statusFilter = trim($request->string('status')->toString()) ?: null;

        $studentIds = $scope['student_ids'];
        $subjectIds = $scope['subject_ids'];
        $schoolClassIds = $scope['school_class_ids'];

        if ($studentIds === [] || $subjectIds === []) {
            return [
                'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
                'filters' => [
                    'search' => $search,
                    'school_class_id' => $classFilter,
                    'subject_id' => $subjectFilter,
                    'status' => $statusFilter,
                ],
                'scores' => $this->workspaceService->emptyPaginator(),
                'readiness' => [],
                'can_publish_final_results' => false,
                'summary' => [
                    'total_scores' => 0,
                    'draft_count' => 0,
                    'submitted_count' => 0,
                    'approved_count' => 0,
                ],
                'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
            ];
        }

        $baseQuery = StudentAssessmentScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereIn('subject_id', $subjectIds);

        $totalScores = (clone $baseQuery)->count();
        $draftCount = (clone $baseQuery)->where('status', AssessmentScoreStatus::Draft->value)->count();
        $submittedCount = (clone $baseQuery)->where('status', AssessmentScoreStatus::Submitted->value)->count();
        $approvedCount = (clone $baseQuery)->where('status', AssessmentScoreStatus::Approved->value)->count();

        $query = (clone $baseQuery)
            ->with(['student', 'enrollment.schoolClass', 'subject', 'academicTerm', 'gradingComponent']);

        if ($classFilter !== null && in_array($classFilter, $schoolClassIds, true)) {
            $query->whereHas('enrollment', static fn (Builder $q): Builder => $q->where('school_class_id', $classFilter));
        }

        if ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true)) {
            $query->where('subject_id', $subjectFilter);
        }

        if ($statusFilter !== null && AssessmentScoreStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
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

        /** @var LengthAwarePaginator<int, StudentAssessmentScore> $paginator */
        $paginator = $query->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        $readiness = [];
        foreach ($scope['assignments'] as $assignment) {
            $clsId = (int) $assignment->school_class_id;
            $subId = (int) $assignment->subject_id;
            $key = $clsId.'-'.$subId;
            if (isset($readiness[$key])) {
                continue;
            }

            $clsStudentIds = StudentEnrollment::query()
                ->where('school_class_id', $clsId)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $clsDraft = $clsStudentIds !== []
                ? StudentAssessmentScore::query()->whereIn('student_id', $clsStudentIds)->where('subject_id', $subId)->where('status', AssessmentScoreStatus::Draft->value)->count()
                : 0;
            $clsSubmitted = $clsStudentIds !== []
                ? StudentAssessmentScore::query()->whereIn('student_id', $clsStudentIds)->where('subject_id', $subId)->where('status', AssessmentScoreStatus::Submitted->value)->count()
                : 0;
            $clsApproved = $clsStudentIds !== []
                ? StudentAssessmentScore::query()->whereIn('student_id', $clsStudentIds)->where('subject_id', $subId)->where('status', AssessmentScoreStatus::Approved->value)->count()
                : 0;

            $readiness[$key] = [
                'school_class_id' => $clsId,
                'class_name' => $assignment->schoolClass !== null ? ($assignment->schoolClass->name_en ?: $assignment->schoolClass->name_ar) : ('Class #'.$clsId),
                'subject_id' => $subId,
                'subject_name' => $assignment->subject !== null ? ($assignment->subject->name_en ?: $assignment->subject->name_ar) : ('Subject #'.$subId),
                'total_students' => count($clsStudentIds),
                'draft_count' => $clsDraft,
                'submitted_count' => $clsSubmitted,
                'approved_count' => $clsApproved,
            ];
        }

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'school_class_id' => $classFilter,
                'subject_id' => $subjectFilter,
                'status' => $statusFilter,
            ],
            'scores' => $this->workspaceService->formatPaginator($paginator, fn (StudentAssessmentScore $score): array => [
                'id' => $score->id,
                'student_id' => $score->student_id,
                'student_number' => $score->student?->student_number,
                'student_name' => $score->student !== null ? $this->workspaceService->formatStudentName($score->student) : ('Student #'.$score->student_id),
                'class_name' => $score->enrollment?->schoolClass !== null ? ($score->enrollment->schoolClass->name_en ?: $score->enrollment->schoolClass->name_ar) : '',
                'subject_id' => $score->subject_id,
                'subject_name' => $score->subject !== null ? ($score->subject->name_en ?: $score->subject->name_ar) : '',
                'term_name' => $score->academicTerm !== null ? ($score->academicTerm->name_en ?: $score->academicTerm->name_ar) : null,
                'component_name' => $score->gradingComponent !== null ? ($score->gradingComponent->name_en ?: $score->gradingComponent->name_ar) : null,
                'source_type' => $score->source_type->value,
                'score' => $score->score,
                'max_score' => $score->max_score,
                'status' => $score->status->value,
            ]),
            'readiness' => array_values($readiness),
            'can_publish_final_results' => false,
            'summary' => [
                'total_scores' => $totalScores,
                'draft_count' => $draftCount,
                'submitted_count' => $submittedCount,
                'approved_count' => $approvedCount,
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }

    /**
     * Student Progress reusing Phase 12A (LessonProgress, HomeworkSubmission) & Phase 14 (StudentAssessmentScore) metrics.
     *
     * @return array<string, mixed>
     */
    public function buildProgressPayload(User $user, Request $request): array
    {
        $scope = $this->scopeService->resolveScope($user);
        $search = trim($request->string('search')->toString());
        $classFilter = $request->integer('school_class_id') ?: null;
        $subjectFilter = $request->integer('subject_id') ?: null;

        $studentIds = $scope['student_ids'];
        $schoolClassIds = $scope['school_class_ids'];
        $subjectIds = $scope['subject_ids'];

        if ($studentIds === [] || $schoolClassIds === []) {
            return [
                'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
                'filters' => [
                    'search' => $search,
                    'school_class_id' => $classFilter,
                    'subject_id' => $subjectFilter,
                ],
                'students' => $this->workspaceService->emptyPaginator(),
                'summary' => [
                    'total_students' => 0,
                    'avg_assessment_percent' => null,
                    'total_lessons_completed' => 0,
                    'total_homework_submitted' => 0,
                ],
                'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
            ];
        }

        $activeSubjectIds = ($subjectFilter !== null && in_array($subjectFilter, $subjectIds, true))
            ? [$subjectFilter]
            : $subjectIds;

        $query = StudentEnrollment::query()
            ->with(['student', 'schoolClass.gradeLevel'])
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
        $paginator = $query->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();

        $totalLessonsCompleted = LessonProgress::query()
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('completed_at')
            ->count();

        $totalHomeworkSubmitted = $activeSubjectIds !== []
            ? HomeworkSubmission::query()
                ->whereIn('student_id', $studentIds)
                ->whereHas('homework', static fn (Builder $q): Builder => $q->whereIn('subject_id', $activeSubjectIds))
                ->count()
            : 0;

        $overallAvg = $activeSubjectIds !== []
            ? StudentAssessmentScore::query()
                ->whereIn('student_id', $studentIds)
                ->whereIn('subject_id', $activeSubjectIds)
                ->whereNotNull('score')
                ->where('max_score', '>', 0)
                ->selectRaw('AVG((score / max_score) * 100) as avg_pct')
                ->value('avg_pct')
            : null;

        return [
            'teacher' => $this->workspaceService->formatTeacherSummary($user, $scope['staff_profile'], $scope['teacher_profile']),
            'filters' => [
                'search' => $search,
                'school_class_id' => $classFilter,
                'subject_id' => $subjectFilter,
            ],
            'students' => $this->workspaceService->formatPaginator($paginator, function (StudentEnrollment $enrollment) use ($activeSubjectIds, $schoolClassIds): array {
                $sid = (int) $enrollment->student_id;

                $lessonsCompleted = LessonProgress::query()
                    ->where('student_id', $sid)
                    ->whereNotNull('completed_at')
                    ->count();

                $hwSubmitted = $activeSubjectIds !== []
                    ? HomeworkSubmission::query()
                        ->where('student_id', $sid)
                        ->whereHas('homework', static fn (Builder $q): Builder => $q->whereIn('subject_id', $activeSubjectIds))
                        ->count()
                    : 0;

                $hwAvg = $activeSubjectIds !== []
                    ? HomeworkSubmission::query()
                        ->join('homework', 'homework.id', '=', 'homework_submissions.homework_id')
                        ->where('homework_submissions.student_id', $sid)
                        ->whereIn('homework.subject_id', $activeSubjectIds)
                        ->whereNotNull('homework_submissions.earned_score')
                        ->where('homework.max_score', '>', 0)
                        ->selectRaw('AVG((homework_submissions.earned_score / homework.max_score) * 100) as avg_pct')
                        ->value('avg_pct')
                    : null;

                $assessmentAvg = $activeSubjectIds !== []
                    ? StudentAssessmentScore::query()
                        ->where('student_id', $sid)
                        ->whereIn('subject_id', $activeSubjectIds)
                        ->whereNotNull('score')
                        ->where('max_score', '>', 0)
                        ->selectRaw('AVG((score / max_score) * 100) as avg_pct')
                        ->value('avg_pct')
                    : null;

                $attTotal = AttendanceRecord::query()
                    ->where('student_id', $sid)
                    ->whereHas('session', static fn (Builder $q): Builder => $q->whereIn('school_class_id', $schoolClassIds))
                    ->count();
                $attPresent = $attTotal > 0
                    ? AttendanceRecord::query()
                        ->where('student_id', $sid)
                        ->whereIn('recorded_status', [RecordedStatus::Present->value, RecordedStatus::Late->value])
                        ->whereHas('session', static fn (Builder $q): Builder => $q->whereIn('school_class_id', $schoolClassIds))
                        ->count()
                    : 0;

                return [
                    'student_id' => $sid,
                    'student_number' => $enrollment->student?->student_number,
                    'full_name' => $enrollment->student !== null ? $this->workspaceService->formatStudentName($enrollment->student) : ('Student #'.$sid),
                    'class_name' => $enrollment->schoolClass !== null ? ($enrollment->schoolClass->name_en ?: $enrollment->schoolClass->name_ar) : '',
                    'lessons_completed_count' => $lessonsCompleted,
                    'homework_submitted_count' => $hwSubmitted,
                    'homework_avg_percent' => $hwAvg !== null ? round((float) $hwAvg, 1) : null,
                    'assessment_avg_percent' => $assessmentAvg !== null ? round((float) $assessmentAvg, 1) : null,
                    'attendance_rate_percent' => $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : null,
                ];
            }),
            'summary' => [
                'total_students' => count($studentIds),
                'avg_assessment_percent' => $overallAvg !== null ? round((float) $overallAvg, 1) : null,
                'total_lessons_completed' => $totalLessonsCompleted,
                'total_homework_submitted' => $totalHomeworkSubmitted,
            ],
            'options' => $this->workspaceService->buildOptions($scope['assignments'], $scope['branch_ids']),
        ];
    }
}
