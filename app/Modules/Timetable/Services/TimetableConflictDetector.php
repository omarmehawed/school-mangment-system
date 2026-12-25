<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Models\TeacherAvailabilityRule;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Timetable\Enums\AvailabilityPolicy;
use App\Modules\Timetable\Enums\ConflictSeverity;
use App\Modules\Timetable\Enums\EntryType;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TeacherWorkloadRule;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Support\Collection;

/**
 * Real-time & full-version conflict detection engine.
 */
final class TimetableConflictDetector
{
    /**
     * Validate a candidate single entry before saving (create or update).
     *
     * @param  list<int>  $teacherProfileIds
     * @return list<array{
     *   code: string,
     *   severity: string,
     *   message_en: string,
     *   message_ar: string,
     *   details: array<string, mixed>
     * }>
     */
    public function detectForCandidate(
        TimetableVersion $version,
        int $schoolClassId,
        int $dayOfWeek,
        TimetableTemplatePeriod $period,
        ?int $subjectId,
        array $teacherProfileIds,
        ?int $classroomId,
        EntryType $entryType = EntryType::Teaching,
        ?int $ignoreEntryId = null,
    ): array {
        $conflicts = [];
        $settings = TimetableSetting::current();

        // 1. Branch working days & opening/closing hours
        $schedule = SchoolSchedule::query()
            ->where('branch_id', $version->branch_id)
            ->first()
            ?? SchoolSchedule::query()->whereNull('branch_id')->first();

        if ($schedule) {
            $workingDays = array_map('intval', $schedule->working_days ?? [0, 1, 2, 3, 4]);
            if (! in_array($dayOfWeek, $workingDays, true)) {
                $conflicts[] = $this->conflict(
                    'outside_working_days',
                    ConflictSeverity::Hard,
                    'Selected day is not a configured working day for this branch.',
                    'اليوم المختار ليس من أيام العمل المعتمدة لهذا الفرع.',
                    ['day_of_week' => $dayOfWeek],
                );
            }

            if ($schedule->opening_time && $schedule->closing_time) {
                $pStart = substr($period->start_time, 0, 5);
                $pEnd = substr($period->end_time, 0, 5);
                $open = substr($schedule->opening_time, 0, 5);
                $close = substr($schedule->closing_time, 0, 5);
                if ($pStart < $open || $pEnd > $close) {
                    $conflicts[] = $this->conflict(
                        'outside_working_hours',
                        ConflictSeverity::Hard,
                        "Period ({$pStart}–{$pEnd}) falls outside branch operating hours ({$open}–{$close}).",
                        "توقيت الحصة ({$pStart}–{$pEnd}) يقع خارج ساعات عمل الفرع ({$open}–{$close}).",
                        ['period_start' => $pStart, 'period_end' => $pEnd, 'opening' => $open, 'closing' => $close],
                    );
                }
            }
        }

        // Load all other entries in this version on the same day for overlap checks
        $sameDayEntries = TimetableEntry::query()
            ->with(['period', 'schoolClass.gradeLevel', 'subject', 'classroom', 'entryTeachers.teacherProfile.staffProfile'])
            ->where('timetable_version_id', $version->id)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreEntryId !== null, fn ($q) => $q->where('id', '!=', $ignoreEntryId))
            ->get();

        $pStartMin = $this->toMinutes($period->start_time);
        $pEndMin = $this->toMinutes($period->end_time);

        // 2. Class double-booking
        foreach ($sameDayEntries as $other) {
            if ($other->school_class_id !== $schoolClassId || ! $other->period) {
                continue;
            }
            if ($this->overlaps($pStartMin, $pEndMin, $this->toMinutes($other->period->start_time), $this->toMinutes($other->period->end_time))) {
                $conflicts[] = $this->conflict(
                    'class_double_booked',
                    ConflictSeverity::Hard,
                    'This class already has a scheduled lesson during this time slot.',
                    'هذا الفصل لديه حصة أخرى مجدولة في نفس التوقيت.',
                    ['conflicting_entry_id' => $other->id, 'day_of_week' => $dayOfWeek],
                );
                break;
            }
        }

