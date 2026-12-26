<?php

declare(strict_types=1);

namespace App\Modules\Results\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BatchPdfJob;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Results\Enums\GradeAppealStatus;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\GradeAppeal;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\Results\Models\StudentAssessmentScore;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\Results\Services\ResultCalculationEngine;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\GradingComponent;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ResultsHubController extends Controller
{
    public function __construct(
        private readonly ResultCalculationEngine $calculationEngine,
    ) {}

    public function index(Request $request): Response
    {
        $tab = (string) $request->string('tab', 'readiness');
        $search = trim((string) $request->string('search', ''));
        $academicYearId = $request->integer('academic_year_id') ?: null;
        $academicTermId = $request->integer('academic_term_id') ?: null;
        $schoolClassId = $request->integer('school_class_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;
        $status = (string) $request->string('status', '');

        if ($academicYearId === null) {
            $academicYearId = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('id')->value('id');
            $academicYearId = $academicYearId !== null ? (int) $academicYearId : null;
        }

        // Mini dashboard KPIs
        $kpis = [
            'calculated_results' => SubjectResult::query()->where('is_current', true)->when($academicYearId, static fn ($q) => $q->where('academic_year_id', $academicYearId))->count(),
            'published_results' => SubjectResult::query()->where('is_current', true)->where('status', ResultStatus::Published->value)->when($academicYearId, static fn ($q) => $q->where('academic_year_id', $academicYearId))->count(),
            'dirty_results' => SubjectResult::query()->where('is_current', true)->where('is_dirty', true)->when($academicYearId, static fn ($q) => $q->where('academic_year_id', $academicYearId))->count(),
            'issued_documents' => IssuedAcademicDocument::query()->when($academicYearId, static fn ($q) => $q->where('academic_year_id', $academicYearId))->count(),
            'open_appeals' => GradeAppeal::query()->whereIn('status', [GradeAppealStatus::Submitted->value, GradeAppealStatus::UnderReview->value])->count(),
        ];

        $readinessMatrix = $tab === 'readiness'
            ? $this->calculationEngine->readinessMatrix($academicYearId, $academicTermId)
            : [];

        $scores = StudentAssessmentScore::query()
            ->with(['student', 'subject', 'gradingComponent', 'academicTerm'])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->when($subjectId !== null, static fn ($q) => $q->where('subject_id', $subjectId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->whereHas('student', static function ($sq) use ($search): void {
                    $sq->where('first_name_en', 'like', "%{$search}%")
                        ->orWhere('last_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $subjectResults = SubjectResult::query()
            ->with(['student', 'subject', 'schoolClass', 'academicTerm'])
            ->where('is_current', true)
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->when($schoolClassId !== null, static fn ($q) => $q->where('school_class_id', $schoolClassId))
            ->when($subjectId !== null, static fn ($q) => $q->where('subject_id', $subjectId))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->whereHas('student', static function ($sq) use ($search): void {
                    $sq->where('first_name_en', 'like', "%{$search}%")
                        ->orWhere('last_name_en', 'like', "%{$search}%")
                        ->orWhere('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'results_page')
            ->withQueryString();

        $termResults = TermResult::query()
            ->with(['student', 'schoolClass', 'academicTerm'])
            ->where('is_current', true)
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->when($schoolClassId !== null, static fn ($q) => $q->where('school_class_id', $schoolClassId))
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $annualResults = AnnualResult::query()
            ->with(['student', 'schoolClass'])
            ->where('is_current', true)
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($schoolClassId !== null, static fn ($q) => $q->where('school_class_id', $schoolClassId))
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $documents = IssuedAcademicDocument::query()
            ->with(['student', 'template', 'academicYear', 'academicTerm'])
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhereHas('student', static function ($sq) use ($search): void {
                        $sq->where('first_name_en', 'like', "%{$search}%")
                            ->orWhere('last_name_en', 'like', "%{$search}%")
                            ->orWhere('first_name_ar', 'like', "%{$search}%")
                            ->orWhere('last_name_ar', 'like', "%{$search}%");
                    });
            })
            ->orderByDesc('issued_at')
            ->paginate(15, ['*'], 'documents_page')
            ->withQueryString();

        $appeals = GradeAppeal::query()
            ->with(['student', 'subjectResult.subject', 'assignedToStaff'])
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('student', static function ($sq) use ($search): void {
                        $sq->where('first_name_en', 'like', "%{$search}%")
                            ->orWhere('last_name_en', 'like', "%{$search}%")
                            ->orWhere('first_name_ar', 'like', "%{$search}%")
                            ->orWhere('last_name_ar', 'like', "%{$search}%");
                    });
            })
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'appeals_page')
            ->withQueryString();

        $batchPdfJobs = BatchPdfJob::query()
            ->where('job_type', 'report_cards')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return Inertia::render('results/index', [
            'activeTab' => $tab,
            'can_manage_promotion' => $request->user()?->can('promotion.manage') ?? false,
            'filters' => [
                'search' => $search,
                'academic_year_id' => $academicYearId,
                'academic_term_id' => $academicTermId,
                'school_class_id' => $schoolClassId,
                'subject_id' => $subjectId,
                'status' => $status,
            ],
            'kpis' => $kpis,
            'readinessMatrix' => $readinessMatrix,
            'scores' => $scores,
            'subjectResults' => $subjectResults,
            'termResults' => $termResults,
            'annualResults' => $annualResults,
            'documents' => $documents,
            'appeals' => $appeals,
            'templates' => ReportCardTemplate::query()->orderBy('name_en')->get(),
            'batchPdfJobs' => $batchPdfJobs,
            'lookups' => [
                'academicYears' => AcademicYear::query()->orderByDesc('id')->get(['id', 'name_en', 'name_ar', 'is_current']),
                'academicTerms' => AcademicTerm::query()->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))->orderBy('id')->get(['id', 'academic_year_id', 'name_en', 'name_ar']),
                'classes' => SchoolClass::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'grade_level_id']),
                'subjects' => Subject::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
                'gradingPolicies' => GradingPolicy::query()->orderByDesc('version')->get(['id', 'name_en', 'name_ar', 'version', 'is_locked']),
                'gradingComponents' => GradingComponent::query()->orderBy('sort_order')->get(['id', 'grading_policy_id', 'name_en', 'name_ar', 'weight']),
            ],
        ]);
    }
}
