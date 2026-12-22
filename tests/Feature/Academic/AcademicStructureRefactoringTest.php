<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\OfferingType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Enums\SubjectType;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\AcademicDepartmentHead;
use App\Modules\Academic\Models\AcademicDepartmentResponsibility;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Enums\AcademicYearStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Models\StaffCategory;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create(['status' => 'active']);
    $this->admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $this->school = SchoolProfile::query()->create([
        'name_en' => 'Test Academy',
        'name_ar' => 'أكاديمية الاختبار',
        'code' => 'TST',
        'default_locale' => 'en',
        'timezone' => 'Africa/Cairo',
    ]);

    $this->branch = Branch::query()->create([
        'school_profile_id' => $this->school->id,
        'name_en' => 'Main Campus',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN',
        'is_default' => true,
        'status' => 'active',
    ]);

    $this->currentYear = AcademicYear::query()->create([
        'school_profile_id' => $this->school->id,
        'name_en' => '2026 / 2027',
        'name_ar' => '2026 / 2027',
        'code' => 'AY2627',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
        'status' => AcademicYearStatus::Active,
    ]);

    $this->historicalYear = AcademicYear::query()->create([
        'school_profile_id' => $this->school->id,
        'name_en' => '2024 / 2025',
        'name_ar' => '2024 / 2025',
        'code' => 'AY2425',
        'start_date' => '2024-09-01',
        'end_date' => '2025-06-30',
        'is_current' => false,
        'status' => AcademicYearStatus::Closed,
    ]);

    $this->stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'الابتدائية',
        'code' => 'PRI',
        'display_order' => 1,
        'status' => RecordStatus::Active,
    ]);

    $this->grade = GradeLevel::query()->create([
        'educational_stage_id' => $this->stage->id,
        'name_en' => 'Grade 4',
        'name_ar' => 'الصف الرابع',
        'code' => 'G4',
        'display_order' => 1,
        'default_capacity' => 30,
        'status' => RecordStatus::Active,
    ]);

    BranchGradeLevel::query()->create([
        'branch_id' => $this->branch->id,
        'grade_level_id' => $this->grade->id,
        'is_available' => true,
    ]);
});

it('renders the refactored academic dashboard with real database stats and charts', function (): void {
    $response = $this->actingAs($this->admin)->get('/academic');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('academic/dashboard')
        ->where('stats.total_stages', 1)
        ->where('stats.total_grades', 1)
        ->has('charts.classesByGrade')
        ->has('charts.subjectsByDepartment')
        ->has('charts.subjectsByType')
        ->has('charts.capacityUtilization')
        ->has('charts.branchStructure')
    );
});

it('switches academic year view context without modifying is_current and enforces historical read-only guard', function (): void {
    // View historical year
    $this->actingAs($this->admin)
        ->post("/school-setup/academic-years/{$this->historicalYear->id}/view")
        ->assertRedirect('/academic');

    // Verify is_current was NOT mutated
    expect($this->currentYear->fresh()->is_current)->toBeTrue()
        ->and($this->historicalYear->fresh()->is_current)->toBeFalse()
        ->and(session(AcademicYearContext::SESSION_KEY))->toBe($this->historicalYear->id);

    // Attempting to create an academic class while viewing a Closed historical year is blocked
    $this->actingAs($this->admin)
        ->post('/academic/classes', [
            'academic_year_id' => $this->historicalYear->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $this->grade->id,
            'name_ar' => 'فصل أ',
            'name_en' => 'Class A',
            'code' => 'G4-A-HIST',
            'section_name' => 'A',
            'capacity' => 25,
        ])
        ->assertSessionHas('error');

    expect(SchoolClass::query()->where('code', 'G4-A-HIST')->exists())->toBeFalse();

    // Reset context back to current year
    $this->actingAs($this->admin)
        ->post('/school-setup/academic-years/reset-context')
        ->assertRedirect();

    expect(session()->has(AcademicYearContext::SESSION_KEY))->toBeFalse();
});

