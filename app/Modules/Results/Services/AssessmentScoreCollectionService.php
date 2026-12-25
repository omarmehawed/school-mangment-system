<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Modules\Examinations\Services\ExaminationScoreSummaryService;
use App\Modules\Learning\Services\HomeworkScoreSummaryService;
use App\Modules\Results\Enums\AssessmentScoreSource;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\StudentAssessmentScore;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ingests assessment scores from Homework (Phase 12A), Examinations (Phase 13A),
 * and manual / spreadsheet entry into `student_assessment_scores`.
 *
 * Enforces `sas_unique_source` (never double-counts), ensures only approved scores
 * enter official calculations, and marks affected results `is_dirty = true` when
 * approved scores change.
 */
final class AssessmentScoreCollectionService
{
    public function __construct(
        private readonly HomeworkScoreSummaryService $homeworkSummaryService,
        private readonly ExaminationScoreSummaryService $examSummaryService,
    ) {}

    /**
     * Syncs homework summary scores from Phase 12A for all active students in a class/subject.
     *
     * @return array{synced: int, skipped: int}
     */
    public function syncHomeworkForClassSubject(
        int $schoolClassId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId,
        int $gradingComponentId,
        int $actorId,
        bool $autoApprove = false,
    ): array {
        $enrollments = $this->activeEnrollments($schoolClassId, $academicYearId);
        $synced = 0;
        $skipped = 0;

        $sourceRef = sprintf(
            'hw_class_%d_subj_%d_y%d_t%s',
            $schoolClassId,
            $subjectId,
            $academicYearId,
            $academicTermId !== null ? (string) $academicTermId : 'all',
        );

        DB::transaction(function () use (
            $enrollments,
            $schoolClassId,
            $subjectId,
            $academicYearId,
            $academicTermId,
            $gradingComponentId,
            $actorId,
            $autoApprove,
            $sourceRef,
            &$synced,
            &$skipped,
        ): void {
            foreach ($enrollments as $enrollment) {
                $summary = $this->homeworkSummaryService->forStudentSubject(
                    $enrollment->student_id,
                    $subjectId,
                    $schoolClassId,
                    $academicYearId,
                    $academicTermId,
                );

                if ($summary['max_points'] <= 0.0) {
                    $skipped++;

                    continue;
                }

                $status = $autoApprove ? AssessmentScoreStatus::Approved : AssessmentScoreStatus::Submitted;

                $this->upsertScore(
                    studentId: $enrollment->student_id,
                    enrollmentId: $enrollment->id,
                    subjectId: $subjectId,
                    academicYearId: $academicYearId,
                    academicTermId: $academicTermId,
                    gradingComponentId: $gradingComponentId,
                    sourceType: AssessmentScoreSource::HomeworkSummary,
                    sourceRef: $sourceRef,
                    score: $summary['earned_points'],
                    maxScore: $summary['max_points'],
                    status: $status,
                    actorId: $actorId,
                );

                $synced++;
            }
        });

        return ['synced' => $synced, 'skipped' => $skipped];
    }

