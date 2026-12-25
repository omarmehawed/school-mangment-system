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

/**
 * Manages TimetableVersion lifecycle: Validate -> Approve -> Publish -> Clone.
 * Strictly prohibits publishing incomplete timetables to students.
 */
final class TimetablePublishingService
{
    public function __construct(
        private readonly TimetableValidationService $validationService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function validateVersion(TimetableVersion $version, User $actor): array
    {
        $report = $this->validationService->validate($version);

        $before = ['status' => $version->status->value];
        $newStatus = $report['ready_to_publish']
            ? TimetableVersionStatus::Validated
            : TimetableVersionStatus::Draft;

        $version->update([
            'status' => $version->isEditable() ? $newStatus : $version->status,
            'validated_by' => $actor->id,
            'validated_at' => now(),
            'validation_summary' => [
                'ready_to_publish' => $report['ready_to_publish'],
                'hard_conflicts_count' => $report['hard_conflicts_count'],
                'soft_warnings_count' => $report['soft_warnings_count'],
                'missing_cells_count' => $report['missing_cells_count'],
                'incomplete_classes_count' => $report['incomplete_classes_count'],
                'total_classes_count' => $report['total_classes_count'],
                'total_required_slots' => $report['total_required_slots'],
                'total_filled_slots' => $report['total_filled_slots'],
                'subject_load_gaps_count' => count($report['subject_load_gaps']),
            ],
        ]);

        TimetableChangeLog::record(
            'version.validated',
            $version->id,
            null,
            $actor->id,
            $before,
            ['status' => $version->status->value, 'ready_to_publish' => $report['ready_to_publish']],
        );

        return $report;
    }

    public function approveVersion(TimetableVersion $version, User $actor, ?string $note = null): TimetableVersion
    {
        $report = $this->validationService->validate($version);
        if (! $report['ready_to_publish']) {
            throw ValidationException::withMessages([
                'version' => 'Cannot approve an incomplete timetable or one with hard conflicts. Complete all classes and resolve conflicts first.',
            ]);
        }

        $before = ['status' => $version->status->value];
        $version->update([
            'status' => TimetableVersionStatus::Approved,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        TimetableChangeLog::record(
            'version.approved',
            $version->id,
            null,
            $actor->id,
            $before,
            ['status' => TimetableVersionStatus::Approved->value],
            $note,
        );

        return $version->refresh();
    }

    public function publishVersion(TimetableVersion $version, User $actor, ?string $note = null): TimetableVersion
    {
        $settings = TimetableSetting::current();
        $report = $this->validationService->validate($version);

        if (! $report['ready_to_publish']) {
            throw ValidationException::withMessages([
                'publish' => sprintf(
                    'Cannot publish timetable: %d empty teaching cells, %d subject load gaps, and %d hard conflicts remain. Students must never see an incomplete timetable.',
                    $report['missing_cells_count'],
                    count($report['subject_load_gaps']),
                    $report['hard_conflicts_count'],
                ),
            ]);
        }

        if ($settings->require_approval_before_publish && $version->approved_at === null) {
            throw ValidationException::withMessages([
                'publish' => 'School policy requires formal approval before publishing this timetable version.',
            ]);
        }

        return DB::transaction(function () use ($version, $actor, $note, $report): TimetableVersion {
            // Supersede any previously published version for the exact same (branch, year, term)
            TimetableVersion::query()
                ->where('branch_id', $version->branch_id)
                ->where('academic_year_id', $version->academic_year_id)
                ->when(
                    $version->academic_term_id !== null,
                    fn ($q) => $q->where('academic_term_id', $version->academic_term_id),
                    fn ($q) => $q->whereNull('academic_term_id'),
                )
                ->where('id', '!=', $version->id)
                ->where('status', TimetableVersionStatus::Published->value)
                ->update(['status' => TimetableVersionStatus::Superseded->value]);

            $before = ['status' => $version->status->value];
            $version->update([
                'status' => TimetableVersionStatus::Published,
                'published_by' => $actor->id,
                'published_at' => now(),
                'validation_summary' => [
                    'ready_to_publish' => true,
                    'hard_conflicts_count' => 0,
                    'soft_warnings_count' => $report['soft_warnings_count'],
                    'missing_cells_count' => 0,
                    'incomplete_classes_count' => 0,
                    'total_classes_count' => $report['total_classes_count'],
                    'total_required_slots' => $report['total_required_slots'],
                    'total_filled_slots' => $report['total_filled_slots'],
                    'subject_load_gaps_count' => 0,
                ],
            ]);

            TimetableChangeLog::record(
                'version.published',
                $version->id,
                null,
                $actor->id,
                $before,
                ['status' => TimetableVersionStatus::Published->value],
                $note,
            );

            TimetableVersionPublished::dispatch($version, $actor->id);

            return $version->refresh();
        });
    }

    public function cloneToDraft(TimetableVersion $source, User $actor, ?string $nameEn = null, ?string $nameAr = null): TimetableVersion
    {
        return DB::transaction(function () use ($source, $actor, $nameEn, $nameAr): TimetableVersion {
            $nextNumber = ((int) TimetableVersion::query()
                ->where('branch_id', $source->branch_id)
                ->where('academic_year_id', $source->academic_year_id)
                ->max('version_number')) + 1;

            $clone = TimetableVersion::query()->create([
                'branch_id' => $source->branch_id,
                'academic_year_id' => $source->academic_year_id,
                'academic_term_id' => $source->academic_term_id,
                'timetable_template_id' => $source->timetable_template_id,
                'version_number' => $nextNumber,
                'name_en' => $nameEn ?: "{$source->name_en} (v{$nextNumber})",
                'name_ar' => $nameAr ?: "{$source->name_ar} (نسخة {$nextNumber})",
                'status' => TimetableVersionStatus::Draft,
                'effective_from' => $source->effective_from,
                'effective_to' => $source->effective_to,
                'cloned_from_version_id' => $source->id,
                'created_by' => $actor->id,
            ]);

            $sourceEntries = TimetableEntry::query()
                ->with('entryTeachers')
                ->where('timetable_version_id', $source->id)
                ->get();

            foreach ($sourceEntries as $entry) {
                $newEntry = TimetableEntry::query()->create([
                    'timetable_version_id' => $clone->id,
                    'school_class_id' => $entry->school_class_id,
                    'day_of_week' => $entry->day_of_week,
                    'timetable_template_period_id' => $entry->timetable_template_period_id,
                    'subject_id' => $entry->subject_id,
                    'academic_department_id' => $entry->academic_department_id,
                    'classroom_id' => $entry->classroom_id,
                    'entry_type' => $entry->entry_type,
                    'delivery_mode' => $entry->delivery_mode,
                    'created_by' => $actor->id,
                    'notes' => $entry->notes,
                ]);

                foreach ($entry->entryTeachers as $et) {
                    TimetableEntryTeacher::query()->create([
                        'timetable_entry_id' => $newEntry->id,
                        'teacher_profile_id' => $et->teacher_profile_id,
                        'teaching_assignment_id' => $et->teaching_assignment_id,
                        'role' => $et->role,
                    ]);
                }
            }

            TimetableChangeLog::record(
                'version.cloned',
                $clone->id,
                null,
                $actor->id,
                ['source_version_id' => $source->id],
                ['cloned_version_id' => $clone->id, 'entries_copied' => $sourceEntries->count()],
            );

            return $clone;
        });
    }
}
