<?php

declare(strict_types=1);

use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Services\ActiveEnrollmentResolver;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Phase 2C (EN-1, EN-2, EN-3, EN-4, EN-5): Enrollment uniqueness, single current year,
 * and unified ActiveEnrollmentResolver.
 */
it('enforces at most one non-cancelled enrollment per student per academic year (EN-1)', function (): void {
    $school = SchoolProfile::query()->create(['name_en' => 'EN School', 'name_ar' => 'مدرسة', 'code' => 'EN-SCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'EN-BR', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'EN-AY', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'EN-STG']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G4', 'name_ar' => 'رابع', 'code' => 'EN-G4']);
    $student = Student::query()->create(['student_number' => 'EN-STU-1', 'first_name' => 'A', 'last_name' => 'B', 'first_name_en' => 'A', 'last_name_en' => 'B', 'first_name_ar' => 'أ', 'last_name_ar' => 'ب']);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EN-1', 'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01',
        'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id,
        'grade_level_id' => $grade->id, 'enrollment_status' => EnrollmentStatus::Active,
    ]);

    // A second active enrollment in the same academic year MUST violate the unique constraint.
    expect(static fn () => StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EN-2', 'enrollment_date' => '2026-09-02', 'start_date' => '2026-09-02',
        'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id,
        'grade_level_id' => $grade->id, 'enrollment_status' => EnrollmentStatus::Active,
    ]))->toThrow(UniqueConstraintViolationException::class);

    // A cancelled enrollment for the same year is permitted (historical audit record).
    $cancelled = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EN-3', 'enrollment_date' => '2026-09-03', 'start_date' => '2026-09-03',
        'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id,
        'grade_level_id' => $grade->id, 'enrollment_status' => EnrollmentStatus::Cancelled,
    ]);
    expect($cancelled->exists)->toBeTrue();
});

it('enforces at most one current academic year per school (EN-4)', function (): void {
    $school = SchoolProfile::query()->create(['name_en' => 'EN4 School', 'name_ar' => 'مدرسة', 'code' => 'EN4-SCH']);

    AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'name_en' => '2025-2026', 'name_ar' => '٢٠٢٥',
        'code' => 'EN4-Y1', 'start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'is_current' => true,
    ]);

    expect(static fn () => AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦',
        'code' => 'EN4-Y2', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true,
    ]))->toThrow(QueryException::class);
});

it('resolves the active enrollment for the current academic year consistently via ActiveEnrollmentResolver (EN-5)', function (): void {
    $school = SchoolProfile::query()->create(['name_en' => 'EN5 School', 'name_ar' => 'مدرسة', 'code' => 'EN5-SCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'EN5-BR', 'is_default' => true]);
    $year1 = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2025-2026', 'name_ar' => '٢٠٢٥', 'code' => 'EN5-Y1', 'start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'is_current' => false]);
    $year2 = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'EN5-Y2', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'EN5-STG']);
    $g4 = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G4', 'name_ar' => 'رابع', 'code' => 'EN5-G4']);
    $g5 = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G5', 'name_ar' => 'خامس', 'code' => 'EN5-G5']);
    $student = Student::query()->create(['student_number' => 'EN5-STU-1', 'first_name' => 'A', 'last_name' => 'B', 'first_name_en' => 'A', 'last_name_en' => 'B', 'first_name_ar' => 'أ', 'last_name_ar' => 'ب']);

    // Create current-year enrollment FIRST, then older-year enrollment SECOND (higher ID!)
    $enrCurrent = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EN5-CUR', 'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01',
        'student_id' => $student->id, 'academic_year_id' => $year2->id, 'branch_id' => $branch->id,
        'grade_level_id' => $g5->id, 'enrollment_status' => EnrollmentStatus::Active,
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EN5-OLD', 'enrollment_date' => '2025-09-01', 'start_date' => '2025-09-01',
        'student_id' => $student->id, 'academic_year_id' => $year1->id, 'branch_id' => $branch->id,
        'grade_level_id' => $g4->id, 'enrollment_status' => EnrollmentStatus::Active,
    ]);

    // ActiveEnrollmentResolver MUST return the current academic year's enrollment, NOT the highest ID!
    $resolved = app(ActiveEnrollmentResolver::class)->current($student);
    expect($resolved?->id)->toBe($enrCurrent->id);
    expect($resolved?->grade_level_id)->toBe($g5->id);
});
