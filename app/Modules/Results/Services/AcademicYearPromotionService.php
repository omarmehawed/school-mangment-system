<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Results\Enums\PromotionDecision;
use App\Modules\Results\Enums\PromotionRunStatus;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Jobs\ExecutePromotionRunJob;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\PromotionRun;
use App\Modules\Results\Models\PromotionRunItem;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Academic Year Promotion Wizard backend service:
 * Checklist -> Simulation -> Permissioned Override -> Approval -> Queued Idempotent Execution.
 */
final class AcademicYearPromotionService
{
    /**
     * Evaluates pre-promotion checklist and creates/updates a PromotionRun in `checklist` state.
     */
    public function createOrRefreshChecklist(
        int $branchId,
        int $fromAcademicYearId,
        int $toAcademicYearId,
    ): PromotionRun {
        if ($fromAcademicYearId === $toAcademicYearId) {
            throw ValidationException::withMessages([
                'to_academic_year_id' => 'Target academic year must differ from source academic year.',
            ]);
        }

        $activeEnrollmentsCount = StudentEnrollment::query()
            ->where('branch_id', $branchId)
            ->where('academic_year_id', $fromAcademicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->count();

        $approvedAnnualCount = AnnualResult::query()
            ->where('academic_year_id', $fromAcademicYearId)
            ->where('is_current', true)
            ->whereIn('status', [ResultStatus::Approved->value, ResultStatus::Published->value])
            ->count();

        $dirtyAnnualCount = AnnualResult::query()
            ->where('academic_year_id', $fromAcademicYearId)
            ->where('is_current', true)
            ->where('is_dirty', true)
            ->count();

        $checklist = [
            'active_enrollments_count' => $activeEnrollmentsCount,
            'approved_annual_results_count' => $approvedAnnualCount,
            'dirty_annual_results_count' => $dirtyAnnualCount,
            'target_year_exists' => AcademicYear::query()->whereKey($toAcademicYearId)->exists(),
            'all_checks_passed' => $activeEnrollmentsCount > 0 && $dirtyAnnualCount === 0,
            'checked_at' => now()->toIso8601String(),
        ];

        return PromotionRun::query()->updateOrCreate(
            [
                'branch_id' => $branchId,
                'from_academic_year_id' => $fromAcademicYearId,
                'to_academic_year_id' => $toAcademicYearId,
            ],
            [
                'status' => PromotionRunStatus::Checklist->value,
                'checklist_snapshot' => $checklist,
            ],
        );
    }

    /**
     * Simulates promotion decisions for all active enrollments in the source year.
     */
    public function simulate(PromotionRun $run): PromotionRun
    {
        return DB::transaction(function () use ($run): PromotionRun {
            $enrollments = StudentEnrollment::query()
                ->where('branch_id', $run->branch_id)
                ->where('academic_year_id', $run->from_academic_year_id)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->get();

            $gradeLevels = GradeLevel::query()->orderBy('id')->get()->values();
            $nextGradeMap = [];
            foreach ($gradeLevels as $idx => $grade) {
                $nextGradeMap[$grade->id] = $gradeLevels->get($idx + 1)?->id;
            }

            $counts = [
                'promoted' => 0,
                'repeating' => 0,
                'graduated' => 0,
                'transferred' => 0,
                'withdrawn' => 0,
                'pending' => 0,
            ];

            foreach ($enrollments as $enrollment) {
                $annual = AnnualResult::query()
                    ->where('student_id', $enrollment->student_id)
                    ->where('academic_year_id', $run->from_academic_year_id)
                    ->where('is_current', true)
                    ->first();

                $nextGradeId = $nextGradeMap[$enrollment->grade_level_id] ?? null;

                if ($annual === null) {
                    $decision = PromotionDecision::Pending;
                    $toGradeId = $nextGradeId;
                } elseif ($annual->passed) {
                    if ($nextGradeId === null) {
                        $decision = PromotionDecision::Graduated;
                        $toGradeId = null;
                    } else {
                        $decision = PromotionDecision::Promoted;
                        $toGradeId = $nextGradeId;
                    }
                } else {
                    $decision = PromotionDecision::Repeating;
                    $toGradeId = $enrollment->grade_level_id;
                }

                $existing = PromotionRunItem::query()
                    ->where('promotion_run_id', $run->id)
                    ->where('student_id', $enrollment->student_id)
                    ->first();

                // Preserve manual overrides if re-simulating
                if ($existing !== null && $existing->is_override) {
                    $counts[$existing->decision->value]++;

                    continue;
                }

                PromotionRunItem::query()->updateOrCreate(
                    [
                        'promotion_run_id' => $run->id,
                        'student_id' => $enrollment->student_id,
                    ],
                    [
                        'from_enrollment_id' => $enrollment->id,
                        'from_grade_level_id' => $enrollment->grade_level_id,
                        'to_grade_level_id' => $toGradeId,
                        'decision' => $decision->value,
                        'is_override' => false,
                    ],
                );

                $counts[$decision->value]++;
            }

            $run->status = PromotionRunStatus::Simulated;
            $run->summary_snapshot = [
                'total' => $enrollments->count(),
                'counts' => $counts,
                'simulated_at' => now()->toIso8601String(),
            ];
            $run->save();

            return $run->fresh(['items']) ?? $run;
        });
    }

    /**
     * Permissioned override of a single student's promotion decision (requires mandatory `override_reason`).
     */
    public function overrideItem(
        PromotionRunItem $item,
        PromotionDecision $decision,
        ?int $toGradeLevelId,
        string $reason,
    ): PromotionRunItem {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'override_reason' => 'A mandatory override reason is required.',
            ]);
        }

        if ($item->target_enrollment_id !== null) {
            throw ValidationException::withMessages([
                'item' => 'Cannot override an item that has already been executed.',
            ]);
        }

        $item->decision = $decision;
        $item->to_grade_level_id = in_array($decision, [
            PromotionDecision::Graduated,
            PromotionDecision::Transferred,
            PromotionDecision::Withdrawn,
        ], true) ? null : ($toGradeLevelId ?? $item->to_grade_level_id);
        $item->is_override = true;
        $item->override_reason = $reason;
        $item->save();

        return $item;
    }

    /**
     * Approves a simulated promotion run so it can be queued for execution.
     */
    public function approve(PromotionRun $run, int $approverId): PromotionRun
    {
        if ($run->status !== PromotionRunStatus::Simulated && $run->status !== PromotionRunStatus::Approved) {
            throw ValidationException::withMessages([
                'status' => 'Promotion run must be simulated before approval.',
            ]);
        }

        $run->status = PromotionRunStatus::Approved;
        $run->approved_by = $approverId;
        $run->save();

        return $run;
    }

    /**
     * Dispatches the queued execution job for an approved promotion run.
     */
    public function dispatchExecution(PromotionRun $run, int $executorId): PromotionRun
    {
        if ($run->status !== PromotionRunStatus::Approved && $run->status !== PromotionRunStatus::Failed) {
            throw ValidationException::withMessages([
                'status' => 'Promotion run must be approved before execution.',
            ]);
        }

        $run->status = PromotionRunStatus::Executing;
        $run->executed_by = $executorId;
        $run->save();

        ExecutePromotionRunJob::dispatch($run->id, $executorId);

        return $run;
    }

    /**
     * Idempotently executes a PromotionRun (called by ExecutePromotionRunJob).
     * Creates NEW student_enrollments for promoted/repeating students, skips graduated/transferred/withdrawn
     * and any item with `target_enrollment_id != null`, and archives closed-year learning spaces.
     */
    public function executeRun(PromotionRun $run, int $executorId): PromotionRun
    {
        $toYear = AcademicYear::query()->findOrFail($run->to_academic_year_id);

        return DB::transaction(static function () use ($run, $toYear, $executorId): PromotionRun {
            $items = PromotionRunItem::query()
                ->where('promotion_run_id', $run->id)
                ->get();

            $createdCount = 0;
            $skippedCount = 0;

            foreach ($items as $item) {
                // Idempotency guard: never create duplicate enrollments
                if ($item->target_enrollment_id !== null) {
                    $skippedCount++;

                    continue;
                }

                // Skip terminal / non-continuing decisions
                if (! in_array($item->decision, [PromotionDecision::Promoted, PromotionDecision::Repeating], true)) {
                    $skippedCount++;

                    continue;
                }

                $targetGradeId = $item->to_grade_level_id ?? $item->from_grade_level_id;
                $enrollmentSource = $item->decision === PromotionDecision::Repeating ? 'repeating' : 'returning';

                // Check if enrollment for target year already exists
                $existingTarget = StudentEnrollment::query()
                    ->where('student_id', $item->student_id)
                    ->where('academic_year_id', $run->to_academic_year_id)
                    ->first();

                if ($existingTarget !== null) {
                    $item->target_enrollment_id = $existingTarget->id;
                    $item->save();
                    $skippedCount++;

                    continue;
                }

                $newEnrollment = StudentEnrollment::query()->create([
                    'student_id' => $item->student_id,
                    'academic_year_id' => $run->to_academic_year_id,
                    'branch_id' => $run->branch_id,
                    'grade_level_id' => $targetGradeId,
                    'school_class_id' => null,
                    'enrollment_number' => 'ENR-'.$toYear->id.'-'.$item->student_id.'-'.Str::upper(Str::random(4)),
                    'enrollment_source' => $enrollmentSource,
                    'enrollment_date' => now()->toDateString(),
                    'start_date' => $toYear->start_date ?? now()->toDateString(),
                    'end_date' => $toYear->end_date,
                    'enrollment_status' => EnrollmentStatus::Active->value,
                    'notes' => "Created via PromotionRun #{$run->id} ({$item->decision->value})",
                    'created_by' => $executorId,
                ]);

                // EN-3: Atomically close the previous academic year's active enrollment so only one active enrollment exists.
                StudentEnrollment::query()
                    ->where('student_id', $item->student_id)
                    ->where('academic_year_id', $run->from_academic_year_id)
                    ->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->update([
                        'enrollment_status' => EnrollmentStatus::Completed->value,
                        'end_date' => now()->toDateString(),
                    ]);

                $item->target_enrollment_id = $newEnrollment->id;
                $item->error_message = null;
                $item->save();
                $createdCount++;
            }

            // Archive closed-year learning spaces (leaving historical enrollments/results/attendance untouched)
            LearningSpace::query()
                ->where('branch_id', $run->branch_id)
                ->where('academic_year_id', $run->from_academic_year_id)
                ->where('status', '!=', LearningSpaceStatus::Archived->value)
                ->update(['status' => LearningSpaceStatus::Archived->value]);

            $summary = $run->summary_snapshot ?? [];
            $summary['executed_created'] = $createdCount;
            $summary['executed_skipped'] = $skippedCount;
            $summary['completed_at'] = now()->toIso8601String();

            $run->status = PromotionRunStatus::Completed;
            $run->summary_snapshot = $summary;
            $run->completed_at = Carbon::now();
            $run->save();

            return $run;
        });
    }
}