    /**
     * Syncs approved exam scores from Phase 13A for all active students in a class/subject.
     * Unapproved exam scores are strictly skipped.
     *
     * @return array{synced: int, skipped: int}
     */
    public function syncExamsForClassSubject(
        int $schoolClassId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId,
        int $gradingComponentId,
        int $actorId,
        bool $autoApprove = true,
    ): array {
        $enrollments = $this->activeEnrollments($schoolClassId, $academicYearId);
        $synced = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $enrollments,
            $subjectId,
            $academicYearId,
            $academicTermId,
            $gradingComponentId,
            $actorId,
            $autoApprove,
            &$synced,
            &$skipped,
        ): void {
            foreach ($enrollments as $enrollment) {
                $summary = $this->examSummaryService->forStudentSubject(
                    $enrollment->student_id,
                    $subjectId,
                    $academicYearId,
                    $academicTermId,
                    $gradingComponentId,
                );

                foreach ($summary['exams'] as $examItem) {
                    if (! $examItem['is_approved'] || $examItem['normalized_score'] === null) {
                        $skipped++;

                        continue;
                    }

                    $sourceRef = 'exam_'.$examItem['exam_id'];
                    $status = $autoApprove ? AssessmentScoreStatus::Approved : AssessmentScoreStatus::Submitted;

                    $this->upsertScore(
                        studentId: $enrollment->student_id,
                        enrollmentId: $enrollment->id,
                        subjectId: $subjectId,
                        academicYearId: $academicYearId,
                        academicTermId: $academicTermId,
                        gradingComponentId: $gradingComponentId,
                        sourceType: AssessmentScoreSource::ExamSummary,
                        sourceRef: $sourceRef,
                        score: $examItem['normalized_score'],
                        maxScore: $examItem['max_score'],
                        status: $status,
                        actorId: $actorId,
                    );

                    $synced++;
                }
            }
        });

        return ['synced' => $synced, 'skipped' => $skipped];
    }

    /**
     * Records or updates a manual assessment score (oral, practical, project, CSV/XLSX import).
     */
    public function recordManualScore(
        int $studentId,
        int $enrollmentId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId,
        int $gradingComponentId,
        string $sourceRef,
        ?float $score,
        float $maxScore,
        int $actorId,
        AssessmentScoreStatus $status = AssessmentScoreStatus::Draft,
    ): StudentAssessmentScore {
        if ($maxScore <= 0.0) {
            throw ValidationException::withMessages([
                'max_score' => 'Maximum score must be greater than zero.',
            ]);
        }

        if ($score !== null && ($score < 0.0 || $score > $maxScore)) {
            throw ValidationException::withMessages([
                'score' => "Score must be between 0 and {$maxScore}.",
            ]);
        }

        return DB::transaction(fn (): StudentAssessmentScore => $this->upsertScore(
            studentId: $studentId,
            enrollmentId: $enrollmentId,
            subjectId: $subjectId,
            academicYearId: $academicYearId,
            academicTermId: $academicTermId,
            gradingComponentId: $gradingComponentId,
            sourceType: AssessmentScoreSource::Manual,
            sourceRef: $sourceRef,
            score: $score,
            maxScore: $maxScore,
            status: $status,
            actorId: $actorId,
        ));
    }

    /**
     * Approves a batch of assessment scores and marks affected results as dirty.
     *
     * @param  list<int>  $scoreIds
     */
    public function approveScores(array $scoreIds, int $approverId): int
    {
        if ($scoreIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($scoreIds, $approverId): int {
            $scores = StudentAssessmentScore::query()
                ->whereIn('id', $scoreIds)
                ->get();

            $approvedCount = 0;
            foreach ($scores as $score) {
                $score->status = AssessmentScoreStatus::Approved;
                $score->approved_by = $approverId;
                $score->approved_at = Carbon::now();
                $score->save();

                $this->markAffectedResultsDirty(
                    $score->student_id,
                    $score->subject_id,
                    $score->academic_year_id,
                    $score->academic_term_id,
                );

                $approvedCount++;
            }

            return $approvedCount;
        });
    }

    /**
     * Marks any current subject, term, and annual results for the student/subject/year/term as dirty.
     */
    public function markAffectedResultsDirty(
        int $studentId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId,
    ): void {
        SubjectResult::query()
            ->where('student_id', $studentId)
            ->where('subject_id', $subjectId)
            ->where('academic_year_id', $academicYearId)
            ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->where('is_current', true)
            ->update(['is_dirty' => true]);

        if ($academicTermId !== null) {
            TermResult::query()
                ->where('student_id', $studentId)
                ->where('academic_year_id', $academicYearId)
                ->where('academic_term_id', $academicTermId)
                ->where('is_current', true)
                ->update(['is_dirty' => true]);
        }

        AnnualResult::query()
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->where('is_current', true)
            ->update(['is_dirty' => true]);
    }

    private function upsertScore(
        int $studentId,
        int $enrollmentId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId,
        int $gradingComponentId,
        AssessmentScoreSource $sourceType,
        string $sourceRef,
        ?float $score,
        float $maxScore,
        AssessmentScoreStatus $status,
        int $actorId,
    ): StudentAssessmentScore {
        $existing = StudentAssessmentScore::query()
            ->where('student_id', $studentId)
            ->where('subject_id', $subjectId)
            ->where('academic_year_id', $academicYearId)
            ->where('academic_term_id', $academicTermId)
            ->where('grading_component_id', $gradingComponentId)
            ->where('source_type', $sourceType->value)
            ->where('source_ref', $sourceRef)
            ->first();

        $wasApproved = $existing !== null && $existing->status === AssessmentScoreStatus::Approved;
        $oldScore = $existing?->score;

        $record = StudentAssessmentScore::query()->updateOrCreate(
            [
                'student_id' => $studentId,
                'subject_id' => $subjectId,
                'academic_year_id' => $academicYearId,
                'academic_term_id' => $academicTermId,
                'grading_component_id' => $gradingComponentId,
                'source_type' => $sourceType->value,
                'source_ref' => $sourceRef,
            ],
            [
                'student_enrollment_id' => $enrollmentId,
                'score' => $score !== null ? number_format($score, 2, '.', '') : null,
                'max_score' => number_format($maxScore, 2, '.', ''),
                'status' => $status->value,
                'entered_by' => $actorId,
                'approved_by' => $status === AssessmentScoreStatus::Approved ? $actorId : $existing?->approved_by,
                'approved_at' => $status === AssessmentScoreStatus::Approved ? now() : $existing?->approved_at,
            ],
        );

        $isNowApproved = $status === AssessmentScoreStatus::Approved;
        $scoreChanged = $oldScore !== $record->score;

        if ($isNowApproved || ($wasApproved && $scoreChanged)) {
            $this->markAffectedResultsDirty($studentId, $subjectId, $academicYearId, $academicTermId);
        }

        return $record;
    }

    /**
     * @return Collection<int, StudentEnrollment>
     */
    private function activeEnrollments(int $schoolClassId, int $academicYearId)
    {
        return StudentEnrollment::query()
            ->where('school_class_id', $schoolClassId)
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->get();
    }
}
