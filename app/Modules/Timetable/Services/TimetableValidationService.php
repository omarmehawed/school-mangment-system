<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableVersion;

final class TimetableValidationService
{
    public function __construct(
        private readonly TimetableConflictDetector $detector,
    ) {}

    /**
     * @return array{
     *   total_required_periods: int,
     *   total_scheduled_periods: int,
     *   unscheduled_periods: int,
     *   hard_conflicts: list<array{entry_id: int, code: string, message: string, context: array<string, mixed>}>,
     *   soft_warnings: list<array{entry_id: int|null, code: string, message: string, context: array<string, mixed>}>,
     *   requirement_gaps: list<array{requirement_id: int, class_name_en: string, class_name_ar: string, subject_name_en: string, subject_name_ar: string, required: int, scheduled: int, missing: int}>,
     *   publish_ready: bool
     * }
     */
    public function validateVersion(TimetableVersion $version): array
    {
        $entries = $version->entries()
            ->with(['entryTeachers', 'period', 'schoolClass', 'requirement.subjectOffering.subject'])
            ->get();

        $hardConflicts = [];
        $softWarnings = [];
        $scheduledPerRequirement = [];

        foreach ($entries as $entry) {
            $reqId = $entry->class_subject_requirement_id;
            $scheduledPerRequirement[$reqId] = ($scheduledPerRequirement[$reqId] ?? 0) + 1;

            $taIds = array_values($entry->entryTeachers
                ->pluck('teaching_assignment_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all());

            $result = $this->detector->evaluateEntry(
                $version,
                $entry->school_class_id,
                $entry->class_subject_requirement_id,
                $entry->timetable_template_period_id,
                $entry->day_of_week,
                $entry->classroom_id,
                $taIds,
                $entry->id,
            );

            foreach ($result['hard'] as $issue) {
                $hardConflicts[] = ['entry_id' => $entry->id, ...$issue];
            }
            foreach ($result['soft'] as $issue) {
                $softWarnings[] = ['entry_id' => $entry->id, ...$issue];
            }
        }

        // Compare against all active ClassSubjectRequirements for this version's branch & academic year
        $requirements = ClassSubjectRequirement::query()
            ->where('status', 'active')
            ->whereHas('schoolClass', static function ($q) use ($version): void {
                $q->where('branch_id', $version->branch_id)
                    ->where('academic_year_id', $version->academic_year_id);
            })
            ->with(['schoolClass', 'subjectOffering.subject'])
            ->get();

        $totalRequired = 0;
        $totalScheduled = 0;
        $requirementGaps = [];

        foreach ($requirements as $req) {
            $required = $req->weekly_periods_required;
            $scheduled = $scheduledPerRequirement[$req->id] ?? 0;
            $totalRequired += $required;
            $totalScheduled += min($scheduled, $required);

            if ($scheduled < $required) {
                $missing = $required - $scheduled;
                $classEn = $req->schoolClass !== null ? $req->schoolClass->name_en : '';
                $classAr = $req->schoolClass !== null ? $req->schoolClass->name_ar : '';
                $subjEn = ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_en : '';
                $subjAr = ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_ar : '';

                $requirementGaps[] = [
                    'requirement_id' => $req->id,
                    'class_name_en' => $classEn,
                    'class_name_ar' => $classAr,
                    'subject_name_en' => $subjEn,
                    'subject_name_ar' => $subjAr,
                    'required' => $required,
                    'scheduled' => $scheduled,
                    'missing' => $missing,
                ];
            } elseif ($scheduled > $required) {
                $softWarnings[] = [
                    'entry_id' => null,
                    'code' => 'over_scheduled_requirement',
                    'message' => __('Scheduled periods exceed weekly requirement.'),
                    'context' => ['requirement_id' => $req->id, 'required' => $required, 'scheduled' => $scheduled],
                ];
            }
        }

        $unscheduled = max(0, $totalRequired - $totalScheduled);
        $settings = TimetableSetting::current();
        $publishReady = $hardConflicts === [] && ($unscheduled === 0 || $settings->allow_incomplete_publish_with_override);

        return [
            'total_required_periods' => $totalRequired,
            'total_scheduled_periods' => $entries->count(),
            'unscheduled_periods' => $unscheduled,
            'hard_conflicts' => $hardConflicts,
            'soft_warnings' => $softWarnings,
            'requirement_gaps' => $requirementGaps,
            'publish_ready' => $publishReady,
        ];
    }
}
