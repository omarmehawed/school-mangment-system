<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\TeacherAvailabilityRule;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Timetable\Enums\AvailabilityPolicy;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TeacherWorkloadRule;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;

/**
 * Centralized backend-authoritative timetable conflict detection engine.
 * Compares actual start_time / end_time intervals across classes, teachers,
 * classrooms, branches, templates, and overlapping published versions.
 */
final class TimetableConflictDetector
{
    /**
     * @param  list<int>  $teachingAssignmentIds
     * @return array{
     *   hard: list<array{code: string, message: string, context: array<string, mixed>}>,
     *   soft: list<array{code: string, message: string, context: array<string, mixed>}>
     * }
     */
    public function evaluateEntry(
        TimetableVersion $version,
        int $schoolClassId,
        int $requirementId,
        int $periodId,
        int $dayOfWeek,
        ?int $classroomId,
        array $teachingAssignmentIds,
        ?int $ignoreEntryId = null,
    ): array {
        $hard = [];
        $soft = [];
        $settings = TimetableSetting::current();

        $period = TimetableTemplatePeriod::query()->find($periodId);
        if ($period === null || $period->timetable_template_id !== $version->timetable_template_id) {
            $hard[] = $this->issue('invalid_period', __('Selected period does not belong to this timetable template.'), ['period_id' => $periodId]);

            return ['hard' => $hard, 'soft' => $soft];
        }

        if ($period->status !== 'active') {
            $hard[] = $this->issue('inactive_period', __('Selected period is not active.'), ['period_id' => $periodId]);
        }

        if (! $period->period_type->isTeaching()) {
            $hard[] = $this->issue('non_teaching_period', __('Lessons cannot be scheduled during a break or non-teaching period.'), ['period_type' => $period->period_type->value]);
        }

        if ($period->day_of_week !== null && $period->day_of_week !== $dayOfWeek) {
            $hard[] = $this->issue('period_day_mismatch', __('Selected period is restricted to a different day of the week.'), ['day_of_week' => $dayOfWeek]);
        }

        // 1. Working Days & Operating Hours (Phase 05 SchoolSchedule)
        $schedule = $this->resolveSchedule($version->branch_id);
        if ($schedule !== null) {
            if (! in_array($dayOfWeek, $schedule->working_days, true)) {
                $hard[] = $this->issue('non_working_day', __('Selected day is not a configured working day for this branch.'), ['day_of_week' => $dayOfWeek]);
            }
            if ($this->toMinutes($period->start_time) < $this->toMinutes($schedule->opening_time)
                || $this->toMinutes($period->end_time) > $this->toMinutes($schedule->closing_time)) {
                $hard[] = $this->issue('outside_operating_hours', __('Period falls outside branch operating hours.'), [
                    'opening_time' => $schedule->opening_time,
                    'closing_time' => $schedule->closing_time,
                ]);
            }
        }

        // 2. Academic Scope: Class + Requirement + SubjectOffering
        $schoolClass = SchoolClass::query()->find($schoolClassId);
        $requirement = ClassSubjectRequirement::query()->with('subjectOffering')->find($requirementId);

        if ($schoolClass === null || $schoolClass->branch_id !== $version->branch_id || $schoolClass->academic_year_id !== $version->academic_year_id) {
            $hard[] = $this->issue('invalid_class_scope', __('Academic class does not match the timetable branch or academic year.'), ['school_class_id' => $schoolClassId]);
        }

        if ($requirement === null || $requirement->school_class_id !== $schoolClassId || $requirement->status !== 'active') {
            $hard[] = $this->issue('invalid_requirement', __('Class subject requirement is invalid or does not belong to this class.'), ['requirement_id' => $requirementId]);
        } elseif ($requirement->subjectOffering === null
            || $requirement->subjectOffering->academic_year_id !== $version->academic_year_id
            || $requirement->subjectOffering->branch_id !== $version->branch_id) {
            $hard[] = $this->issue('invalid_subject_offering', __('Subject offering does not match the timetable branch or academic year.'), ['requirement_id' => $requirementId]);
        } elseif ($requirement->preferred_days !== null && $requirement->preferred_days !== [] && ! in_array($dayOfWeek, $requirement->preferred_days, true)) {
            $soft[] = $this->issue('preferred_day_not_met', __('Scheduled day is outside the preferred days for this subject requirement.'), ['day_of_week' => $dayOfWeek]);
        }

        $pStart = $this->toMinutes($period->start_time);
        $pEnd = $this->toMinutes($period->end_time);

        // Overlapping version IDs (this version + any other published versions with overlapping effective dates)
        $overlappingVersionIds = $this->overlappingVersionIds($version);

        // 3. Class Overlap Conflict (same version + overlapping published versions)
        $classEntries = TimetableEntry::query()
            ->whereIn('timetable_version_id', $overlappingVersionIds)
            ->where('school_class_id', $schoolClassId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreEntryId !== null, static fn ($q) => $q->where('id', '!=', $ignoreEntryId))
            ->with('period')
            ->get();

        foreach ($classEntries as $existing) {
            if ($existing->period !== null && $this->timesOverlap($pStart, $pEnd, $this->toMinutes($existing->period->start_time), $this->toMinutes($existing->period->end_time))) {
                $hard[] = $this->issue('class_conflict', __('Academic class already has an overlapping session at this time.'), ['conflicting_entry_id' => $existing->id]);
                break;
            }
        }

        // 4. Teaching Assignments, Teacher Conflicts, Availability, Workload & Travel Buffer
        if ($teachingAssignmentIds === []) {
            $hard[] = $this->issue('missing_teaching_assignment', __('At least one valid teaching assignment is required for every timetable entry.'), []);
        } else {
            $assignments = TeachingAssignment::query()
                ->whereIn('id', $teachingAssignmentIds)
                ->with(['teacherProfile.staffProfile', 'teacherProfile.teachableSubjects', 'teacherProfile.subjectSpecializations'])
                ->get();

            if ($assignments->count() !== count(array_unique($teachingAssignmentIds))) {
                $hard[] = $this->issue('invalid_teaching_assignment', __('One or more teaching assignments do not exist.'), []);
            }

            foreach ($assignments as $assignment) {
                $teacherProfile = $assignment->teacherProfile;
                $staff = $teacherProfile !== null ? $teacherProfile->staffProfile : null;

                if (! $assignment->is_active || $assignment->status !== 'active') {
                    $hard[] = $this->issue('inactive_teaching_assignment', __('Teaching assignment is not active.'), ['teaching_assignment_id' => $assignment->id]);
                }

                if ($assignment->school_class_id !== $schoolClassId || $assignment->academic_year_id !== $version->academic_year_id) {
                    $hard[] = $this->issue('teaching_assignment_scope_mismatch', __('Teaching assignment does not match the academic class or academic year.'), ['teaching_assignment_id' => $assignment->id]);
                }

                if ($requirement !== null && $requirement->subjectOffering !== null && $assignment->subject_id !== $requirement->subjectOffering->subject_id) {
                    $hard[] = $this->issue('teaching_assignment_subject_mismatch', __('Teaching assignment subject does not match the class subject requirement.'), ['teaching_assignment_id' => $assignment->id]);
                }

                if ($teacherProfile === null || $staff === null || $staff->status !== StaffStatus::Active) {
                    $hard[] = $this->issue('inactive_teacher', __('Assigned teacher is not currently active.'), ['teacher_profile_id' => $assignment->teacher_profile_id]);

                    continue;
                }

                // Branch assignment check
                $hasBranchAccess = $staff->branch_id === $version->branch_id
                    || EmployeeBranchAssignment::query()
                        ->where('staff_profile_id', $staff->id)
                        ->where('branch_id', $version->branch_id)
                        ->where('status', 'active')
                        ->exists();

                if (! $hasBranchAccess) {
                    $hard[] = $this->issue('teacher_branch_mismatch', __('Assigned teacher is not assigned to this branch.'), ['teacher_profile_id' => $teacherProfile->id]);
                }

                // Specialization validation (hard if policy requires, otherwise soft warning)
                if ($requirement !== null && $requirement->subjectOffering !== null) {
                    $subjectId = $requirement->subjectOffering->subject_id;
                    $isSpecialized = $teacherProfile->teachableSubjects->contains('id', $subjectId)
                        || $teacherProfile->subjectSpecializations->contains('subject_id', $subjectId);
                    if (! $isSpecialized) {
                        $specIssue = $this->issue('teacher_specialization_mismatch', __('Teacher does not list this subject as a specialization.'), ['teacher_profile_id' => $teacherProfile->id, 'subject_id' => $subjectId]);
                        if ($settings->require_specialization_match) {
                            $hard[] = $specIssue;
                        } else {
                            $soft[] = $specIssue;
                        }
                    }
                }

                // Teacher Availability Rules (Phase 07 reuse)
                $this->checkTeacherAvailability($teacherProfile->id, $dayOfWeek, $pStart, $pEnd, $version, $settings, $hard, $soft);

                // Cross-class / Cross-branch / Cross-template / Cross-published-version Teacher Overlap + Travel Buffer + Workload
                $this->checkTeacherConflictsAndWorkload($teacherProfile->id, $version, $overlappingVersionIds, $dayOfWeek, $pStart, $pEnd, $ignoreEntryId, $settings, $hard, $soft);
            }
        }

        // 5. Classroom Validation (Suitability, Branch, Status, Double-Booking, Capacity Policy)
        if ($requirement !== null && $requirement->requires_physical_classroom && $classroomId === null) {
            $hard[] = $this->issue('classroom_required', __('This subject requirement requires a physical classroom.'), ['requirement_id' => $requirement->id]);
        }

        if ($classroomId !== null) {
            $classroom = Classroom::query()->find($classroomId);
            if ($classroom === null) {
                $hard[] = $this->issue('invalid_classroom', __('Selected classroom does not exist.'), ['classroom_id' => $classroomId]);
            } else {
                if ($classroom->status !== RecordStatus::Active) {
                    $hard[] = $this->issue('inactive_classroom', __('Selected classroom is inactive or archived.'), ['classroom_id' => $classroom->id]);
                }
                if ($classroom->branch_id !== $version->branch_id) {
                    $hard[] = $this->issue('classroom_branch_mismatch', __('Selected classroom belongs to a different branch.'), ['classroom_id' => $classroom->id]);
                }
                if ($requirement !== null && $requirement->required_classroom_type !== null && $requirement->required_classroom_type !== '' && $classroom->room_type->value !== $requirement->required_classroom_type) {
                    $hard[] = $this->issue('classroom_type_mismatch', __('Selected classroom type does not match the subject requirement.'), [
                        'required' => $requirement->required_classroom_type,
                        'actual' => $classroom->room_type->value,
                    ]);
                }
                if ($requirement !== null && is_array($requirement->required_facilities) && $requirement->required_facilities !== []) {
                    $roomFacilities = is_array($classroom->facilities) ? $classroom->facilities : [];
                    $missingFacilities = array_values(array_diff($requirement->required_facilities, $roomFacilities));
                    if ($missingFacilities !== []) {
                        $hard[] = $this->issue('classroom_facilities_missing', __('Selected classroom lacks required facilities.'), ['missing_facilities' => $missingFacilities]);
                    }
                }

                // Double-booking across same version + overlapping published versions
                $roomEntries = TimetableEntry::query()
                    ->whereIn('timetable_version_id', $overlappingVersionIds)
                    ->where('classroom_id', $classroom->id)
                    ->where('day_of_week', $dayOfWeek)
                    ->when($ignoreEntryId !== null, static fn ($q) => $q->where('id', '!=', $ignoreEntryId))
                    ->with('period')
                    ->get();

                foreach ($roomEntries as $existing) {
                    if ($existing->period !== null && $this->timesOverlap($pStart, $pEnd, $this->toMinutes($existing->period->start_time), $this->toMinutes($existing->period->end_time))) {
                        $hard[] = $this->issue('classroom_conflict', __('Classroom is already booked for another overlapping session.'), ['conflicting_entry_id' => $existing->id]);
                        break;
                    }
                }

                // Capacity Policy (using real Phase 08 active student enrollments)
                if ($schoolClass !== null) {
                    $this->checkClassroomCapacity($classroom, $schoolClass, $version->academic_year_id, $settings, $hard, $soft);
                }
            }
        }

        return ['hard' => $hard, 'soft' => $soft];
    }

