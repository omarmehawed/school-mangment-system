<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Models\User;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\TeacherPortal\Services\TeacherScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class ExamTimetableService
{
    public function __construct(
        private readonly TeacherScopeService $teacherScope,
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
     * Published exam timetable entries for a student's active enrollment (branch + academic year + grade).
     *
     * @return list<array<string, mixed>>
     */
    public function forStudent(Student $student): array
    {
        if (! Schema::hasTable('exam_timetable_entries')) {
            return [];
        }

        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('enrollment_status', EnrollmentStatus::Active)
            ->latest('enrollment_date')
            ->first();

        if ($enrollment === null) {
            return [];
        }

        $tz = $this->schoolTimezone();

        return ExamTimetableEntry::query()
            ->with(['subject:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar', 'academicYear:id,name_en,name_ar'])
            ->where('status', ExamTimetableEntry::STATUS_PUBLISHED)
            ->where('branch_id', $enrollment->branch_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('grade_level_id', $enrollment->grade_level_id)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get()
            ->map(static fn (ExamTimetableEntry $entry): array => $entry->toTimelineItem($tz))
            ->values()
            ->all();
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
            $enrollment = StudentEnrollment::query()
                ->where('student_id', $student->id)
                ->where('enrollment_status', EnrollmentStatus::Active)
                ->latest('enrollment_date')
                ->first();

            if ($enrollment === null) {
                continue;
            }

            $childNameEn = trim(($student->first_name_en ?? $student->first_name ?? '').' '.($student->last_name_en ?? $student->father_full_name ?? ''));
            $childNameAr = trim(($student->first_name_ar ?? $student->first_name ?? '').' '.($student->last_name_ar ?? $student->father_full_name ?? ''));

            $entries = ExamTimetableEntry::query()
                ->with(['subject:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar', 'academicYear:id,name_en,name_ar'])
                ->where('status', ExamTimetableEntry::STATUS_PUBLISHED)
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

        return array_values($items);
    }

    /**
     * Subject+grade scoped published exam timetable entries for a Teacher in the active academic year.
     *
     * @return list<array<string, mixed>>
     */
    public function forTeacher(User $teacher): array
    {
        if (! Schema::hasTable('exam_timetable_entries')) {
            return [];
        }

        $scope = $this->teacherScope->resolveScope($teacher);
        $assignments = $scope['assignments'];

        if ($assignments->isEmpty()) {
            return [];
        }

        $currentYearId = AcademicYear::query()->where('is_current', true)->value('id');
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

        return ExamTimetableEntry::query()
            ->with(['subject:id,name_en,name_ar', 'gradeLevel:id,name_en,name_ar', 'branch:id,name_en,name_ar', 'academicTerm:id,name_en,name_ar', 'academicYear:id,name_en,name_ar'])
            ->where('status', ExamTimetableEntry::STATUS_PUBLISHED)
            ->when($currentYearId !== null, static fn (Builder $q) => $q->where('academic_year_id', (int) $currentYearId))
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
            ->values()
            ->all();
    }
}
