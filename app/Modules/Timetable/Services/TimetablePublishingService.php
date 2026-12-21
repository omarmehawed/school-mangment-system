<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Models\User;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Events\TimetableVersionPublished;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableEntryTeacher;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TimetablePublishingService
{
    public function __construct(
        private readonly TimetableValidationService $validator,
    ) {}

    public function cloneToDraft(TimetableVersion $source, User $actor, string $name, string $effectiveFrom, string $effectiveTo, ?string $reason = null): TimetableVersion
    {
        return DB::transaction(function () use ($source, $actor, $name, $effectiveFrom, $effectiveTo, $reason): TimetableVersion {
            $nextNumber = ((int) TimetableVersion::query()
                ->where('branch_id', $source->branch_id)
                ->where('academic_year_id', $source->academic_year_id)
                ->max('version_number')) + 1;

            $draft = TimetableVersion::query()->create([
                'name' => $name,
                'code' => sprintf('TT-%d-%d-V%d-%s', $source->branch_id, $source->academic_year_id, $nextNumber, strtoupper(substr(md5((string) microtime(true)), 0, 4))),
                'academic_year_id' => $source->academic_year_id,
                'academic_term_id' => $source->academic_term_id,
                'branch_id' => $source->branch_id,
                'timetable_template_id' => $source->timetable_template_id,
                'version_number' => $nextNumber,
                'effective_from' => $effectiveFrom,
                'effective_to' => $effectiveTo,
                'status' => TimetableVersionStatus::Draft,
                'cloned_from_version_id' => $source->id,
                'created_by' => $actor->id,
                'notes' => $reason,
            ]);

            $sourceEntries = $source->entries()->with('entryTeachers')->get();
            foreach ($sourceEntries as $entry) {
                $clonedEntry = TimetableEntry::query()->create([
                    'timetable_version_id' => $draft->id,
                    'school_class_id' => $entry->school_class_id,
                    'class_subject_requirement_id' => $entry->class_subject_requirement_id,
                    'timetable_template_period_id' => $entry->timetable_template_period_id,
                    'day_of_week' => $entry->day_of_week,
                    'classroom_id' => $entry->classroom_id,
                    'session_group_id' => $entry->session_group_id,
                    'delivery_mode' => $entry->delivery_mode,
                    'notes' => $entry->notes,
                ]);

                foreach ($entry->entryTeachers as $et) {
                    TimetableEntryTeacher::query()->create([
                        'timetable_entry_id' => $clonedEntry->id,
                        'teaching_assignment_id' => $et->teaching_assignment_id,
                        'teacher_profile_id' => $et->teacher_profile_id,
                        'assignment_role' => $et->assignment_role,
                    ]);
                }
            }

            TimetableChangeLog::query()->create([
                'timetable_version_id' => $draft->id,
                'action' => 'cloned',
                'actor_user_id' => $actor->id,
                'reason' => $reason ?? 'Cloned from version '.$source->code,
                'diff_summary' => ['cloned_from_version_id' => $source->id, 'entries_copied' => $sourceEntries->count()],
            ]);

            return $draft;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function markValidated(TimetableVersion $version, User $actor): array
    {
        $report = $this->validator->validateVersion($version);

        if ($report['hard_conflicts'] !== []) {
            throw ValidationException::withMessages([
                'validation' => __('Timetable has unresolved hard conflicts and cannot be marked validated.'),
            ]);
        }

        if ($version->status === TimetableVersionStatus::Draft) {
            $version->update(['status' => TimetableVersionStatus::Validated]);
            TimetableChangeLog::query()->create([
                'timetable_version_id' => $version->id,
                'action' => 'validated',
                'actor_user_id' => $actor->id,
                'diff_summary' => [
                    'scheduled_periods' => $report['total_scheduled_periods'],
                    'unscheduled_periods' => $report['unscheduled_periods'],
                    'soft_warnings' => count($report['soft_warnings']),
                ],
            ]);
        }

        return $report;
    }

    public function approve(TimetableVersion $version, User $actor, ?string $reason = null): void
    {
        if (! $version->status->isEditable()) {
            throw ValidationException::withMessages([
                'status' => __('Only Draft or Validated timetable versions can be approved.'),
            ]);
        }

        $report = $this->validator->validateVersion($version);
        if ($report['hard_conflicts'] !== []) {
            throw ValidationException::withMessages([
                'validation' => __('Cannot approve a timetable with unresolved hard conflicts.'),
            ]);
        }

        $version->update([
            'status' => TimetableVersionStatus::Validated,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        TimetableChangeLog::query()->create([
            'timetable_version_id' => $version->id,
            'action' => 'approved',
            'actor_user_id' => $actor->id,
            'reason' => $reason,
        ]);
    }

    public function publish(TimetableVersion $version, User $actor, ?string $overrideReason = null): void
    {
        if (! $version->status->isEditable()) {
            throw ValidationException::withMessages([
                'status' => __('Only Draft or Validated timetable versions can be published.'),
            ]);
        }

        $settings = TimetableSetting::current();
        if ($settings->require_approval_before_publish && $version->approved_at === null) {
            throw ValidationException::withMessages([
                'approval' => __('School policy requires formal approval before publishing this timetable.'),
            ]);
        }

        $report = $this->validator->validateVersion($version);

        if ($report['hard_conflicts'] !== []) {
            throw ValidationException::withMessages([
                'validation' => __('Cannot publish a timetable with unresolved hard conflicts.'),
            ]);
        }

        $needsOverride = $report['soft_warnings'] !== [] || $report['unscheduled_periods'] > 0;
        if ($report['unscheduled_periods'] > 0 && ! $settings->allow_incomplete_publish_with_override) {
            throw ValidationException::withMessages([
                'unscheduled' => __('Cannot publish an incomplete timetable while unscheduled required periods remain.'),
            ]);
        }

        if ($needsOverride && ($overrideReason === null || trim($overrideReason) === '')) {
            throw ValidationException::withMessages([
                'override_reason' => __('An explicit audited override reason is required when publishing with soft warnings or unscheduled periods.'),
            ]);
        }

        DB::transaction(function () use ($version, $actor, $overrideReason, $needsOverride): void {
            // Supersede any overlapping published versions for the same branch + academic year + term (preserving history)
            $superseded = TimetableVersion::query()
                ->where('id', '!=', $version->id)
                ->where('branch_id', $version->branch_id)
                ->where('academic_year_id', $version->academic_year_id)
                ->where('academic_term_id', $version->academic_term_id)
                ->where('status', TimetableVersionStatus::Published)
                ->whereDate('effective_from', '<=', $version->effective_to)
                ->whereDate('effective_to', '>=', $version->effective_from)
                ->get();

            foreach ($superseded as $old) {
                $old->update(['status' => TimetableVersionStatus::Superseded]);
                TimetableChangeLog::query()->create([
                    'timetable_version_id' => $old->id,
                    'action' => 'superseded',
                    'actor_user_id' => $actor->id,
                    'reason' => 'Superseded by published version '.$version->code,
                    'diff_summary' => ['superseded_by_version_id' => $version->id],
                ]);
            }

            $version->update([
                'status' => TimetableVersionStatus::Published,
                'published_by' => $actor->id,
                'published_at' => now(),
                'override_reason' => $needsOverride ? $overrideReason : null,
                'override_approved_by' => $needsOverride ? $actor->id : null,
            ]);

            TimetableChangeLog::query()->create([
                'timetable_version_id' => $version->id,
                'action' => 'published',
                'actor_user_id' => $actor->id,
                'reason' => $overrideReason,
                'diff_summary' => ['superseded_count' => $superseded->count()],
            ]);
        });

        TimetableVersionPublished::dispatch($version->fresh() ?? $version, $actor);
    }

    /**
     * Compare two timetable versions and summarize added, removed, and changed slots.
     *
     * @return array{
     *   added: list<array<string, mixed>>,
     *   removed: list<array<string, mixed>>,
     *   changed: list<array<string, mixed>>,
     *   affected_class_ids: list<int>,
     *   affected_teacher_ids: list<int>
     * }
     */
    public function compareVersions(TimetableVersion $base, TimetableVersion $target): array
    {
        $mapEntries = static function (TimetableVersion $v): array {
            $map = [];
            $rows = $v->entries()->with(['schoolClass:id,name_en,name_ar', 'period:id,period_name_en,period_name_ar,start_time,end_time', 'requirement.subjectOffering.subject:id,name_en,name_ar', 'classroom:id,name,code', 'entryTeachers'])->get();
            foreach ($rows as $e) {
                $key = $e->school_class_id.'|'.$e->day_of_week.'|'.$e->timetable_template_period_id;
                $teacherIds = $e->entryTeachers->pluck('teacher_profile_id')->map(static fn (mixed $id): int => (int) $id)->sort()->values()->all();
                $map[$key] = [
                    'school_class_id' => $e->school_class_id,
                    'class_name_en' => $e->schoolClass !== null ? $e->schoolClass->name_en : '',
                    'class_name_ar' => $e->schoolClass !== null ? $e->schoolClass->name_ar : '',
                    'day_of_week' => $e->day_of_week,
                    'period_name_en' => $e->period !== null ? $e->period->period_name_en : '',
                    'period_name_ar' => $e->period !== null ? $e->period->period_name_ar : '',
                    'requirement_id' => $e->class_subject_requirement_id,
                    'subject_name_en' => ($e->requirement !== null && $e->requirement->subjectOffering !== null && $e->requirement->subjectOffering->subject !== null) ? $e->requirement->subjectOffering->subject->name_en : '',
                    'subject_name_ar' => ($e->requirement !== null && $e->requirement->subjectOffering !== null && $e->requirement->subjectOffering->subject !== null) ? $e->requirement->subjectOffering->subject->name_ar : '',
                    'classroom_id' => $e->classroom_id,
                    'classroom_name' => $e->classroom !== null ? $e->classroom->name : null,
                    'teacher_ids' => $teacherIds,
                ];
            }

            return $map;
        };

        $baseMap = $mapEntries($base);
        $targetMap = $mapEntries($target);

        $added = [];
        $removed = [];
        $changed = [];
        $classIds = [];
        $teacherIds = [];

        foreach ($targetMap as $key => $row) {
            if (! isset($baseMap[$key])) {
                $added[] = $row;
                $classIds[] = $row['school_class_id'];
                $teacherIds = array_merge($teacherIds, $row['teacher_ids']);
            } elseif ($baseMap[$key]['requirement_id'] !== $row['requirement_id']
                || $baseMap[$key]['classroom_id'] !== $row['classroom_id']
                || $baseMap[$key]['teacher_ids'] !== $row['teacher_ids']) {
                $changed[] = ['before' => $baseMap[$key], 'after' => $row];
                $classIds[] = $row['school_class_id'];
                $teacherIds = array_merge($teacherIds, $baseMap[$key]['teacher_ids'], $row['teacher_ids']);
            }
        }

        foreach ($baseMap as $key => $row) {
            if (! isset($targetMap[$key])) {
                $removed[] = $row;
                $classIds[] = $row['school_class_id'];
                $teacherIds = array_merge($teacherIds, $row['teacher_ids']);
            }
        }

        return [
            'added' => $added,
            'removed' => $removed,
            'changed' => $changed,
            'affected_class_ids' => array_values(array_unique($classIds)),
            'affected_teacher_ids' => array_values(array_unique($teacherIds)),
        ];
    }
}
