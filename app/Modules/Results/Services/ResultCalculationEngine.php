<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\ResultModerationLog;
use App\Modules\Results\Models\StudentAssessmentScore;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\SchoolSetup\Models\GradingComponent;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use App\Modules\SchoolSetup\Models\GradingScale;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pure stateless calculation helpers + versioned persistence for Subject, Term, and Annual results.
 *
 * Invariants:
 * - Only `approved` assessment scores enter official calculations.
 * - Recalculation NEVER overwrites an existing result row: prior row is set `is_current = false`
 *   and a new row with `version + 1`, `is_current = true`, and immutable `inputs_snapshot`/`outputs_snapshot` is inserted.
 */
final class ResultCalculationEngine
{
    public function __construct(
        private readonly ResultNotificationService $notificationService,
    ) {}

    /**
     * Pure helper: applies policy rounding rule & decimal precision.
     */
    public function applyRounding(float $value, int $precision, string $roundingRule = 'half_up'): float
    {
        $factor = 10 ** max(0, $precision);

        return match ($roundingRule) {
            'ceil', 'up' => ceil($value * $factor) / $factor,
            'floor', 'down' => floor($value * $factor) / $factor,
            'half_down' => round($value, $precision, PHP_ROUND_HALF_DOWN),
            'half_even' => round($value, $precision, PHP_ROUND_HALF_EVEN),
            default => round($value, $precision, PHP_ROUND_HALF_UP),
        };
    }

    /**
     * Pure helper: resolves grade label and GPA from a policy's scales.
     *
     * @param  Collection<int, GradingScale>  $scales
     * @return array{grade_label: string|null, gpa_value: float|null}
     */
    public function resolveGradeScale(float $percentage, Collection $scales): array
    {
        foreach ($scales as $scale) {
            $min = (float) $scale->min_score;
            $max = (float) $scale->max_score;
            if ($percentage >= $min && $percentage <= $max) {
                return [
                    'grade_label' => $scale->label,
                    'gpa_value' => $scale->gpa_value !== null ? (float) $scale->gpa_value : null,
                ];
            }
        }

        return ['grade_label' => null, 'gpa_value' => null];
    }

