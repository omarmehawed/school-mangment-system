<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExaminationSetting;
use App\Modules\Examinations\Models\ExamPaperVersion;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Services\ExamGradingService;
use App\Modules\Examinations\Services\ExamModerationService;
use App\Modules\Examinations\Services\ExamScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class ExamGradingController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ExamGradingService $gradingService,
        private readonly ExamModerationService $moderationService,
    ) {}

    public function show(Request $request, Exam $exam): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $exam->load(['examType', 'subject', 'gradeLevel', 'branch']);

        $setting = ExaminationSetting::query()
            ->where('branch_id', $exam->branch_id)
            ->orWhereNull('branch_id')
            ->orderByRaw('branch_id IS NULL')
            ->first();
        $anonymousMode = (bool) ($setting->anonymous_grading_enabled ?? false)
            || $request->boolean('anonymous', false);

        $approvedPaper = ExamPaperVersion::query()
            ->where('exam_id', $exam->id)
            ->where('status', 'approved')
            ->orderByDesc('version_number')
            ->first();

        $questions = [];
        if ($approvedPaper !== null && is_array($approvedPaper->frozen_snapshot)) {
            $sections = is_array($approvedPaper->frozen_snapshot['sections'] ?? null)
                ? $approvedPaper->frozen_snapshot['sections']
                : [];
            foreach ($sections as $section) {
                if (! is_array($section['items'] ?? null)) {
                    continue;
                }
                foreach ($section['items'] as $item) {
                    if (is_array($item)) {
                        $questions[] = [
                            'question_id' => (int) ($item['question_id'] ?? 0),
                            'section_title' => (string) ($section['title'] ?? ''),
                            'type' => (string) ($item['type'] ?? ''),
                            'difficulty' => (string) ($item['difficulty'] ?? ''),
                            'text' => (string) ($item['text'] ?? ''),
                            'points' => (float) ($item['points'] ?? 0),
                        ];
                    }
                }
            }
        }

        $participations = ExamParticipation::query()
            ->with('student')
            ->where('exam_id', $exam->id)
            ->orderBy('student_id')
            ->get()
            ->keyBy('student_id');

        $scores = ExamScore::query()
            ->with(['student', 'questionScores', 'gradingLogs.actor:id,name'])
            ->where('exam_id', $exam->id)
            ->get()
            ->keyBy('student_id');

        $studentIds = $participations->keys()->merge($scores->keys())->unique()->values();
        $canSeeRealIdentity = ! $anonymousMode || $user->can('examinations.grading.moderate') || $user->can('examinations.publish');

        $roster = $studentIds->map(static function (int $studentId) use ($participations, $scores, $canSeeRealIdentity): array {
            /** @var ExamParticipation|null $p */
            $p = $participations->get($studentId);
            /** @var ExamScore|null $s */
            $s = $scores->get($studentId);
            $student = $p->student ?? $s?->student;

            $nameEn = $student !== null ? trim((string) ($student->first_name_en ?? '').' '.(string) ($student->last_name_en ?? '')) : '';
            $nameAr = $student !== null ? trim((string) ($student->first_name_ar ?? '').' '.(string) ($student->last_name_ar ?? '')) : '';

            return [
                'student_id' => $studentId,
                'student_number' => $canSeeRealIdentity ? (string) ($student->student_number ?? '') : null,
                'student_name_en' => $canSeeRealIdentity ? $nameEn : ($s->anonymous_code ?? "ANON-{$studentId}"),
                'student_name_ar' => $canSeeRealIdentity ? ($nameAr !== '' ? $nameAr : $nameEn) : ($s->anonymous_code ?? "ANON-{$studentId}"),
                'anonymous_code' => $s?->anonymous_code,
                'participation_status' => $p?->status->value ?? 'expected',
                'exam_score_id' => $s?->id,
                'raw_score' => $s?->raw_score !== null ? (float) $s->raw_score : null,
                'normalized_score' => $s?->normalized_score !== null ? (float) $s->normalized_score : null,
                'score_status' => $s?->status->value ?? 'draft',
                'question_scores' => $s !== null
                    ? $s->questionScores->map(static fn ($qs): array => [
                        'question_id' => $qs->question_id,
                        'points_awarded' => $qs->points_awarded !== null ? (float) $qs->points_awarded : null,
                        'max_points' => (float) $qs->max_points,
                        'status' => $qs->status->value,
                        'note' => $qs->note,
                    ])->values()->all()
                    : [],
                'recent_logs' => $s !== null
                    ? $s->gradingLogs->sortByDesc('id')->take(5)->map(static fn ($log): array => [
                        'id' => $log->id,
                        'question_id' => $log->question_id,
                        'action' => $log->action,
                        'old_score' => $log->old_score !== null ? (float) $log->old_score : null,
                        'new_score' => $log->new_score !== null ? (float) $log->new_score : null,
                        'reason' => $log->reason,
                        'actor' => $log->actor->name ?? '',
                        'created_at' => $log->created_at?->toIso8601String(),
                    ])->values()->all()
                    : [],
            ];
        })->values();

        return Inertia::render('examinations/grading', [
            'exam' => [
                'id' => $exam->id,
                'code' => $exam->code,
                'title' => $exam->title,
                'subject_en' => $exam->subject->name_en ?? '',
                'subject_ar' => $exam->subject->name_ar ?? '',
                'grade_en' => $exam->gradeLevel->name_en ?? '',
                'grade_ar' => $exam->gradeLevel->name_ar ?? '',
                'max_score' => (float) $exam->max_score,
                'pass_mark' => (float) $exam->pass_mark,
                'attempts_allowed' => $exam->attempts_allowed,
                'scoring_rule' => $exam->scoring_rule->value,
                'status' => $exam->status->value,
                'grading_status' => $exam->grading_status->value,
                'published_at' => $exam->published_at?->toIso8601String(),
            ],
            'anonymousMode' => $anonymousMode,
            'questions' => $questions,
            'roster' => $roster,
            'permissions' => [
                'can_grade' => $user->can('examinations.grading.grade'),
                'can_moderate' => $user->can('examinations.grading.moderate'),
                'can_publish' => $user->can('examinations.publish'),
            ],
        ]);
    }

    public function gradeQuestion(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'points_awarded' => ['required', 'numeric', 'min:0'],
            'max_points' => ['nullable', 'numeric', 'min:0.25'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->gradingService->gradeQuestion(
            $exam,
            (int) $validated['student_id'],
            (int) $validated['question_id'],
            (float) $validated['points_awarded'],
            $user,
            $validated['note'] ?? null,
            isset($validated['max_points']) ? (float) $validated['max_points'] : null,
        );

        return back()->with('success', 'Question score saved.');
    }

    public function autoGrade(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'answers' => ['required', 'array'],
            'attempt_number' => ['sometimes', 'integer', 'min:1'],
        ]);

        $this->gradingService->autoGradeObjectiveAnswers(
            $exam,
            (int) $validated['student_id'],
            $validated['answers'],
            $user,
            (int) ($validated['attempt_number'] ?? 1),
        );

        return back()->with('success', 'Objective answers auto-graded.');
    }

    public function recordOfflineScore(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'raw_score' => ['required', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'attempt_number' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->gradingService->recordOfflineScore(
            $exam,
            (int) $validated['student_id'],
            (float) $validated['raw_score'],
            $user,
            $validated['reason'] ?? null,
            isset($validated['attempt_number']) ? (int) $validated['attempt_number'] : null,
        );

        return back()->with('success', 'Offline score recorded.');
    }

    public function importScores(Request $request, Exam $exam): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
            'commit' => ['sometimes', 'boolean'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $result = $this->gradingService->previewOrImportScores($exam, $file, $request->boolean('commit', false), $user);

        return response()->json($result);
    }

    public function generateAnonymousCodes(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $count = $this->gradingService->ensureAnonymousCodes($exam);

        return back()->with('success', "Generated {$count} anonymous grading codes.");
    }

    public function submitModeration(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        try {
            $this->moderationService->submitForModeration($exam, $user, $request->string('reason')->toString() ?: null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grading_status' => $e->getMessage()]);
        }

        return back()->with('success', 'Exam submitted for moderation.');
    }

    public function moderateScore(Request $request, ExamScore $score): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $score->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'raw_score' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->moderationService->moderateScore($score, (float) $validated['raw_score'], (string) $validated['reason'], $user);

        return back()->with('success', 'Score moderated.');
    }

    public function cancelQuestion(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'mode' => ['required', Rule::in(['cancel_exclude', 'cancel_full_credit', 'correct_key'])],
            'reason' => ['required', 'string', 'max:1000'],
            'override_points' => ['nullable', 'numeric', 'min:0'],
        ]);

        $res = $this->moderationService->cancelOrCorrectQuestion(
            $exam,
            (int) $validated['question_id'],
            (string) $validated['mode'],
            (string) $validated['reason'],
            $user,
            isset($validated['override_points']) ? (float) $validated['override_points'] : null,
        );

        return back()->with('success', "Question updated ({$res['mode']}) — recalculated {$res['affected_students']} student scores.");
    }

    public function approveGrading(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        try {
            $this->moderationService->approveGrading($exam, $user, $request->string('reason')->toString() ?: null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grading_status' => $e->getMessage()]);
        }

        return back()->with('success', 'Exam grading approved.');
    }

    public function publish(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        try {
            $this->moderationService->publishResults($exam, $user, $request->string('reason')->toString() ?: null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grading_status' => $e->getMessage()]);
        }

        return back()->with('success', 'Preliminary exam results published.');
    }

    public function withdraw(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        try {
            $this->moderationService->withdrawResults($exam, $user, (string) $validated['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grading_status' => $e->getMessage()]);
        }

        return back()->with('success', 'Published results withdrawn and returned to moderation.');
    }
}
