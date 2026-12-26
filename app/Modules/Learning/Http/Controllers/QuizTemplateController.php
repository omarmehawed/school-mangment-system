<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Learning\Models\LmsQuiz;
use App\Modules\Learning\Models\LmsQuizTemplate;
use App\Modules\Learning\Services\LmsQuizService;
use App\Modules\Learning\Services\QuizTemplateExcelService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class QuizTemplateController extends Controller
{
    public function __construct(
        private readonly QuizTemplateExcelService $excelService,
        private readonly LmsQuizService $quizService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $subjectId = $request->integer('subject_id');

        $templates = LmsQuizTemplate::query()
            ->with(['subject', 'branch', 'creator:id,name'])
            ->where(static function ($q) use ($user): void {
                $q->where('is_shared', true)->orWhere('created_by', $user->id);
            })
            ->when($subjectId > 0, static fn ($q) => $q->where('subject_id', $subjectId))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (LmsQuizTemplate $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'description' => $t->description,
                'subject_id' => $t->subject_id,
                'subject_name_en' => (string) ($t->subject->name_en ?? ''),
                'subject_name_ar' => (string) ($t->subject->name_ar ?? ''),
                'branch_id' => $t->branch_id,
                'schema_version' => $t->schema_version,
                'is_shared' => $t->is_shared,
                'questions_count' => is_array($t->questions_snapshot) ? count($t->questions_snapshot) : 0,
                'created_by_name' => $t->creator?->name,
                'created_at' => $t->created_at?->toIso8601String(),
            ]);

        return Inertia::render('learning/quizzes/templates', [
            'templates' => $templates,
            'schema_version' => QuizTemplateExcelService::SCHEMA_VERSION,
            'expected_headers' => QuizTemplateExcelService::HEADERS,
            'lookups' => [
                'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'academic_years' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name', 'is_current']),
                'branches' => Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'school_classes' => SchoolClass::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'branch_id']),
            ],
        ]);
    }

    public function exportQuiz(LmsQuiz $quiz): BinaryFileResponse
    {
        return $this->excelService->exportQuiz($quiz);
    }

    public function exportTemplate(LmsQuizTemplate $template): BinaryFileResponse
    {
        return $this->excelService->exportTemplate($template);
    }

    public function previewImport(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        return response()->json($this->excelService->previewImport($file));
    }

    public function confirmImport(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'target_type' => ['required', Rule::in(['quiz', 'template'])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'target_class_ids' => ['sometimes', 'array'],
            'target_class_ids.*' => ['integer', 'exists:school_classes,id'],
            'duration_minutes' => ['sometimes', 'integer', 'min:1', 'max:360'],
            'is_shared' => ['sometimes', 'boolean'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        /** @var 'quiz'|'template' $targetType */
        $targetType = (string) $validated['target_type'];

        $result = $this->excelService->confirmImport($file, [
            'target_type' => $targetType,
            'title' => (string) $validated['title'],
            'description' => isset($validated['description']) ? (string) $validated['description'] : null,
            'subject_id' => isset($validated['subject_id']) ? (int) $validated['subject_id'] : null,
            'academic_year_id' => isset($validated['academic_year_id']) ? (int) $validated['academic_year_id'] : null,
            'branch_id' => isset($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'target_class_ids' => isset($validated['target_class_ids']) && is_array($validated['target_class_ids'])
                ? array_values(array_map('intval', $validated['target_class_ids']))
                : [],
            'duration_minutes' => isset($validated['duration_minutes']) ? (int) $validated['duration_minutes'] : 30,
            'is_shared' => (bool) ($validated['is_shared'] ?? true),
        ], $user);

        if ($request->wantsJson()) {
            return response()->json([
                'target_type' => $result['target_type'],
                'quiz_id' => isset($result['quiz']) ? $result['quiz']->id : null,
                'template_id' => isset($result['template']) ? $result['template']->id : null,
                'imported_questions' => $result['imported_questions'],
            ], 201);
        }

        if (isset($result['quiz'])) {
            return redirect()
                ->route('learning.quizzes.show', $result['quiz'])
                ->with('status', "Imported {$result['imported_questions']} question(s) into a new draft quiz.");
        }

        return back()->with('status', "Imported {$result['imported_questions']} question(s) into a new reusable template.");
    }

    public function instantiate(Request $request, LmsQuizTemplate $template): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'target_class_ids' => ['sometimes', 'array'],
            'target_class_ids.*' => ['integer', 'exists:school_classes,id'],
        ]);

        $targetClassIds = isset($validated['target_class_ids']) && is_array($validated['target_class_ids'])
            ? array_values(array_map('intval', $validated['target_class_ids']))
            : [];

        $quiz = $this->quizService->instantiateFromTemplate(
            template: $template,
            subjectId: (int) $validated['subject_id'],
            academicYearId: (int) $validated['academic_year_id'],
            branchId: (int) $validated['branch_id'],
            targetClassIds: $targetClassIds,
            actor: $user,
            customTitle: isset($validated['title']) ? (string) $validated['title'] : null,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'quiz_id' => $quiz->id,
                'status' => $quiz->status->value,
            ], 201);
        }

        return redirect()->route('learning.quizzes.show', $quiz)->with('status', 'Independent draft quiz created from template.');
    }
}