    /**
     * Pure helper: computes a subject result from approved component scores & a GradingPolicy.
     *
     * @param  Collection<int, StudentAssessmentScore>  $approvedScores
     * @return array{
     *     final_score: float,
     *     max_score: float,
     *     percentage: float,
     *     grade_label: string|null,
     *     gpa_value: float|null,
     *     passed: bool,
     *     academic_decision: string,
     *     inputs_snapshot: array<string, mixed>,
     *     outputs_snapshot: array<string, mixed>
     * }
     */
    public function computeSubjectScore(GradingPolicy $policy, Collection $approvedScores): array
    {
        $policy->loadMissing(['components', 'scales']);

        $precision = $policy->decimal_precision;
        $roundingRule = $policy->rounding_rule;
        $policyMaxScore = (float) $policy->max_score;
        $passingScore = (float) $policy->passing_score;

        $components = $policy->components;
        $scoresByComponent = $approvedScores->groupBy('grading_component_id');

        $weightedSum = 0.0;
        $totalWeight = 0.0;
        $thresholdFailed = false;
        $missingRequired = false;
        $componentBreakdown = [];

        if ($components->isNotEmpty()) {
            foreach ($components as $component) {
                /** @var GradingComponent $component */
                $compScores = $scoresByComponent->get($component->id, collect());
                $weight = (float) $component->weight;
                $earned = 0.0;
                $possible = 0.0;

                foreach ($compScores as $sc) {
                    if ($sc->score === null) {
                        continue;
                    }
                    $earned += (float) $sc->score;
                    $possible += (float) $sc->max_score;
                }

                $compPercent = $possible > 0.0 ? ($earned / $possible) * 100.0 : null;
                $compWeightedScore = $compPercent !== null ? ($compPercent / 100.0) * $weight : 0.0;

                if ($component->is_required && $compScores->isEmpty()) {
                    $missingRequired = true;
                }

                if ($component->min_score_threshold !== null) {
                    $threshold = (float) $component->min_score_threshold;
                    if ($compPercent === null || $compPercent < $threshold) {
                        $thresholdFailed = true;
                    }
                }

                $weightedSum += $compWeightedScore;
                $totalWeight += $weight;

                $componentBreakdown[] = [
                    'grading_component_id' => $component->id,
                    'name_en' => $component->name_en,
                    'weight' => $weight,
                    'earned' => round($earned, 2),
                    'possible' => round($possible, 2),
                    'percentage' => $compPercent !== null ? round($compPercent, 2) : null,
                    'weighted_score' => round($compWeightedScore, 2),
                    'min_score_threshold' => $component->min_score_threshold !== null ? (float) $component->min_score_threshold : null,
                    'is_required' => $component->is_required,
                ];
            }

            $rawPercentage = $totalWeight > 0.0 ? ($weightedSum / $totalWeight) * 100.0 : 0.0;
            $finalScore = $this->applyRounding(($rawPercentage / 100.0) * $policyMaxScore, $precision, $roundingRule);
        } else {
            // Direct sum fallback when no components are defined
            $earned = (float) $approvedScores->sum(static fn (StudentAssessmentScore $s): float => (float) ($s->score ?? 0));
            $possible = (float) $approvedScores->sum(static fn (StudentAssessmentScore $s): float => (float) $s->max_score);
            $rawPercentage = $possible > 0.0 ? ($earned / $possible) * 100.0 : 0.0;
            $finalScore = $this->applyRounding(($rawPercentage / 100.0) * $policyMaxScore, $precision, $roundingRule);
        }

        $percentage = $this->applyRounding($rawPercentage, $precision, $roundingRule);
        $scale = $this->resolveGradeScale($percentage, $policy->scales);
        $passed = ! $thresholdFailed && ! $missingRequired && $finalScore >= $passingScore;
        $decision = $passed ? 'pass' : ($missingRequired ? 'incomplete' : 'fail');

        $inputsSnapshot = [
            'policy_id' => $policy->id,
            'policy_version' => $policy->version,
            'score_ids' => $approvedScores->pluck('id')->values()->all(),
            'components' => $componentBreakdown,
        ];

        $outputsSnapshot = [
            'final_score' => $finalScore,
            'max_score' => $policyMaxScore,
            'percentage' => $percentage,
            'grade_label' => $scale['grade_label'],
            'gpa_value' => $scale['gpa_value'],
            'passed' => $passed,
            'threshold_failed' => $thresholdFailed,
            'missing_required' => $missingRequired,
            'academic_decision' => $decision,
        ];

        return [
            'final_score' => $finalScore,
            'max_score' => $policyMaxScore,
            'percentage' => $percentage,
            'grade_label' => $scale['grade_label'],
            'gpa_value' => $scale['gpa_value'],
            'passed' => $passed,
            'academic_decision' => $decision,
            'inputs_snapshot' => $inputsSnapshot,
            'outputs_snapshot' => $outputsSnapshot,
        ];
    }

    /**
     * Calculates (or previews) subject results for all active students in a class for a subject/term.
     *
     * @return list<array<string, mixed>>
     */
    public function calculateClassSubjectResults(
        int $schoolClassId,
        int $subjectId,
        int $academicYearId,
        ?int $academicTermId,
        GradingPolicy $policy,
        int $actorId,
        bool $commit = true,
    ): array {
        $enrollments = StudentEnrollment::query()
            ->with('student')
            ->where('school_class_id', $schoolClassId)
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->get();

        $computed = [];
        foreach ($enrollments as $enrollment) {
            $approvedScores = StudentAssessmentScore::query()
                ->where('student_id', $enrollment->student_id)
                ->where('subject_id', $subjectId)
                ->where('academic_year_id', $academicYearId)
                ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId))
                ->where('status', AssessmentScoreStatus::Approved->value)
                ->get();