        // 3. Classroom double-booking
        if ($classroomId !== null) {
            foreach ($sameDayEntries as $other) {
                if ($other->classroom_id !== $classroomId || ! $other->period) {
                    continue;
                }
                if ($this->overlaps($pStartMin, $pEndMin, $this->toMinutes($other->period->start_time), $this->toMinutes($other->period->end_time))) {
                    $roomName = $other->classroom?->name ?? "#{$classroomId}";
                    $classNameEn = $other->schoolClass?->name_en ?? '';
                    $classNameAr = $other->schoolClass?->name_ar ?? '';
                    $conflicts[] = $this->conflict(
                        'classroom_double_booked',
                        ConflictSeverity::Hard,
                        "Classroom {$roomName} is already booked for {$classNameEn} during this period.",
                        "القاعة {$roomName} محجوزة بالفعل للفصل {$classNameAr} في نفس الحصة.",
                        [
                            'conflicting_entry_id' => $other->id,
                            'classroom_id' => $classroomId,
                            'classroom_name' => $roomName,
                            'conflicting_class_en' => $classNameEn,
                            'conflicting_class_ar' => $classNameAr,
                            'day_of_week' => $dayOfWeek,
                            'start_time' => substr($other->period->start_time, 0, 5),
                            'end_time' => substr($other->period->end_time, 0, 5),
                        ],
                    );
                    break;
                }
            }
        }

