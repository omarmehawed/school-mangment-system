<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Models\Role;
use App\Modules\Learning\Enums\QuizStatus;
use App\Modules\Learning\Enums\WarningAction;
use App\Modules\Learning\Models\LmsQuiz;
use App\Modules\Learning\Models\LmsQuizAnswer;
use App\Modules\Learning\Models\LmsQuizAttempt;
use App\Modules\Learning\Models\LmsQuizQuestion;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Services\LearningScopeService;
use App\Modules\Learning\Services\LmsQuizService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\TeachingAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class LmsQuizController extends Controller
{
    public function __construct(
        private readonly LmsQuizService $quizService,
        private readonly LearningScopeService $scopeService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $subjectId = $request->integer('subject_id');

        $query = LmsQuiz::query()
            ->with(['subject', 'branch', 'academicYear', 'targetClasses', 'creator:id,name'])
            ->withCount(['quizQuestions', 'attempts']);

        if (! $this->hasUnrestrictedAccess($user)) {
            $teacherClassIds = $this->teacherAssignedClassIds($user);
            $query->where(static function ($q) use ($user, $teacherClassIds): void {
                $q->where('created_by', $user->id);
                if ($teacherClassIds !== []) {
                    $q->orWhereHas('targetClasses', static fn ($cq) => $cq->whereIn('school_classes.id', $teacherClassIds));
                }
            });
        }

        if ($search !== '') {
            $query->where('title', 'like', "%{$search}%");
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($subjectId > 0) {
            $query->where('subject_id', $subjectId);
        }

        $quizzes = $query
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (LmsQuiz $q): array => [
                'id' => $q->id,
                'title' => $q->title,
                'description' => $q->description,
                'subject_id' => $q->subject_id,
                'subject_name_en' => (string) ($q->subject->name_en ?? ''),
                'subject_name_ar' => (string) ($q->subject->name_ar ?? ''),
                'academic_year_id' => $q->academic_year_id,
                'academic_year_name' => (string) ($q->academicYear->name ?? ''),
                'branch_id' => $q->branch_id,
                'branch_name_en' => (string) ($q->branch->name_en ?? ''),
                'branch_name_ar' => (string) ($q->branch->name_ar ?? ''),
                'target_class_ids' => $q->targetClasses->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all(),
                'target_classes_label' => $q->targetClasses->pluck('name_en')->implode(', '),
                'max_score' => (float) $q->max_score,
                'pass_mark' => (float) $q->pass_mark,
                'duration_minutes' => $q->duration_minutes,
                'available_from' => $q->available_from?->toIso8601String(),
                'available_until' => $q->available_until?->toIso8601String(),
                'max_attempts' => $q->max_attempts,
                'status' => $q->status->value,
                'shuffle_questions' => $q->shuffle_questions,
                'shuffle_options' => $q->shuffle_options,
                'fullscreen_required' => $q->fullscreen_required,
                'copy_paste_restricted' => $q->copy_paste_restricted,
                'warnings_enabled' => $q->warnings_enabled,
                'max_warnings' => $q->max_warnings,
                'warning_action' => $q->warning_action->value,
                'manual_review_flag' => $q->manual_review_flag,
                'grades_published_at' => $q->grades_published_at?->toIso8601String(),
                'questions_count' => (int) ($q->getAttribute('quiz_questions_count') ?? 0),
                'attempts_count' => (int) ($q->getAttribute('attempts_count') ?? 0),
                'created_by_name' => $q->creator?->name,
                'created_at' => $q->created_at?->toIso8601String(),
            ]);

        return Inertia::render('learning/quizzes/index', [
            'quizzes' => $quizzes,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'subject_id' => $subjectId > 0 ? $subjectId : null,
            ],
            'lookups' => [
                'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'academic_years' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name', 'is_current']),
                'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'school_classes' => SchoolClass::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'branch_id']),
                'statuses' => array_map(static fn (QuizStatus $s): string => $s->value, QuizStatus::cases()),
                'warning_actions' => array_map(static fn (WarningAction $a): string => $a->value, WarningAction::cases()),
            ],
        ]);
    }

    public function show(Request $request, LmsQuiz $quiz): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $quiz->load([
            'subject',
            'branch',
            'academicYear',
            'targetClasses',
            'quizQuestions.question.options',
            'attempts.student',
            'attempts.answers',
        ]);

        $availableQuestions = Question::query()
            ->with('options')
            ->where('subject_id', $quiz->subject_id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(static fn (Question $q): array => [
                'id' => $q->id,
                'type' => $q->type->value,
                'difficulty' => $q->difficulty->value,
                'text' => $q->text,
                'default_points' => (float) $q->default_points,
                'exact_match_answer' => $q->exact_match_answer,
                'options' => $q->options->map(static fn (QuestionOption $o): array => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'is_correct' => $o->is_correct,
                    'display_order' => $o->display_order,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        $quizQuestions = $quiz->quizQuestions->map(static fn (LmsQuizQuestion $qq): array => [
            'id' => $qq->id,
            'question_id' => $qq->question_id,
            'display_order' => $qq->display_order,
            'points' => (float) $qq->points,
            'type' => $qq->question !== null ? $qq->question->type->value : 'mcq',
            'difficulty' => $qq->question !== null ? $qq->question->difficulty->value : 'medium',
            'text' => $qq->question !== null ? $qq->question->text : '',
            'exact_match_answer' => $qq->question?->exact_match_answer,
            'explanation' => $qq->question?->explanation,
            'options' => $qq->question !== null
                ? $qq->question->options->map(static fn (QuestionOption $o): array => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'is_correct' => $o->is_correct,
                    'display_order' => $o->display_order,
                ])->values()->all()
                : [],
        ])->values()->all();

        $attempts = $quiz->attempts->sortByDesc('id')->map(static function (LmsQuizAttempt $a): array {
            $student = $a->student;
            $nameEn = $student !== null
                ? trim((string) ($student->first_name_en ?? '').' '.(string) ($student->last_name_en ?? ''))
                : '';
            $nameAr = $student !== null
                ? trim((string) ($student->first_name_ar ?? '').' '.(string) ($student->last_name_ar ?? ''))
                : '';

            return [
                'id' => $a->id,
                'student_id' => $a->student_id,
                'student_number' => (string) ($student->student_number ?? ''),
                'student_name_en' => $nameEn !== '' ? $nameEn : "Student #{$a->student_id}",
                'student_name_ar' => $nameAr !== '' ? $nameAr : ($nameEn !== '' ? $nameEn : "Student #{$a->student_id}"),
                'attempt_number' => $a->attempt_number,
                'status' => $a->status->value,
                'started_at' => $a->started_at?->toIso8601String(),
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'auto_score' => $a->auto_score !== null ? (float) $a->auto_score : null,
                'earned_score' => $a->earned_score !== null ? (float) $a->earned_score : null,
                'warning_count' => $a->warning_count,
                'flagged_for_review' => $a->flagged_for_review,
                'teacher_feedback' => $a->teacher_feedback,
                'graded_at' => $a->graded_at?->toIso8601String(),
                'published_at' => $a->published_at?->toIso8601String(),
                'answers' => $a->answers->map(static fn (LmsQuizAnswer $ans): array => [
                    'id' => $ans->id,
                    'question_id' => $ans->question_id,
                    'selected_option_id' => $ans->selected_option_id,
                    'text_answer' => $ans->text_answer,
                    'answer_payload' => $ans->answer_payload,
                    'is_correct' => $ans->is_correct,
                    'earned_points' => $ans->earned_points !== null ? (float) $ans->earned_points : null,
                    'teacher_feedback' => $ans->teacher_feedback,
                ])->values()->all(),
            ];
        })->values()->all();

        return Inertia::render('learning/quizzes/show', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'subject_id' => $quiz->subject_id,
                'subject_name_en' => (string) ($quiz->subject->name_en ?? ''),
                'subject_name_ar' => (string) ($quiz->subject->name_ar ?? ''),
                'academic_year_id' => $quiz->academic_year_id,
                'branch_id' => $quiz->branch_id,
                'target_class_ids' => $quiz->targetClasses->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all(),
                'max_score' => (float) $quiz->max_score,
                'pass_mark' => (float) $quiz->pass_mark,
                'duration_minutes' => $quiz->duration_minutes,
                'available_from' => $quiz->available_from?->toIso8601String(),
                'available_until' => $quiz->available_until?->toIso8601String(),
                'max_attempts' => $quiz->max_attempts,
                'status' => $quiz->status->value,
                'shuffle_questions' => $quiz->shuffle_questions,
                'shuffle_options' => $quiz->shuffle_options,
                'fullscreen_required' => $quiz->fullscreen_required,
                'copy_paste_restricted' => $quiz->copy_paste_restricted,
                'warnings_enabled' => $quiz->warnings_enabled,
                'max_warnings' => $quiz->max_warnings,
                'warning_action' => $quiz->warning_action->value,
                'manual_review_flag' => $quiz->manual_review_flag,
                'grades_published_at' => $quiz->grades_published_at?->toIso8601String(),
            ],
            'quiz_questions' => $quizQuestions,
            'available_questions' => $availableQuestions,
            'attempts' => $attempts,
            'lookups' => [
                'school_classes' => SchoolClass::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'branch_id']),
                'warning_actions' => array_map(static fn (WarningAction $a): string => $a->value, WarningAction::cases()),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'target_class_ids' => ['sometimes', 'array'],
            'target_class_ids.*' => ['integer', 'exists:school_classes,id'],
            'max_score' => ['sometimes', 'numeric', 'min:1', 'max:1000'],
            'pass_mark' => ['sometimes', 'numeric', 'min:0'],
            'duration_minutes' => ['sometimes', 'integer', 'min:1', 'max:360'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after:available_from'],
            'max_attempts' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'fullscreen_required' => ['sometimes', 'boolean'],
            'copy_paste_restricted' => ['sometimes', 'boolean'],
            'warnings_enabled' => ['sometimes', 'boolean'],
            'max_warnings' => ['sometimes', 'integer', 'min:0', 'max:3'],
            'warning_action' => ['sometimes', Rule::enum(WarningAction::class)],
            'manual_review_flag' => ['sometimes', 'boolean'],
        ]);

        $targetClassIds = isset($validated['target_class_ids']) && is_array($validated['target_class_ids'])
            ? array_values(array_map('intval', $validated['target_class_ids']))
            : [];

        $quiz = $this->quizService->createQuiz($validated, $targetClassIds, $user);

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $quiz->id,
                'title' => $quiz->title,
                'status' => $quiz->status->value,
            ], 201);
        }

        return redirect()->route('learning.quizzes.show', $quiz)->with('status', 'Quiz created.');
    }

    public function update(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'subject_id' => ['sometimes', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['sometimes', 'integer', 'exists:branches,id'],
            'target_class_ids' => ['sometimes', 'array'],
            'target_class_ids.*' => ['integer', 'exists:school_classes,id'],
            'max_score' => ['sometimes', 'numeric', 'min:1', 'max:1000'],
            'pass_mark' => ['sometimes', 'numeric', 'min:0'],
            'duration_minutes' => ['sometimes', 'integer', 'min:1', 'max:360'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date'],
            'max_attempts' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'fullscreen_required' => ['sometimes', 'boolean'],
            'copy_paste_restricted' => ['sometimes', 'boolean'],
            'warnings_enabled' => ['sometimes', 'boolean'],
            'max_warnings' => ['sometimes', 'integer', 'min:0', 'max:3'],
            'warning_action' => ['sometimes', Rule::enum(WarningAction::class)],
            'manual_review_flag' => ['sometimes', 'boolean'],
        ]);

        $targetClassIds = array_key_exists('target_class_ids', $validated) && is_array($validated['target_class_ids'])
            ? array_values(array_map('intval', $validated['target_class_ids']))
            : null;

        $updated = $this->quizService->updateQuiz($quiz, $validated, $targetClassIds);

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $updated->id,
                'title' => $updated->title,
                'status' => $updated->status->value,
            ]);
        }

        return back()->with('status', 'Quiz updated.');
    }

    public function syncQuestions(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'items.*.points' => ['nullable', 'numeric', 'min:0.5', 'max:500'],
            'items.*.display_order' => ['nullable', 'integer', 'min:1'],
        ]);

        /** @var list<array{question_id: int, points?: float|int|null, display_order?: int|null}> $items */
        $items = $validated['items'];
        $updated = $this->quizService->syncQuestions($quiz, $items);

        if ($request->wantsJson()) {
            return response()->json([
                'quiz_id' => $updated->id,
                'questions_count' => $updated->quizQuestions->count(),
                'max_score' => (float) $updated->max_score,
                'manual_review_flag' => $updated->manual_review_flag,
            ]);
        }

        return back()->with('status', 'Quiz questions saved.');
    }

    public function reorderQuestions(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $validated = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ]);

        /** @var list<int> $ids */
        $ids = array_values(array_map('intval', $validated['question_ids']));
        $this->quizService->reorderQuestions($quiz, $ids);

        if ($request->wantsJson()) {
            return response()->json(['reordered' => true]);
        }

        return back()->with('status', 'Questions reordered.');
    }

    public function publish(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $published = $this->quizService->publishQuiz($quiz);

        if ($request->wantsJson()) {
            return response()->json(['id' => $published->id, 'status' => $published->status->value]);
        }

        return back()->with('status', 'Quiz published.');
    }

    public function close(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $closed = $this->quizService->closeQuiz($quiz);

        if ($request->wantsJson()) {
            return response()->json(['id' => $closed->id, 'status' => $closed->status->value]);
        }

        return back()->with('status', 'Quiz closed.');
    }

    public function gradeAttempt(Request $request, LmsQuizAttempt $attempt): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $quiz = $attempt->quiz()->firstOrFail();
        $this->assertCanManageQuiz($user, $quiz);

        $validated = $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'grades.*.earned_points' => ['required', 'numeric', 'min:0'],
            'grades.*.teacher_feedback' => ['nullable', 'string', 'max:2000'],
            'teacher_feedback' => ['nullable', 'string', 'max:2000'],
            'publish' => ['sometimes', 'boolean'],
        ]);

        /** @var list<array{question_id: int, earned_points: float|int, teacher_feedback?: string|null}> $grades */
        $grades = $validated['grades'];

        $graded = $this->quizService->gradeAttempt(
            attempt: $attempt,
            grades: $grades,
            teacherFeedback: isset($validated['teacher_feedback']) ? (string) $validated['teacher_feedback'] : null,
            publish: (bool) ($validated['publish'] ?? false),
            actor: $user,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'attempt_id' => $graded->id,
                'status' => $graded->status->value,
                'earned_score' => $graded->earned_score !== null ? (float) $graded->earned_score : null,
                'published_at' => $graded->published_at?->toIso8601String(),
            ]);
        }

        return back()->with('status', 'Quiz attempt graded.');
    }

    public function publishGrades(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $count = $this->quizService->publishQuizGrades($quiz);

        if ($request->wantsJson()) {
            return response()->json([
                'quiz_id' => $quiz->id,
                'published_attempts_count' => $count,
            ]);
        }

        return back()->with('status', "Published grades for {$count} attempt(s).");
    }

    public function saveAsTemplate(Request $request, LmsQuiz $quiz): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->assertCanManageQuiz($user, $quiz);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'is_shared' => ['sometimes', 'boolean'],
        ]);

        $template = $this->quizService->saveAsTemplate(
            quiz: $quiz,
            actor: $user,
            title: isset($validated['title']) ? (string) $validated['title'] : null,
            isShared: (bool) ($validated['is_shared'] ?? true),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'template_id' => $template->id,
                'title' => $template->title,
                'schema_version' => $template->schema_version,
            ], 201);
        }

        return back()->with('status', 'Quiz saved as reusable template.');
    }

    private function hasUnrestrictedAccess(User $user): bool
    {
        return $user->hasRole(Role::SCHOOL_ADMINISTRATOR)
            || $user->can('learning_spaces.manage')
            || $user->can('learning_content.author_all');
    }

    /**
     * @return list<int>
     */
    private function teacherAssignedClassIds(User $user): array
    {
        $teacherProfile = $this->scopeService->teacherProfileFor($user);
        if ($teacherProfile === null) {
            return [];
        }

        return array_values(
            TeachingAssignment::query()
                ->where('teacher_profile_id', $teacherProfile->id)
                ->where('is_active', true)
                ->pluck('school_class_id')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->all()
        );
    }

    private function assertCanManageQuiz(User $user, LmsQuiz $quiz): void
    {
        if ($this->hasUnrestrictedAccess($user) || $quiz->created_by === $user->id) {
            return;
        }

        $teacherClassIds = $this->teacherAssignedClassIds($user);
        $quizClassIds = $quiz->targetClasses()->pluck('school_classes.id')->map(static fn ($id): int => (int) $id)->all();

        abort_if(array_intersect($teacherClassIds, $quizClassIds) === [], 403, 'You do not have access to this quiz.');
    }
}