            $calc = $this->computeSubjectScore($policy, $approvedScores);
            $computed[] = [
                'student_id' => $enrollment->student_id,
                'student_enrollment_id' => $enrollment->id,
                'student_name' => trim(($enrollment->student->first_name_en ?? '').' '.($enrollment->student->last_name_en ?? '')),
                'calc' => $calc,
            ];
        }

        // Compute optional class ranks
        $ranks = $policy->class_rank_enabled ? $this->computeRanks($computed) : [];

        if (! $commit) {
            return array_map(static function (array $row) use ($ranks): array {
                return [
                    'student_id' => $row['student_id'],
                    'student_name' => $row['student_name'],
                    'final_score' => $row['calc']['final_score'],
                    'max_score' => $row['calc']['max_score'],
                    'percentage' => $row['calc']['percentage'],
                    'grade_label' => $row['calc']['grade_label'],
                    'gpa_value' => $row['calc']['gpa_value'],
                    'passed' => $row['calc']['passed'],
                    'academic_decision' => $row['calc']['academic_decision'],
                    'class_rank' => $ranks[$row['student_id']] ?? null,
                ];
            }, $computed);
        }

        $saved = [];
        DB::transaction(function () use (
            $computed,
            $ranks,
            $schoolClassId,
            $subjectId,
            $academicYearId,
            $academicTermId,
            $policy,
            $actorId,
            &$saved,
        ): void {
            foreach ($computed as $row) {
                $result = $this->persistSubjectResultVersion(
                    studentId: $row['student_id'],
                    enrollmentId: $row['student_enrollment_id'],
                    subjectId: $subjectId,
                    schoolClassId: $schoolClassId,
                    academicYearId: $academicYearId,
                    academicTermId: $academicTermId,
                    policy: $policy,
                    calc: $row['calc'],
                    classRank: $ranks[$row['student_id']] ?? null,
                    actorId: $actorId,
                );

                $saved[] = $result->toArray();
            }
        });

        return $saved;
    }

    /**
     * Recalculates a single student's subject result (creating version + 1, is_current = true).
     */
    public function recalculateStudentSubjectResult(SubjectResult $prior, int $actorId): SubjectResult
    {
        $policy = GradingPolicy::query()->with(['components', 'scales'])->findOrFail($prior->grading_policy_id);

        $approvedScores = StudentAssessmentScore::query()
            ->where('student_id', $prior->student_id)
            ->where('subject_id', $prior->subject_id)
            ->where('academic_year_id', $prior->academic_year_id)
            ->when($prior->academic_term_id !== null, static fn ($q) => $q->where('academic_term_id', $prior->academic_term_id))
            ->where('status', AssessmentScoreStatus::Approved->value)
            ->get();

        $calc = $this->computeSubjectScore($policy, $approvedScores);

        return DB::transaction(fn (): SubjectResult => $this->persistSubjectResultVersion(
            studentId: $prior->student_id,
            enrollmentId: $prior->student_enrollment_id,
            subjectId: $prior->subject_id,
            schoolClassId: $prior->school_class_id,
            academicYearId: $prior->academic_year_id,
            academicTermId: $prior->academic_term_id,
            policy: $policy,
            calc: $calc,
            classRank: $prior->class_rank,
            actorId: $actorId,
        ));
    }

    /**
     * Calculates term results for all active students in a class for a given term.
     *
     * @return list<array<string, mixed>>
     */
    public function calculateClassTermResults(
        int $schoolClassId,
        int $academicYearId,
        int $academicTermId,
        GradingPolicy $policy,
        int $actorId,
        bool $commit = true,
    ): array {
        $policy->loadMissing('scales');
        $enrollments = StudentEnrollment::query()
            ->with('student')
            ->where('school_class_id', $schoolClassId)
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->get();

        $computed = [];
        foreach ($enrollments as $enrollment) {
            $subjectResults = SubjectResult::query()
                ->where('student_id', $enrollment->student_id)
                ->where('academic_year_id', $academicYearId)
                ->where('academic_term_id', $academicTermId)
                ->where('is_current', true)
                ->get();

            $totalScore = (float) $subjectResults->sum(static fn (SubjectResult $r): float => (float) $r->final_score);
            $maxScore = (float) $subjectResults->sum(static fn (SubjectResult $r): float => (float) $r->max_score);
            $rawPct = $maxScore > 0.0 ? ($totalScore / $maxScore) * 100.0 : 0.0;
            $percentage = $this->applyRounding($rawPct, $policy->decimal_precision, $policy->rounding_rule);
            $scale = $this->resolveGradeScale($percentage, $policy->scales);
            $allPassed = $subjectResults->isNotEmpty() && $subjectResults->every(static fn (SubjectResult $r): bool => $r->passed);
            $decision = $allPassed ? 'pass' : 'fail';

            $computed[] = [
                'student_id' => $enrollment->student_id,
                'student_enrollment_id' => $enrollment->id,
                'student_name' => trim(($enrollment->student->first_name_en ?? '').' '.($enrollment->student->last_name_en ?? '')),
                'calc' => [
                    'final_score' => round($totalScore, 2),
                    'max_score' => round($maxScore, 2),
                    'percentage' => $percentage,
                    'grade_label' => $scale['grade_label'],
                    'gpa_value' => $scale['gpa_value'],
                    'passed' => $allPassed,
                    'academic_decision' => $decision,
                    'inputs_snapshot' => [
                        'subject_result_ids' => $subjectResults->pluck('id')->values()->all(),
                    ],
                    'outputs_snapshot' => [
                        'total_score' => round($totalScore, 2),
                        'max_score' => round($maxScore, 2),
                        'percentage' => $percentage,
                        'grade_label' => $scale['grade_label'],
                        'passed' => $allPassed,
                    ],
                ],
            ];
        }

        $ranks = $policy->class_rank_enabled ? $this->computeRanks($computed) : [];

        if (! $commit) {
            return array_map(static fn (array $row): array => array_merge(
                ['student_id' => $row['student_id'], 'student_name' => $row['student_name'], 'class_rank' => $ranks[$row['student_id']] ?? null],
                $row['calc'],
            ), $computed);
        }

        $saved = [];
        DB::transaction(function () use ($computed, $ranks, $schoolClassId, $academicYearId, $academicTermId, $policy, $actorId, &$saved): void {
            foreach ($computed as $row) {
                $prior = TermResult::query()
                    ->where('student_id', $row['student_id'])
                    ->where('academic_year_id', $academicYearId)
                    ->where('academic_term_id', $academicTermId)
                    ->where('is_current', true)
                    ->first();

                $nextVersion = 1;
                if ($prior !== null) {
                    $nextVersion = $prior->version + 1;
                    $prior->is_current = false;
                    $prior->save();
                }

                $termResult = TermResult::query()->create([
                    'student_id' => $row['student_id'],
                    'student_enrollment_id' => $row['student_enrollment_id'],
                    'school_class_id' => $schoolClassId,
                    'academic_year_id' => $academicYearId,
                    'academic_term_id' => $academicTermId,
                    'grading_policy_id' => $policy->id,
                    'policy_version' => $policy->version,
                    'version' => $nextVersion,
                    'is_current' => true,
                    'is_dirty' => false,
                    'inputs_snapshot' => $row['calc']['inputs_snapshot'],
                    'outputs_snapshot' => $row['calc']['outputs_snapshot'],
                    'total_score' => number_format((float) $row['calc']['final_score'], 2, '.', ''),
                    'max_score' => number_format((float) $row['calc']['max_score'], 2, '.', ''),
                    'percentage' => number_format((float) $row['calc']['percentage'], 2, '.', ''),
                    'grade_label' => $row['calc']['grade_label'],
                    'gpa_value' => $row['calc']['gpa_value'] !== null ? number_format((float) $row['calc']['gpa_value'], 2, '.', '') : null,
                    'passed' => $row['calc']['passed'],
                    'academic_decision' => $row['calc']['academic_decision'],
                    'class_rank' => $ranks[$row['student_id']] ?? null,
                    'status' => ResultStatus::Calculated->value,
                    'calculated_by' => $actorId,
                ]);

                $saved[] = $termResult->toArray();
            }
        });

        return $saved;
    }

    /**
     * Calculates annual results for all active students in a class using the policy's `annual_aggregation_rule`.
     *
     * @return list<array<string, mixed>>
     */
    public function calculateClassAnnualResults(
        int $schoolClassId,
        int $academicYearId,
        GradingPolicy $policy,
        int $actorId,
        bool $commit = true,
    ): array {
        $policy->loadMissing('scales');
        $rule = $policy->annual_aggregation_rule;

        $enrollments = StudentEnrollment::query()
            ->with('student')
            ->where('school_class_id', $schoolClassId)
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->get();

        $computed = [];
        foreach ($enrollments as $enrollment) {
            $termResults = TermResult::query()
                ->where('student_id', $enrollment->student_id)
                ->where('academic_year_id', $academicYearId)
                ->where('is_current', true)
                ->get();

            $totalScore = (float) $termResults->sum(static fn (TermResult $r): float => (float) $r->total_score);
            $maxScore = (float) $termResults->sum(static fn (TermResult $r): float => (float) $r->max_score);

            if ($rule === 'average' && $termResults->isNotEmpty()) {
                $rawPct = (float) $termResults->avg(static fn (TermResult $r): float => (float) $r->percentage);
            } else {
                $rawPct = $maxScore > 0.0 ? ($totalScore / $maxScore) * 100.0 : 0.0;
            }

            $percentage = $this->applyRounding($rawPct, $policy->decimal_precision, $policy->rounding_rule);
            $scale = $this->resolveGradeScale($percentage, $policy->scales);
            $passingPct = (float) $policy->max_score > 0.0
                ? ((float) $policy->passing_score / (float) $policy->max_score) * 100.0
                : 50.0;
            $passed = $termResults->isNotEmpty() && $percentage >= $passingPct;
            $decision = $passed ? 'promoted' : 'repeating';

            $computed[] = [
                'student_id' => $enrollment->student_id,
                'student_enrollment_id' => $enrollment->id,
                'student_name' => trim(($enrollment->student->first_name_en ?? '').' '.($enrollment->student->last_name_en ?? '')),
                'calc' => [
                    'final_score' => round($totalScore, 2),
                    'max_score' => round($maxScore, 2),
                    'percentage' => $percentage,
                    'grade_label' => $scale['grade_label'],
                    'gpa_value' => $scale['gpa_value'],
                    'passed' => $passed,
                    'academic_decision' => $decision,
                    'inputs_snapshot' => [
                        'aggregation_rule' => $rule,
                        'term_result_ids' => $termResults->pluck('id')->values()->all(),
                    ],
                    'outputs_snapshot' => [
                        'total_score' => round($totalScore, 2),
                        'max_score' => round($maxScore, 2),
                        'percentage' => $percentage,
                        'grade_label' => $scale['grade_label'],
                        'passed' => $passed,
                        'academic_decision' => $decision,
                    ],
                ],
            ];
        }

        $ranks = $policy->class_rank_enabled ? $this->computeRanks($computed) : [];

        if (! $commit) {
            return array_map(static fn (array $row): array => array_merge(
                ['student_id' => $row['student_id'], 'student_name' => $row['student_name'], 'class_rank' => $ranks[$row['student_id']] ?? null],
                $row['calc'],
            ), $computed);
        }

        $saved = [];
        DB::transaction(function () use ($computed, $ranks, $schoolClassId, $academicYearId, $policy, $actorId, &$saved): void {
            foreach ($computed as $row) {
                $prior = AnnualResult::query()
                    ->where('student_id', $row['student_id'])
                    ->where('academic_year_id', $academicYearId)
                    ->where('is_current', true)
                    ->first();

                $nextVersion = 1;
                if ($prior !== null) {
                    $nextVersion = $prior->version + 1;
                    $prior->is_current = false;
                    $prior->save();
                }

                $annual = AnnualResult::query()->create([
                    'student_id' => $row['student_id'],
                    'student_enrollment_id' => $row['student_enrollment_id'],
                    'school_class_id' => $schoolClassId,
                    'academic_year_id' => $academicYearId,
                    'grading_policy_id' => $policy->id,
                    'policy_version' => $policy->version,
                    'version' => $nextVersion,
                    'is_current' => true,
                    'is_dirty' => false,
                    'inputs_snapshot' => $row['calc']['inputs_snapshot'],
                    'outputs_snapshot' => $row['calc']['outputs_snapshot'],
                    'total_score' => number_format((float) $row['calc']['final_score'], 2, '.', ''),
                    'max_score' => number_format((float) $row['calc']['max_score'], 2, '.', ''),
                    'percentage' => number_format((float) $row['calc']['percentage'], 2, '.', ''),
                    'grade_label' => $row['calc']['grade_label'],
                    'gpa_value' => $row['calc']['gpa_value'] !== null ? number_format((float) $row['calc']['gpa_value'], 2, '.', '') : null,
                    'passed' => $row['calc']['passed'],
                    'academic_decision' => $row['calc']['academic_decision'],
                    'class_rank' => $ranks[$row['student_id']] ?? null,
                    'status' => ResultStatus::Calculated->value,
                    'calculated_by' => $actorId,
                ]);

                $saved[] = $annual->toArray();
            }
        });

        return $saved;
    }

    /**
     * Moderation, Approval, Publication, and Audited Withdrawal lifecycle transitions.
     */
    public function moderate(string $type, int $id, int $actorId, ?string $note = null): SubjectResult|TermResult|AnnualResult
    {
        return DB::transaction(function () use ($type, $id, $actorId, $note): SubjectResult|TermResult|AnnualResult {
            $result = $this->findResult($type, $id);
            $result->status = ResultStatus::Reviewed;
            $result->save();

            $this->logModeration($type, $result->id, $actorId, 'reviewed', $note);

            return $result;
        });
    }

    public function approve(string $type, int $id, int $actorId, ?string $note = null): SubjectResult|TermResult|AnnualResult
    {
        return DB::transaction(function () use ($type, $id, $actorId, $note): SubjectResult|TermResult|AnnualResult {
            $result = $this->findResult($type, $id);
            $result->status = ResultStatus::Approved;
            $result->approved_by = $actorId;
            $result->approved_at = Carbon::now();
            $result->save();

            $this->logModeration($type, $result->id, $actorId, 'approved', $note);

            return $result;
        });
    }

    public function publish(string $type, int $id, int $actorId, ?string $note = null): SubjectResult|TermResult|AnnualResult
    {
        return DB::transaction(function () use ($type, $id, $actorId, $note): SubjectResult|TermResult|AnnualResult {
            $result = $this->findResult($type, $id);
            if ($result->status !== ResultStatus::Approved && $result->status !== ResultStatus::Published) {
                throw ValidationException::withMessages([
                    'status' => 'Result must be approved before publishing.',
                ]);
            }

            $result->status = ResultStatus::Published;
            $result->published_by = $actorId;
            $result->published_at = Carbon::now();
            $result->withdrawn_reason = null;
            $result->save();

            $this->logModeration($type, $result->id, $actorId, 'published', $note);
            $this->notificationService->notifyResultPublished($result);

            return $result;
        });
    }

    public function withdraw(string $type, int $id, int $actorId, string $reason): SubjectResult|TermResult|AnnualResult
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'withdrawn_reason' => 'A mandatory reason is required to withdraw published results.',
            ]);
        }

        return DB::transaction(function () use ($type, $id, $actorId, $reason): SubjectResult|TermResult|AnnualResult {
            $result = $this->findResult($type, $id);
            $result->status = ResultStatus::Reviewed;
            $result->withdrawn_reason = $reason;
            $result->save();

            $this->logModeration($type, $result->id, $actorId, 'withdrawn', $reason);

            return $result;
        });
    }

    /**
     * Builds the readiness board matrix (class x subject) showing score approval & result calculation status.
     *
     * @return list<array<string, mixed>>
     */
    public function readinessMatrix(?int $academicYearId, ?int $academicTermId, ?int $branchId = null): array
    {
        $classes = SchoolClass::query()
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->orderBy('name_en')
            ->limit(25)
            ->get();

        $subjects = Subject::query()->orderBy('name_en')->limit(20)->get();
        $matrix = [];

        foreach ($classes as $class) {
            $studentCount = StudentEnrollment::query()
                ->where('school_class_id', $class->id)
                ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->count();

            $subjectCells = [];
            foreach ($subjects as $subject) {
                $resultsQuery = SubjectResult::query()
                    ->where('school_class_id', $class->id)
                    ->where('subject_id', $subject->id)
                    ->where('is_current', true)
                    ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                    ->when($academicTermId !== null, static fn ($q) => $q->where('academic_term_id', $academicTermId));

                $calculatedCount = (clone $resultsQuery)->count();
                $publishedCount = (clone $resultsQuery)->where('status', ResultStatus::Published->value)->count();
                $dirtyCount = (clone $resultsQuery)->where('is_dirty', true)->count();

                $subjectCells[] = [
                    'subject_id' => $subject->id,
                    'subject_name_en' => $subject->name_en,
                    'subject_name_ar' => $subject->name_ar,
                    'calculated_count' => $calculatedCount,
                    'published_count' => $publishedCount,
                    'dirty_count' => $dirtyCount,
                    'state' => $publishedCount > 0 && $dirtyCount === 0
                        ? 'published'
                        : ($dirtyCount > 0 ? 'dirty' : ($calculatedCount > 0 ? 'calculated' : 'pending')),
                ];
            }

            $matrix[] = [
                'school_class_id' => $class->id,
                'class_name_en' => $class->name_en,
                'class_name_ar' => $class->name_ar,
                'student_count' => $studentCount,
                'subjects' => $subjectCells,
            ];
        }

        return $matrix;
    }

    /**
     * @param  array<string, mixed>  $calc
     */
    private function persistSubjectResultVersion(
        int $studentId,
        int $enrollmentId,
        int $subjectId,
        int $schoolClassId,
        int $academicYearId,
        ?int $academicTermId,
        GradingPolicy $policy,
        array $calc,
        ?int $classRank,
        int $actorId,
    ): SubjectResult {
        $prior = SubjectResult::query()
            ->where('student_id', $studentId)
            ->where('subject_id', $subjectId)
            ->where('academic_year_id', $academicYearId)
            ->where('academic_term_id', $academicTermId)
            ->where('is_current', true)
            ->first();

        $nextVersion = 1;
        if ($prior !== null) {
            $nextVersion = $prior->version + 1;
            $prior->is_current = false;
            $prior->save();
        }

        return SubjectResult::query()->create([
            'student_id' => $studentId,
            'student_enrollment_id' => $enrollmentId,
            'subject_id' => $subjectId,
            'school_class_id' => $schoolClassId,
            'academic_year_id' => $academicYearId,
            'academic_term_id' => $academicTermId,
            'grading_policy_id' => $policy->id,
            'policy_version' => $policy->version,
            'version' => $nextVersion,
            'is_current' => true,
            'is_dirty' => false,
            'inputs_snapshot' => $calc['inputs_snapshot'],
            'outputs_snapshot' => $calc['outputs_snapshot'],
            'final_score' => number_format((float) $calc['final_score'], 2, '.', ''),
            'max_score' => number_format((float) $calc['max_score'], 2, '.', ''),
            'percentage' => number_format((float) $calc['percentage'], 2, '.', ''),
            'grade_label' => $calc['grade_label'],
            'gpa_value' => $calc['gpa_value'] !== null ? number_format((float) $calc['gpa_value'], 2, '.', '') : null,
            'passed' => $calc['passed'],
            'academic_decision' => $calc['academic_decision'],
            'class_rank' => $classRank,
            'status' => ResultStatus::Calculated->value,
            'calculated_by' => $actorId,
        ]);
    }

    /**
     * @param  list<array{student_id: int, calc: array<string, mixed>}>  $rows
     * @return array<int, int>
     */
    private function computeRanks(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int => (float) $b['calc']['percentage'] <=> (float) $a['calc']['percentage']);

        $ranks = [];
        $rank = 0;
        $prevPct = null;
        foreach ($rows as $idx => $row) {
            $pct = (float) $row['calc']['percentage'];
            if ($prevPct === null || $pct < $prevPct) {
                $rank = $idx + 1;
                $prevPct = $pct;
            }
            $ranks[$row['student_id']] = $rank;
        }

        return $ranks;
    }

    private function findResult(string $type, int $id): SubjectResult|TermResult|AnnualResult
    {
        return match ($type) {
            'subject' => SubjectResult::query()->findOrFail($id),
            'term' => TermResult::query()->findOrFail($id),
            'annual' => AnnualResult::query()->findOrFail($id),
            default => throw ValidationException::withMessages(['type' => 'Invalid result type.']),
        };
    }

    private function logModeration(string $type, int $resultId, int $actorId, string $action, ?string $note): void
    {
        ResultModerationLog::query()->create([
            'result_type' => $type,
            'result_id' => $resultId,
            'actor_id' => $actorId,
            'action' => $action,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