        // 4. Teacher double-booking + availability + inter-branch travel + specialization + workload
        if ($teacherProfileIds !== []) {
            $teachers = TeacherProfile::query()
                ->with(['staffProfile', 'teachableSubjects'])
                ->whereIn('id', $teacherProfileIds)
                ->get()
                ->keyBy('id');

            $subject = $subjectId ? Subject::query()->find($subjectId) : null;

            foreach ($teacherProfileIds as $teacherId) {
                $teacher = $teachers->get($teacherId);
                $teacherNameEn = $teacher?->staffProfile?->full_name_en ?? "Teacher #{$teacherId}";
                $teacherNameAr = $teacher?->staffProfile?->full_name_ar ?? "المعلم #{$teacherId}";

                // 4a. Same-version double-booking
                foreach ($sameDayEntries as $other) {
                    if (! $other->period) {
                        continue;
                    }
                    $hasTeacher = $other->entryTeachers->contains('teacher_profile_id', $teacherId);
                    if (! $hasTeacher) {
                        continue;
                    }
                    if ($this->overlaps($pStartMin, $pEndMin, $this->toMinutes($other->period->start_time), $this->toMinutes($other->period->end_time))) {
                        $classNameEn = trim(($other->schoolClass?->gradeLevel?->name_en ?? '').' — '.($other->schoolClass?->name_en ?? ''));
                        $classNameAr = trim(($other->schoolClass?->gradeLevel?->name_ar ?? '').' — '.($other->schoolClass?->name_ar ?? ''));
                        $subjEn = $other->subject?->name_en ?? '';
                        $subjAr = $other->subject?->name_ar ?? '';
                        $timeRange = substr($other->period->start_time, 0, 5).'–'.substr($other->period->end_time, 0, 5);

                        $conflicts[] = $this->conflict(
                            'teacher_double_booked',
                            ConflictSeverity::Hard,
                            "{$teacherNameEn} is already assigned to {$classNameEn} ({$subjEn}) during {$timeRange}.",
                            "المعلم {$teacherNameAr} لديه حصة أخرى بالفعل في {$classNameAr} ({$subjAr}) خلال {$timeRange}.",
                            [
                                'conflicting_entry_id' => $other->id,
                                'teacher_profile_id' => $teacherId,
                                'teacher_name_en' => $teacherNameEn,
                                'teacher_name_ar' => $teacherNameAr,
                                'conflicting_class_id' => $other->school_class_id,
                                'conflicting_class_en' => $classNameEn,
                                'conflicting_class_ar' => $classNameAr,
                                'conflicting_subject_en' => $subjEn,
                                'conflicting_subject_ar' => $subjAr,
                                'day_of_week' => $dayOfWeek,
                                'time_range' => $timeRange,
                            ],
                        );
                        break;
                    }
                }

                // 4b. Cross-branch overlap / travel gap against published versions in other branches
                $otherBranchEntries = TimetableEntry::query()
                    ->with(['period', 'version.branch', 'schoolClass'])
                    ->where('day_of_week', $dayOfWeek)
                    ->whereHas('entryTeachers', fn ($q) => $q->where('teacher_profile_id', $teacherId))
                    ->whereHas('version', function ($q) use ($version): void {
                        $q->where('academic_year_id', $version->academic_year_id)
                            ->where('branch_id', '!=', $version->branch_id)
                            ->where('status', 'published');
                    })
                    ->get();

                $workloadRule = TeacherWorkloadRule::query()
                    ->where('teacher_profile_id', $teacherId)
                    ->where(function ($q) use ($version): void {
                        $q->where('academic_year_id', $version->academic_year_id)
                            ->orWhereNull('academic_year_id');
                    })
                    ->orderByRaw('academic_year_id IS NULL')
                    ->first();

                $minTravel = $workloadRule?->min_branch_travel_minutes ?? $settings->min_branch_travel_minutes;

                foreach ($otherBranchEntries as $ob) {
                    if (! $ob->period) {
                        continue;
                    }
                    $oStart = $this->toMinutes($ob->period->start_time);
                    $oEnd = $this->toMinutes($ob->period->end_time);
                    $gap = max($pStartMin - $oEnd, $oStart - $pEndMin);
                    if ($this->overlaps($pStartMin, $pEndMin, $oStart, $oEnd) || $gap < $minTravel) {
                        $branchNameEn = $ob->version?->branch?->name_en ?? 'another branch';
                        $branchNameAr = $ob->version?->branch?->name_ar ?? 'فرع آخر';
                        $conflicts[] = $this->conflict(
                            'teacher_branch_travel_conflict',
                            ConflictSeverity::Hard,
                            "{$teacherNameEn} has a conflicting or insufficient travel gap ({$minTravel}m) with {$branchNameEn}.",
                            "المعلم {$teacherNameAr} لديه تعارض أو فارق انتقال غير كافٍ ({$minTravel} دقيقة) مع {$branchNameAr}.",
                            ['teacher_profile_id' => $teacherId, 'conflicting_branch_en' => $branchNameEn],
                        );
                        break;
                    }
                }

                // 4c. Teacher availability rules
                $availRules = TeacherAvailabilityRule::query()
                    ->where('teacher_profile_id', $teacherId)
                    ->where('day_of_week', $dayOfWeek)
                    ->get();

                $blockedByUnavailable = $availRules->first(function (TeacherAvailabilityRule $rule) use ($pStartMin, $pEndMin): bool {
                    if ($rule->availability_type !== AvailabilityType::Unavailable) {
                        return false;
                    }

                    return $this->overlaps($pStartMin, $pEndMin, $this->toMinutes($rule->start_time), $this->toMinutes($rule->end_time));
                });

                if ($blockedByUnavailable !== null) {
                    $conflicts[] = $this->conflict(
                        'teacher_unavailable',
                        ConflictSeverity::Hard,
                        "{$teacherNameEn} is marked unavailable during this time slot.",
                        "المعلم {$teacherNameAr} غير متاح خلال هذه الفترة.",
                        ['teacher_profile_id' => $teacherId, 'day_of_week' => $dayOfWeek],
                    );
                } elseif ($settings->default_availability_policy === AvailabilityPolicy::RequireExplicitRules) {
                    $explicitAvailable = $availRules->first(function (TeacherAvailabilityRule $rule) use ($pStartMin, $pEndMin): bool {
                        if ($rule->availability_type !== AvailabilityType::Available) {
                            return false;
                        }

                        return $this->toMinutes($rule->start_time) <= $pStartMin && $this->toMinutes($rule->end_time) >= $pEndMin;
                    });
                    if ($explicitAvailable === null) {
                        $conflicts[] = $this->conflict(
                            'teacher_no_explicit_availability',
                            ConflictSeverity::Hard,
                            "{$teacherNameEn} has no explicit availability rule covering this period.",
                            "لا توجد قاعدة توافر صريحة للمعلم {$teacherNameAr} تغطي هذه الحصة.",
                            ['teacher_profile_id' => $teacherId, 'day_of_week' => $dayOfWeek],
                        );
                    }
                }

                // 4d. Specialization / department match (if teaching entry & policy requires)
                if ($entryType === EntryType::Teaching && $subject && $teacher && $settings->require_specialization_match) {
                    $matchesDept = $subject->academic_department_id === null
                        || $teacher->academic_department_id === $subject->academic_department_id;
                    $matchesTeachable = $teacher->teachableSubjects->contains('id', $subject->id);

                    if (! $matchesDept && ! $matchesTeachable) {
                        $conflicts[] = $this->conflict(
                            'teacher_specialization_mismatch',
                            ConflictSeverity::Hard,
                            "{$teacherNameEn} does not belong to the {$subject->name_en} department or specialization.",
                            "المعلم {$teacherNameAr} لا ينتمي إلى قسم أو تخصص مادة {$subject->name_ar}.",
                            ['teacher_profile_id' => $teacherId, 'subject_id' => $subject->id],
                        );
                    }
                }

                // 4e. Teacher daily & weekly workload limits (Soft Warning)
                $maxDay = $workloadRule?->max_periods_per_day ?? $settings->max_periods_per_day_default;
                $maxWeek = $workloadRule?->max_periods_per_week ?? $settings->max_periods_per_week_default;

                $dayCount = $sameDayEntries->filter(fn (TimetableEntry $e) => $e->entryTeachers->contains('teacher_profile_id', $teacherId))->count() + 1;
                if ($dayCount > $maxDay) {
                    $conflicts[] = $this->conflict(
                        'teacher_daily_workload_exceeded',
                        ConflictSeverity::Soft,
                        "{$teacherNameEn} exceeds daily workload ({$dayCount}/{$maxDay} periods).",
                        "تجاوز المعلم {$teacherNameAr} الحد اليومي للنصاب ({$dayCount}/{$maxDay} حصص).",
                        ['teacher_profile_id' => $teacherId, 'count' => $dayCount, 'limit' => $maxDay],
                    );
                }

                $weekCount = TimetableEntry::query()
                    ->where('timetable_version_id', $version->id)
                    ->when($ignoreEntryId !== null, fn ($q) => $q->where('id', '!=', $ignoreEntryId))
                    ->whereHas('entryTeachers', fn ($q) => $q->where('teacher_profile_id', $teacherId))
                    ->count() + 1;

                if ($weekCount > $maxWeek) {
                    $conflicts[] = $this->conflict(
                        'teacher_weekly_workload_exceeded',
                        ConflictSeverity::Soft,
                        "{$teacherNameEn} exceeds weekly workload ({$weekCount}/{$maxWeek} periods).",
                        "تجاوز المعلم {$teacherNameAr} النصاب الأسبوعي ({$weekCount}/{$maxWeek} حصص).",
                        ['teacher_profile_id' => $teacherId, 'count' => $weekCount, 'limit' => $maxWeek],
                    );
                }
            }
        }

