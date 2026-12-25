<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Timetable\Enums\EntryType;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;

/**
 * Full-branch validation service enforcing:
 * 1. Zero hard conflicts
 * 2. Mandatory cell-by-cell completeness for EVERY active class × working day × teaching period
 * 3. Subject weekly period requirements exact match
 * 4. Every teaching entry has a valid subject & assigned teacher
 */
final class TimetableValidationService
{
    public function __construct(
        private readonly TimetableConflictDetector $conflictDetector,
        private readonly TimetableQueryService $queryService,
    ) {}

    /**
     * @return array{
     *   ready_to_publish: bool,
     *   hard_conflicts_count: int,
     *   soft_warnings_count: int,
     *   missing_cells_count: int,
     *   incomplete_classes_count: int,
     *   total_classes_count: int,
     *   total_required_slots: int,
     *   total_filled_slots: int,
     *   hard_conflicts: list<array<string, mixed>>,
     *   soft_warnings: list<array<string, mixed>>,
     *   missing_cells: list<array<string, mixed>>,
     *   subject_load_gaps: list<array<string, mixed>>,
     *   classes_summary: list<array<string, mixed>>
     * }
     */
    public function validate(TimetableVersion $version): array
    {
        $conflicts = $this->conflictDetector->scanVersion($version);
        $hardConflicts = $conflicts['hard'];
        $softWarnings = $conflicts['soft'];

        $workingDays = $this->queryService->workingDaysForBranch($version->branch_id);

        $activeClasses = SchoolClass::query()
            ->with('gradeLevel')
            ->where('branch_id', $version->branch_id)
            ->where('academic_year_id', $version->academic_year_id)
            ->where('status', RecordStatus::Active->value)
            ->orderBy('grade_level_id')
            ->orderBy('name_en')
            ->get();

        $allPeriods = TimetableTemplatePeriod::query()
            ->where('timetable_template_id', $version->timetable_template_id)
            ->where('status', 'active')
            ->where('period_type', PeriodType::Teaching->value)
            ->orderBy('display_order')
            ->get();

        $entries = TimetableEntry::query()
            ->with(['entryTeachers', 'subject'])
            ->where('timetable_version_id', $version->id)
            ->get();

        $entryMap = [];
        foreach ($entries as $entry) {
            $entryMap[$entry->school_class_id][$entry->day_of_week][$entry->timetable_template_period_id] = $entry;
        }

        $missingCells = [];
        $classesSummary = [];
        $totalRequiredSlots = 0;
        $totalFilledSlots = 0;
        $incompleteClassesCount = 0;

        foreach ($activeClasses as $class) {
            $classRequired = 0;
            $classFilled = 0;
            $classMissing = 0;

            foreach ($workingDays as $day) {
                $dayPeriods = $allPeriods->filter(
                    fn (TimetableTemplatePeriod $p): bool => $p->day_of_week === null || $p->day_of_week === $day
                );

                foreach ($dayPeriods as $period) {
                    $classRequired++;
                    $totalRequiredSlots++;
                    $entry = $entryMap[$class->id][$day][$period->id] ?? null;

                    if ($entry === null) {
                        $classMissing++;
                        $missingCells[] = [
                            'school_class_id' => $class->id,
                            'class_name_en' => $class->name_en,
                            'class_name_ar' => $class->name_ar,
                            'grade_name_en' => $class->gradeLevel?->name_en ?? '',
                            'grade_name_ar' => $class->gradeLevel?->name_ar ?? '',
                            'day_of_week' => $day,
                            'period_id' => $period->id,
                            'period_number' => $period->period_number,
                            'period_name_en' => $period->period_name_en,
                            'period_name_ar' => $period->period_name_ar,
                            'time_range' => substr($period->start_time, 0, 5).'–'.substr($period->end_time, 0, 5),
                        ];
                    } else {
                        $classFilled++;
                        $totalFilledSlots++;

                        if ($entry->entry_type === EntryType::Teaching) {
                            if ($entry->subject_id === null || $entry->entryTeachers->isEmpty()) {
                                $hardConflicts[] = [
                                    'code' => 'incomplete_teaching_entry',
                                    'severity' => 'hard',
                                    'entry_id' => $entry->id,
                                    'school_class_id' => $class->id,
                                    'message_en' => "Teaching slot in {$class->name_en} (Period {$period->period_number}) is missing a subject or teacher.",
                                    'message_ar' => "الحصة الدراسية في {$class->name_ar} (الحصة {$period->period_number}) تفتقد المادة أو المعلم.",
                                    'details' => ['day_of_week' => $day, 'period_id' => $period->id],
                                ];
                            }
                        }
                    }
                }
            }

            $isComplete = $classRequired > 0 && $classMissing === 0;
            if (! $isComplete) {
                $incompleteClassesCount++;
            }

            $classesSummary[] = [
                'school_class_id' => $class->id,
                'class_name_en' => $class->name_en,
                'class_name_ar' => $class->name_ar,
                'grade_name_en' => $class->gradeLevel?->name_en ?? '',
                'grade_name_ar' => $class->gradeLevel?->name_ar ?? '',
                'required_slots' => $classRequired,
                'filled_slots' => $classFilled,
                'missing_slots' => $classMissing,
                'is_complete' => $isComplete,
            ];
        }

        // Check ClassSubjectRequirement weekly load alignment
        $subjectLoadGaps = [];
        $requirements = ClassSubjectRequirement::query()
            ->with(['schoolClass', 'subjectOffering.subject'])
            ->whereIn('school_class_id', $activeClasses->pluck('id'))
            ->where('status', 'active')
            ->get();

        foreach ($requirements as $req) {
            $subjectId = $req->subjectOffering?->subject_id;
            if (! $subjectId) {
                continue;
            }
            $scheduledCount = $entries
                ->where('school_class_id', $req->school_class_id)
                ->where('subject_id', $subjectId)
                ->where('entry_type', EntryType::Teaching)
                ->count();

            if ($scheduledCount !== $req->weekly_periods_required) {
                $subjectLoadGaps[] = [
                    'school_class_id' => $req->school_class_id,
                    'class_name_en' => $req->schoolClass?->name_en ?? '',
                    'class_name_ar' => $req->schoolClass?->name_ar ?? '',
                    'subject_id' => $subjectId,
                    'subject_name_en' => $req->subjectOffering?->subject?->name_en ?? '',
                    'subject_name_ar' => $req->subjectOffering?->subject?->name_ar ?? '',
                    'required' => $req->weekly_periods_required,
                    'scheduled' => $scheduledCount,
                    'delta' => $scheduledCount - $req->weekly_periods_required,
                ];
            }
        }

        $readyToPublish = $activeClasses->isNotEmpty()
            && $totalRequiredSlots > 0
            && count($hardConflicts) === 0
            && count($missingCells) === 0
            && count($subjectLoadGaps) === 0;

        return [
            'ready_to_publish' => $readyToPublish,
            'hard_conflicts_count' => count($hardConflicts),
            'soft_warnings_count' => count($softWarnings),
            'missing_cells_count' => count($missingCells),
            'incomplete_classes_count' => $incompleteClassesCount,
            'total_classes_count' => $activeClasses->count(),
            'total_required_slots' => $totalRequiredSlots,
            'total_filled_slots' => $totalFilledSlots,
            'hard_conflicts' => $hardConflicts,
            'soft_warnings' => $softWarnings,
            'missing_cells' => array_slice($missingCells, 0, 200),
            'subject_load_gaps' => $subjectLoadGaps,
            'classes_summary' => $classesSummary,
        ];
    }
}
