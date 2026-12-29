<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Academic\Services\TeachingScopeResolver;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\ActiveEnrollmentResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Single official source for published exam timetables across Admin, Student, Parent, and Teacher portals
 * (Phase 6: X-1, X-6, X-7, X-8).
 */
final class ExamTimetableService
{
    public function __construct(
        private readonly TeachingScopeResolver $teachingScope,
        private readonly ActiveEnrollmentResolver $enrollmentResolver,
    ) {}

    public function schoolTimezone(): string
    {
        if (Schema::hasTable('school_profiles')) {
            $tz = SchoolProfile::query()->with('localization')->first()?->localization?->timezone;
            if (is_string($tz) && $tz !== '') {
                return $tz;
            }
        }

        return (string) config('app.timezone', 'UTC');
    }

    /**
     * Published (and rescheduled) exam timetable entries for a student's active enrollment.
     * Cancelled and draft entries are strictly excluded so countdowns never display them (X-7).
     *
     * @return list<array<string, mixed>>
     */
    public function forStudent(Student $student): array
    {
        if (! Schema::hasTable('exam_timetable_entries')) {
            return [];
        }

        $enrollment = $this->enrollmentResolver->current($student);
        if ($enrollment === null) {
            return [];
        }

        $tz = $this->schoolTimezone();

        return array_values(ExamTimetableEntry::query()
            ->with([
                'subject:id,name_en,name_ar',
                'gradeLevel:id,name_en,name_ar',
                'branch:id,name_en,name_ar',
                'academicTerm:id,name_en,name_ar',
                'academicYear:id,name_en,name_ar',
                'rooms:id',
            ])
            ->whereIn('status', [ExamTimetableEntry::STATUS_PUBLISHED, ExamTimetableEntry::STATUS_RESCHEDULED])
            ->where('branch_id', $enrollment->branch_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('grade_level_id', $enrollment->grade_level_id)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get()
            ->map(static fn (ExamTimetableEntry $entry): array => $entry->toTimelineItem($tz))
            ->all());
    }

    /**
     * Published exam timetable entries across multiple children (used for Parent Portal All Children view).
     *
     * @param  Collection<int, Student>  $students
     * @return list<array<string, mixed>>
     */
    public function forStudents(Collection $students): array
    {
        if ($students->isEmpty() || ! Schema::hasTable('exam_timetable_entries')) {
            return [];
        }

        $tz = $this->schoolTimezone();
        $items = [];

        foreach ($students as $student) {
            $enrollment = $this->enrollmentResolver->current($student);
            if ($enrollment === null) {
                continue;
            }

            $childNameEn = trim(($student->first_name_en ?? $student->first_name ?? '').' '.($student->last_name_en ?? $student->father_full_name ?? ''));
            $childNameAr = trim(($student->first_name_ar ?? $student->first_name ?? '').' '.($student->last_name_ar ?? $student->father_full_name ?? ''));

            $entries = ExamTimetableEntry::query()
                ->with([
                    'subject:id,name_en,name_ar',
                    'gradeLevel:id,name_en,name_ar',
                    'branch:id,name_en,name_ar',
                    'academicTerm:id,name_en,name_ar',
                    'academicYear:id,name_en,name_ar',
                    'rooms:id',
                ])
                ->whereIn('status', [ExamTimetableEntry::STATUS_PUBLISHED, ExamTimetableEntry::STATUS_RESCHEDULED])
                ->where('branch_id', $enrollment->branch_id)
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('grade_level_id', $enrollment->grade_level_id)
                ->orderBy('exam_date')
                ->orderBy('start_time')
                ->get();

            foreach ($entries as $entry) {
                $items[] = $entry->toTimelineItem($tz, [
                    'child_id' => $student->id,
                    'child_name_en' => $childNameEn,
                    'child_name_ar' => $childNameAr,
                ]);
            }
        }

        usort($items, static fn (array $a, array $b): int => strcmp((string) $a['start_at'], (string) $b['start_at']));

        return $items;
    }

    /**
     * Subject+grade+branch+year scoped published exam timetable entries for a Teacher
     * using uncached TeachingScopeResolver (LR-1 / X-6).
     *
     * @return list<array<string, mixed>>
     */
    public function forTeacher(User $teacher): array
    {
        if (! Schema::hasTable('exam_timetable_entries')) {
            return [];
        }

        $currentYearId = AcademicYear::query()->where('is_current', true)->value('id');
        $assignments = $this->teachingScope
            ->activeAssignmentsQuery($teacher, is_numeric($currentYearId) ? (int) $currentYearId : null)
            ->with('schoolClass:id,branch_id,grade_level_id')
            ->get();

        if ($assignments->isEmpty()) {
            return [];
        }

        $pairs = [];
        foreach ($assignments as $a) {
            if ($a->schoolClass === null) {
                continue;
            }
            $key = "{$a->schoolClass->branch_id}:{$a->academic_year_id}:{$a->schoolClass->grade_level_id}:{$a->subject_id}";
            $pairs[$key] = [
                'branch_id' => (int) $a->schoolClass->branch_id,
                'academic_year_id' => (int) $a->academic_year_id,
                'grade_level_id' => (int) $a->schoolClass->grade_level_id,
                'subject_id' => (int) $a->subject_id,
            ];
        }

        if ($pairs === []) {
            return [];
        }

        $tz = $this->schoolTimezone();

        return array_values(ExamTimetableEntry::query()
            ->with([
                'subject:id,name_en,name_ar',
                'gradeLevel:id,name_en,name_ar',
                'branch:id,name_en,name_ar',
                'academicTerm:id,name_en,name_ar',
                'academicYear:id,name_en,name_ar',
                'rooms:id',
            ])
            ->whereIn('status', [ExamTimetableEntry::STATUS_PUBLISHED, ExamTimetableEntry::STATUS_RESCHEDULED])
            ->where(static function (Builder $q) use ($pairs): void {
                foreach ($pairs as $pair) {
                    $q->orWhere(static function (Builder $sub) use ($pair): void {
                        $sub->where('branch_id', $pair['branch_id'])
                            ->where('academic_year_id', $pair['academic_year_id'])
                            ->where('grade_level_id', $pair['grade_level_id'])
                            ->where('subject_id', $pair['subject_id']);
                    });
                }
            })
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get()
            ->map(static fn (ExamTimetableEntry $entry): array => $entry->toTimelineItem($tz))
            ->all());
    }

    /**
     * Separate invigilation assignments for a Teacher (X-6).
     * Kept strictly distinct from the teacher's subject exam timetable.
     *
     * @return list<array{
     *   id: int,
     *   exam_id: int|null,
     *   exam_title: string,
     *   subject_name_en: string,
     *   subject_name_ar: string,
     *   grade_name_en: string,
     *   grade_name_ar: string,
     *   committee_en: string|null,
     *   committee_ar: string|null,
     *   room_label: string|null,
     *   window_start_at: string|null,
     *   window_end_at: string|null,
     *   role: string
     * }>
     */
    public function invigilationsForTeacher(User $teacher): array
    {
        if (! Schema::hasTable('exam_invigilator_assignments') || ! Schema::hasTable('staff_profiles')) {
            return [];
        }

        $staffProfileId = StaffProfile::query()->where('user_id', $teacher->id)->value('id');
        if (! is_numeric($staffProfileId)) {
            return [];
        }

        $currentYearId = AcademicYear::query()->where('is_current', true)->value('id');

        return array_values(ExamInvigilatorAssignment::query()
            ->with([
                'exam.subject:id,name_en,name_ar',
                'exam.gradeLevel:id,name_en,name_ar',
                'committee:id,name_en,name_ar',
            ])
            ->where(static function (Builder $q) use ($staffProfileId): void {
                $q->where('staff_profile_id', (int) $staffProfileId)
                    ->orWhere('replaced_by_staff_id', (int) $staffProfileId);
            })
            ->when(is_numeric($currentYearId), static function (Builder $q) use ($currentYearId): void {
                $q->whereHas('exam', static fn (Builder $eq) => $eq->where('academic_year_id', (int) $currentYearId));
            })
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(static function (ExamInvigilatorAssignment $inv): array {
                return [
                    'id' => $inv->id,
                    'exam_id' => $inv->exam_id,
                    'exam_title' => $inv->exam->title ?? '',
                    'subject_name_en' => $inv->exam->subject->name_en ?? '',
                    'subject_name_ar' => $inv->exam->subject->name_ar ?? '',
                    'grade_name_en' => $inv->exam->gradeLevel->name_en ?? '',
                    'grade_name_ar' => $inv->exam->gradeLevel->name_ar ?? '',
                    'committee_en' => $inv->committee->name_en ?? null,
                    'committee_ar' => $inv->committee->name_ar ?? null,
                    'room_label' => null,
                    'window_start_at' => $inv->exam->window_start_at?->toIso8601String(),
                    'window_end_at' => $inv->exam->window_end_at?->toIso8601String(),
                    'role' => (string) ($inv->role ?: 'invigilator'),
                ];
            })
            ->all());
    }
}
