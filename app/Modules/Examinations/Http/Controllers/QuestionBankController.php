<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Services\TeachingScopeResolver;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Examinations\Models\QuestionTag;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class QuestionBankController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim($request->string('search')->toString());

        $questions = Question::query()
            ->with(['subject', 'learningUnit', 'lesson', 'options', 'tags'])
            ->when($request->filled('subject_id'), static fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('learning_unit_id'), static fn ($q) => $q->where('learning_unit_id', $request->integer('learning_unit_id')))
            ->when($request->filled('lesson_id'), static fn ($q) => $q->where('lesson_id', $request->integer('lesson_id')))
            ->when($request->filled('difficulty'), static fn ($q) => $q->where('difficulty', $request->string('difficulty')->toString()))
            ->when($request->filled('type'), static fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('status'), static fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when(! $request->filled('status'), static fn ($q) => $q->where('status', 'active'))
            ->when($request->filled('tag_id'), static fn ($q) => $q->whereHas('tags', static fn ($tq) => $tq->where('question_tags.id', $request->integer('tag_id'))))
            ->when($search !== '', static fn ($q) => $q->where('text', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json($questions);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'learning_unit_id' => ['nullable', 'integer', 'exists:learning_units,id'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'type' => ['required', Rule::in(array_map(static fn (QuestionType $t): string => $t->value, QuestionType::cases()))],
            'difficulty' => ['required', Rule::enum(QuestionDifficulty::class)],
            'text' => ['required', 'string'],
            'default_points' => ['required', 'numeric', 'min:0.25', 'max:500'],
            'exact_match_answer' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
            'extensible_meta' => ['nullable', 'array'],
            'options' => ['sometimes', 'array'],
            'options.*.text' => ['required', 'string'],
            'options.*.is_correct' => ['boolean'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['integer', 'exists:question_tags,id'],
        ]);

        // LR-2: Enforce Teacher -> TeachingAssignment -> Subject chain before creating question.
        app(TeachingScopeResolver::class)
            ->assertCanManageSubject($user, (int) $validated['subject_id']);

        DB::transaction(static function () use ($validated, $user): void {
            $options = $validated['options'] ?? [];
            $tagIds = $validated['tag_ids'] ?? [];
            unset($validated['options'], $validated['tag_ids']);

            $validated['created_by'] = $user->id;
            $validated['status'] = 'active';

            $question = Question::query()->create($validated);

            foreach ($options as $idx => $opt) {
                QuestionOption::query()->create([
                    'question_id' => $question->id,
                    'text' => $opt['text'],
                    'is_correct' => (bool) ($opt['is_correct'] ?? false),
                    'display_order' => $idx + 1,
                ]);
            }

            if ($tagIds !== []) {
                $question->tags()->sync($tagIds);
            }
        });

        return back()->with('success', 'Question added to bank.');
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $scope = app(TeachingScopeResolver::class);
        $scope->assertCanManageSubject($user, $question->subject_id);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'learning_unit_id' => ['nullable', 'integer', 'exists:learning_units,id'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'type' => ['required', Rule::in(array_map(static fn (QuestionType $t): string => $t->value, QuestionType::cases()))],
            'difficulty' => ['required', Rule::enum(QuestionDifficulty::class)],
            'text' => ['required', 'string'],
            'default_points' => ['required', 'numeric', 'min:0.25', 'max:500'],
            'exact_match_answer' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
            'extensible_meta' => ['nullable', 'array'],
            'options' => ['sometimes', 'array'],
            'options.*.text' => ['required', 'string'],
            'options.*.is_correct' => ['boolean'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['integer', 'exists:question_tags,id'],
        ]);

        $scope->assertCanManageSubject($user, (int) $validated['subject_id']);

        DB::transaction(static function () use ($question, $validated): void {
            $options = $validated['options'] ?? null;
            $tagIds = $validated['tag_ids'] ?? null;
            unset($validated['options'], $validated['tag_ids']);

            $question->update($validated);

            if (is_array($options)) {
                $question->options()->delete();
                foreach ($options as $idx => $opt) {
                    QuestionOption::query()->create([
                        'question_id' => $question->id,
                        'text' => $opt['text'],
                        'is_correct' => (bool) ($opt['is_correct'] ?? false),
                        'display_order' => $idx + 1,
                    ]);
                }
            }

            if (is_array($tagIds)) {
                $question->tags()->sync($tagIds);
            }
        });

        return back()->with('success', 'Question updated.');
    }

    public function archive(Request $request, Question $question): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        app(TeachingScopeResolver::class)
            ->assertCanManageSubject($user, $question->subject_id);

        $nextStatus = $question->status === 'archived' ? 'active' : 'archived';
        $question->update(['status' => $nextStatus]);

        return back()->with('success', "Question status set to {$nextStatus}.");
    }

    public function preview(Request $request, Question $question): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        app(TeachingScopeResolver::class)
            ->assertCanManageSubject($user, $question->subject_id);

        $question->load(['subject', 'learningUnit', 'lesson', 'options', 'tags']);

        return response()->json(['question' => $question]);
    }

    public function storeTag(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:question_tags,name'],
        ]);

        $slug = Str::slug((string) $validated['name']);
        if ($slug === '') {
            $slug = 'tag-'.Str::lower(Str::random(6));
        }

        QuestionTag::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
        ]);

        return back()->with('success', 'Question tag created.');
    }
}
