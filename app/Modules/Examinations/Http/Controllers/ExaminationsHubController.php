<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamIncident;
use App\Modules\Examinations\Models\ExamPeriod;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Examinations\Models\QuestionTag;
use App\Modules\Examinations\Services\ExamReportService;
use App\Modules\Examinations\Services\ExamScopeService;
use App\Modules\Learning\Models\LearningUnit;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Question;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\GradingComponent;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ExaminationsHubController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ExamReportService $reportService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->string('tab')->toString() ?: 'overview';
        $search = trim($request->string('search')->toString());
        $reportType = $request->string('report_type')->toString() ?: 'exam_schedule';

        $filters = [
            'tab' => $tab,
            'search' => $search,
            'branch_id' => $request->input('branch_id'),
            'academic_year_id' => $request->input('academic_year_id'),
            'academic_term_id' => $request->input('academic_term_id'),
            'exam_period_id' => $request->input('exam_period_id'),
            'grade_level_id' => $request->input('grade_level_id'),
            'school_class_id' => $request->input('school_class_id'),
            'subject_id' => $request->input('subject_id'),
            'exam_id' => $request->input('exam_id'),
            'status' => $request->input('status'),
            'difficulty' => $request->input('difficulty'),
            'question_type' => $request->input('question_type'),
            'tag_id' => $request->input('tag_id'),
            'report_type' => $reportType,
        ];

        $allowedExamIds = $this->scopeService->accessibleExamIds($user);
        $allowedBranchIds = $this->scopeService->accessibleBranchIds($user);

        // Mini dashboard summary counts
        $examsBase = Exam::query()->when($allowedExamIds !== null, static fn ($q) => $q->whereIn('id', $allowedExamIds));
        $stats = [
            'total_exams' => (clone $examsBase)->count(),
            'scheduled_exams' => (clone $examsBase)->whereIn('status', [ExamLifecycleStatus::Scheduled->value, ExamLifecycleStatus::Ready->value, ExamLifecycleStatus::InProgress->value])->count(),
            'pending_grading_exams' => (clone $examsBase)->whereIn('grading_status', [GradingLifecycleStatus::NotStarted->value, GradingLifecycleStatus::InProgress->value, GradingLifecycleStatus::Moderation->value])->count(),
            'open_incidents' => ExamIncident::query()
                ->when($allowedExamIds !== null, static fn ($q) => $q->whereIn('exam_id', $allowedExamIds))
                ->whereIn('status', ['open', 'under_review'])
                ->count(),
            'question_bank_count' => Question::query()->where('status', 'active')->count(),
            'committees_count' => ExamCommittee::query()
                ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
                ->where('status', 'active')
                ->count(),
        ];

        // 1. Exams (15-row pagination)
        $exams = Exam::query()
            ->with(['examType', 'examPeriod', 'branch', 'academicYear', 'academicTerm', 'subject', 'gradeLevel', 'targetClasses'])
            ->withCount([
                'participations',
                'seatAllocations',
                'scores as graded_scores_count' => static fn ($q) => $q->whereIn('status', [
                    ExamScoreStatus::Graded->value,
                    ExamScoreStatus::Moderated->value,
                    ExamScoreStatus::Approved->value,
                ]),
                'paperVersions as approved_papers_count' => static fn ($q) => $q->where('status', 'approved'),
            ])
            ->when($allowedExamIds !== null, static fn ($q) => $q->whereIn('id', $allowedExamIds))
            ->when(! empty($filters['branch_id']), static fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['academic_year_id']), static fn ($q) => $q->where('academic_year_id', (int) $filters['academic_year_id']))
            ->when(! empty($filters['academic_term_id']), static fn ($q) => $q->where('academic_term_id', (int) $filters['academic_term_id']))
            ->when(! empty($filters['exam_period_id']), static fn ($q) => $q->where('exam_period_id', (int) $filters['exam_period_id']))
            ->when(! empty($filters['grade_level_id']), static fn ($q) => $q->where('grade_level_id', (int) $filters['grade_level_id']))
            ->when(! empty($filters['subject_id']), static fn ($q) => $q->where('subject_id', (int) $filters['subject_id']))
            ->when(! empty($filters['status']), static fn ($q) => $q->where('status', (string) $filters['status']))
            ->when(! empty($filters['school_class_id']), static fn ($q) => $q->whereHas('targetClasses', static fn ($cq) => $cq->where('school_classes.id', (int) $filters['school_class_id'])))
            ->when($search !== '' && in_array($tab, ['overview', 'grading'], true), static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'exams_page')
            ->withQueryString()
            ->through(static fn (Exam $e): array => [
                'id' => $e->id,
                'code' => $e->code,
                'title' => $e->title,
                'exam_type_id' => $e->exam_type_id,
                'exam_type_en' => $e->examType->name_en ?? '',
                'exam_type_ar' => $e->examType->name_ar ?? '',
                'exam_period_id' => $e->exam_period_id,
                'exam_period_en' => $e->examPeriod->name_en ?? '',
                'exam_period_ar' => $e->examPeriod->name_ar ?? '',
                'branch_id' => $e->branch_id,
                'branch_en' => $e->branch->name_en ?? '',
                'branch_ar' => $e->branch->name_ar ?? '',
                'academic_year_id' => $e->academic_year_id,
                'academic_term_id' => $e->academic_term_id,
                'subject_id' => $e->subject_id,
                'subject_en' => $e->subject->name_en ?? '',
                'subject_ar' => $e->subject->name_ar ?? '',
                'grade_level_id' => $e->grade_level_id,
                'grade_en' => $e->gradeLevel->name_en ?? '',
                'grade_ar' => $e->gradeLevel->name_ar ?? '',
                'target_class_ids' => $e->targetClasses->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all(),
                'target_classes_label' => $e->targetClasses->pluck('name_en')->implode(', '),
                'max_score' => (float) $e->max_score,
                'pass_mark' => (float) $e->pass_mark,
                'duration_minutes' => $e->duration_minutes,
                'window_start_at' => $e->window_start_at?->toIso8601String(),
                'window_end_at' => $e->window_end_at?->toIso8601String(),
                'delivery_mode' => $e->delivery_mode->value,
                'attempts_allowed' => $e->attempts_allowed,
                'scoring_rule' => $e->scoring_rule->value,
                'shuffle_questions' => (bool) $e->shuffle_questions,
                'shuffle_options' => (bool) $e->shuffle_options,
                'fullscreen_required' => (bool) $e->fullscreen_required,
                'copy_paste_restricted' => (bool) $e->copy_paste_restricted,
                'warnings_enabled' => (bool) $e->warnings_enabled,
                'max_warnings' => (int) $e->max_warnings,
                'warning_action' => (string) ($e->warning_action ?: 'flag_only'),
                'status' => $e->status->value,
                'grading_status' => $e->grading_status->value,
                'published_at' => $e->published_at?->toIso8601String(),
                'participations_count' => (int) ($e->getAttribute('participations_count') ?? 0),
                'seat_allocations_count' => (int) ($e->getAttribute('seat_allocations_count') ?? 0),
                'graded_scores_count' => (int) ($e->getAttribute('graded_scores_count') ?? 0),
                'has_approved_paper' => ((int) ($e->getAttribute('approved_papers_count') ?? 0)) > 0,
            ]);

        // 2. Exam Types & Periods
        $examTypes = ExamType::query()
            ->with('gradingComponent')
            ->orderBy('name_en')
            ->paginate(15, ['*'], 'types_page')
            ->withQueryString();

        $examPeriods = ExamPeriod::query()
            ->with(['branch', 'academicYear', 'academicTerm', 'gradeLevels'])
            ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
            ->when(! empty($filters['branch_id']), static fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->orderByDesc('start_date')
            ->paginate(15, ['*'], 'periods_page')
            ->withQueryString();

        // 3. Question Bank (15-row pagination)
        $questions = Question::query()
            ->with(['subject', 'learningUnit', 'lesson', 'options', 'tags'])
            ->when(! empty($filters['subject_id']), static fn ($q) => $q->where('subject_id', (int) $filters['subject_id']))
            ->when(! empty($filters['difficulty']), static fn ($q) => $q->where('difficulty', (string) $filters['difficulty']))
            ->when(! empty($filters['question_type']), static fn ($q) => $q->where('type', (string) $filters['question_type']))
            ->when(! empty($filters['tag_id']), static fn ($q) => $q->whereHas('tags', static fn ($tq) => $tq->where('question_tags.id', (int) $filters['tag_id'])))
            ->when($search !== '' && $tab === 'question_bank', static fn ($q) => $q->where('text', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'questions_page')
            ->withQueryString();

        // 4. Committees (15-row pagination)
        $committees = ExamCommittee::query()
            ->with(['branch', 'examPeriod', 'rooms.classroom', 'invigilatorAssignments.staffProfile', 'invigilatorAssignments.replacedByStaff'])
            ->withCount('seatAllocations')
            ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
            ->when(! empty($filters['branch_id']), static fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['exam_period_id']), static fn ($q) => $q->where('exam_period_id', (int) $filters['exam_period_id']))
            ->when($search !== '' && $tab === 'committees', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'committees_page')
            ->withQueryString();

        // 5. Incidents (15-row pagination)
        $incidents = ExamIncident::query()
            ->with(['exam', 'committee', 'student', 'reporter', 'escalatedBehaviorIncident'])
            ->when($allowedExamIds !== null, static fn ($q) => $q->whereIn('exam_id', $allowedExamIds))
            ->when(! empty($filters['exam_id']), static fn ($q) => $q->where('exam_id', (int) $filters['exam_id']))
            ->when($search !== '' && $tab === 'incidents', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('incident_type', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'incidents_page')
            ->withQueryString();

        // 6. Active Report (15-row pagination)
        $reportRows = $this->reportService->paginateReport($reportType, $filters, $allowedExamIds, 15);

        // Reference lookup options for forms & filters
        $lookups = [
            'branches' => Branch::query()
                ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('id', $allowedBranchIds))
                ->orderBy('name_en')
                ->get(['id', 'name_en', 'name_ar']),
            'academic_years' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'academic_terms' => AcademicTerm::query()->orderBy('start_date')->get(['id', 'academic_year_id', 'name_en', 'name_ar']),
            'grade_levels' => GradeLevel::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'school_classes' => SchoolClass::query()
                ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
                ->orderBy('name_en')
                ->get(['id', 'branch_id', 'grade_level_id', 'name_en', 'name_ar']),
            'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'grading_components' => GradingComponent::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'exam_types_all' => ExamType::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'code', 'name_en', 'name_ar', 'retake_allowed']),
            'exam_periods_all' => ExamPeriod::query()
                ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
                ->orderByDesc('start_date')
                ->get(['id', 'branch_id', 'name_en', 'name_ar', 'status']),
            'classrooms' => Classroom::query()
                ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
                ->orderBy('name')
                ->get(['id', 'branch_id', 'name', 'code', 'capacity']),
            'question_tags' => QuestionTag::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'learning_units' => LearningUnit::query()->orderBy('title')->limit(200)->get(['id', 'title']),
            'lessons' => Lesson::query()->orderBy('title')->limit(200)->get(['id', 'learning_unit_id', 'title']),
            'staff_profiles' => StaffProfile::query()
                ->when($allowedBranchIds !== null, static fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
                ->orderBy('first_name_en')
                ->limit(300)
                ->get(['id', 'branch_id', 'employee_number', 'first_name', 'last_name', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'report_types' => ExamReportService::VALID_REPORT_TYPES,
        ];

        $permissions = [
            'can_create' => $user->can('examinations.create'),
            'can_manage' => $user->can('examinations.manage'),
            'can_view_bank' => $user->can('examinations.bank.view'),
            'can_manage_bank' => $user->can('examinations.bank.manage'),
            'can_manage_papers' => $user->can('examinations.papers.manage'),
            'can_approve_papers' => $user->can('examinations.papers.approve'),
            'can_manage_committees' => $user->can('examinations.committees.manage'),
            'can_invigilate' => $user->can('examinations.invigilate'),
            'can_grade' => $user->can('examinations.grading.grade'),
            'can_moderate' => $user->can('examinations.grading.moderate'),
            'can_publish' => $user->can('examinations.publish'),
            'can_manage_incidents' => $user->can('examinations.incidents.manage'),
            'can_view_reports' => $user->can('examinations.reports.view'),
            'can_export_reports' => $user->can('examinations.reports.export'),
        ];

        return Inertia::render('examinations/index', [
            'activeTab' => $tab,
            'filters' => $filters,
            'stats' => $stats,
            'exams' => $exams,
            'examTypes' => $examTypes,
            'examPeriods' => $examPeriods,
            'questions' => $questions,
            'committees' => $committees,
            'incidents' => $incidents,
            'reportRows' => $reportRows,
            'lookups' => $lookups,
            'permissions' => $permissions,
        ]);
    }
}