        // 5. Classroom capacity & required room type check
        if ($classroomId !== null) {
            $classroom = Classroom::query()->find($classroomId);
            $schoolClass = SchoolClass::query()->withCount('enrollments')->find($schoolClassId);

            if ($classroom && $schoolClass) {
                $neededSeats = $settings->classroom_capacity_policy === 'class_capacity'
                    ? $schoolClass->capacity
                    : (int) ($schoolClass->enrollments_count ?: $schoolClass->capacity);
                $effectiveCap = (int) floor($classroom->capacity * ($settings->capacity_threshold_percent / 100));

                if ($neededSeats > $effectiveCap && $effectiveCap > 0) {
                    $conflicts[] = $this->conflict(
                        'classroom_capacity_insufficient',
                        ConflictSeverity::Soft,
                        "Classroom {$classroom->name} capacity ({$classroom->capacity}) is below class size ({$neededSeats}).",
                        "سعة القاعة {$classroom->name} ({$classroom->capacity}) أقل من عدد طلاب الفصل ({$neededSeats}).",
                        ['classroom_id' => $classroomId, 'capacity' => $classroom->capacity, 'needed' => $neededSeats],
                    );
                }
            }

            if ($classroom && $subjectId !== null) {
                $req = ClassSubjectRequirement::query()
                    ->where('school_class_id', $schoolClassId)
                    ->whereHas('subjectOffering', fn ($q) => $q->where('subject_id', $subjectId))
                    ->first();

                if ($req && $req->required_classroom_type && $classroom->room_type->value !== $req->required_classroom_type) {
                    $conflicts[] = $this->conflict(
                        'classroom_type_mismatch',
                        ConflictSeverity::Soft,
                        "Subject requires classroom type '{$req->required_classroom_type}', but {$classroom->name} is '{$classroom->room_type->value}'.",
                        "المادة تتطلب قاعة من نوع '{$req->required_classroom_type}' بينما القاعة {$classroom->name} من نوع '{$classroom->room_type->value}'.",
                        ['classroom_id' => $classroomId, 'required' => $req->required_classroom_type, 'actual' => $classroom->room_type->value],
                    );
                }
            }
        }

