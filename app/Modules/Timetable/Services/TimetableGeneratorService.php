<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\ConflictSeverity;
use App\Modules\Timetable\Enums\EntryType;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableEntryTeacher;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Support\Facades\DB;

/**
 * Optional deterministic constraint-aware draft generator (invoked inside Builder, never auto-publishes).
 */
final class TimetableGeneratorService
{
    public function __construct(
        private readonly TimetableConflictDetector $conflictDetector,
        private readonly TimetableQueryService $queryService,
    ) {}

    /**
     * @return array{scheduled_count: int, unscheduled_count: int, unscheduled: list<array<string, mixed>>}
     */
    public function generateDraft(TimetableVersion $version, User $actor, bool $clearExisting = false): array
    {
        if (! $version->isEditable()) {
            return ['scheduled_count' => 0, 'unscheduled_count' => 0, 'unscheduled' => []];
        }

        return DB::transaction(function () use ($version, $actor, $clearExisting): array {
            if ($clearExisting) {
                TimetableEntry::query()->where('timetable_version_id', $version->id)->delete();
            }

            $workingDays = $this->queryService->workingDaysForBranch($version->branch_id);
            $teachingPeriods = TimetableTemplatePeriod::query()
                ->where('timetable_template_id', $version->timetable_template_id)
                ->where('status', 'active')
                ->where('period_type', PeriodType::Teaching->value)
                ->orderBy('display_order')
                ->get();

            $classes = SchoolClass::query()
                ->where('branch_id', $version->branch_id)
                ->where('academic_year_id', $version->academic_year_id)
                ->where('status', 'active')
                ->get()
                ->keyBy('id');

            $requirements = ClassSubjectRequirement::query()
                ->with(['subjectOffering.subject', 'schoolClass'])
                ->whereIn('school_class_id', $classes->keys())
                ->where('status', 'active')
                ->orderByDesc('weekly_periods_required')
                ->get();

            $scheduledCount = 0;
            $unscheduled = [];

            foreach ($requirements as $req) {
                $subject = $req->subjectOffering?->subject;
                $class = $classes->get($req->school_class_id);
                if (! $subject || ! $class) {
                    continue;
                }

                $assignments = TeachingAssignment::query()
                    ->where('school_class_id', $class->id)
                    ->where('subject_id', $subject->id)
                    ->where('academic_year_id', $version->academic_year_id)
                    ->where('is_active', true)
                    ->get();

                if ($assignments->isEmpty()) {
                    $unscheduled[] = [
                        'class_name_en' => $class->name_en,
                        'class_name_ar' => $class->name_ar,
                        'subject_name_en' => $subject->name_en,
                        'subject_name_ar' => $subject->name_ar,
                        'remaining' => $req->weekly_periods_required,
                        'reason_en' => 'No active teacher allocated for this class and subject.',
                        'reason_ar' => 'لا يوجد معلم مسند لهذه المادة في هذا الفصل.',
                    ];

                    continue;
                }

                $teacherIds = $assignments->pluck('teacher_profile_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
                $alreadyScheduled = TimetableEntry::query()
                    ->where('timetable_version_id', $version->id)
                    ->where('school_class_id', $class->id)
                    ->where('subject_id', $subject->id)
                    ->count();

                $remaining = max(0, $req->weekly_periods_required - $alreadyScheduled);

                for ($k = 0; $k < $remaining; $k++) {
                    $placed = false;

                    foreach ($workingDays as $day) {
                        if ($req->max_periods_per_day !== null) {
                            $onThisDay = TimetableEntry::query()
                                ->where('timetable_version_id', $version->id)
                                ->where('school_class_id', $class->id)
                                ->where('subject_id', $subject->id)
                                ->where('day_of_week', $day)
                                ->count();
                            if ($onThisDay >= $req->max_periods_per_day) {
                                continue;
                            }
                        }

                        foreach ($teachingPeriods as $period) {
                            if ($period->day_of_week !== null && $period->day_of_week !== $day) {
                                continue;
                            }

                            $roomId = null;
                            if ($req->requires_physical_classroom) {
                                $freeRooms = $this->conflictDetector->availableClassrooms($version, $day, $period);
                                if ($class->classroom_id && $freeRooms->contains('id', $class->classroom_id) && ! $req->required_classroom_type) {
                                    $roomId = $class->classroom_id;
                                } else {
                                    $matchedRoom = $req->required_classroom_type
                                        ? $freeRooms->first(fn ($r) => $r->room_type->value === $req->required_classroom_type)
                                        : $freeRooms->first();
                                    $roomId = $matchedRoom?->id;
                                }
                            }

                            $conflicts = $this->conflictDetector->detectForCandidate(
                                $version,
                                $class->id,
                                $day,
                                $period,
                                $subject->id,
                                array_values($teacherIds),
                                $roomId,
                                EntryType::Teaching,
                            );

                            $hasHard = collect($conflicts)->contains('severity', ConflictSeverity::Hard->value);
                            if ($hasHard) {
                                continue;
                            }

                            $entry = TimetableEntry::query()->create([
                                'timetable_version_id' => $version->id,
                                'school_class_id' => $class->id,
                                'day_of_week' => $day,
                                'timetable_template_period_id' => $period->id,
                                'subject_id' => $subject->id,
                                'academic_department_id' => $subject->academic_department_id,
                                'classroom_id' => $roomId,
                                'entry_type' => EntryType::Teaching,
                                'delivery_mode' => $req->delivery_mode,
                                'created_by' => $actor->id,
                            ]);

                            foreach ($assignments as $a) {
                                TimetableEntryTeacher::query()->create([
                                    'timetable_entry_id' => $entry->id,
                                    'teacher_profile_id' => $a->teacher_profile_id,
                                    'teaching_assignment_id' => $a->id,
                                    'role' => $a->assignment_role ?? 'primary',
                                ]);
                            }

                            $scheduledCount++;
                            $placed = true;
                            break 2;
                        }
                    }

                    if (! $placed) {
                        $unscheduled[] = [
                            'class_name_en' => $class->name_en,
                            'class_name_ar' => $class->name_ar,
                            'subject_name_en' => $subject->name_en,
                            'subject_name_ar' => $subject->name_ar,
                            'remaining' => 1,
                            'reason_en' => 'No conflict-free time slot available.',
                            'reason_ar' => 'لا توجد فترة خالية من التعارضات.',
                        ];
                    }
                }
            }

            TimetableChangeLog::record(
                'version.generated_draft',
                $version->id,
                null,
                $actor->id,
                null,
                ['scheduled_count' => $scheduledCount, 'unscheduled_count' => count($unscheduled), 'cleared_existing' => $clearExisting],
            );

            return [
                'scheduled_count' => $scheduledCount,
                'unscheduled_count' => count($unscheduled),
                'unscheduled' => $unscheduled,
            ];
        });
    }
}
