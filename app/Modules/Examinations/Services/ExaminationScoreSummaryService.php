<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;

/**
 * Read-only Phase 14 Gradebook / Report Card integration contract.
 * Exposes approved exam scores, normalized scores, participation statuses, and approval states
 * per (student_id, subject_id, academic_year_id, academic_term_id, ?grading_component_id).
 */
final class ExaminationScoreSummaryService
{
    /**
     * @return array{
     *     student_id: int,
     *     subject_id: int,
     *     academic_year_id: int,
     *     academic_term_id: int|null,
     *     grading_component_id: int|null,
     *     approved_exams_count: int,
     *     total_normalized_score: float,
     *     total_max_score: float,
     *     average_percent: float|null,
     *     exams: list<array{
     *         exam_id: int,
     *         exam_code: string,
     *         exam_title: string,
     *         exam_type_code: string,
     *         grading_component_id: int|null,
     *         max_score: float,
     *         pass_mark: float,
     *         raw_score: float|null,
     *         normalized_score: float|null,
     *         participation_status: string,
     *         score_status: string|null,
     *         grading_status: string,
     *         is_approved: bool,
     *         is_published: bool
     *     }>
     * }
     */
    public function forStudentSubject(
        int $studentId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId = null,
        ?int $gradingComponentId = null,
    ): array {
        $exams = Exam::query()
            ->with(['examType'])
            ->where('subject_id', $subjectId)
            ->where('academic_year_id', $academicYearId)
            ->whereNotIn('status', [ExamLifecycleStatus::Cancelled->value, ExamLifecycleStatus::Archived->value])
            ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->when($gradingComponentId !== null, static fn ($q) => $q->whereHas('examType', static fn ($tq) => $tq->where('grading_component_id', $gradingComponentId)))
            ->where(static function ($q) use ($studentId): void {
                $q->whereHas('participations', static fn ($pq) => $pq->where('student_id', $studentId))
                    ->orWhereHas('scores', static fn ($sq) => $sq->where('student_id', $studentId));
            })
            ->orderBy('window_start_at')
            ->orderBy('id')
            ->get();

        $examIds = $exams->pluck('id')->all();

        $scoresByExam = ExamScore::query()
            ->where('student_id', $studentId)
            ->whereIn('exam_id', $examIds)
            ->get()
            ->keyBy('exam_id');

        $participationsByExam = ExamParticipation::query()
            ->where('student_id', $studentId)
            ->whereIn('exam_id', $examIds)
            ->get()
            ->keyBy('exam_id');

        $items = [];
        $approvedCount = 0;
        $totalNormalized = 0.0;
        $totalMax = 0.0;

        foreach ($exams as $exam) {
            /** @var ExamScore|null $score */
            $score = $scoresByExam->get($exam->id);
            /** @var ExamParticipation|null $participation */
            $participation = $participationsByExam->get($exam->id);

            $isExamApproved = in_array($exam->grading_status, [
                GradingLifecycleStatus::Approved,
                GradingLifecycleStatus::Published,
                GradingLifecycleStatus::Locked,
            ], true);

            $isScoreApproved = $score !== null && $score->status === ExamScoreStatus::Approved;
            $isApproved = $isExamApproved && $isScoreApproved;
            $isPublished = in_array($exam->grading_status, [
                GradingLifecycleStatus::Published,
                GradingLifecycleStatus::Locked,
            ], true);

            $raw = $score?->raw_score !== null ? (float) $score->raw_score : null;
            $normalized = $score?->normalized_score !== null ? (float) $score->normalized_score : null;

            if ($isApproved && $normalized !== null) {
                $approvedCount++;
                $totalNormalized += $normalized;
                $totalMax += (float) $exam->max_score;
            }

            $items[] = [
                'exam_id' => $exam->id,
                'exam_code' => $exam->code,
                'exam_title' => $exam->title,
                'exam_type_code' => $exam->examType->code ?? '',
                'grading_component_id' => $exam->examType?->grading_component_id,
                'max_score' => (float) $exam->max_score,
                'pass_mark' => (float) $exam->pass_mark,
                'raw_score' => $raw,
                'normalized_score' => $normalized,
                'participation_status' => $participation?->status->value ?? 'expected',
                'score_status' => $score?->status->value,
                'grading_status' => $exam->grading_status->value,
                'is_approved' => $isApproved,
                'is_published' => $isPublished,
            ];
        }

        return [
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'academic_year_id' => $academicYearId,
            'academic_term_id' => $academicTermId,
            'grading_component_id' => $gradingComponentId,
            'approved_exams_count' => $approvedCount,
            'total_normalized_score' => round($totalNormalized, 2),
            'total_max_score' => round($totalMax, 2),
            'average_percent' => $totalMax > 0 ? round(($totalNormalized / $totalMax) * 100, 2) : null,
            'exams' => $items,
        ];
    }

    /**
     * Convenience read-only batch contract for all active students in a class for a subject.
     *
     * @return list<array<string, mixed>>
     */
    public function forClassSubject(
        int $schoolClassId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId = null,
        ?int $gradingComponentId = null,
    ): array {
        $studentIds = StudentEnrollment::query()
            ->where('school_class_id', $schoolClassId)
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $results = [];
        foreach ($studentIds as $studentId) {
            $results[] = $this->forStudentSubject($studentId, $subjectId, $academicYearId, $academicTermId, $gradingComponentId);
        }

        return $results;
    }
}