it('manages academic department heads transactionally, preserves history, and enforces department scoping', function (): void {
    $mathDept = AcademicDepartment::query()->create([
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MATH',
        'status' => RecordStatus::Active,
    ]);

    $scienceDept = AcademicDepartment::query()->create([
        'name_en' => 'Science',
        'name_ar' => 'العلوم',
        'code' => 'SCI',
        'status' => RecordStatus::Active,
    ]);

    $teacherCategory = StaffCategory::query()->create([
        'name_en' => 'Teacher',
        'name_ar' => 'معلم',
        'code' => 'TEACH',
        'is_teaching_category' => true,
        'status' => 'active',
    ]);

    $headUser1 = User::factory()->create(['status' => 'active']);
    $headUser1->assignRole('Department Head');
    $staff1 = StaffProfile::query()->create([
        'user_id' => $headUser1->id,
        'branch_id' => $this->branch->id,
        'staff_category_id' => $teacherCategory->id,
        'staff_type' => 'teacher',
        'hire_date' => '2025-09-01',
        'employee_number' => 'Teach-1001',
        'first_name' => 'Ahmed',
        'last_name' => 'Ali',
        'first_name_en' => 'Ahmed',
        'last_name_en' => 'Ali',
        'first_name_ar' => 'أحمد',
        'last_name_ar' => 'علي',
        'status' => StaffStatus::Active,
    ]);
    $teacher1 = TeacherProfile::query()->create([
        'staff_profile_id' => $staff1->id,
        'academic_department_id' => $mathDept->id,
        'teacher_code' => 'TCH-1001',
        'is_active_teacher' => true,
    ]);

    $headUser2 = User::factory()->create(['status' => 'active']);
    $staff2 = StaffProfile::query()->create([
        'user_id' => $headUser2->id,
        'branch_id' => $this->branch->id,
        'staff_category_id' => $teacherCategory->id,
        'staff_type' => 'teacher',
        'hire_date' => '2025-09-01',
        'employee_number' => 'Teach-1002',
        'first_name' => 'Sara',
        'last_name' => 'Hassan',
        'first_name_en' => 'Sara',
        'last_name_en' => 'Hassan',
        'first_name_ar' => 'سارة',
        'last_name_ar' => 'حسن',
        'status' => StaffStatus::Active,
    ]);
    $teacher2 = TeacherProfile::query()->create([
        'staff_profile_id' => $staff2->id,
        'academic_department_id' => $mathDept->id,
        'teacher_code' => 'TCH-1002',
        'is_active_teacher' => true,
    ]);

    // Assign first head
    $this->actingAs($this->admin)
        ->post("/academic/departments/{$mathDept->id}/head", [
            'teacher_profile_id' => $teacher1->id,
            'started_at' => '2026-09-01',
        ])
        ->assertRedirect();

    expect(AcademicDepartmentHead::query()->where('academic_department_id', $mathDept->id)->where('is_active', true)->count())->toBe(1);

    // Department Head 1 can view Mathematics, but CANNOT view Science (403)
    $this->actingAs($headUser1)->get("/academic/departments/{$mathDept->id}")->assertOk();
    $this->actingAs($headUser1)->get("/academic/departments/{$scienceDept->id}")->assertForbidden();

    // Department Head 1 creates a responsibility in Mathematics
    $this->actingAs($headUser1)
        ->post("/academic/departments/{$mathDept->id}/responsibilities", [
            'title' => 'Review Grade 4 Curriculum Coverage',
            'priority' => 'high',
            'due_date' => '2026-10-15',
        ])
        ->assertRedirect();

    expect(AcademicDepartmentResponsibility::query()->where('academic_department_id', $mathDept->id)->count())->toBe(1);

    // Reassign head to teacher2: teacher1 history is preserved as inactive, only teacher2 is active
    $this->actingAs($this->admin)
        ->post("/academic/departments/{$mathDept->id}/head", [
            'teacher_profile_id' => $teacher2->id,
            'started_at' => '2026-11-01',
        ])
        ->assertRedirect();

    expect(AcademicDepartmentHead::query()->where('academic_department_id', $mathDept->id)->count())->toBe(2)
        ->and(AcademicDepartmentHead::query()->where('academic_department_id', $mathDept->id)->where('is_active', true)->value('teacher_profile_id'))->toBe($teacher2->id);
});

