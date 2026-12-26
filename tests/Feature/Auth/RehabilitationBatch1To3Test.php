<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Support\PermissionCatalog;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

test('permission catalog has zero duplicate permission names and includes canonical route permissions', function () {
    $names = array_column(PermissionCatalog::all(), 'name');

    expect(count($names))->toBe(count(array_unique($names)));
    expect($names)->toContain('parent_summons.view');
    expect($names)->toContain('finance.pricing.manage');
    expect($names)->toContain('finance.reconciliation.manage');
    expect($names)->toContain('finance.refunds.create');
    expect($names)->toContain('academic_department_teachers.manage');
    expect($names)->toContain('teachers.view');
    expect($names)->toContain('teachers.manage');
    expect($names)->toContain('lost_and_found.manage');
});

test('custom admin-defined branch-scoped functional role fails closed when unassigned and isolates branches when assigned', function () {
    $school = SchoolProfile::query()->create(['name_en' => 'Scope School', 'name_ar' => 'مدرسة', 'code' => 'SCP']);
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch A', 'name_ar' => 'فرع أ', 'code' => 'BA', 'status' => 'active']);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch B', 'name_ar' => 'فرع ب', 'code' => 'BB', 'status' => 'active']);
    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'AY26',
        'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active', 'is_current' => true,
    ]);
    $stage = EducationalStage::query()->create(['name_en' => 'Middle', 'name_ar' => 'إعدادي', 'code' => 'MID', 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G8', 'name_ar' => '8', 'code' => 'G8', 'status' => 'active']);
    $classA = SchoolClass::query()->create(['branch_id' => $branchA->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '8A', 'name_ar' => '8أ', 'section_name' => 'A', 'code' => '8A', 'capacity' => 30, 'status' => 'active']);
    $classB = SchoolClass::query()->create(['branch_id' => $branchB->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '8B', 'name_ar' => '8ب', 'section_name' => 'B', 'code' => '8B', 'capacity' => 30, 'status' => 'active']);

    $studentA = Student::query()->create(['student_number' => 'S-A', 'first_name' => 'Ali', 'father_full_name' => 'Hassan', 'gender' => 'male', 'status' => 'active']);
    StudentEnrollment::query()->create(['enrollment_number' => 'E-A', 'student_id' => $studentA->id, 'academic_year_id' => $year->id, 'branch_id' => $branchA->id, 'grade_level_id' => $grade->id, 'school_class_id' => $classA->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active']);

    $studentB = Student::query()->create(['student_number' => 'S-B', 'first_name' => 'Omar', 'father_full_name' => 'Khaled', 'gender' => 'male', 'status' => 'active']);
    StudentEnrollment::query()->create(['enrollment_number' => 'E-B', 'student_id' => $studentB->id, 'academic_year_id' => $year->id, 'branch_id' => $branchB->id, 'grade_level_id' => $grade->id, 'school_class_id' => $classB->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active']);

    $functionalRole = Role::create([
        'name' => 'Branch Accountant',
        'guard_name' => 'web',
        'scope' => AuthorizationScope::BranchScoped,
        'is_active' => true,
    ]);
    $perm = Permission::firstOrCreate(['name' => 'students.view', 'guard_name' => 'web']);
    $functionalRole->givePermissionTo($perm);

    $clerk = User::factory()->create();
    $clerk->assignRole($functionalRole);

    // 1. Fail-closed when no branch is assigned
    expect(Student::query()->visibleTo($clerk)->count())->toBe(0);

    // 2. Strictly isolated to Branch A once assigned
    DB::table('user_branch_assignments')->insert([
        'user_id' => $clerk->id,
        'branch_id' => $branchA->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $visibleIds = Student::query()->visibleTo($clerk)->pluck('id')->all();
    expect($visibleIds)->toBe([$studentA->id]);
});

test('dedicated teachers management interface renders dashboard KPIs, academic year filters, edit and safe archive', function () {
    $adminRole = Role::firstOrCreate(['name' => Role::SCHOOL_ADMINISTRATOR, 'guard_name' => 'web'], ['scope' => AuthorizationScope::SchoolWide, 'is_active' => true]);
    foreach (['staff.view', 'staff.update', 'staff.archive', 'teachers.view', 'teachers.manage'] as $p) {
        $adminRole->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
    }
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $school = SchoolProfile::query()->create(['name_en' => 'Teacher School', 'name_ar' => 'مدرسة', 'code' => 'TSCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'M1', 'status' => 'active']);
    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'AY26T',
        'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active', 'is_current' => true,
    ]);
    $stage = EducationalStage::query()->create(['name_en' => 'Middle', 'name_ar' => 'إعدادي', 'code' => 'MT', 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G8', 'name_ar' => '8', 'code' => 'G8T', 'status' => 'active']);
    $classA = SchoolClass::query()->create(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '8A', 'name_ar' => '8أ', 'section_name' => 'A', 'code' => '8AT', 'capacity' => 30, 'status' => 'active']);
    $dept = AcademicDepartment::query()->create(['name_en' => 'Math', 'name_ar' => 'رياضيات', 'code' => 'DMATH', 'status' => 'active']);
    $subject = Subject::query()->create(['academic_department_id' => $dept->id, 'name_en' => 'Mathematics', 'name_ar' => 'الرياضيات', 'code' => 'M101', 'status' => 'active']);

    $teacherUser = User::factory()->create(['name' => 'Dr. Tarek']);
    $staff = StaffProfile::query()->create([
        'user_id' => $teacherUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-T-1',
        'staff_type' => 'teacher',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Tarek',
        'last_name_en' => 'Nabil',
        'status' => 'active',
    ]);
    $tp = TeacherProfile::query()->create(['staff_profile_id' => $staff->id, 'academic_department_id' => $dept->id]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $tp->id,
        'subject_id' => $subject->id,
        'school_class_id' => $classA->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $this->actingAs($admin)
        ->get('/staff/teachers?subject_id='.$subject->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/teachers/index')
            ->where('kpis.total_teachers', 1)
            ->where('kpis.assigned_this_year', 1)
            ->has('teachers.data', 1)
        );

    $this->actingAs($admin)
        ->patch("/staff/teachers/{$staff->id}", [
            'first_name_en' => 'Tarek',
            'last_name_en' => 'Updated',
            'status' => 'active',
        ])
        ->assertRedirect();

    expect($staff->fresh()->last_name_en)->toBe('Updated');

    $this->actingAs($admin)
        ->delete("/staff/teachers/{$staff->id}/archive")
        ->assertRedirect();

    expect($staff->fresh()->status->value)->toBe('archived');
    expect($teacherUser->fresh())->not->toBeNull();
});