        return $conflicts;
    }

    /**
     * Full conflict scan across all entries in a TimetableVersion.
     *
     * @return array{hard: list<array<string, mixed>>, soft: list<array<string, mixed>>}
     */
    public function scanVersion(TimetableVersion $version): array
    {
        $entries = TimetableEntry::query()
            ->with(['period', 'entryTeachers'])
            ->where('timetable_version_id', $version->id)
            ->get();

        $hard = [];
        $soft = [];
        $seenKeys = [];

        foreach ($entries as $entry) {
            if (! $entry->period) {
                continue;
            }
            $teacherIds = array_values($entry->entryTeachers->pluck('teacher_profile_id')->map(fn ($id): int => (int) $id)->all());
            $found = $this->detectForCandidate(
                $version,
                $entry->school_class_id,
                $entry->day_of_week,
                $entry->period,
                $entry->subject_id,
                $teacherIds,
                $entry->classroom_id,
                $entry->entry_type,
                $entry->id,
            );

            foreach ($found as $c) {
                $dedupeKey = $c['code'].':'.$entry->day_of_week.':'.$entry->timetable_template_period_id.':'.($c['details']['teacher_profile_id'] ?? $c['details']['classroom_id'] ?? $entry->school_class_id);
                if (isset($seenKeys[$dedupeKey])) {
                    continue;
                }
                $seenKeys[$dedupeKey] = true;
                $c['entry_id'] = $entry->id;
                $c['school_class_id'] = $entry->school_class_id;

                if ($c['severity'] === ConflictSeverity::Hard->value) {
                    $hard[] = $c;
                } else {
                    $soft[] = $c;
                }
            }
        }

        return ['hard' => $hard, 'soft' => $soft];
    }

    /**
     * Returns IDs of active classrooms in the branch that are NOT booked at (dayOfWeek, period).
     *
     * @return Collection<int, Classroom>
     */
    public function availableClassrooms(
        TimetableVersion $version,
        int $dayOfWeek,
        TimetableTemplatePeriod $period,
        ?int $ignoreEntryId = null,
    ): Collection {
        $pStart = $this->toMinutes($period->start_time);
        $pEnd = $this->toMinutes($period->end_time);

        $bookedIds = TimetableEntry::query()
            ->with('period')
            ->where('timetable_version_id', $version->id)
            ->where('day_of_week', $dayOfWeek)
            ->whereNotNull('classroom_id')
            ->when($ignoreEntryId !== null, fn ($q) => $q->where('id', '!=', $ignoreEntryId))
            ->get()
            ->filter(function (TimetableEntry $e) use ($pStart, $pEnd): bool {
                if (! $e->period) {
                    return false;
                }

                return $this->overlaps($pStart, $pEnd, $this->toMinutes($e->period->start_time), $this->toMinutes($e->period->end_time));
            })
            ->pluck('classroom_id')
            ->unique()
            ->values()
            ->all();

        return Classroom::query()
            ->where('branch_id', $version->branch_id)
            ->where('status', 'active')
            ->when($bookedIds !== [], fn ($q) => $q->whereNotIn('id', $bookedIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array{code: string, severity: string, message_en: string, message_ar: string, details: array<string, mixed>}
     */
    private function conflict(
        string $code,
        ConflictSeverity $severity,
        string $messageEn,
        string $messageAr,
        array $details = [],
    ): array {
        return [
            'code' => $code,
            'severity' => $severity->value,
            'message_en' => $messageEn,
            'message_ar' => $messageAr,
            'details' => $details,
        ];
    }

    private function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $h * 60 + $m;
    }

    private function overlaps(int $startA, int $endA, int $startB, int $endB): bool
    {
        return $startA < $endB && $startB < $endA;
    }
}
