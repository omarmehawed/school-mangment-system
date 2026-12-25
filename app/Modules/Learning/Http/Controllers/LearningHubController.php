<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkCompletionMark;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\LearningSetting;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Services\LearningProgressService;
use App\Modules\Learning\Services\LearningReportService;
use App\Modules\Learning\Services\LearningScopeService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Exports\XlsxExporter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class LearningHubController extends Controller
{
    public function __construct(
        private readonly LearningScopeService $scopeService,
        private readonly LearningProgressService $progressService,
        private readonly LearningReportService $reportService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->string('tab')->toString() ?: 'overview';
        $search = trim($request->string('search')->toString());
        $reportType = $request->string('report_type')->toString() ?: 'homework_completion';
        $submissionFilter = $request->string('submission_filter')->toString() ?: 'pending';

        $allowedSpaceIds = $this->scopeService->accessibleSpaceIds($user);

        // Mini dashboard summary counts
        $spacesBase = LearningSpace::query()
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('id', $allowedSpaceIds));

        $mySpacesCount = (clone $spacesBase)->count();
        $pendingGradingCount = $this->reportService->pendingGradingCount($allowedSpaceIds);
        $overdueHomeworkCount = Homework::query()
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('learning_space_id', $allowedSpaceIds))
            ->where('status', HomeworkStatus::Published->value)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();
        $publishedLessonsCount = LessonPublication::query()
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('learning_space_id', $allowedSpaceIds))
            ->where('status', PublicationStatus::Published->value)
            ->count();

        // Paginated Spaces (15 rows)
        $spaces = LearningSpace::query()
            ->with(['schoolClass.gradeLevel', 'subject', 'academicYear', 'contentSet'])
            ->withCount([
                'lessonPublications as published_lessons_count' => static fn ($q) => $q->where('status', PublicationStatus::Published->value),
                'homework',
            ])
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('id', $allowedSpaceIds))
            ->when($search !== '' && in_array($tab, ['overview', 'spaces', 'progress'], true), static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->whereHas('subject', static fn ($sq) => $sq->where('name_en', 'like', "%{$search}%")->orWhere('name_ar', 'like', "%{$search}%"))
                        ->orWhereHas('schoolClass', static fn ($cq) => $cq->where('name_en', 'like', "%{$search}%")->orWhere('name_ar', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'spaces_page')
            ->withQueryString()
            ->through(static fn (LearningSpace $sp): array => [
                'id' => $sp->id,
                'learning_content_set_id' => $sp->learning_content_set_id,
                'class_name_en' => $sp->schoolClass->name_en ?? '',
                'class_name_ar' => $sp->schoolClass->name_ar ?? '',
                'grade_name_en' => $sp->schoolClass->gradeLevel->name_en ?? '',
                'grade_name_ar' => $sp->schoolClass->gradeLevel->name_ar ?? '',
                'subject_name_en' => $sp->subject->name_en ?? '',
                'subject_name_ar' => $sp->subject->name_ar ?? '',
                'academic_year_en' => $sp->academicYear->name_en ?? '',
                'status' => $sp->status->value,
                'published_lessons_count' => (int) ($sp->published_lessons_count ?? 0),
                'homework_count' => (int) ($sp->homework_count ?? 0),
            ]);

        // All accessible space options for modals (Quick Homework, Manual Space Create)
        $spaceOptions = LearningSpace::query()
            ->with(['schoolClass', 'subject'])
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('id', $allowedSpaceIds))
            ->where('status', 'active')
            ->orderBy('id')
            ->get()
            ->map(static fn (LearningSpace $sp): array => [
                'id' => $sp->id,
                'school_class_id' => $sp->school_class_id,
                'subject_id' => $sp->subject_id,
                'label_en' => ($sp->subject->name_en ?? '').' — '.($sp->schoolClass->name_en ?? ''),
                'label_ar' => ($sp->subject->name_ar ?? '').' — '.($sp->schoolClass->name_ar ?? ''),
            ])
            ->values();

        // Paginated Homework (15 rows)
        $homeworks = Homework::query()
            ->with(['schoolClass', 'subject'])
            ->withCount(['submissions', 'completionMarks'])
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('learning_space_id', $allowedSpaceIds))
            ->when($search !== '' && $tab === 'homework', static fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'hw_page')
            ->withQueryString()
            ->through(static fn (Homework $hw): array => [
                'id' => $hw->id,
                'learning_space_id' => $hw->learning_space_id,
                'homework_group_id' => $hw->homework_group_id,
                'title' => $hw->title,
                'class_name_en' => $hw->schoolClass->name_en ?? '',
                'class_name_ar' => $hw->schoolClass->name_ar ?? '',
                'subject_name_en' => $hw->subject->name_en ?? '',
                'subject_name_ar' => $hw->subject->name_ar ?? '',
                'submission_type' => $hw->submission_type->value,
                'due_at' => $hw->due_at?->format('Y-m-d H:i'),
                'max_score' => $hw->max_score,
                'status' => $hw->status->value,
                'grades_released' => $hw->grades_released_at !== null,
                'submissions_count' => (int) ($hw->submissions_count ?? 0),
                'completion_marks_count' => (int) ($hw->completion_marks_count ?? 0),
            ]);

        // Paginated Submissions for Grading Queue (15 rows)
        $submissions = HomeworkSubmission::query()
            ->with(['homework.schoolClass', 'homework.subject', 'student', 'files'])
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereHas('homework', static fn ($hq) => $hq->whereIn('learning_space_id', $allowedSpaceIds)))
            ->when($submissionFilter === 'pending', static fn ($q) => $q->whereIn('status', [SubmissionStatus::Submitted->value, SubmissionStatus::LateSubmitted->value, SubmissionStatus::UnderReview->value]))
            ->when($submissionFilter === 'late', static fn ($q) => $q->where('is_late', true))
            ->when($submissionFilter === 'graded', static fn ($q) => $q->where('status', SubmissionStatus::Graded->value))
            ->when($search !== '' && $tab === 'grading', static function ($q) use ($search): void {
                $q->whereHas('student', static fn ($sq) => $sq->where('first_name', 'like', "%{$search}%")->orWhere('student_number', 'like', "%{$search}%"));
            })
            ->orderByDesc('submitted_at')
            ->paginate(15, ['*'], 'sub_page')
            ->withQueryString()
            ->through(static fn (HomeworkSubmission $s): array => [
                'id' => $s->id,
                'homework_id' => $s->homework_id,
                'homework_title' => $s->homework->title ?? '',
                'homework_max_score' => $s->homework->max_score,
                'class_name_en' => $s->homework->schoolClass->name_en ?? '',
                'subject_name_en' => $s->homework->subject->name_en ?? '',
                'student_name' => trim(($s->student->first_name ?? '').' '.($s->student->father_full_name ?? '')),
                'student_number' => $s->student->student_number ?? '',
                'attempt_number' => $s->attempt_number,
                'status' => $s->status->value,
                'is_late' => $s->is_late,
                'text_answer' => $s->text_answer,
                'auto_score' => $s->auto_score,
                'earned_score' => $s->earned_score,
                'feedback' => $s->feedback,
                'submitted_at' => $s->submitted_at?->format('Y-m-d H:i'),
                'released_at' => $s->released_at?->format('Y-m-d H:i'),
                'files' => $s->files->map(static fn ($f): array => [
                    'id' => $f->id,
                    'original_name' => $f->original_name,
                    'mime_type' => $f->mime_type,
                    'size_bytes' => $f->size_bytes,
                ])->values()->all(),
            ]);

        // Resources Library (15 rows)
        $resources = LearningResource::query()
            ->with(['subject', 'owner'])
            ->where('status', 'active')
            ->when($search !== '' && $tab === 'resources', static fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'res_page')
            ->withQueryString()
            ->through(static fn (LearningResource $r): array => [
                'id' => $r->id,
                'title' => $r->title,
                'category' => $r->category,
                'type' => $r->type,
                'external_url' => $r->external_url,
                'original_name' => $r->original_name,
                'size_bytes' => $r->size_bytes,
                'subject_name_en' => $r->subject->name_en ?? '',
                'subject_name_ar' => $r->subject->name_ar ?? '',
                'owner_name' => $r->owner->name ?? '',
            ]);

        // Reports (15 rows)
        $reportData = $this->reportService->paginateReport($reportType, $allowedSpaceIds, $tab === 'reports' ? $search : null, 15);

        // Book Homework Completion Grid (selected no_submission homework if any)
        $completionHwId = $request->integer('completion_homework_id');
        $completionGrid = null;
        if ($completionHwId > 0) {
            $hw = Homework::query()->find($completionHwId);
            if ($hw !== null && ($allowedSpaceIds === null || in_array($hw->learning_space_id, $allowedSpaceIds, true))) {
                $enrollments = StudentEnrollment::query()
                    ->with('student')
                    ->where('school_class_id', $hw->school_class_id)
                    ->where('academic_year_id', $hw->academic_year_id)
                    ->where('enrollment_status', 'active')
                    ->get();
                $marks = HomeworkCompletionMark::query()->where('homework_id', $hw->id)->get()->keyBy('student_id');
                $completionGrid = [
                    'homework_id' => $hw->id,
                    'title' => $hw->title,
                    'max_score' => $hw->max_score,
                    'students' => $enrollments->map(static function (StudentEnrollment $enr) use ($marks): array {
                        $m = $marks->get($enr->student_id);

                        return [
                            'student_id' => $enr->student_id,
                            'student_number' => $enr->student->student_number ?? '',
                            'student_name' => trim(($enr->student->first_name ?? '').' '.($enr->student->father_full_name ?? '')),
                            'state' => $m !== null ? $m->state->value : 'not_done',
                            'note' => $m->note ?? '',
                            'points' => $m->points,
                        ];
                    })->values()->all(),
                ];
            }
        }

        return Inertia::render('learning/index', [
            'tab' => $tab,
            'search' => $search,
            'reportType' => $reportType,
            'submissionFilter' => $submissionFilter,
            'summary' => [
                'my_spaces' => $mySpacesCount,
                'pending_grading' => $pendingGradingCount,
                'overdue_homework' => $overdueHomeworkCount,
                'published_lessons' => $publishedLessonsCount,
            ],
            'spaces' => $spaces,
            'spaceOptions' => $spaceOptions,
            'homeworks' => $homeworks,
            'submissions' => $submissions,
            'resources' => $resources,
            'reportData' => $reportData,
            'completionGrid' => $completionGrid,
            'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'classes' => SchoolClass::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'branch_id', 'grade_level_id']),
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name_en', 'name_ar', 'is_current']),
            'settings' => LearningSetting::current(),
            'can' => [
                'syncSpaces' => $user->can('learning_spaces.sync'),
                'manageSpaces' => $user->can('learning_spaces.manage'),
                'authorContent' => $user->can('learning_content.author') || $user->can('learning_content.author_all'),
                'createHomework' => $user->can('homework.create'),
                'assignMultipleClasses' => $user->can('homework.assign_multiple_classes'),
                'markCompletion' => $user->can('homework.mark_completion'),
                'gradeSubmissions' => $user->can('homework_submissions.grade'),
                'releaseGrades' => $user->can('homework_submissions.release'),
                'uploadResources' => $user->can('learning_resources.upload'),
                'exportReports' => $user->can('learning_reports.export'),
            ],
        ]);
    }

    public function showSpace(Request $request, LearningSpace $space): Response
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->scopeService->canAccessSpace($user, $space)) {
            abort(403, 'You are not authorized to access this learning space.');
        }

        $space->load([
            'schoolClass.gradeLevel',
            'subject',
            'academicYear',
            'contentSet.units',
            'contentSet.lessons.updater',
            'contentSet.lessons.resources',
        ]);

        $publications = LessonPublication::query()
            ->where('learning_space_id', $space->id)
            ->get()
            ->keyBy('lesson_id');

        // Sibling spaces sharing the same content set (for "Publish to all my classes" modal)
        $allowedSpaceIds = $this->scopeService->accessibleSpaceIds($user);
        $siblingSpaces = LearningSpace::query()
            ->with('schoolClass')
            ->where('learning_content_set_id', $space->learning_content_set_id)
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('id', $allowedSpaceIds))
            ->get()
            ->map(static fn (LearningSpace $sp): array => [
                'id' => $sp->id,
                'class_name_en' => $sp->schoolClass->name_en ?? '',
                'class_name_ar' => $sp->schoolClass->name_ar ?? '',
            ])
            ->values();

        $enrollments = StudentEnrollment::query()
            ->with('student')
            ->where('school_class_id', $space->school_class_id)
            ->where('academic_year_id', $space->academic_year_id)
            ->where('enrollment_status', 'active')
            ->get();

        $studentsProgress = $enrollments->map(function (StudentEnrollment $enr) use ($space): array {
            $student = $enr->student;
            $prog = $student !== null ? $this->progressService->spaceProgressForStudent($space, $student) : null;

            return [
                'student_id' => $enr->student_id,
                'student_number' => $student->student_number ?? '',
                'student_name' => trim(($student->first_name ?? '').' '.($student->father_full_name ?? '')),
                'progress' => $prog,
            ];
        })->values();

        $homeworks = Homework::query()
            ->where('learning_space_id', $space->id)
            ->withCount(['submissions', 'completionMarks'])
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Homework $hw): array => [
                'id' => $hw->id,
                'title' => $hw->title,
                'submission_type' => $hw->submission_type->value,
                'due_at' => $hw->due_at?->format('Y-m-d H:i'),
                'max_score' => $hw->max_score,
                'status' => $hw->status->value,
                'submissions_count' => (int) ($hw->submissions_count ?? 0),
                'completion_marks_count' => (int) ($hw->completion_marks_count ?? 0),
            ])
            ->values();

        return Inertia::render('learning/space-show', [
            'space' => [
                'id' => $space->id,
                'learning_content_set_id' => $space->learning_content_set_id,
                'class_name_en' => $space->schoolClass->name_en ?? '',
                'class_name_ar' => $space->schoolClass->name_ar ?? '',
                'grade_name_en' => $space->schoolClass->gradeLevel->name_en ?? '',
                'grade_name_ar' => $space->schoolClass->gradeLevel->name_ar ?? '',
                'subject_name_en' => $space->subject->name_en ?? '',
                'subject_name_ar' => $space->subject->name_ar ?? '',
                'academic_year_id' => $space->academic_year_id,
                'academic_year_en' => $space->academicYear->name_en ?? '',
                'status' => $space->status->value,
            ],
            'units' => $space->contentSet->units->map(static fn ($u): array => [
                'id' => $u->id,
                'title' => $u->title,
                'description' => $u->description,
                'display_order' => $u->display_order,
                'status' => $u->status,
            ])->values(),
            'lessons' => $space->contentSet->lessons->map(static function (Lesson $l) use ($publications): array {
                $pub = $publications->get($l->id);

                return [
                    'id' => $l->id,
                    'learning_unit_id' => $l->learning_unit_id,
                    'title' => $l->title,
                    'summary' => $l->summary,
                    'estimated_minutes' => $l->estimated_minutes,
                    'display_order' => $l->display_order,
                    'updated_by_name' => $l->updater->name ?? null,
                    'publication_status' => $pub !== null ? $pub->status->value : PublicationStatus::Draft->value,
                    'publish_at' => $pub?->publish_at?->format('Y-m-d\TH:i'),
                    'resources_count' => $l->resources->count(),
                ];
            })->values(),
            'siblingSpaces' => $siblingSpaces,
            'homeworks' => $homeworks,
            'studentsProgress' => $studentsProgress,
            'academicYears' => AcademicYear::query()->orderByDesc('id')->get(['id', 'name_en', 'name_ar']),
            'can' => [
                'authorContent' => $this->scopeService->canAuthorContentSet($user, $space->contentSet),
                'publishLessons' => $user->can('learning_lessons.publish'),
                'createHomework' => $user->can('homework.create'),
                'copyYear' => $user->can('learning_content.copy_year'),
            ],
        ]);
    }

    public function lessonEditor(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $lessonId = $request->integer('lesson_id');
        $contentSetId = $request->integer('content_set_id');
        $spaceId = $request->integer('space_id');

        $lesson = $lessonId > 0 ? Lesson::query()->with(['resources', 'contentSet.units'])->findOrFail($lessonId) : null;
        $contentSet = $lesson !== null
            ? $lesson->contentSet
            : LearningContentSet::query()->with('units')->findOrFail($contentSetId);

        if (! $this->scopeService->canAuthorContentSet($user, $contentSet)) {
            abort(403, 'You are not authorized to author content for this subject and grade.');
        }

        return Inertia::render('learning/lesson-editor', [
            'spaceId' => $spaceId > 0 ? $spaceId : null,
            'contentSet' => [
                'id' => $contentSet->id,
                'title' => $contentSet->title,
                'subject_id' => $contentSet->subject_id,
                'units' => $contentSet->units->map(static fn ($u): array => [
                    'id' => $u->id,
                    'title' => $u->title,
                ])->values(),
            ],
            'lesson' => $lesson !== null ? [
                'id' => $lesson->id,
                'learning_unit_id' => $lesson->learning_unit_id,
                'title' => $lesson->title,
                'summary' => $lesson->summary ?? '',
                'body' => $lesson->body ?? '',
                'objectives' => $lesson->objectives ?? '',
                'estimated_minutes' => $lesson->estimated_minutes,
                'resource_ids' => $lesson->resources->pluck('id')->all(),
            ] : null,
            'resources' => LearningResource::query()
                ->where('status', 'active')
                ->orderByDesc('id')
                ->limit(100)
                ->get(['id', 'title', 'type', 'category']),
        ]);
    }

    public function homeworkEditor(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $allowedSpaceIds = $this->scopeService->accessibleSpaceIds($user);
        $homeworkId = $request->integer('homework_id');
        $homework = $homeworkId > 0 ? Homework::query()->with(['questions.options', 'attachments'])->findOrFail($homeworkId) : null;

        if ($homework !== null && $allowedSpaceIds !== null && ! in_array($homework->learning_space_id, $allowedSpaceIds, true)) {
            abort(403);
        }

        $spaces = LearningSpace::query()
            ->with(['schoolClass', 'subject'])
            ->when($allowedSpaceIds !== null, static fn ($q) => $q->whereIn('id', $allowedSpaceIds))
            ->where('status', 'active')
            ->get()
            ->map(static fn (LearningSpace $sp): array => [
                'id' => $sp->id,
                'subject_id' => $sp->subject_id,
                'label_en' => ($sp->subject->name_en ?? '').' — '.($sp->schoolClass->name_en ?? ''),
                'label_ar' => ($sp->subject->name_ar ?? '').' — '.($sp->schoolClass->name_ar ?? ''),
            ])
            ->values();

        $questions = Question::query()
            ->with('options')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(static fn (Question $q): array => [
                'id' => $q->id,
                'subject_id' => $q->subject_id,
                'type' => $q->type->value,
                'text' => $q->text,
                'default_points' => $q->default_points,
                'options_count' => $q->options->count(),
            ])
            ->values();

        return Inertia::render('learning/homework-editor', [
            'spaces' => $spaces,
            'defaultSpaceId' => $request->integer('space_id') ?: ($homework !== null ? $homework->learning_space_id : ($spaces->first()['id'] ?? null)),
            'homework' => $homework !== null ? [
                'id' => $homework->id,
                'learning_space_id' => $homework->learning_space_id,
                'title' => $homework->title,
                'instructions' => $homework->instructions ?? '',
                'due_at' => $homework->due_at?->format('Y-m-d\TH:i') ?? '',
                'max_score' => $homework->max_score,
                'submission_type' => $homework->submission_type->value,
                'allow_late' => $homework->allow_late,
                'max_attempts' => $homework->max_attempts,
                'status' => $homework->status->value,
                'show_answers_after' => $homework->show_answers_after,
                'question_ids' => $homework->questions->pluck('id')->all(),
                'attachment_ids' => $homework->attachments->pluck('id')->all(),
            ] : null,
            'questions' => $questions,
            'resources' => LearningResource::query()->where('status', 'active')->orderByDesc('id')->limit(100)->get(['id', 'title', 'type']),
            'canAssignMultiple' => $user->can('homework.assign_multiple_classes'),
        ]);
    }

    public function exportReport(Request $request): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reportType = $request->string('report_type')->toString() ?: 'homework_completion';
        $allowedSpaceIds = $this->scopeService->accessibleSpaceIds($user);

        $export = $this->reportService->exportRows($reportType, $allowedSpaceIds);
        $filename = "learning-report-{$reportType}-".now()->format('Y-m-d').'.xlsx';

        return XlsxExporter::download($filename, "Learning {$reportType}", $export['headers'], $export['rows']);
    }
}
