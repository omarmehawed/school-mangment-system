<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Support\Collection;

/**
 * Single-source-of-truth query service deriving all Timetable Views
 * (Class, Teacher, Classroom Availability, Daily, Branch) from `timetable_entries`.
 *
 * Visually merges consecutive identical periods in Teacher & Class views
 * while keeping every period atomic in the database.
 */
final class TimetableQueryService
{
    /**
     * @return list<int>
     */
    public function workingDaysForBranch(int $branchId): array
    {
        $schedule = SchoolSchedule::query()
            ->where('branch_id', $branchId)
            ->first()
            ?? SchoolSchedule::query()->whereNull('branch_id')->first();

        $days = $schedule?->working_days;
        if (! is_array($days) || $days === []) {
            return [0, 1, 2, 3, 4]; // Sun-Thu default
        }

        return array_values(array_map('intval', $days));
    }

    public function latestPublishedForBranch(
        int $branchId,
        ?int $academicYearId = null,
        ?int $academicTermId = null,
    ): ?TimetableVersion {
        return TimetableVersion::query()
            ->with(['branch', 'academicYear', 'academicTerm', 'template.periods'])
            ->where('branch_id', $branchId)
            ->where('status', TimetableVersionStatus::Published->value)
            ->when($academicYearId !== null, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($academicTermId !== null, fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Builds the unified schedule payload (desktop matrix + mobile day-grouped merged blocks)
     * for a specific Academic Class (Student perspective).
     *
     * @return array<string, mixed>
     */
    public function forClass(TimetableVersion $version, int $schoolClassId): array
    {
        $periods = $this->templatePeriods($version);
        $workingDays = $this->workingDaysForBranch($version->branch_id);

        $entries = TimetableEntry::query()
            ->with([
                'period',
                'subject.academicDepartment',
                'classroom',
                'schoolClass.gradeLevel',
                'entryTeachers.teacherProfile.staffProfile',
            ])
            ->where('timetable_version_id', $version->id)
            ->where('school_class_id', $schoolClassId)
            ->get();

        return $this->buildProjection($workingDays, $periods, $entries);
    }

    /**
     * Builds the unified schedule payload (desktop matrix + mobile day-grouped merged blocks)
     * for a specific Teacher across all classes they teach.
     *
     * @return array<string, mixed>
     */
    public function forTeacher(TimetableVersion $version, int $teacherProfileId): array
    {
        $periods = $this->templatePeriods($version);
        $workingDays = $this->workingDaysForBranch($version->branch_id);

        $entries = TimetableEntry::query()
            ->with([
                'period',
                'subject.academicDepartment',
                'classroom',
                'schoolClass.gradeLevel',
                'entryTeachers.teacherProfile.staffProfile',
            ])
            ->where('timetable_version_id', $version->id)
            ->whereHas('entryTeachers', fn ($q) => $q->where('teacher_profile_id', $teacherProfileId))
            ->get();

        return $this->buildProjection($workingDays, $periods, $entries);
    }

    /**
     * Builds the schedule for a specific Classroom.
     *
     * @return array<string, mixed>
     */
    public function forClassroom(TimetableVersion $version, int $classroomId): array
    {
        $periods = $this->templatePeriods($version);
        $workingDays = $this->workingDaysForBranch($version->branch_id);

        $entries = TimetableEntry::query()
            ->with([
                'period',
                'subject.academicDepartment',
                'classroom',
                'schoolClass.gradeLevel',
                'entryTeachers.teacherProfile.staffProfile',
            ])
            ->where('timetable_version_id', $version->id)
            ->where('classroom_id', $classroomId)
            ->get();

        return $this->buildProjection($workingDays, $periods, $entries);
    }

    /**
     * Classroom availability & occupancy overview across the branch.
     *
     * @return array<string, mixed>
     */
    public function classroomAvailability(TimetableVersion $version, ?int $dayOfWeek = null): array
    {
        $periods = $this->templatePeriods($version)->where('period_type', 'teaching')->values();
        $workingDays = $this->workingDaysForBranch($version->branch_id);
        $targetDay = $dayOfWeek ?? ($workingDays[0] ?? 0);

        $classrooms = Classroom::query()
            ->where('branch_id', $version->branch_id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $entries = TimetableEntry::query()
            ->with(['schoolClass.gradeLevel', 'subject', 'entryTeachers.teacherProfile.staffProfile'])
            ->where('timetable_version_id', $version->id)
            ->where('day_of_week', $targetDay)
            ->whereNotNull('classroom_id')
            ->get();

        $byRoomPeriod = [];
        foreach ($entries as $e) {
            $byRoomPeriod[$e->classroom_id][$e->timetable_template_period_id] = $this->serializeEntry($e);
        }

        $totalSlotsPerRoom = max(1, $periods->count());
        $rows = $classrooms->map(function (Classroom $room) use ($periods, $byRoomPeriod, $totalSlotsPerRoom): array {
            $slots = [];
            $occupied = 0;
            foreach ($periods as $p) {
                $booking = $byRoomPeriod[$room->id][$p->id] ?? null;
                if ($booking !== null) {
                    $occupied++;
                }
                $slots[$p->id] = $booking;
            }

            return [
                'classroom_id' => $room->id,
                'name' => $room->name,
                'code' => $room->code,
                'room_type' => $room->room_type->value,
                'capacity' => $room->capacity,
                'building' => $room->building,
                'floor' => $room->floor,
                'occupied_count' => $occupied,
                'free_count' => $totalSlotsPerRoom - $occupied,
                'utilization_percent' => (int) round(($occupied / $totalSlotsPerRoom) * 100),
                'slots' => $slots,
            ];
        })->values()->all();

        return [
            'day_of_week' => $targetDay,
            'working_days' => $workingDays,
            'periods' => $periods->map(fn (TimetableTemplatePeriod $p): array => $this->serializePeriod($p))->values()->all(),
            'rooms' => $rows,
        ];
    }

    /**
     * Daily school-wide view (all active classes × periods for a single day).
     *
     * @return array<string, mixed>
     */
    public function forDaily(TimetableVersion $version, int $dayOfWeek): array
    {
        $periods = $this->templatePeriods($version);
        $classes = SchoolClass::query()
            ->with(['gradeLevel', 'classroom'])
            ->where('branch_id', $version->branch_id)
            ->where('academic_year_id', $version->academic_year_id)
            ->where('status', 'active')
            ->orderBy('grade_level_id')
            ->orderBy('name_en')
            ->get();

        $entries = TimetableEntry::query()
            ->with(['subject.academicDepartment', 'classroom', 'entryTeachers.teacherProfile.staffProfile'])
            ->where('timetable_version_id', $version->id)
            ->where('day_of_week', $dayOfWeek)
            ->get();

        $byClassPeriod = [];
        foreach ($entries as $e) {
            $byClassPeriod[$e->school_class_id][$e->timetable_template_period_id] = $this->serializeEntry($e);
        }

        return [
            'day_of_week' => $dayOfWeek,
            'periods' => $periods->map(fn (TimetableTemplatePeriod $p): array => $this->serializePeriod($p))->values()->all(),
            'classes' => $classes->map(fn (SchoolClass $c): array => [
                'id' => $c->id,
                'name_en' => $c->name_en,
                'name_ar' => $c->name_ar,
                'grade_name_en' => $c->gradeLevel?->name_en ?? '',
                'grade_name_ar' => $c->gradeLevel?->name_ar ?? '',
                'slots' => $byClassPeriod[$c->id] ?? [],
            ])->values()->all(),
        ];
    }

    /**
     * Builds both the raw period map AND consecutive-merged blocks per day.
     *
     * @param  list<int>  $workingDays
     * @param  Collection<int, TimetableTemplatePeriod>  $periods
     * @param  Collection<int, TimetableEntry>  $entries
     * @return array<string, mixed>
     */
    private function buildProjection(array $workingDays, Collection $periods, Collection $entries): array
    {
        $serializedPeriods = $periods->map(fn (TimetableTemplatePeriod $p): array => $this->serializePeriod($p))->values()->all();

        $byDayPeriod = [];
        foreach ($entries as $entry) {
            $byDayPeriod[$entry->day_of_week][$entry->timetable_template_period_id] = $this->serializeEntry($entry);
        }

        // Build visually merged consecutive blocks per day (same subject + class + classroom + teacher set)
        $daysMerged = [];
        foreach ($workingDays as $day) {
            $dayPeriods = $periods->filter(
                fn (TimetableTemplatePeriod $p): bool => $p->day_of_week === null || $p->day_of_week === $day
            )->values();

            $blocks = [];
            $count = $dayPeriods->count();
            $i = 0;

            while ($i < $count) {
                /** @var TimetableTemplatePeriod $p */
                $p = $dayPeriods[$i];
                $cell = $byDayPeriod[$day][$p->id] ?? null;

                if ($cell === null) {
                    $i++;

                    continue;
                }

                $span = 1;
                $endTime = substr($p->end_time, 0, 5);
                $periodNumbers = [$p->period_number];
                $periodIds = [$p->id];

                while ($i + $span < $count) {
                    /** @var TimetableTemplatePeriod $nextP */
                    $nextP = $dayPeriods[$i + $span];
                    if ($nextP->period_type->value !== 'teaching') {
                        break;
                    }
                    $nextCell = $byDayPeriod[$day][$nextP->id] ?? null;
                    if ($nextCell === null || ! $this->canMergeCells($cell, $nextCell)) {
                        break;
                    }
                    $endTime = substr($nextP->end_time, 0, 5);
                    $periodNumbers[] = $nextP->period_number;
                    $periodIds[] = $nextP->id;
                    $span++;
                }

                $blocks[] = array_merge($cell, [
                    'start_period_id' => $p->id,
                    'start_period_index' => $i,
                    'span' => $span,
                    'period_ids' => $periodIds,
                    'period_numbers' => $periodNumbers,
                    'start_time' => substr($p->start_time, 0, 5),
                    'end_time' => $endTime,
                ]);

                $i += $span;
            }

            $daysMerged[$day] = $blocks;
        }

        return [
            'working_days' => $workingDays,
            'periods' => $serializedPeriods,
            'grid' => $byDayPeriod,
            'merged_by_day' => $daysMerged,
            'total_sessions' => $entries->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function canMergeCells(array $a, array $b): bool
    {
        if ($a['entry_type'] !== $b['entry_type']) {
            return false;
        }
        if ($a['subject_id'] !== $b['subject_id']) {
            return false;
        }
        if ($a['school_class_id'] !== $b['school_class_id']) {
            return false;
        }
        if ($a['classroom_id'] !== $b['classroom_id']) {
            return false;
        }

        $teachersA = array_column($a['teachers'] ?? [], 'teacher_profile_id');
        $teachersB = array_column($b['teachers'] ?? [], 'teacher_profile_id');
        sort($teachersA);
        sort($teachersB);

        return $teachersA === $teachersB;
    }

    /**
     * @return Collection<int, TimetableTemplatePeriod>
     */
    private function templatePeriods(TimetableVersion $version): Collection
    {
        return TimetableTemplatePeriod::query()
            ->where('timetable_template_id', $version->timetable_template_id)
            ->where('status', 'active')
            ->orderBy('display_order')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePeriod(TimetableTemplatePeriod $p): array
    {
        return [
            'id' => $p->id,
            'period_number' => $p->period_number,
            'period_name_en' => $p->period_name_en,
            'period_name_ar' => $p->period_name_ar,
            'day_of_week' => $p->day_of_week,
            'start_time' => substr($p->start_time, 0, 5),
            'end_time' => substr($p->end_time, 0, 5),
            'period_type' => $p->period_type->value,
            'display_order' => $p->display_order,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeEntry(TimetableEntry $e): array
    {
        return [
            'id' => $e->id,
            'school_class_id' => $e->school_class_id,
            'class_name_en' => $e->schoolClass?->name_en ?? '',
            'class_name_ar' => $e->schoolClass?->name_ar ?? '',
            'grade_name_en' => $e->schoolClass?->gradeLevel?->name_en ?? '',
            'grade_name_ar' => $e->schoolClass?->gradeLevel?->name_ar ?? '',
            'day_of_week' => $e->day_of_week,
            'period_id' => $e->timetable_template_period_id,
            'subject_id' => $e->subject_id,
            'subject_name_en' => $e->subject?->name_en ?? '',
            'subject_name_ar' => $e->subject?->name_ar ?? '',
            'subject_color' => $e->subject?->display_color ?? '#0f766e',
            'academic_department_id' => $e->academic_department_id ?? $e->subject?->academic_department_id,
            'department_name_en' => $e->subject?->academicDepartment?->name_en ?? '',
            'department_name_ar' => $e->subject?->academicDepartment?->name_ar ?? '',
            'classroom_id' => $e->classroom_id,
            'classroom_name' => $e->classroom?->name ?? '',
            'classroom_code' => $e->classroom?->code ?? '',
            'entry_type' => $e->entry_type->value,
            'delivery_mode' => $e->delivery_mode->value,
            'notes' => $e->notes,
            'teachers' => $e->entryTeachers->map(fn ($et): array => [
                'teacher_profile_id' => $et->teacher_profile_id,
                'name_en' => $et->teacherProfile?->staffProfile?->full_name_en ?? '',
                'name_ar' => $et->teacherProfile?->staffProfile?->full_name_ar ?? '',
                'role' => $et->role->value,
            ])->values()->all(),
        ];
    }
}
