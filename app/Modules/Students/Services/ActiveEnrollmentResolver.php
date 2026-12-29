<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;

/**
 * EN-5: Single authoritative resolver for a student's active enrollment across all modules
 * (Exams, Student Portal, Parent Portal, Attendance, Finance, Results, Student Directory).
 */
final class ActiveEnrollmentResolver
{
    /**
     * Resolves the student's active enrollment for the specified academic year,
     * or for the school's current academic year (falling back to the latest active enrollment).
     *
     * @param  list<string>  $with
     */
    public function current(int|Student $student, ?int $academicYearId = null, array $with = []): ?StudentEnrollment
    {
        $studentId = $student instanceof Student ? $student->id : $student;

        if ($academicYearId !== null) {
            return $this->forYear($studentId, $academicYearId, $with);
        }

        $currentYearId = AcademicYear::query()
            ->where('is_current', true)
            ->orderByDesc('id')
            ->value('id');

        if ($currentYearId !== null) {
            $forCurrent = $this->forYear($studentId, (int) $currentYearId, $with);
            if ($forCurrent !== null) {
                return $forCurrent;
            }
        }

        $query = StudentEnrollment::query()
            ->where('student_id', $studentId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->orderByDesc('academic_year_id')
            ->orderByDesc('id');

        if ($with !== []) {
            $query->with($with);
        }

        return $query->first();
    }

    /**
     * Resolves the student's active enrollment for a specific academic year.
     *
     * @param  list<string>  $with
     */
    public function forYear(int|Student $student, int $academicYearId, array $with = []): ?StudentEnrollment
    {
        $studentId = $student instanceof Student ? $student->id : $student;

        $query = StudentEnrollment::query()
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->orderByDesc('id');

        if ($with !== []) {
            $query->with($with);
        }

        return $query->first();
    }
}
