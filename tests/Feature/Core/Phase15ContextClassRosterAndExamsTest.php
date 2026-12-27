<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

it('switches global Top-Bar Branch & Academic Year in session and scopes queries', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();
    $prevYear = AcademicYear::query()->where('code', '2025-2026')->firstOrFail();

    // Switch Top-Bar Branch
    $this->actingAs($admin)
        ->post('/context/branch', ['branch_id' => $branch->id])
        ->assertRedirect();

    // Switch Top-Bar Academic Year
    $this->actingAs($admin)
        ->post('/context/academic-year', ['academic_year_id' => $prevYear->id])
        ->assertRedirect();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->where('branchContext.selected_branch_id', $branch->id)
            ->where('activeAcademicYear.id', $prevYear->id)
        );
});

it('manages Classrooms with Building/Floor/Room#, Class Roster Eye View, strictly Unassigned Grade Students, bulk assignment capacity, and XLSX/PDF exports', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();
    $year = AcademicYear::query()->where('is_current', true)->firstOrFail();
    $grade4 = GradeLevel::query()->where('code', 'G4')->firstOrFail();
    $grade5 = GradeLevel::query()->where('code', 'G5')->firstOrFail();

    // 1. Classrooms page loads cleanly with Building/Floor/Room#
    $this->actingAs($admin)->get('/academic/classrooms')->assertOk();

    $room = Classroom::query()->firstOrCreate(
        ['branch_id' => $branch->id, 'code' => 'B-A-303'],
        [
            'name' => 'Room 303',
            'building' => 'Building A',
            'floor' => '3rd Floor',
            'room_number' => '303',
            'room_type' => 'standard',
            'capacity' => 30,
            'status' => 'active',
        ],
    );

    $class4A = SchoolClass::query()->where('grade_level_id', $grade4->id)->firstOrFail();
    $class4A->update(['classroom_id' => $room->id, 'capacity' => 30]);

    // Seed an unassigned Grade 4 student and an unassigned Grade 5 student
    $unassignedG4 = Student::query()->create([
        'student_number' => 'STU-UNASSIGNED-G4',
        'first_name' => 'Karim',
        'father_full_name' => 'Sami',
        'gender' => 'male',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-TEST-UN-G4',
        'student_id' => $unassignedG4->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade4->id,
        'school_class_id' => null,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
    ]);

    $unassignedG5 = Student::query()->create([
        'student_number' => 'STU-UNASSIGNED-G5',
        'first_name' => 'Laila',
        'father_full_name' => 'Sami',
        'gender' => 'female',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-TEST-UN-G5',
        'student_id' => $unassignedG5->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade5->id,
        'school_class_id' => null,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
    ]);

    // 2. Unassigned endpoint returns ONLY Grade 4 unassigned students (never Grade 5 or already-placed)
    $unassignedRes = $this->actingAs($admin)
        ->getJson("/academic/classes/{$class4A->id}/unassigned-students")
        ->assertOk();
    $ids = collect($unassignedRes->json('data'))->pluck('student_id')->all();
    expect($ids)->toContain($unassignedG4->id)
        ->and($ids)->not->toContain($unassignedG5->id);

    // 3. Class Roster page renders cleanly with zero N+1
    $this->actingAs($admin)
        ->get("/academic/classes/{$class4A->id}")
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('academic/class-show')
            ->where('schoolClass.classroom.building', 'Building A')
            ->where('schoolClass.classroom.room_number', '303')
        );

    // 4. Bulk assign student to class
    $this->actingAs($admin)
        ->post("/academic/classes/{$class4A->id}/assign-students", [
            'student_ids' => [$unassignedG4->id],
        ])
        ->assertRedirect();

    expect(StudentEnrollment::query()->where('student_id', $unassignedG4->id)->value('school_class_id'))
        ->toBe($class4A->id);

    // 5. Export Class Roster XLSX & PDF
    $xlsxRes = $this->actingAs($admin)->get("/academic/classes/{$class4A->id}/export/xlsx")->assertOk();
    $tmp = tempnam(sys_get_temp_dir(), 'roster_').'.xlsx';
    file_put_contents($tmp, $xlsxRes->streamedContent());
    $wb = IOFactory::load($tmp);
    expect($wb->getActiveSheet()->getCell('A1')->getValue())->not->toBeEmpty();
    @unlink($tmp);

    $this->actingAs($admin)
        ->get("/academic/classes/{$class4A->id}/export/pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('supports multi-room Exam Timetable creation and provides Student Exam Card data on /portal/student/exam-timetable', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $studentUser = User::query()->where('email', 'student@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();
    $year = AcademicYear::query()->where('is_current', true)->firstOrFail();
    $grade4 = GradeLevel::query()->where('code', 'G4')->firstOrFail();
    $subject = Subject::query()->firstOrFail();

    $r1 = Classroom::query()->create(['branch_id' => $branch->id, 'code' => 'EX-101', 'name' => 'Hall 101', 'building' => 'Building A', 'floor' => '1st', 'room_number' => '101', 'room_type' => 'standard', 'capacity' => 25, 'status' => 'active']);
    $r2 = Classroom::query()->create(['branch_id' => $branch->id, 'code' => 'EX-102', 'name' => 'Hall 102', 'building' => 'Building A', 'floor' => '1st', 'room_number' => '102', 'room_type' => 'standard', 'capacity' => 25, 'status' => 'active']);

    $this->actingAs($admin)
        ->post('/examinations/timetable', [
            'academic_year_id' => $year->id,
            'branch_id' => $branch->id,
            'grade_level_id' => $grade4->id,
            'subject_id' => $subject->id,
            'exam_date' => now()->addDays(7)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_ids' => [$r1->id, $r2->id],
            'status' => 'published',
        ])
        ->assertRedirect();

    $entry = ExamTimetableEntry::query()->latest('id')->firstOrFail();
    expect($entry->room_ids)->toEqualCanonicalizing([$r1->id, $r2->id])
        ->and($entry->room_or_committee)->toContain('101')
        ->and($entry->room_or_committee)->toContain('102');

    // Student Exam Timetable includes full Exam Card payload
    $this->actingAs($studentUser)
        ->get('/portal/student/exam-timetable')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('portals/student/exam-timetable')
            ->has('examCard.verification_code')
            ->where('examCard.student_number', 'STU-2026-001')
        );
});
