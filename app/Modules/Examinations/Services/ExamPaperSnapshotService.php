<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamPaper;
use App\Modules\Examinations\Models\ExamPaperVersion;
use App\Modules\Learning\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages ExamPaper & ExamPaperVersion building from the shared Question bank,
 * random selection by difficulty/tag, point validation/normalization, and immutable frozen snapshots.
 */
final class ExamPaperSnapshotService
{
    public function getOrCreatePaper(Exam $exam, ?User $actor = null): ExamPaper
    {
        return ExamPaper::query()->firstOrCreate(
            ['exam_id' => $exam->id],
            [
                'title' => $exam->title,
                'instructions' => $exam->instructions,
                'current_version_number' => 1,
                'created_by' => $actor?->id,
            ],
        );
    }

    /**
     * @param  list<array{title: string, instructions?: string|null, items: list<array{question_id: int, points?: float|int|null, order?: int}>}>  $sectionsLayout
     */
    public function saveDraftVersion(
        Exam $exam,
        array $sectionsLayout,
        bool $normalizeToMaxScore = true,
        ?string $title = null,
        ?string $instructions = null,
        ?User $actor = null,
    ): ExamPaperVersion {
        $questionIds = [];
        foreach ($sectionsLayout as $section) {
            foreach ($section['items'] as $item) {
                $questionIds[] = (int) $item['question_id'];
            }
        }
        $questionIds = array_values(array_unique($questionIds));

        $questionsById = Question::query()
            ->whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        $normalizedSections = [];
        $totalPoints = 0.0;

        foreach ($sectionsLayout as $sIdx => $section) {
            $items = [];
            foreach ($section['items'] as $iIdx => $item) {
                $qId = (int) $item['question_id'];
                /** @var Question|null $question */
                $question = $questionsById->get($qId);
                if ($question === null) {
                    throw ValidationException::withMessages([
                        'sections' => "Question #{$qId} does not exist.",
                    ]);
                }

                $points = isset($item['points'])
                    ? (float) $item['points']
                    : (float) $question->default_points;

                if ($points <= 0) {
                    throw ValidationException::withMessages([
                        'sections' => "Question #{$qId} must have points greater than 0.",
                    ]);
                }

                $totalPoints += $points;
                $items[] = [
                    'question_id' => $qId,
                    'points' => round($points, 2),
                    'order' => (int) ($item['order'] ?? ($iIdx + 1)),
                ];
            }

            $normalizedSections[] = [
                'order' => $sIdx + 1,
                'title' => trim($section['title']) !== '' ? trim($section['title']) : 'Section '.($sIdx + 1),
                'instructions' => $section['instructions'] ?? null,
                'items' => $items,
            ];
        }

        $maxScore = (float) $exam->max_score;
        if (! $normalizeToMaxScore && $questionIds !== [] && abs($totalPoints - $maxScore) > 0.01) {
            throw ValidationException::withMessages([
                'total_points' => sprintf(
                    'Total paper points (%.2f) must equal exam max_score (%.2f) when normalization is disabled.',
                    $totalPoints,
                    $maxScore,
                ),
            ]);
        }

        return DB::transaction(function () use ($exam, $normalizedSections, $normalizeToMaxScore, $totalPoints, $title, $instructions, $actor): ExamPaperVersion {
            $paper = $this->getOrCreatePaper($exam, $actor);
            if ($title !== null) {
                $paper->title = $title;
            }
            if ($instructions !== null) {
                $paper->instructions = $instructions;
            }

            /** @var ExamPaperVersion|null $latestDraft */
            $latestDraft = ExamPaperVersion::query()
                ->where('exam_id', $exam->id)
                ->where('status', 'draft')
                ->orderByDesc('version_number')
                ->first();

            if ($latestDraft !== null) {
                $latestDraft->sections_layout = ['sections' => $normalizedSections];
                $latestDraft->normalize_to_max_score = $normalizeToMaxScore;
                $latestDraft->total_points = number_format($totalPoints, 2, '.', '');
                $latestDraft->save();
                $paper->save();

                return $latestDraft->refresh();
            }

            $maxVersion = (int) ExamPaperVersion::query()
                ->where('exam_id', $exam->id)
                ->max('version_number');
            $nextVersion = $maxVersion + 1;

            $paper->current_version_number = $nextVersion;
            $paper->save();

            return ExamPaperVersion::query()->create([
                'exam_paper_id' => $paper->id,
                'exam_id' => $exam->id,
                'version_number' => $nextVersion,
                'status' => 'draft',
                'sections_layout' => ['sections' => $normalizedSections],
                'normalize_to_max_score' => $normalizeToMaxScore,
                'total_points' => number_format($totalPoints, 2, '.', ''),
            ]);
        });
    }