    /**
     * @param  list<array{code: string, message: string, context: array<string, mixed>}>  $hard
     * @param  list<array{code: string, message: string, context: array<string, mixed>}>  $soft
     */
    private function checkTeacherAvailability(
        int $teacherProfileId,
        int $dayOfWeek,
        int $pStart,
        int $pEnd,
        TimetableVersion $version,
        TimetableSetting $settings,
        array &$hard,
        array &$soft,
    ): void {
        $rules = TeacherAvailabilityRule::query()
            ->where('teacher_profile_id', $teacherProfileId)
            ->where('day_of_week', $dayOfWeek)
            ->where(static function ($q) use ($version): void {
                $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $version->effective_to);
            })
            ->where(static function ($q) use ($version): void {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $version->effective_from);
            })
            ->get();

        if ($rules->isEmpty()) {
            if ($settings->default_availability_policy === AvailabilityPolicy::RequireExplicitRules) {
                $hard[] = $this->issue('teacher_availability_missing', __('Teacher has no explicit availability rules covering this day.'), ['teacher_profile_id' => $teacherProfileId]);
            }

            return;
        }

        $hasPreferredRule = false;
        $matchesPreferred = false;
        $matchesAvailable = false;

        foreach ($rules as $rule) {
            $rStart = $this->toMinutes($rule->start_time);
            $rEnd = $this->toMinutes($rule->end_time);

            if ($rule->availability_type === AvailabilityType::Unavailable && $this->timesOverlap($pStart, $pEnd, $rStart, $rEnd)) {
                $hard[] = $this->issue('teacher_unavailable', __('Teacher is explicitly marked unavailable during this time slot.'), ['teacher_profile_id' => $teacherProfileId]);
            }

            if ($rule->availability_type === AvailabilityType::Preferred) {
                $hasPreferredRule = true;
                if ($pStart >= $rStart && $pEnd <= $rEnd) {
                    $matchesPreferred = true;
                    $matchesAvailable = true;
                }
            }

            if ($rule->availability_type === AvailabilityType::Available && $pStart >= $rStart && $pEnd <= $rEnd) {
                $matchesAvailable = true;
            }
        }

        if ($settings->default_availability_policy === AvailabilityPolicy::RequireExplicitRules && ! $matchesAvailable) {
            $hard[] = $this->issue('teacher_outside_available_window', __('Time slot falls outside the teacher\'s explicit available windows.'), ['teacher_profile_id' => $teacherProfileId]);
        }

        if ($hasPreferredRule && ! $matchesPreferred) {
            $soft[] = $this->issue('teacher_preferred_time_not_met', __('Time slot is outside the teacher\'s preferred teaching times.'), ['teacher_profile_id' => $teacherProfileId]);
        }
    }

    /**
     * @param  list<int>  $overlappingVersionIds
     * @param  list<array{code: string, message: string, context: array<string, mixed>}>  $hard
     * @param  list<array{code: string, message: string, context: array<string, mixed>}>  $soft
     */
    private function checkTeacherConflictsAndWorkload(
        int $teacherProfileId,
        TimetableVersion $version,
        array $overlappingVersionIds,
        int $dayOfWeek,
        int $pStart,
        int $pEnd,
        ?int $ignoreEntryId,
        TimetableSetting $settings,
        array &$hard,
        array &$soft,
    ): void {
        $workloadRule = TeacherWorkloadRule::query()
            ->where('teacher_profile_id', $teacherProfileId)
            ->where(static function ($q) use ($version): void {
                $q->where('academic_year_id', $version->academic_year_id)->orWhereNull('academic_year_id');
            })
            ->orderByRaw('academic_year_id IS NULL')
            ->first();

        $maxPerDay = $workloadRule !== null ? $workloadRule->max_periods_per_day : $settings->max_periods_per_day_default;
        $maxPerWeek = $workloadRule !== null ? $workloadRule->max_periods_per_week : $settings->max_periods_per_week_default;
        $maxConsecutive = $workloadRule !== null ? $workloadRule->max_consecutive_periods : $settings->max_consecutive_periods_default;
        $travelMinutes = $workloadRule !== null ? $workloadRule->min_branch_travel_minutes : $settings->min_branch_travel_minutes;

        $teacherEntries = TimetableEntry::query()
            ->whereIn('timetable_version_id', $overlappingVersionIds)
            ->when($ignoreEntryId !== null, static fn ($q) => $q->where('id', '!=', $ignoreEntryId))
            ->whereHas('entryTeachers', static fn ($q) => $q->where('teacher_profile_id', $teacherProfileId))
            ->with(['period', 'version:id,branch_id'])
            ->get();

        $weeklyCount = $teacherEntries->count() + 1;
        $dailySlots = [['start' => $pStart, 'end' => $pEnd, 'branch_id' => $version->branch_id]];

        foreach ($teacherEntries as $existing) {
            if ($existing->day_of_week !== $dayOfWeek || $existing->period === null) {
                continue;
            }
            $eStart = $this->toMinutes($existing->period->start_time);
            $eEnd = $this->toMinutes($existing->period->end_time);
            $eBranchId = $existing->version !== null ? $existing->version->branch_id : $version->branch_id;

            if ($this->timesOverlap($pStart, $pEnd, $eStart, $eEnd)) {
                $hard[] = $this->issue('teacher_conflict', __('Teacher already has an overlapping session (possibly in another class, template, or branch).'), [
                    'teacher_profile_id' => $teacherProfileId,
                    'conflicting_entry_id' => $existing->id,
                ]);
            } elseif ($eBranchId !== $version->branch_id) {
                $gap = $pStart >= $eEnd ? ($pStart - $eEnd) : ($eStart - $pEnd);
                if ($gap < $travelMinutes) {
                    $hard[] = $this->issue('multi_branch_travel_conflict', __('Insufficient travel buffer between branches for this teacher.'), [
                        'teacher_profile_id' => $teacherProfileId,
                        'required_minutes' => $travelMinutes,
                        'actual_gap_minutes' => $gap,
                    ]);
                }
            }

            $dailySlots[] = ['start' => $eStart, 'end' => $eEnd, 'branch_id' => $eBranchId];
        }

        $dailyCount = count($dailySlots);
        if ($dailyCount > $maxPerDay) {
            $hard[] = $this->issue('teacher_daily_workload_exceeded', __('Teacher exceeds configured maximum periods per day.'), [
                'teacher_profile_id' => $teacherProfileId,
                'count' => $dailyCount,
                'limit' => $maxPerDay,
            ]);
        }

        if ($weeklyCount > $maxPerWeek) {
            $hard[] = $this->issue('teacher_weekly_workload_exceeded', __('Teacher exceeds configured maximum periods per week.'), [
                'teacher_profile_id' => $teacherProfileId,
                'count' => $weeklyCount,
                'limit' => $maxPerWeek,
            ]);
        } elseif ($weeklyCount >= (int) ceil($maxPerWeek * 0.9)) {
            $soft[] = $this->issue('teacher_workload_near_limit', __('Teacher is approaching their maximum weekly workload.'), [
                'teacher_profile_id' => $teacherProfileId,
                'count' => $weeklyCount,
                'limit' => $maxPerWeek,
            ]);
        }

        // Consecutive periods check (slots with <= 5 min gap treated as consecutive)
        usort($dailySlots, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        $streak = 1;
        $maxStreak = 1;
        for ($i = 1, $n = count($dailySlots); $i < $n; $i++) {
            if (($dailySlots[$i]['start'] - $dailySlots[$i - 1]['end']) <= 5) {
                $streak++;
                $maxStreak = max($maxStreak, $streak);
            } else {
                $streak = 1;
            }
        }
        if ($maxStreak > $maxConsecutive) {
            $soft[] = $this->issue('teacher_consecutive_periods_exceeded', __('Teacher exceeds recommended consecutive teaching periods.'), [
                'teacher_profile_id' => $teacherProfileId,
                'consecutive' => $maxStreak,
                'limit' => $maxConsecutive,
            ]);
        }
    }

    /**
     * @param  list<array{code: string, message: string, context: array<string, mixed>}>  $hard
     * @param  list<array{code: string, message: string, context: array<string, mixed>}>  $soft
     */
    private function checkClassroomCapacity(
        Classroom $classroom,
        SchoolClass $schoolClass,
        int $academicYearId,
        TimetableSetting $settings,
        array &$hard,
        array &$soft,
    ): void {
        $activeEnrollmentCount = StudentEnrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active)
            ->count();

        $effectiveCapacity = (int) floor($classroom->capacity * ($settings->capacity_threshold_percent / 100));

        if ($settings->classroom_capacity_policy === 'active_enrollment') {
            if ($activeEnrollmentCount === 0) {
                if ($schoolClass->capacity > $effectiveCapacity) {
                    $soft[] = $this->issue('classroom_capacity_fallback_warning', __('No active enrollments recorded yet; class configured capacity exceeds classroom capacity.'), [
                        'class_capacity' => $schoolClass->capacity,
                        'room_capacity' => $classroom->capacity,
                    ]);
                }

                return;
            }
            if ($activeEnrollmentCount > $effectiveCapacity) {
                $hard[] = $this->issue('classroom_capacity_exceeded', __('Active student enrollment count exceeds classroom capacity.'), [
                    'active_enrollments' => $activeEnrollmentCount,
                    'room_capacity' => $classroom->capacity,
                ]);
            }

            return;
        }

        $targetCount = $activeEnrollmentCount > 0 ? $activeEnrollmentCount : $schoolClass->capacity;
        if ($targetCount > $effectiveCapacity) {
            $hard[] = $this->issue('classroom_capacity_exceeded', __('Class size exceeds configured classroom capacity threshold.'), [
                'target_count' => $targetCount,
                'effective_capacity' => $effectiveCapacity,
            ]);
        }
    }

    /**
     * Returns this version ID plus any OTHER published versions with overlapping effective dates
     * that will NOT be superseded when this version is published (e.g., other branches or other shifts/templates).
     *
     * @return list<int>
     */
    public function overlappingVersionIds(TimetableVersion $version): array
    {
        $ids = TimetableVersion::query()
            ->where('status', TimetableVersionStatus::Published)
            ->where('id', '!=', $version->id)
            ->whereDate('effective_from', '<=', $version->effective_to)
            ->whereDate('effective_to', '>=', $version->effective_from)
            ->where(static function ($q) use ($version): void {
                $q->where('branch_id', '!=', $version->branch_id)
                    ->orWhere('academic_year_id', '!=', $version->academic_year_id)
                    ->orWhere('timetable_template_id', '!=', $version->timetable_template_id);
            })
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $ids[] = $version->id;

        return array_values(array_unique($ids));
    }

    private function resolveSchedule(int $branchId): ?SchoolSchedule
    {
        return SchoolSchedule::query()
            ->where('branch_id', $branchId)
            ->first()
            ?? SchoolSchedule::query()->whereNull('branch_id')->first();
    }

    private function toMinutes(string $time): int
    {
        $parts = explode(':', $time);
        $h = (int) $parts[0];
        $m = (int) ($parts[1] ?? 0);

        return ($h * 60) + $m;
    }

    private function timesOverlap(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        return $aStart < $bEnd && $bStart < $aEnd;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{code: string, message: string, context: array<string, mixed>}
     */
    private function issue(string $code, string $message, array $context): array
    {
        return ['code' => $code, 'message' => $message, 'context' => $context];
    }
}
