<?php

declare(strict_types=1);

namespace Tests\MySQL;

use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

/**
 * EN-1 & EN-4 [MySQL]: Verifies MySQL 8.4 generated-column unique indexes reject
 * duplicate active enrollments per (student, academic_year) and duplicate current years.
 */
final class Phase2CEnrollmentConstraintsMySqlTest extends MySqlTestCase
{
    public function test_mysql_generated_column_unique_constraints_block_duplicate_enrollment_and_duplicate_current_year(): void
    {
        $suffix = (string) random_int(10000, 99999);
        $school = SchoolProfile::query()->create(['name_en' => 'EN MySQL '.$suffix, 'name_ar' => 'مدرسة', 'code' => 'ENM-'.$suffix]);
        $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'ENMB-'.$suffix, 'is_default' => true]);
        $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'ENMY-'.$suffix, 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
        $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'ENMS-'.$suffix]);
        $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G4', 'name_ar' => 'رابع', 'code' => 'ENMG-'.$suffix]);
        $student = Student::query()->create(['student_number' => 'ENM-STU-'.$suffix, 'first_name' => 'A', 'last_name' => 'B', 'first_name_en' => 'A', 'last_name_en' => 'B', 'first_name_ar' => 'أ', 'last_name_ar' => 'ب']);

        try {
            // EN-4: Second current academic year for the same school raises MySQL 1062.
            $this->assertUniqueConstraintViolation(static function () use ($school, $suffix): void {
                AcademicYear::query()->create([
                    'school_profile_id' => $school->id,
                    'name_en' => '2027-2028',
                    'name_ar' => '٢٠٢٧',
                    'code' => 'ENMY2-'.$suffix,
                    'start_date' => '2027-09-01',
                    'end_date' => '2028-06-30',
                    'is_current' => true,
                ]);
            });

            // EN-1: Second active enrollment for same student+year raises MySQL 1062.
            StudentEnrollment::query()->create([
                'enrollment_number' => 'ENM-1-'.$suffix, 'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01',
                'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id,
                'grade_level_id' => $grade->id, 'enrollment_status' => EnrollmentStatus::Active,
            ]);

            $this->assertUniqueConstraintViolation(static function () use ($student, $year, $branch, $grade, $suffix): void {
                StudentEnrollment::query()->create([
                    'enrollment_number' => 'ENM-2-'.$suffix, 'enrollment_date' => '2026-09-02', 'start_date' => '2026-09-02',
                    'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id,
                    'grade_level_id' => $grade->id, 'enrollment_status' => EnrollmentStatus::Active,
                ]);
            });
        } finally {
            DB::table('student_enrollments')->where('student_id', $student->id)->delete();
            DB::table('students')->where('id', $student->id)->delete();
            DB::table('grade_levels')->where('id', $grade->id)->delete();
            DB::table('educational_stages')->where('id', $stage->id)->delete();
            DB::table('academic_years')->where('school_profile_id', $school->id)->delete();
            DB::table('branches')->where('id', $branch->id)->delete();
            DB::table('school_profiles')->where('id', $school->id)->delete();
        }
    }
}
