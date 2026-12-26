<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LearningUnit;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Staff\Models\TeachingAssignment;
use Illuminate\Support\Facades\DB;

final class LearningSpaceSyncService
{
    /**
     * Auto-creates missing LearningContentSets and LearningSpaces from active Phase 07 teaching_assignments.
     */
    public function syncFromTeachingAssignments(?int $academicYearId = null, ?User $actor = null): int
    {
        $assignments = TeachingAssignment::query()
            ->with(['schoolClass.gradeLevel', 'subject'])
            ->where('is_active', true)
            ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->get();

        $created = 0;

        foreach ($assignments as $assignment) {
            $class = $assignment->schoolClass;
            $subject = $assignment->subject;
            if (! $class instanceof SchoolClass || ! $subject instanceof Subject) {
                continue;
            }

            $existing = LearningSpace::query()
                ->where('school_class_id', $class->id)
                ->where('subject_id', $subject->id)
                ->where('academic_year_id', $assignment->academic_year_id)
                ->first();

            if ($existing !== null) {
                continue;
            }

            $this->ensureSpaceForClassSubjectYear(
                $class,
                $subject,
                $assignment->academic_year_id,
                $assignment->academic_term_id,
                $actor,
            );
            $created++;
        }

        return $created;
    }

    public function ensureSpaceForClassSubjectYear(
        SchoolClass $class,
        Subject $subject,
        int $academicYearId,
        ?int $academicTermId = null,
        ?User $actor = null,
    ): LearningSpace {
        return DB::transaction(function () use ($class, $subject, $academicYearId, $academicTermId, $actor): LearningSpace {
            $contentSet = LearningContentSet::query()
                ->where('subject_id', $subject->id)
                ->where('grade_level_id', $class->grade_level_id)
                ->where('academic_year_id', $academicYearId)
                ->first();

            if ($contentSet === null) {
                $class->loadMissing('gradeLevel');
                $curriculumId = Curriculum::query()
                    ->where('subject_id', $subject->id)
                    ->where('grade_level_id', $class->grade_level_id)
                    ->value('id');

                $contentSet = LearningContentSet::query()->create([
                    'subject_id' => $subject->id,
                    'grade_level_id' => $class->grade_level_id,
                    'educational_system_id' => $class->educational_system_id ?? null,
                    'academic_year_id' => $academicYearId,
                    'curriculum_id' => $curriculumId,
                    'title' => trim($subject->name_en.' — '.($class->gradeLevel->name_en ?? 'Grade')),
                    'status' => LearningSpaceStatus::Active,
                    'created_by' => $actor?->id,
                    'updated_by' => $actor?->id,
                ]);
            }

            return LearningSpace::query()->firstOrCreate(
                [
                    'school_class_id' => $class->id,
                    'subject_id' => $subject->id,
                    'academic_year_id' => $academicYearId,
                ],
                [
                    'branch_id' => $class->branch_id,
                    'academic_term_id' => $academicTermId,
                    'learning_content_set_id' => $contentSet->id,
                    'status' => LearningSpaceStatus::Active,
                ],
            );
        });
    }

    /**
     * Archives all spaces and content sets when an academic year closes (read-only history).
     */
    public function archiveForClosedYear(int $academicYearId): int
    {
        return DB::transaction(static function () use ($academicYearId): int {
            LearningContentSet::query()
                ->where('academic_year_id', $academicYearId)
                ->where('status', '!=', LearningSpaceStatus::Archived->value)
                ->update(['status' => LearningSpaceStatus::Archived->value]);

            return LearningSpace::query()
                ->where('academic_year_id', $academicYearId)
                ->where('status', '!=', LearningSpaceStatus::Archived->value)
                ->update(['status' => LearningSpaceStatus::Archived->value]);
        });
    }

    /**
     * Copies a LearningContentSet (units, lessons, resource links WITHOUT duplicating files,
     * and optionally draft homework without due dates) into a new academic year.
     */
    public function copyContentSetToYear(
        LearningContentSet $source,
        int $targetAcademicYearId,
        User $actor,
        ?LearningSpace $targetSpaceForDraftHomework = null,
    ): LearningContentSet {
        return DB::transaction(static function () use ($source, $targetAcademicYearId, $actor, $targetSpaceForDraftHomework): LearningContentSet {
            $source->load(['units', 'lessons.resources', 'spaces.homework']);

            $newSet = LearningContentSet::query()->create([
                'subject_id' => $source->subject_id,
                'grade_level_id' => $source->grade_level_id,
                'educational_system_id' => $source->educational_system_id,
                'academic_year_id' => $targetAcademicYearId,
                'curriculum_id' => $source->curriculum_id,
                'title' => $source->title,
                'status' => LearningSpaceStatus::Active,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $unitMap = [];
            foreach ($source->units as $unit) {
                $copy = LearningUnit::query()->create([
                    'learning_content_set_id' => $newSet->id,
                    'title' => $unit->title,
                    'description' => $unit->description,
                    'objectives' => $unit->objectives,
                    'display_order' => $unit->display_order,
                    'status' => 'draft',
                    'available_from' => null,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
                $unitMap[$unit->id] = $copy->id;
            }

            $lessonMap = [];
            foreach ($source->lessons as $lesson) {
                $copy = Lesson::query()->create([
                    'learning_content_set_id' => $newSet->id,
                    'learning_unit_id' => $lesson->learning_unit_id !== null ? ($unitMap[$lesson->learning_unit_id] ?? null) : null,
                    'title' => $lesson->title,
                    'summary' => $lesson->summary,
                    'body' => $lesson->body,
                    'objectives' => $lesson->objectives,
                    'estimated_minutes' => $lesson->estimated_minutes,
                    'display_order' => $lesson->display_order,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
                $lessonMap[$lesson->id] = $copy->id;

                // Reuse resource links without duplicating files
                $syncData = [];
                foreach ($lesson->resources as $res) {
                    $syncData[$res->id] = ['display_order' => (int) ($res->pivot->display_order ?? 1)];
                }
                if ($syncData !== []) {
                    $copy->resources()->sync($syncData);
                }
            }

            if ($targetSpaceForDraftHomework !== null) {
                $sourceSpace = $source->spaces->first();
                if ($sourceSpace !== null) {
                    foreach ($sourceSpace->homework as $hw) {
                        Homework::query()->create([
                            'learning_space_id' => $targetSpaceForDraftHomework->id,
                            'school_class_id' => $targetSpaceForDraftHomework->school_class_id,
                            'subject_id' => $targetSpaceForDraftHomework->subject_id,
                            'academic_year_id' => $targetAcademicYearId,
                            'learning_unit_id' => $hw->learning_unit_id !== null ? ($unitMap[$hw->learning_unit_id] ?? null) : null,
                            'lesson_id' => $hw->lesson_id !== null ? ($lessonMap[$hw->lesson_id] ?? null) : null,
                            'title' => $hw->title,
                            'instructions' => $hw->instructions,
                            'assigned_at' => null,
                            'due_at' => null,
                            'max_score' => $hw->max_score,
                            'submission_type' => $hw->submission_type,
                            'allow_late' => $hw->allow_late,
                            'late_penalty_percent' => $hw->late_penalty_percent,
                            'max_attempts' => $hw->max_attempts,
                            'status' => HomeworkStatus::Draft,
                            'show_answers_after' => $hw->show_answers_after,
                            'created_by' => $actor->id,
                        ]);
                    }
                }
            }

            return $newSet;
        });
    }
}