    /**
     * Randomly selects questions from the shared question bank with optional per-difficulty or per-tag counts.
     *
     * @param  array{
     *     learning_unit_id?: int|null,
     *     lesson_id?: int|null,
     *     difficulty?: string|null,
     *     tag_ids?: list<int>,
     *     types?: list<string>,
     *     exclude_ids?: list<int>,
     *     count?: int,
     *     difficulty_counts?: array<string, int>,
     *     tag_counts?: array<int|string, int>
     * }  $criteria
     * @return list<array<string, mixed>>
     */
    public function randomPickQuestions(int $subjectId, array $criteria): array
    {
        $excludeIds = array_map('intval', $criteria['exclude_ids'] ?? []);
        $picked = [];
        $pickedIds = $excludeIds;

        $learningUnitId = isset($criteria['learning_unit_id']) ? (int) $criteria['learning_unit_id'] : null;
        $lessonId = isset($criteria['lesson_id']) ? (int) $criteria['lesson_id'] : null;
        $types = $criteria['types'] ?? [];
        $difficulty = $criteria['difficulty'] ?? null;
        $tagIds = $criteria['tag_ids'] ?? [];

        $baseQuery = static function () use ($subjectId, $learningUnitId, $lessonId, $types): Builder {
            return Question::query()
                ->with(['options', 'tags'])
                ->where('subject_id', $subjectId)
                ->where('status', 'active')
                ->when($learningUnitId !== null && $learningUnitId > 0, static fn ($q) => $q->where('learning_unit_id', $learningUnitId))
                ->when($lessonId !== null && $lessonId > 0, static fn ($q) => $q->where('lesson_id', $lessonId))
                ->when($types !== [], static fn ($q) => $q->whereIn('type', $types));
        };

        if (! empty($criteria['difficulty_counts'])) {
            foreach ($criteria['difficulty_counts'] as $difficulty => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }
                $rows = $baseQuery()
                    ->where('difficulty', $difficulty)
                    ->when($pickedIds !== [], static fn ($q) => $q->whereNotIn('id', $pickedIds))
                    ->inRandomOrder()
                    ->limit($qty)
                    ->get();

                foreach ($rows as $q) {
                    $picked[] = $this->formatQuestionPreview($q);
                    $pickedIds[] = $q->id;
                }
            }
        } elseif (! empty($criteria['tag_counts'])) {
            foreach ($criteria['tag_counts'] as $tagId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }
                $rows = $baseQuery()
                    ->whereHas('tags', static fn ($tq) => $tq->where('question_tags.id', (int) $tagId))
                    ->when($pickedIds !== [], static fn ($q) => $q->whereNotIn('id', $pickedIds))
                    ->inRandomOrder()
                    ->limit($qty)
                    ->get();

                foreach ($rows as $q) {
                    $picked[] = $this->formatQuestionPreview($q);
                    $pickedIds[] = $q->id;
                }
            }
        } else {
            $qty = max(1, (int) ($criteria['count'] ?? 10));
            $rows = $baseQuery()
                ->when($difficulty !== null && $difficulty !== '', static fn ($q) => $q->where('difficulty', $difficulty))
                ->when($tagIds !== [], static fn ($q) => $q->whereHas('tags', static fn ($tq) => $tq->whereIn('question_tags.id', array_map('intval', $tagIds))))
                ->when($pickedIds !== [], static fn ($q) => $q->whereNotIn('id', $pickedIds))
                ->inRandomOrder()
                ->limit($qty)
                ->get();

            foreach ($rows as $q) {
                $picked[] = $this->formatQuestionPreview($q);
            }
        }

        return $picked;
    }

    /**
     * Approves a draft paper version and freezes an immutable JSON snapshot of all questions, options, answers, and points.
     */
    public function approveVersion(ExamPaperVersion $version, User $actor): ExamPaperVersion
    {
        if ($version->status === 'approved' && $version->frozen_snapshot !== null) {
            return $version;
        }

        $exam = $version->exam()->firstOrFail();
        $layout = $version->sections_layout ?? [];
        /** @var list<array{order?: int, title?: string, instructions?: string|null, items?: list<array{question_id: int, points: float|int, order?: int}>}> $sections */
        $sections = is_array($layout['sections'] ?? null) ? $layout['sections'] : [];

        $questionIds = [];
        foreach ($sections as $section) {
            foreach ($section['items'] ?? [] as $item) {
                $questionIds[] = (int) $item['question_id'];
            }
        }

        if ($questionIds === []) {
            throw ValidationException::withMessages([
                'sections' => 'Cannot approve an empty exam paper. Add at least one question.',
            ]);
        }

        $questions = Question::query()
            ->with(['options', 'tags'])
            ->whereIn('id', array_values(array_unique($questionIds)))
            ->get()
            ->keyBy('id');

        $frozenSections = [];
        $totalPoints = 0.0;

        foreach ($sections as $sIdx => $section) {
            $frozenItems = [];
            foreach ($section['items'] ?? [] as $iIdx => $item) {
                $qId = (int) $item['question_id'];
                /** @var Question|null $q */
                $q = $questions->get($qId);
                if ($q === null) {
                    throw ValidationException::withMessages([
                        'sections' => "Question #{$qId} was deleted before approval.",
                    ]);
                }

                $pts = round((float) $item['points'], 2);
                $totalPoints += $pts;

                $frozenItems[] = [
                    'order' => (int) ($item['order'] ?? ($iIdx + 1)),
                    'question_id' => $q->id,
                    'type' => $q->type->value,
                    'difficulty' => $q->difficulty->value,
                    'text' => $q->text,
                    'points' => $pts,
                    'exact_match_answer' => $q->exact_match_answer,
                    'explanation' => $q->explanation,
                    'extensible_meta' => $q->extensible_meta,
                    'options' => $q->options->map(static fn ($opt): array => [
                        'id' => $opt->id,
                        'text' => $opt->text,
                        'is_correct' => (bool) $opt->is_correct,
                        'display_order' => (int) $opt->display_order,
                    ])->values()->all(),
                    'tags' => $q->tags->map(static fn ($tag): array => [
                        'id' => $tag->id,
                        'name' => $tag->name,
                    ])->values()->all(),
                ];
            }

            $frozenSections[] = [
                'order' => (int) ($section['order'] ?? ($sIdx + 1)),
                'title' => (string) ($section['title'] ?? 'Section '.($sIdx + 1)),
                'instructions' => $section['instructions'] ?? null,
                'items' => $frozenItems,
            ];
        }

        if (! $version->normalize_to_max_score && abs($totalPoints - (float) $exam->max_score) > 0.01) {
            throw ValidationException::withMessages([
                'total_points' => sprintf(
                    'Total points (%.2f) must equal exam max_score (%.2f) when normalization is disabled.',
                    $totalPoints,
                    (float) $exam->max_score,
                ),
            ]);
        }

        $approvedAt = Carbon::now();

        $snapshot = [
            'exam_id' => $exam->id,
            'exam_code' => $exam->code,
            'exam_title' => $exam->title,
            'version_number' => $version->version_number,
            'max_score' => (float) $exam->max_score,
            'pass_mark' => (float) $exam->pass_mark,
            'duration_minutes' => $exam->duration_minutes,
            'normalize_to_max_score' => $version->normalize_to_max_score,
            'total_points' => round($totalPoints, 2),
            'approved_by' => $actor->id,
            'approved_at' => $approvedAt->toIso8601String(),
            'sections' => $frozenSections,
        ];

        return DB::transaction(function () use ($version, $exam, $totalPoints, $snapshot, $actor, $approvedAt): ExamPaperVersion {
            // Archive any previously approved versions for this exam
            ExamPaperVersion::query()
                ->where('exam_id', $exam->id)
                ->where('id', '!=', $version->id)
                ->where('status', 'approved')
                ->update(['status' => 'archived']);

            $version->total_points = number_format($totalPoints, 2, '.', '');
            $version->frozen_snapshot = $snapshot;
            $version->status = 'approved';
            $version->approved_by = $actor->id;
            $version->approved_at = $approvedAt;
            $version->save();

            return $version->refresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatQuestionPreview(Question $q): array
    {
        return [
            'id' => $q->id,
            'subject_id' => $q->subject_id,
            'learning_unit_id' => $q->learning_unit_id,
            'lesson_id' => $q->lesson_id,
            'type' => $q->type->value,
            'difficulty' => $q->difficulty->value,
            'text' => $q->text,
            'default_points' => (float) $q->default_points,
            'options' => $q->options->map(static fn ($o): array => [
                'id' => $o->id,
                'text' => $o->text,
                'is_correct' => (bool) $o->is_correct,
            ])->values()->all(),
            'tags' => $q->tags->map(static fn ($t): array => [
                'id' => $t->id,
                'name' => $t->name,
            ])->values()->all(),
        ];
    }
}
