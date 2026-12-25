<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamPaperVersion;
use App\Modules\Examinations\Models\QuestionTag;
use App\Modules\Examinations\Services\ExamPaperSnapshotService;
use App\Modules\Examinations\Services\ExamScopeService;
use App\Modules\Learning\Models\LearningUnit;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ExamPaperBuilderController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ExamPaperSnapshotService $paperService,
    ) {}

    public function show(Request $request, Exam $exam): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $exam->load(['examType', 'subject', 'gradeLevel', 'branch']);
        $paper = $this->paperService->getOrCreatePaper($exam, $user);

        $versions = ExamPaperVersion::query()
            ->with('approver:id,name')
            ->where('exam_id', $exam->id)
            ->orderByDesc('version_number')
            ->get();

        $activeVersion = $versions->firstWhere('status', 'draft') ?? $versions->first();

        $bankQuestions = Question::query()
            ->with(['options', 'tags', 'learningUnit:id,title', 'lesson:id,title'])
            ->where('subject_id', $exam->subject_id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return Inertia::render('examinations/paper-builder', [
            'exam' => [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'subject_id' => $exam->subject_id,
                'subject_en' => $exam->subject->name_en ?? '',
                'subject_ar' => $exam->subject->name_ar ?? '',
                'grade_en' => $exam->gradeLevel->name_en ?? '',
                'grade_ar' => $exam->gradeLevel->name_ar ?? '',
                'max_score' => (float) $exam->max_score,
                'pass_mark' => (float) $exam->pass_mark,
                'duration_minutes' => $exam->duration_minutes,
                'status' => $exam->status->value,
            ],
            'paper' => $paper,
            'versions' => $versions,
            'activeVersion' => $activeVersion,
            'bankQuestions' => $bankQuestions,
            'tags' => QuestionTag::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'learningUnits' => LearningUnit::query()->orderBy('title')->limit(200)->get(['id', 'title']),
            'lessons' => Lesson::query()->orderBy('title')->limit(200)->get(['id', 'learning_unit_id', 'title']),
            'permissions' => [
                'can_manage_papers' => $user->can('examinations.papers.manage'),
                'can_approve_papers' => $user->can('examinations.papers.approve'),
            ],
        ]);
    }

    public function save(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'normalize_to_max_score' => ['required', 'boolean'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.title' => ['required', 'string', 'max:255'],
            'sections.*.instructions' => ['nullable', 'string'],
            'sections.*.items' => ['required', 'array'],
            'sections.*.items.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'sections.*.items.*.points' => ['nullable', 'numeric', 'min:0.25', 'max:500'],
            'sections.*.items.*.order' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->paperService->saveDraftVersion(
            $exam,
            $validated['sections'],
            (bool) $validated['normalize_to_max_score'],
            $validated['title'] ?? null,
            $validated['instructions'] ?? null,
            $user,
        );

        return back()->with('success', 'Exam paper draft saved.');
    }

    public function randomPick(Request $request, Exam $exam): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'learning_unit_id' => ['nullable', 'integer'],
            'lesson_id' => ['nullable', 'integer'],
            'difficulty' => ['nullable', 'string'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'types' => ['nullable', 'array'],
            'types.*' => ['string'],
            'exclude_ids' => ['nullable', 'array'],
            'exclude_ids.*' => ['integer'],
            'count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'difficulty_counts' => ['nullable', 'array'],
            'tag_counts' => ['nullable', 'array'],
        ]);

        $picked = $this->paperService->randomPickQuestions($exam->subject_id, $validated);

        return response()->json(['questions' => $picked]);
    }

    public function approve(Request $request, Exam $exam, ExamPaperVersion $version): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);
        abort_unless($version->exam_id === $exam->id, 404);

        $this->paperService->approveVersion($version, $user);

        return back()->with('success', "Exam paper version v{$version->version_number} approved and frozen.");
    }
}
