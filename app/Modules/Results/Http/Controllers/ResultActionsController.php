<?php

declare(strict_types=1);

namespace App\Modules\Results\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\Results\Enums\GradeAppealStatus;
use App\Modules\Results\Models\GradeAppeal;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Services\AcademicHistoryService;
use App\Modules\Results\Services\AssessmentScoreCollectionService;
use App\Modules\Results\Services\GradeAppealService;
use App\Modules\Results\Services\ReportCardPdfService;
use App\Modules\Results\Services\ResultCalculationEngine;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ResultActionsController extends Controller
{
    public function __construct(
        private readonly AssessmentScoreCollectionService $scoreService,
        private readonly ResultCalculationEngine $calculationEngine,
        private readonly ReportCardPdfService $reportCardPdfService,
        private readonly GradeAppealService $appealService,
        private readonly AcademicHistoryService $academicHistoryService,
    ) {}

    public function syncScores(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source' => ['required', 'in:homework,exams'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'grading_component_id' => ['required', 'integer', 'exists:grading_components,id'],
            'auto_approve' => ['sometimes', 'boolean'],
        ]);

        $actorId = (int) $request->user()?->id;
        $termId = isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null;
        $autoApprove = (bool) ($validated['auto_approve'] ?? false);

        $summary = $validated['source'] === 'homework'
            ? $this->scoreService->syncHomeworkForClassSubject(
                (int) $validated['school_class_id'],
                (int) $validated['subject_id'],
                (int) $validated['academic_year_id'],
                $termId,
                (int) $validated['grading_component_id'],
                $actorId,
                $autoApprove,
            )
            : $this->scoreService->syncExamsForClassSubject(
                (int) $validated['school_class_id'],
                (int) $validated['subject_id'],
                (int) $validated['academic_year_id'],
                $termId,
                (int) $validated['grading_component_id'],
                $actorId,
                $autoApprove,
            );

        return back()->with('success', "Synced {$summary['synced']} score(s), skipped {$summary['skipped']}.");
    }

    public function storeManualScore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'student_enrollment_id' => ['required', 'integer', 'exists:student_enrollments,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'grading_component_id' => ['required', 'integer', 'exists:grading_components,id'],
            'source_ref' => ['required', 'string', 'max:120'],
            'score' => ['nullable', 'numeric', 'min:0'],
            'max_score' => ['required', 'numeric', 'gt:0'],
            'status' => ['sometimes', 'in:draft,submitted,approved'],
        ]);

        $this->scoreService->recordManualScore(
            studentId: (int) $validated['student_id'],
            enrollmentId: (int) $validated['student_enrollment_id'],
            subjectId: (int) $validated['subject_id'],
            academicYearId: (int) $validated['academic_year_id'],
            academicTermId: isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null,
            gradingComponentId: (int) $validated['grading_component_id'],
            sourceRef: (string) $validated['source_ref'],
            score: isset($validated['score']) ? (float) $validated['score'] : null,
            maxScore: (float) $validated['max_score'],
            actorId: (int) $request->user()?->id,
            status: AssessmentScoreStatus::from((string) ($validated['status'] ?? 'draft')),
        );

        return back()->with('success', 'Manual assessment score saved.');
    }

    public function approveScores(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'score_ids' => ['required', 'array', 'min:1'],
            'score_ids.*' => ['integer', 'exists:student_assessment_scores,id'],
        ]);

        /** @var list<int> $ids */
        $ids = array_map(static fn ($id): int => (int) $id, $validated['score_ids']);
        $count = $this->scoreService->approveScores($ids, (int) $request->user()?->id);

        return back()->with('success', "Approved {$count} assessment score(s).");
    }

    public function calculate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'in:subject,term,annual'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required_if:scope,subject', 'nullable', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['required_if:scope,term', 'nullable', 'integer', 'exists:academic_terms,id'],
            'grading_policy_id' => ['required', 'integer', 'exists:grading_policies,id'],
            'commit' => ['sometimes', 'boolean'],
        ]);

        $policy = GradingPolicy::query()->with(['components', 'scales'])->findOrFail((int) $validated['grading_policy_id']);
        $actorId = (int) $request->user()?->id;
        $commit = (bool) ($validated['commit'] ?? true);

        $rows = match ($validated['scope']) {
            'subject' => $this->calculationEngine->calculateClassSubjectResults(
                (int) $validated['school_class_id'],
                (int) $validated['subject_id'],
                (int) $validated['academic_year_id'],
                isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null,
                $policy,
                $actorId,
                $commit,
            ),
            'term' => $this->calculationEngine->calculateClassTermResults(
                (int) $validated['school_class_id'],
                (int) $validated['academic_year_id'],
                (int) $validated['academic_term_id'],
                $policy,
                $actorId,
                $commit,
            ),
            default => $this->calculationEngine->calculateClassAnnualResults(
                (int) $validated['school_class_id'],
                (int) $validated['academic_year_id'],
                $policy,
                $actorId,
                $commit,
            ),
        };

        if (! $commit || $request->expectsJson()) {
            return response()->json(['preview' => ! $commit, 'rows' => $rows]);
        }

        return back()->with('success', 'Calculated '.count($rows).' result(s).');
    }

    public function moderate(Request $request, string $type, int $id): RedirectResponse
    {
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->calculationEngine->moderate($type, $id, (int) $request->user()?->id, $validated['note'] ?? null);

        return back()->with('success', 'Result marked as reviewed.');
    }

    public function approveResult(Request $request, string $type, int $id): RedirectResponse
    {
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->calculationEngine->approve($type, $id, (int) $request->user()?->id, $validated['note'] ?? null);

        return back()->with('success', 'Result approved.');
    }

    public function publishResult(Request $request, string $type, int $id): RedirectResponse
    {
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->calculationEngine->publish($type, $id, (int) $request->user()?->id, $validated['note'] ?? null);

        return back()->with('success', 'Result published.');
    }

    public function withdrawResult(Request $request, string $type, int $id): RedirectResponse
    {
        $validated = $request->validate(['withdrawn_reason' => ['required', 'string', 'min:3', 'max:500']]);
        $this->calculationEngine->withdraw($type, $id, (int) $request->user()?->id, (string) $validated['withdrawn_reason']);

        return back()->with('success', 'Result withdrawn.');
    }

    public function issueDocument(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'template_id' => ['required', 'integer', 'exists:report_card_templates,id'],
        ]);

        $template = ReportCardTemplate::query()->findOrFail((int) $validated['template_id']);
        $this->reportCardPdfService->issueDocument(
            (int) $validated['student_id'],
            (int) $validated['academic_year_id'],
            isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null,
            $template,
            (int) $request->user()?->id,
        );

        return back()->with('success', 'Academic document issued.');
    }

    public function downloadDocument(IssuedAcademicDocument $document): Response
    {
        return $this->reportCardPdfService->downloadDocumentPdf($document, true);
    }

    public function revokeDocument(Request $request, IssuedAcademicDocument $document): RedirectResponse
    {
        $validated = $request->validate(['revoked_reason' => ['required', 'string', 'min:3', 'max:500']]);
        $this->reportCardPdfService->revokeDocument($document, (int) $request->user()?->id, (string) $validated['revoked_reason']);

        return back()->with('success', 'Document revoked.');
    }

    public function reissueDocument(Request $request, IssuedAcademicDocument $document): RedirectResponse
    {
        $validated = $request->validate(['revoked_reason' => ['required', 'string', 'min:3', 'max:500']]);
        $this->reportCardPdfService->reissueDocument($document, (int) $request->user()?->id, (string) $validated['revoked_reason']);

        return back()->with('success', 'Document reissued.');
    }

    public function queueBatchPdf(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'template_id' => ['required', 'integer', 'exists:report_card_templates,id'],
        ]);

        $this->reportCardPdfService->queueBatchClassReportCards(
            (int) $validated['school_class_id'],
            (int) $validated['academic_year_id'],
            isset($validated['academic_term_id']) ? (int) $validated['academic_term_id'] : null,
            (int) $validated['template_id'],
            (int) $request->user()?->id,
        );

        return back()->with('success', 'Batch report card PDF generation queued.');
    }

    public function submitAppeal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'subject_result_id' => ['required', 'integer', 'exists:subject_results,id'],
            'exam_score_id' => ['nullable', 'integer', 'exists:exam_scores,id'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->appealService->submit(
            (int) $validated['student_id'],
            (int) $validated['subject_result_id'],
            (int) $request->user()?->id,
            (string) $validated['reason'],
            isset($validated['exam_score_id']) ? (int) $validated['exam_score_id'] : null,
        );

        return back()->with('success', 'Grade appeal submitted.');
    }

    public function assignAppeal(Request $request, GradeAppeal $appeal): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to_staff_id' => ['required', 'integer', 'exists:staff_profiles,id'],
        ]);

        $this->appealService->assign($appeal, (int) $validated['assigned_to_staff_id']);

        return back()->with('success', 'Grade appeal assigned for review.');
    }

    public function decideAppeal(Request $request, GradeAppeal $appeal): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => ['required', 'string', 'min:3', 'max:1000'],
            'adjusted_score' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->appealService->decide(
            $appeal,
            GradeAppealStatus::from((string) $validated['decision']),
            (int) $request->user()?->id,
            (string) $validated['decision_note'],
            isset($validated['adjusted_score']) ? (float) $validated['adjusted_score'] : null,
        );

        return back()->with('success', 'Grade appeal decision recorded.');
    }

    public function studentAcademicHistory(Student $student): JsonResponse
    {
        return response()->json($this->academicHistoryService->forStudent($student));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $academicYearId = $request->integer('academic_year_id') ?: null;
        $schoolClassId = $request->integer('school_class_id') ?: null;

        return response()->streamDownload(static function () use ($academicYearId, $schoolClassId): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Student Code', 'Student Name', 'Subject', 'Final Score', 'Max Score', 'Percentage', 'Grade', 'Passed', 'Status']);

            SubjectResult::query()
                ->with(['student', 'subject'])
                ->where('is_current', true)
                ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->when($schoolClassId !== null, static fn ($q) => $q->where('school_class_id', $schoolClassId))
                ->orderBy('student_id')
                ->chunk(200, static function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->student->student_number ?? '',
                            trim(($row->student->first_name_en ?? '').' '.($row->student->last_name_en ?? '')),
                            $row->subject->name_en,
                            $row->final_score,
                            $row->max_score,
                            $row->percentage,
                            $row->grade_label ?? '',
                            $row->passed ? 'Yes' : 'No',
                            $row->status->value,
                        ]);
                    }
                });

            fclose($out);
        }, 'results-export.csv', ['Content-Type' => 'text/csv']);
    }
}
