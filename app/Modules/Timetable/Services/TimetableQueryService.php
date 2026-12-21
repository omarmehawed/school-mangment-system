<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Support\Facades\DB;

final class TimetableQueryService
{
    /**
     * Real database-driven operational KPIs for the Timetable Dashboard.
     *
     * @return array{
     *   published_timetables: int,
     *   draft_timetables: int,
     *   assigned_classes: int,
     *   unassigned_requirements: int,
     *   scheduled_weekly_periods: int,
     *   unscheduled_required_periods: int,
     *   teacher_workload_warnings: int,
     *   classroom_utilization_percent: int
     * }
     */
    public function dashboardStats(User $actor): array
    {
        $visibleVersions = TimetableVersion::query()->visibleTo($actor);
        $publishedIds = (clone $visibleVersions)->where('status', TimetableVersionStatus::Published)->pluck('id')->all();
        $draftCount = (clone $visibleVersions)->whereIn('status', [TimetableVersionStatus::Draft, TimetableVersionStatus::Validated])->count();

        $activeRequirements = ClassSubjectRequirement::query()->where('status', 'active')->get();
        $totalRequired = (int) $activeRequirements->sum('weekly_periods_required');

        $unassignedRequirements = ClassSubjectRequirement::query()
            ->where('status', 'active')
            ->whereDoesntHave('teachingAssignments', static fn ($q) => $q->where('is_active', true)->where('status', 'active'))
            ->count();

        $scheduledEntriesCount = $publishedIds !== []
            ? TimetableEntry::query()->whereIn('timetable_version_id', $publishedIds)->count()
            : 0;

        $assignedClasses = $publishedIds !== []
            ? TimetableEntry::query()->whereIn('timetable_version_id', $publishedIds)->distinct('school_class_id')->count('school_class_id')
            : 0;

        $settings = TimetableSetting::current();
        $teacherLoads = $publishedIds !== []
            ? DB::table('timetable_entry_teachers as tet')
                ->join('timetable_entries as te', 'te.id', '=', 'tet.timetable_entry_id')
                ->whereIn('te.timetable_version_id', $publishedIds)
                ->selectRaw('tet.teacher_profile_id, COUNT(*) as total')
                ->groupBy('tet.teacher_profile_id')
                ->get()
            : collect();

        $workloadWarnings = 0;
        foreach ($teacherLoads as $row) {
            if ((int) $row->total >= (int) ceil($settings->max_periods_per_week_default * 0.9)) {
                $workloadWarnings++;
            }
        }

        $totalRooms = Classroom::query()->where('status', RecordStatus::Active)->count();
        $usedRooms = $publishedIds !== []
            ? TimetableEntry::query()->whereIn('timetable_version_id', $publishedIds)->whereNotNull('classroom_id')->distinct('classroom_id')->count('classroom_id')
            : 0;
        $utilization = $totalRooms > 0 ? (int) round(($usedRooms / $totalRooms) * 100) : 0;

        return [
            'published_timetables' => count($publishedIds),
            'draft_timetables' => $draftCount,
            'assigned_classes' => $assignedClasses,
            'unassigned_requirements' => $unassignedRequirements,
            'scheduled_weekly_periods' => $scheduledEntriesCount,
            'unscheduled_required_periods' => max(0, $totalRequired - $scheduledEntriesCount),
            'teacher_workload_warnings' => $workloadWarnings,
            'classroom_utilization_percent' => $utilization,
        ];
    }

    /**
     * Read-only class schedule helper (extension point for Phase 09 Student Affairs & Phase 11 Attendance).
     *
     * @return list<array<string, mixed>>
     */
    public function publishedClassSchedule(SchoolClass $schoolClass): array
    {
        $version = TimetableVersion::query()
            ->where('branch_id', $schoolClass->branch_id)
            ->where('academic_year_id', $schoolClass->academic_year_id)
            ->where('status', TimetableVersionStatus::Published)
            ->orderByDesc('published_at')
            ->first();

        if ($version === null) {
            return [];
        }

        return array_values($version->entries()
            ->where('school_class_id', $schoolClass->id)
            ->with(['period', 'requirement.subjectOffering.subject', 'classroom', 'entryTeachers.teacherProfile.staffProfile'])
            ->orderBy('day_of_week')
            ->get()
            ->map(static fn (TimetableEntry $e): array => [
                'id' => $e->id,
                'day_of_week' => $e->day_of_week,
                'period' => $e->period,
                'subject' => $e->requirement !== null && $e->requirement->subjectOffering !== null ? $e->requirement->subjectOffering->subject : null,
                'classroom' => $e->classroom,
                'teachers' => array_values($e->entryTeachers->map(static fn ($et): ?array => $et->teacherProfile !== null && $et->teacherProfile->staffProfile !== null ? [
                    'teacher_profile_id' => $et->teacher_profile_id,
                    'first_name_en' => $et->teacherProfile->staffProfile->first_name_en,
                    'last_name_en' => $et->teacherProfile->staffProfile->last_name_en,
                    'first_name_ar' => $et->teacherProfile->staffProfile->first_name_ar,
                    'last_name_ar' => $et->teacherProfile->staffProfile->last_name_ar,
                ] : null)->filter()->all()),
            ])
            ->all());
    }
}
