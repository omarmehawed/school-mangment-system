<?php

declare(strict_types=1);

namespace App\Modules\Staff\Services;

use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Computes teacher weekly workload and conflict summaries from existing
 * TeachingAssignment and TimetableEntry records for a given academic year.
 */
final class TeacherWorkloadService
{
    public const int DEFAULT_MAX_WEEKLY_PERIODS = 24;

    /**
     * @param  list<int>  $teacherProfileIds
     * @return array<int, array{
     *     weekly_periods: int,
     *     max_weekly_periods: int,
     *     workload_status: 'unassigned'|'normal'|'high'|'overloaded',
     *     conflict_count: int,
     *     subjects: list<array{id: int, name_en: string, name_ar: string}>,
     *     grades: list<array{id: int, name_en: string, name_ar: string}>,
     *     classes: list<array{id: int, name_en: string, name_ar: string}>,
     *     assignments_count: int
     * }>
     */
    public function summarizeForTeachers(array $teacherProfileIds, ?int $academicYearId): array
    {
        if ($teacherProfileIds === []) {
            return [];
        }

        $query = TeachingAssignment::query()
            ->with(['subject', 'schoolClass.gradeLevel'])
            ->whereIn('teacher_profile_id', $teacherProfileIds)
            ->where('is_active', true);

        if ($academicYearId !== null) {
            $query->where('academic_year_id', $academicYearId);
        }

        /** @var Collection<int, Collection<int, TeachingAssignment>> $byTeacher */
        $byTeacher = $query->get()->groupBy('teacher_profile_id');

        $profiles = TeacherProfile::query()
            ->whereIn('id', $teacherProfileIds)
            ->get()
            ->keyBy('id');

        // Optional timetable period counts & slot conflicts if timetable_entries exist
        $timetableCounts = [];
        $timetableConflicts = [];
        if (Schema::hasTable('timetable_entries') && Schema::hasColumn('timetable_entries', 'teacher_profile_id')) {
            $entries = DB::table('timetable_entries')
                ->whereIn('teacher_profile_id', $teacherProfileIds)
                ->get(['teacher_profile_id', 'day_of_week', 'period_number']);

            $seenSlots = [];
            foreach ($entries as $entry) {
                $tid = (int) $entry->teacher_profile_id;
                $timetableCounts[$tid] = ($timetableCounts[$tid] ?? 0) + 1;
                $slotKey = $tid.':'.($entry->day_of_week ?? '').':'.($entry->period_number ?? '');
                if (isset($seenSlots[$slotKey])) {
                    $timetableConflicts[$tid] = ($timetableConflicts[$tid] ?? 0) + 1;
                }
                $seenSlots[$slotKey] = true;
            }
        }

        $result = [];
        foreach ($teacherProfileIds as $tid) {
            $assignments = $byTeacher->get($tid, collect());
            $profile = $profiles->get($tid);
            $maxPeriods = (int) ($profile?->getAttribute('max_weekly_periods') ?? self::DEFAULT_MAX_WEEKLY_PERIODS);
            if ($maxPeriods <= 0) {
                $maxPeriods = self::DEFAULT_MAX_WEEKLY_PERIODS;
            }

            $subjects = [];
            $grades = [];
            $classes = [];
            $assignedPeriods = 0;

            foreach ($assignments as $a) {
                $assignedPeriods += (int) ($a->getAttribute('weekly_periods') ?? 4);

                if ($a->subject !== null) {
                    $subjects[$a->subject->id] = [
                        'id' => (int) $a->subject->id,
                        'name_en' => (string) $a->subject->name_en,
                        'name_ar' => (string) ($a->subject->name_ar ?: $a->subject->name_en),
                    ];
                }
                if ($a->schoolClass !== null) {
                    $classes[$a->schoolClass->id] = [
                        'id' => (int) $a->schoolClass->id,
                        'name_en' => (string) $a->schoolClass->name_en,
                        'name_ar' => (string) ($a->schoolClass->name_ar ?: $a->schoolClass->name_en),
                    ];
                    if ($a->schoolClass->gradeLevel !== null) {
                        $g = $a->schoolClass->gradeLevel;
                        $grades[$g->id] = [
                            'id' => (int) $g->id,
                            'name_en' => (string) $g->name_en,
                            'name_ar' => (string) ($g->name_ar ?: $g->name_en),
                        ];
                    }
                }
            }

            $weeklyPeriods = $timetableCounts[$tid] ?? $assignedPeriods;
            $status = match (true) {
                $assignments->isEmpty() => 'unassigned',
                $weeklyPeriods > $maxPeriods => 'overloaded',
                $weeklyPeriods >= (int) round($maxPeriods * 0.85) => 'high',
                default => 'normal',
            };

            $result[$tid] = [
                'weekly_periods' => $weeklyPeriods,
                'max_weekly_periods' => $maxPeriods,
                'workload_status' => $status,
                'conflict_count' => $timetableConflicts[$tid] ?? 0,
                'subjects' => array_values($subjects),
                'grades' => array_values($grades),
                'classes' => array_values($classes),
                'assignments_count' => $assignments->count(),
            ];
        }

        return $result;
    }
}