it('enforces manual unique subject codes and creates bulk subject availability without duplicates', function (): void {
    $dept = AcademicDepartment::query()->create([
        'name_en' => 'Languages',
        'name_ar' => 'اللغات',
        'code' => 'LANG',
        'status' => RecordStatus::Active,
    ]);

    $this->actingAs($this->admin)
        ->post('/academic/subjects', [
            'name_ar' => 'اللغة العربية',
            'name_en' => 'Arabic Language',
            'code' => 'ARB-101',
            'academic_department_id' => $dept->id,
            'subject_type' => SubjectType::Core->value,
            'delivery_nature' => 'theoretical',
            'display_order' => 1,
        ])
        ->assertRedirect();

    // Duplicate manual code must fail validation
    $this->actingAs($this->admin)
        ->post('/academic/subjects', [
            'name_ar' => 'عربي مكرر',
            'name_en' => 'Arabic Duplicate',
            'code' => 'ARB-101',
            'academic_department_id' => $dept->id,
            'subject_type' => SubjectType::Core->value,
            'delivery_nature' => 'theoretical',
            'display_order' => 2,
        ])
        ->assertSessionHasErrors('code');

    $subject = Subject::query()->where('code', 'ARB-101')->firstOrFail();

    // Bulk availability twice must not duplicate offerings or subjects
    $payload = [
        'academic_year_id' => $this->currentYear->id,
        'branch_id' => $this->branch->id,
        'grade_level_ids' => [$this->grade->id],
        'subject_ids' => [$subject->id],
        'offering_type' => OfferingType::values()[0],
    ];

    $this->actingAs($this->admin)->post('/academic/subjects/availability', $payload)->assertRedirect();
    $this->actingAs($this->admin)->post('/academic/subjects/availability', $payload)->assertRedirect();

    expect(Subject::query()->count())->toBe(1)
        ->and(SubjectOffering::query()->count())->toBe(1);

    // Subject Details page renders cleanly
    $this->actingAs($this->admin)->get("/academic/subjects/{$subject->id}")->assertOk();
});

it('validates classroom branch and capacity rules when creating and editing academic classes', function (): void {
    $smallRoom = Classroom::query()->create([
        'branch_id' => $this->branch->id,
        'name' => 'Room 01',
        'code' => 'RM-01',
        'building' => 'A',
        'floor' => '1',
        'room_type' => ClassroomType::Standard,
        'capacity' => 20,
        'status' => RecordStatus::Active,
    ]);

    // Capacity 30 > room capacity 20 must be rejected
    $this->actingAs($this->admin)
        ->post('/academic/classes', [
            'academic_year_id' => $this->currentYear->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $this->grade->id,
            'classroom_id' => $smallRoom->id,
            'name_ar' => 'رابع أ',
            'name_en' => 'Grade 4 - A',
            'code' => 'G4-A',
            'section_name' => 'A',
            'capacity' => 30,
        ])
        ->assertSessionHasErrors('classroom_id');

    // Capacity 20 <= room capacity 20 succeeds
    $this->actingAs($this->admin)
        ->post('/academic/classes', [
            'academic_year_id' => $this->currentYear->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $this->grade->id,
            'classroom_id' => $smallRoom->id,
            'name_ar' => 'رابع أ',
            'name_en' => 'Grade 4 - A',
            'code' => 'G4-A',
            'section_name' => 'A',
            'capacity' => 20,
        ])
        ->assertRedirect();

    expect(SchoolClass::query()->where('code', 'G4-A')->value('classroom_id'))->toBe($smallRoom->id);

    // Both upgraded dashboards load cleanly
    $this->actingAs($this->admin)->get('/academic/classes')->assertOk();
    $this->actingAs($this->admin)->get('/academic/classrooms')->assertOk();
});
