<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use App\Modules\TeacherPortal\Enums\TeacherTaskPriority;
use App\Modules\TeacherPortal\Enums\TeacherTaskStatus;
use App\Modules\TeacherPortal\Models\TeacherTask;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{
 *   branch: Branch,
 *   year: AcademicYear,
 *   subject: Subject,
 *   schoolClass: SchoolClass,
 *   teacherUser: User,
 *   otherTeacherUser: User,
 *   studentUser: User,
 *   parentUser: User,
 * }
 */
function seedBatch4TeacherPortalFixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Batch4 School',
        'name_ar' => 'مدرسة الدفعة الرابعة',
        'code' => 'B4-SCH',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'B4-MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627-B4',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Secondary',
        'name_ar' => 'الثانوية',
        'code' => 'SEC-B4',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 11',
        'name_ar' => 'الصف الحادي عشر',
        'code' => 'G11-B4',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $dept = AcademicDepartment::query()->create([
        'name_en' => 'Science Dept',
        'name_ar' => 'قسم العلوم',
        'code' => 'SCI-B4',
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Chemistry',
        'name_ar' => 'الكيمياء',
        'code' => 'CHEM-B4',
        'status' => 'active',
    ]);

    $schoolClass = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => '11-A',
        'name_ar' => '11-أ',
        'section_name' => 'A',
        'code' => '11A-B4',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $teacherUser = User::factory()->create(['name' => 'Teacher One']);
    $teacherUser->assignRole('Teacher');
    $teacherStaff = StaffProfile::query()->create([
        'employee_number' => 'EMP-B4-01',
        'user_id' => $teacherUser->id,
        'first_name_en' => 'Teacher',
        'last_name_en' => 'One',
        'first_name_ar' => 'معلم',
        'last_name_ar' => 'أول',
        'branch_id' => $branch->id,
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2025-09-01',
        'status' => StaffStatus::Active,
    ]);
    $teacherProfile = TeacherProfile::query()->create([
        'staff_profile_id' => $teacherStaff->id,
        'academic_department_id' => $dept->id,
        'teacher_code' => 'TCH-B4-01',
        'profile_status' => 'active',
    ]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'subject_id' => $subject->id,
        'school_class_id' => $schoolClass->id,
        'academic_year_id' => $year->id,
        'weekly_periods' => 4,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $otherTeacherUser = User::factory()->create(['name' => 'Teacher Two']);
    $otherTeacherUser->assignRole('Teacher');
    $otherStaff = StaffProfile::query()->create([
        'employee_number' => 'EMP-B4-02',
        'user_id' => $otherTeacherUser->id,
        'first_name_en' => 'Teacher',
        'last_name_en' => 'Two',
        'first_name_ar' => 'معلم',
        'last_name_ar' => 'ثاني',
        'branch_id' => $branch->id,
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2025-09-01',
        'status' => StaffStatus::Active,
    ]);
    TeacherProfile::query()->create([
        'staff_profile_id' => $otherStaff->id,
        'academic_department_id' => $dept->id,
        'teacher_code' => 'TCH-B4-02',
        'profile_status' => 'active',
    ]);

    $studentUser = User::factory()->create(['name' => 'Student B4']);
    $studentUser->assignRole('Student');
    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'STU-B4-001',
        'first_name_en' => 'Tariq',
        'last_name_en' => 'Sami',
        'gender' => 'male',
        'status' => 'active',
        'branch_id' => $branch->id,
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-B4-001',
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $schoolClass->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active,
    ]);

    $parentUser = User::factory()->create(['name' => 'Parent B4']);
    $parentUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id,
        'first_name_en' => 'Sami',
        'last_name_en' => 'Parent',
        'primary_phone' => '01012345678',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
    ]);

    return compact(
        'branch',
        'year',
        'subject',
        'schoolClass',
        'teacherUser',
        'otherTeacherUser',
        'studentUser',
        'parentUser',
    );
}

it('returns 200 for all 18 /teacher/* GET routes for Teacher and 403 for Student and Parent', function (): void {
    $this->withoutVite();
    $fx = seedBatch4TeacherPortalFixture();

    $routes = [
        '/teacher',
        '/teacher/calendar',
        '/teacher/schedule',
        '/teacher/classes',
        '/teacher/students',
        '/teacher/subjects',
        '/teacher/attendance',
        '/teacher/lessons',
        '/teacher/resources',
        '/teacher/homework',
        '/teacher/question-bank',
        '/teacher/quizzes',
        '/teacher/examinations',
        '/teacher/gradebook',
        '/teacher/progress',
        '/teacher/notes',
        '/teacher/requests',
        '/teacher/profile',
    ];

    expect($routes)->toHaveCount(18);

    foreach ($routes as $url) {
        $this->actingAs($fx['teacherUser'])->get($url)->assertOk();
        $this->actingAs($fx['studentUser'])->get($url)->assertForbidden();
        $this->actingAs($fx['parentUser'])->get($url)->assertForbidden();
    }
});

it('supports teacher_tasks CRUD and enforces strict IDOR 403 against another teacher', function (): void {
    $fx = seedBatch4TeacherPortalFixture();

    // Create task
    $this->actingAs($fx['teacherUser'])
        ->post('/teacher/tasks', [
            'title' => 'Prepare lab worksheet',
            'description' => 'Acid-base titration guide',
            'due_date' => '2026-10-20',
            'priority' => TeacherTaskPriority::High->value,
            'status' => TeacherTaskStatus::Pending->value,
            'related_class_id' => $fx['schoolClass']->id,
            'related_subject_id' => $fx['subject']->id,
        ])
        ->assertRedirect();

    $task = TeacherTask::query()->where('title', 'Prepare lab worksheet')->firstOrFail();
    expect($task->priority)->toBe(TeacherTaskPriority::High);

    // Another teacher cannot update or delete it (IDOR 403)
    $this->actingAs($fx['otherTeacherUser'])
        ->patch("/teacher/tasks/{$task->id}", [
            'status' => TeacherTaskStatus::Completed->value,
        ])
        ->assertForbidden();

    $this->actingAs($fx['otherTeacherUser'])
        ->delete("/teacher/tasks/{$task->id}")
        ->assertForbidden();

    // Owner updates task
    $this->actingAs($fx['teacherUser'])
        ->patch("/teacher/tasks/{$task->id}", [
            'title' => 'Prepare updated lab worksheet',
            'status' => TeacherTaskStatus::Completed->value,
        ])
        ->assertRedirect();

    $task->refresh();
    expect($task->title)->toBe('Prepare updated lab worksheet')
        ->and($task->status)->toBe(TeacherTaskStatus::Completed);

    // Owner deletes task
    $this->actingAs($fx['teacherUser'])
        ->delete("/teacher/tasks/{$task->id}")
        ->assertRedirect();

    expect(TeacherTask::query()->whereKey($task->id)->exists())->toBeFalse();
});

it('enforces can_publish_final_results === false on Teacher Gradebook', function (): void {
    $this->withoutVite();
    $fx = seedBatch4TeacherPortalFixture();

    $this->actingAs($fx['teacherUser'])
        ->get('/teacher/gradebook')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/gradebook')
            ->where('can_publish_final_results', false)
        );
});
