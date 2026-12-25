<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Modules\Examinations\Models\ExamGradingLog;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\Results\Enums\GradeAppealStatus;
use App\Modules\Results\Models\GradeAppeal;
use App\Modules\Results\Models\StudentAssessmentScore;
use App\Modules\Results\Models\SubjectResult;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fee-free Grade Appeal workflow (Addendum #10).
 *
 * On approval:
 * 1. If `exam_score_id` is linked, writes an append-only correction entry into Phase 13 `exam_grading_logs`
 *    and updates `exam_scores.normalized_score`.
 * 2. Updates matching `student_assessment_scores`.
 * 3. Marks affected results `is_dirty = true`.
 * 4. Recalculates a NEW SubjectResult version (`version + 1`, `is_current = true`).
 */
final class GradeAppealService
{
    public function __construct(
        private readonly AssessmentScoreCollectionService $scoreService,
        private readonly ResultCalculationEngine $calculationEngine,
        private readonly ResultNotificationService $notificationService,
    ) {}

    public function submit(
        int $studentId,
        int $subjectResultId,
        int $requestedByUserId,
        string $reason,
        ?int $examScoreId = null,
        ?string $attachmentPath = null,
    ): GradeAppeal {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Appeal reason is required.',
            ]);
        }

        SubjectResult::query()->findOrFail($subjectResultId);

        return GradeAppeal::query()->create([
            'student_id' => $studentId,
            'subject_result_id' => $subjectResultId,
            'exam_score_id' => $examScoreId,
            'requested_by' => $requestedByUserId,
            'reason' => $reason,
            'attachment_path' => $attachmentPath,
            'status' => GradeAppealStatus::Submitted->value,
        ]);
    }

    public function assign(GradeAppeal $appeal, int $staffProfileId): GradeAppeal
    {
        $appeal->assigned_to_staff_id = $staffProfileId;
        $appeal->status = GradeAppealStatus::UnderReview;
        $appeal->save();

        return $appeal;
    }

    public function decide(
        GradeAppeal $appeal,
        GradeAppealStatus $decision,
        int $deciderUserId,
        string $decisionNote,
        ?float $adjustedScore = null,
    ): GradeAppeal {
        if (! in_array($decision, [GradeAppealStatus::Approved, GradeAppealStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Decision must be approved or rejected.',
            ]);
        }

        return DB::transaction(function () use ($appeal, $decision, $deciderUserId, $decisionNote, $adjustedScore): GradeAppeal {
            $appeal->status = $decision;
            $appeal->decision_note = $decisionNote;
            $appeal->adjusted_score = $adjustedScore !== null ? number_format($adjustedScore, 2, '.', '') : null;
            $appeal->decided_by = $deciderUserId;
            $appeal->decided_at = Carbon::now();
            $appeal->save();

            if ($decision === GradeAppealStatus::Approved && $adjustedScore !== null) {
                $subjectResult = SubjectResult::query()->findOrFail($appeal->subject_result_id);

                // 1. If exam_score_id is linked, write append-only entry to Phase 13 exam_grading_logs
                if ($appeal->exam_score_id !== null) {
                    $examScore = ExamScore::query()->find($appeal->exam_score_id);
                    if ($examScore !== null) {
                        $oldScore = $examScore->normalized_score;
                        $newScoreStr = number_format($adjustedScore, 2, '.', '');

                        ExamGradingLog::query()->create([
                            'exam_score_id' => $examScore->id,
                            'actor_id' => $deciderUserId,
                            'action' => 'grade_appeal_approved',
                            'old_score' => $oldScore,
                            'new_score' => $newScoreStr,
                            'reason' => "Grade Appeal #{$appeal->id}: {$decisionNote}",
                            'created_at' => now(),
                        ]);

                        $examScore->normalized_score = $newScoreStr;
                        $examScore->save();

                        // Update corresponding student_assessment_scores row
                        StudentAssessmentScore::query()
                            ->where('student_id', $subjectResult->student_id)
                            ->where('subject_id', $subjectResult->subject_id)
                            ->where('academic_year_id', $subjectResult->academic_year_id)
                            ->where('source_ref', 'exam_'.$examScore->exam_id)
                            ->update([
                                'score' => $newScoreStr,
                                'status' => AssessmentScoreStatus::Approved->value,
                                'approved_by' => $deciderUserId,
                                'approved_at' => now(),
                            ]);
                    }
                } else {
                    // Update the latest approved assessment score for this student/subject/year
                    $latestScore = StudentAssessmentScore::query()
                        ->where('student_id', $subjectResult->student_id)
                        ->where('subject_id', $subjectResult->subject_id)
                        ->where('academic_year_id', $subjectResult->academic_year_id)
                        ->when($subjectResult->academic_term_id !== null, static fn ($q) => $q->where('academic_term_id', $subjectResult->academic_term_id))
                        ->orderByDesc('id')
                        ->first();

                    if ($latestScore !== null) {
                        $latestScore->score = number_format($adjustedScore, 2, '.', '');
                        $latestScore->status = AssessmentScoreStatus::Approved;
                        $latestScore->approved_by = $deciderUserId;
                        $latestScore->approved_at = Carbon::now();
                        $latestScore->save();
                    }
                }

                // 2. Mark affected results dirty
                $this->scoreService->markAffectedResultsDirty(
                    $subjectResult->student_id,
                    $subjectResult->subject_id,
                    $subjectResult->academic_year_id,
                    $subjectResult->academic_term_id,
                );

                // 3. Recalculate a NEW SubjectResult version (version + 1, is_current = true)
                $this->calculationEngine->recalculateStudentSubjectResult($subjectResult, $deciderUserId);
            }

            $this->notificationService->notifyGradeAppealDecided($appeal);

            return $appeal;
        });
    }
}
