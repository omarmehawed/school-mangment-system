<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Modules\Learning\Enums\CompletionMarkState;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkCompletionMark;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningSetting;

/**
 * Read-only contract exposed for Phase 14 (Grades & Results).
 * Phase 12A NEVER writes official grades or results directly.
 *
 * Rules:
 * - Missing homework counted per LearningSetting::missing_homework_policy ('zero' vs 'excluded').
 * - no_submission (book) homework with max_score === null is EXCLUDED from score summaries
 *   (earned_points / max_points) while still counted in completion_rate.
 */
final class HomeworkScoreSummaryService
{
    /**
     * @return array{
     *   student_id: int,
     *   subject_id: int,
     *   school_class_id: int,
     *   academic_year_id: int,
     *   academic_term_id: int|null,
     *   missing_policy: string,
     *   earned_points: float,
     *   max_points: float,
     *   normalized_percentage: float|null,
     *   assigned_count: int,
     *   submitted_count: int,
     *   missing_count: int,
     *   completion_rate: float
     * }
     */
    public function forStudentSubject(
        int $studentId,
        int $subjectId,
        int $schoolClassId,
        int $academicYearId,
        ?int $academicTermId = null,
    ): array {
        $missingPolicy = LearningSetting::current()->missing_homework_policy;

        $homeworks = Homework::query()
            ->where('school_class_id', $schoolClassId)
            ->where('subject_id', $subjectId)
            ->where('academic_year_id', $academicYearId)
            ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->whereIn('status', [HomeworkStatus::Published->value, HomeworkStatus::Closed->value])
            ->get();

        $hwIds = $homeworks->pluck('id')->all();

        $submissionsByHw = HomeworkSubmission::query()
            ->whereIn('homework_id', $hwIds)
            ->where('student_id', $studentId)
            ->orderByDesc('attempt_number')
            ->get()
            ->groupBy('homework_id')
            ->map(static fn ($group) => $group->first());

        $marksByHw = HomeworkCompletionMark::query()
            ->whereIn('homework_id', $hwIds)
            ->where('student_id', $studentId)
            ->get()
            ->keyBy('homework_id');

        $earnedPoints = 0.0;
        $maxPoints = 0.0;
        $assignedCount = $homeworks->count();
        $submittedCount = 0;
        $missingCount = 0;

        foreach ($homeworks as $hw) {
            if ($hw->submission_type === HomeworkSubmissionType::NoSubmission) {
                $mark = $marksByHw->get($hw->id);
                $isDone = $mark !== null && in_array($mark->state, [CompletionMarkState::Done, CompletionMarkState::Partial], true);
                if ($isDone) {
                    $submittedCount++;
                } else {
                    $missingCount++;
                }

                // If max_score is null, excluded from score summary (but counted in completion above)
                if ($hw->max_score !== null) {
                    $hwMax = (float) $hw->max_score;
                    if ($mark !== null && $mark->points !== null) {
                        $earnedPoints += (float) $mark->points;
                        $maxPoints += $hwMax;
                    } elseif ($missingPolicy === 'zero') {
                        $maxPoints += $hwMax;
                    }
                }

                continue;
            }

            /** @var HomeworkSubmission|null $sub */
            $sub = $submissionsByHw->get($hw->id);
            if ($sub !== null) {
                $submittedCount++;
                if ($hw->max_score !== null && $sub->earned_score !== null) {
                    $earnedPoints += (float) $sub->earned_score;
                    $maxPoints += (float) $hw->max_score;
                }
            } else {
                $missingCount++;
                if ($hw->max_score !== null && $missingPolicy === 'zero') {
                    $maxPoints += (float) $hw->max_score;
                }
            }
        }

        $normalized = $maxPoints > 0 ? round(($earnedPoints / $maxPoints) * 100, 2) : null;
        $completionRate = $assignedCount > 0 ? round(($submittedCount / $assignedCount) * 100, 2) : 0.0;

        return [
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'school_class_id' => $schoolClassId,
            'academic_year_id' => $academicYearId,
            'academic_term_id' => $academicTermId,
            'missing_policy' => $missingPolicy,
            'earned_points' => round($earnedPoints, 2),
            'max_points' => round($maxPoints, 2),
            'normalized_percentage' => $normalized,
            'assigned_count' => $assignedCount,
            'submitted_count' => $submittedCount,
            'missing_count' => $missingCount,
            'completion_rate' => $completionRate,
        ];
    }
}
