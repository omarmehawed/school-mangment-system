<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Services\TeachingScopeResolver;
use App\Modules\Learning\Enums\CompletionMarkState;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\HomeworkSubmissionFile;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\LearningSetting;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LearningUnit;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Services\HomeworkGradingService;
use App\Modules\Learning\Services\HomeworkService;
use App\Modules\Learning\Services\HtmlSanitizerService;
use App\Modules\Learning\Services\LearningNotificationService;
use App\Modules\Learning\Services\LearningScopeService;
use App\Modules\Learning\Services\LearningSpaceSyncService;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LearningActionController extends Controller
{
    public function __construct(
        private readonly LearningScopeService $scopeService,
        private readonly LearningSpaceSyncService $syncService,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly HomeworkService $homeworkService,
        private readonly HomeworkGradingService $gradingService,
        private readonly LearningNotificationService $notifier,
    ) {}

    public function syncSpaces(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $yearId = $request->integer('academic_year_id') ?: null;
        $created = $this->syncService->syncFromTeachingAssignments($yearId, $user);

        return back()->with('success', "Learning spaces synchronized ({$created} created).");
    }

    public function storeSpace(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $class = SchoolClass::query()->findOrFail((int) $validated['school_class_id']);
        $subject = Subject::query()->findOrFail((int) $validated['subject_id']);

        $this->syncService->ensureSpaceForClassSubjectYear($class, $subject, (int) $validated['academic_year_id'], null, $user);

        return back()->with('success', 'Learning space ready.');
    }

    public function copyContentSet(Request $request, LearningContentSet $contentSet): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'target_academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $this->syncService->copyContentSetToYear($contentSet, (int) $validated['target_academic_year_id'], $user);

        return back()->with('success', 'Content set copied to new academic year as drafts (without duplicating files).');
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'learning_content_set_id' => ['required', 'integer', 'exists:learning_content_sets,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'objectives' => ['nullable', 'string', 'max:2000'],
        ]);

        $set = LearningContentSet::query()->findOrFail((int) $validated['learning_content_set_id']);
        if (! $this->scopeService->canAuthorContentSet($user, $set)) {
            abort(403);
        }

        $nextOrder = (int) LearningUnit::query()->where('learning_content_set_id', $set->id)->max('display_order') + 1;
        LearningUnit::query()->create([
            'learning_content_set_id' => $set->id,
            'title' => trim((string) $validated['title']),
            'description' => $validated['description'] ?? null,
            'objectives' => $validated['objectives'] ?? null,
            'display_order' => $nextOrder,
            'status' => 'published',
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Learning unit created.');
    }

    public function updateUnit(Request $request, LearningUnit $unit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->scopeService->canAuthorContentSet($user, $unit->contentSet)) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'objectives' => ['nullable', 'string', 'max:2000'],
        ]);

        $unit->update([
            'title' => trim((string) $validated['title']),
            'description' => $validated['description'] ?? null,
            'objectives' => $validated['objectives'] ?? null,
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Learning unit updated.');
    }

    public function reorderUnits(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:learning_units,id'],
        ]);

        foreach (array_values($validated['ordered_ids']) as $idx => $id) {
            LearningUnit::query()->whereKey((int) $id)->update(['display_order' => $idx + 1]);
        }

        return back()->with('success', 'Units reordered.');
    }

    public function storeLesson(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'learning_content_set_id' => ['required', 'integer', 'exists:learning_content_sets,id'],
            'learning_unit_id' => ['nullable', 'integer', 'exists:learning_units,id'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string', 'max:2000'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'resource_ids' => ['nullable', 'array'],
            'resource_ids.*' => ['integer', 'exists:learning_resources,id'],
            'space_id' => ['nullable', 'integer', 'exists:learning_spaces,id'],
        ]);

        $set = LearningContentSet::query()->findOrFail((int) $validated['learning_content_set_id']);
        if (! $this->scopeService->canAuthorContentSet($user, $set)) {
            abort(403);
        }

        $nextOrder = (int) Lesson::query()->where('learning_content_set_id', $set->id)->max('display_order') + 1;
        $lesson = Lesson::query()->create([
            'learning_content_set_id' => $set->id,
            'learning_unit_id' => isset($validated['learning_unit_id']) ? (int) $validated['learning_unit_id'] : null,
            'title' => trim((string) $validated['title']),
            'summary' => $validated['summary'] ?? null,
            'body' => $this->sanitizer->sanitize($validated['body'] ?? null),
            'objectives' => $validated['objectives'] ?? null,
            'estimated_minutes' => isset($validated['estimated_minutes']) ? (int) $validated['estimated_minutes'] : null,
            'display_order' => $nextOrder,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        if (! empty($validated['resource_ids'])) {
            $sync = [];
            foreach (array_values($validated['resource_ids']) as $idx => $resId) {
                $sync[(int) $resId] = ['display_order' => $idx + 1];
            }
            $lesson->resources()->sync($sync);
        }

        if (! empty($validated['space_id'])) {
            return redirect()->route('learning.spaces.show', (int) $validated['space_id'])->with('success', 'Lesson saved.');
        }

        return back()->with('success', 'Lesson saved.');
    }

    public function updateLesson(Request $request, Lesson $lesson): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->scopeService->canAuthorContentSet($user, $lesson->contentSet)) {
            abort(403);
        }

        $validated = $request->validate([
            'learning_unit_id' => ['nullable', 'integer', 'exists:learning_units,id'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string', 'max:2000'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'resource_ids' => ['nullable', 'array'],
            'resource_ids.*' => ['integer', 'exists:learning_resources,id'],
        ]);

        $lesson->update([
            'learning_unit_id' => isset($validated['learning_unit_id']) ? (int) $validated['learning_unit_id'] : null,
            'title' => trim((string) $validated['title']),
            'summary' => $validated['summary'] ?? null,
            'body' => $this->sanitizer->sanitize($validated['body'] ?? null),
            'objectives' => $validated['objectives'] ?? null,
            'estimated_minutes' => isset($validated['estimated_minutes']) ? (int) $validated['estimated_minutes'] : null,
            'updated_by' => $user->id,
        ]);

        if (array_key_exists('resource_ids', $validated)) {
            $sync = [];
            foreach (array_values($validated['resource_ids'] ?? []) as $idx => $resId) {
                $sync[(int) $resId] = ['display_order' => $idx + 1];
            }
            $lesson->resources()->sync($sync);
        }

        return back()->with('success', 'Lesson updated across all linked classes.');
    }

    public function reorderLessons(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:lessons,id'],
        ]);

        foreach (array_values($validated['ordered_ids']) as $idx => $id) {
            Lesson::query()->whereKey((int) $id)->update(['display_order' => $idx + 1]);
        }

        return back()->with('success', 'Lessons reordered.');
    }

    /**
     * Publishes or schedules a shared lesson to one or multiple LearningSpaces ("Publish to all my classes").
     */
    public function publishLesson(Request $request, Lesson $lesson): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'publications' => ['required', 'array', 'min:1'],
            'publications.*.learning_space_id' => ['required', 'integer', 'exists:learning_spaces,id'],
            'publications.*.status' => ['required', Rule::enum(PublicationStatus::class)],
            'publications.*.publish_at' => ['nullable', 'date'],
        ]);

        foreach ($validated['publications'] as $item) {
            $space = LearningSpace::query()->findOrFail((int) $item['learning_space_id']);
            if (! $this->scopeService->canAccessSpace($user, $space)) {
                abort(403, 'Unauthorized to publish to one of the selected spaces.');
            }

            $status = PublicationStatus::from((string) $item['status']);
            $existing = LessonPublication::query()
                ->where('learning_space_id', $space->id)
                ->where('lesson_id', $lesson->id)
                ->first();
            $wasPublished = $existing !== null && $existing->status === PublicationStatus::Published;

            LessonPublication::query()->updateOrCreate(
                [
                    'learning_space_id' => $space->id,
                    'lesson_id' => $lesson->id,
                ],
                [
                    'status' => $status,
                    'publish_at' => ! empty($item['publish_at']) ? Carbon::parse((string) $item['publish_at']) : null,
                    'published_by' => $status === PublicationStatus::Published ? $user->id : ($existing?->published_by),
                    'published_at' => $status === PublicationStatus::Published ? ($existing !== null && $existing->published_at !== null ? $existing->published_at : now()) : null,
                ],
            );

            if (! $wasPublished && $status === PublicationStatus::Published) {
                $enrollments = StudentEnrollment::query()
                    ->with('student')
                    ->where('school_class_id', $space->school_class_id)
                    ->where('academic_year_id', $space->academic_year_id)
                    ->where('enrollment_status', 'active')
                    ->get();

                foreach ($enrollments as $enr) {
                    if ($enr->student !== null) {
                        $this->notifier->notifyStudentAndGuardians(
                            $enr->student,
                            'lesson_published',
                            "New lesson published: {$lesson->title}",
                            "تم نشر درس جديد: {$lesson->title}",
                            'Open your learning space to view the lesson.',
                            'افتح مساحة التعلم لعرض الدرس.',
                            false,
                            ['lesson_id' => $lesson->id, 'learning_space_id' => $space->id],
                        );
                    }
                }
            }
        }

        return back()->with('success', 'Lesson publication updated.');
    }

    public function storeResource(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $maxKb = LearningSetting::current()->max_upload_mb * 1024;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'category' => ['nullable', 'string', 'max:40'],
            'type' => ['required', Rule::in(['file', 'external_link'])],
            'external_url' => ['required_if:type,external_link', 'nullable', 'url', 'max:1000'],
            'file' => ['required_if:type,file', 'nullable', 'file', "max:{$maxKb}", 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp,mp4,mp3,zip'],
        ]);

        // LR-2: Enforce Teacher -> TeachingAssignment -> Subject -> AcademicYear -> Branch chain.
        app(TeachingScopeResolver::class)
            ->assertCanManageSubject($user, isset($validated['subject_id']) ? (int) $validated['subject_id'] : null);

        $diskPath = null;
        $originalName = null;
        $mimeType = null;
        $sizeBytes = null;

        if ($validated['type'] === 'file' && $request->hasFile('file')) {
            $file = $request->file('file');
            $safeName = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: 'bin');
            $diskPath = (string) $file->storeAs('private/learning/resources', $safeName, 'local');
            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getMimeType() ?: 'application/octet-stream';
            $sizeBytes = (int) $file->getSize();
        }

        LearningResource::query()->create([
            'owner_id' => $user->id,
            'subject_id' => isset($validated['subject_id']) ? (int) $validated['subject_id'] : null,
            'title' => trim((string) $validated['title']),
            'description' => $validated['description'] ?? null,
            'category' => (string) ($validated['category'] ?? 'general'),
            'type' => (string) $validated['type'],
            'external_url' => $validated['type'] === 'external_link' ? (string) $validated['external_url'] : null,
            'disk' => 'local',
            'disk_path' => $diskPath,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size_bytes' => $sizeBytes,
            'status' => 'active',
        ]);

        return back()->with('success', 'Learning resource added.');
    }

    public function archiveResource(Request $request, LearningResource $resource): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        app(TeachingScopeResolver::class)
            ->assertCanManageSubject($user, $resource->subject_id);

        $resource->update(['status' => 'archived']);

        return back()->with('success', 'Learning resource archived.');
    }

    public function downloadResource(Request $request, LearningResource $resource): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $scope = app(TeachingScopeResolver::class);
        if (
            ! $scope->hasSchoolWideAuthoringScope($user)
            && ! $user->hasAnyRole(['Student', 'Parent'])
            && (int) $resource->owner_id !== (int) $user->id
        ) {
            $scope->assertCanManageSubject($user, $resource->subject_id);
        }

        if ($resource->type !== 'file' || $resource->disk_path === null || ! Storage::disk($resource->disk)->exists($resource->disk_path)) {
            abort(404);
        }

        return Storage::disk($resource->disk)->download($resource->disk_path, $resource->original_name ?? basename($resource->disk_path));
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'type' => ['required', Rule::enum(QuestionType::class)],
            'text' => ['required', 'string', 'max:3000'],
            'default_points' => ['nullable', 'numeric', 'min:0.25', 'max:100'],
            'exact_match_answer' => ['nullable', 'string', 'max:500'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'options' => ['nullable', 'array'],
            'options.*.text' => ['required_with:options', 'string', 'max:1000'],
            'options.*.is_correct' => ['nullable', 'boolean'],
        ]);

        DB::transaction(static function () use ($validated, $user): void {
            $question = Question::query()->create([
                'subject_id' => (int) $validated['subject_id'],
                'type' => QuestionType::from((string) $validated['type']),
                'text' => trim((string) $validated['text']),
                'default_points' => (float) ($validated['default_points'] ?? 1.0),
                'exact_match_answer' => $validated['exact_match_answer'] ?? null,
                'explanation' => $validated['explanation'] ?? null,
                'created_by' => $user->id,
                'status' => 'active',
            ]);

            foreach (array_values($validated['options'] ?? []) as $idx => $opt) {
                QuestionOption::query()->create([
                    'question_id' => $question->id,
                    'text' => trim((string) $opt['text']),
                    'is_correct' => (bool) ($opt['is_correct'] ?? false),
                    'display_order' => $idx + 1,
                ]);
            }
        });

        return back()->with('success', 'Shared question created.');
    }

    public function storeHomework(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'learning_space_ids' => ['required', 'array', 'min:1'],
            'learning_space_ids.*' => ['integer', 'exists:learning_spaces,id'],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'submission_type' => ['required', Rule::enum(HomeworkSubmissionType::class)],
            'allow_late' => ['nullable', 'boolean'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:20'],
            'status' => ['nullable', Rule::enum(HomeworkStatus::class)],
            'show_answers_after' => ['nullable', Rule::in(['never', 'after_grading_release', 'after_due_date'])],
            'questions' => ['nullable', 'array'],
            'questions.*.question_id' => ['required_with:questions', 'integer', 'exists:questions,id'],
            'questions.*.points' => ['nullable', 'numeric', 'min:0.25', 'max:100'],
            'attachment_ids' => ['nullable', 'array'],
            'attachment_ids.*' => ['integer', 'exists:learning_resources,id'],
        ]);

        $spaceIds = array_values(array_map('intval', $validated['learning_space_ids']));
        if (count($spaceIds) > 1 && ! $user->can('homework.assign_multiple_classes')) {
            abort(403, 'You do not have permission to assign homework to multiple classes.');
        }

        foreach ($spaceIds as $spId) {
            $space = LearningSpace::query()->findOrFail($spId);
            if (! $this->scopeService->canAccessSpace($user, $space)) {
                abort(403);
            }
        }

        $result = $this->homeworkService->createForSpaces(
            $spaceIds,
            $validated,
            $user,
            $validated['questions'] ?? [],
            array_values(array_map('intval', $validated['attachment_ids'] ?? [])),
        );

        $msg = count($result['homework']).' homework item(s) saved.';
        if ($result['crowding_warnings'] !== []) {
            $msg .= ' Note: Due-date crowding threshold reached for one or more classes.';
        }

        return redirect()->route('learning.index', ['tab' => 'homework'])->with('success', $msg);
    }

    public function updateHomework(Request $request, Homework $homework): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->scopeService->canAccessSpace($user, $homework->learningSpace)) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'allow_late' => ['nullable', 'boolean'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:20'],
            'status' => ['nullable', Rule::enum(HomeworkStatus::class)],
        ]);

        $this->homeworkService->updateHomework($homework, $validated, $user);

        return back()->with('success', 'Homework updated.');
    }

    public function bulkUpdateHomeworkGroup(Request $request, string $groupId): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
        ]);

        $updated = $this->homeworkService->bulkUpdateGroup($groupId, (string) $validated['title'], $validated['instructions'] ?? null);

        return back()->with('success', "Updated {$updated} grouped homework items.");
    }

    public function markCompletion(Request $request, Homework $homework): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->scopeService->canAccessSpace($user, $homework->learningSpace)) {
            abort(403);
        }

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'state' => ['required', Rule::enum(CompletionMarkState::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'points' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $student = Student::query()->findOrFail((int) $validated['student_id']);
        $this->homeworkService->markCompletion(
            $homework,
            $student,
            CompletionMarkState::from((string) $validated['state']),
            $user,
            $validated['note'] ?? null,
            isset($validated['points']) && $validated['points'] !== '' ? (float) $validated['points'] : null,
        );

        return back()->with('success', 'Completion mark saved.');
    }

    public function gradeSubmission(Request $request, HomeworkSubmission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->scopeService->canAccessSpace($user, $submission->homework->learningSpace)) {
            abort(403);
        }

        $validated = $request->validate([
            'earned_score' => ['nullable', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in([SubmissionStatus::Graded->value, SubmissionStatus::Returned->value, SubmissionStatus::ResubmissionRequired->value])],
            'release' => ['nullable', 'boolean'],
        ]);

        $this->gradingService->gradeSubmission(
            $submission,
            $user,
            isset($validated['earned_score']) && $validated['earned_score'] !== '' ? (float) $validated['earned_score'] : null,
            $validated['feedback'] ?? null,
            SubmissionStatus::from((string) $validated['status']),
            (bool) ($validated['release'] ?? false),
        );

        return back()->with('success', 'Submission graded.');
    }

    public function releaseHomeworkGrades(Request $request, Homework $homework): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->scopeService->canAccessSpace($user, $homework->learningSpace)) {
            abort(403);
        }

        $count = $this->gradingService->releaseHomeworkGrades($homework, $user);

        return back()->with('success', "Released grades for {$count} submission(s).");
    }

    public function downloadSubmissionFile(Request $request, HomeworkSubmissionFile $file): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $submission = $file->submission;
        if (! $this->scopeService->canAccessSpace($user, $submission->homework->learningSpace)) {
            abort(403);
        }

        if (! Storage::disk($file->disk)->exists($file->disk_path)) {
            abort(404);
        }

        return Storage::disk($file->disk)->download($file->disk_path, $file->original_name);
    }
}
