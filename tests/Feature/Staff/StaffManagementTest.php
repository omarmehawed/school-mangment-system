<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Enums\ContractStatus;
use App\Modules\Staff\Enums\EmploymentRecordStatus;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Enums\VerificationStatus;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\EmployeeCertification;
use App\Modules\Staff\Models\EmployeeDocumentType;
use App\Modules\Staff\Models\EmployeeExperience;
use App\Modules\Staff\Models\EmployeeQualification;
use App\Modules\Staff\Models\EmploymentRecord;
use App\Modules\Staff\Models\EmploymentType;
use App\Modules\Staff\Models\JobPosition;
use App\Modules\Staff\Models\StaffCategory;
use App\Modules\Staff\Models\StaffContract;
use App\Modules\Staff\Models\StaffDocument;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherAvailabilityRule;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeacherSubjectSpecialization;
use App\Shared\Support\StoragePaths;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StaffClassificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function staffTestBootstrap(): array
{
    (new RolesAndPermissionsSeeder)->run();
    (new StaffClassificationSeeder)->run();

    $admin = User::factory()->create(['username' => 'staff_admin', 'status' => AccountStatus::Active]);
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $school = SchoolProfile::query()->create([
        'singleton_key' => 1,
        'name_en' => 'Al Noor School',
        'name_ar' => 'مدرسة النور',
        'code' => 'NOOR',
        'classification' => 'private',
        'status' => 'active',
    ]);

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN',
        'branch_type' => 'main',
        'status' => 'active',
        'is_default' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'North Branch',
        'name_ar' => 'الفرع الشمالي',
        'code' => 'NORTH',
        'branch_type' => 'campus',
        'status' => 'active',
        'is_default' => false,
    ]);

    $dept = SchoolDepartment::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Human Resources',
        'name_ar' => 'الموارد البشرية',
        'code' => 'HR',
        'status' => 'active',
    ]);

    return compact('admin', 'school', 'branchA', 'branchB', 'dept');
}

test('module registry includes academic, staff, and optional disabled hr_payroll and classification seeder is idempotent', function (): void {
    (new StaffClassificationSeeder)->run();
    (new StaffClassificationSeeder)->run();

    expect(StaffCategory::query()->count())->toBe(6)
        ->and(EmploymentType::query()->count())->toBe(5)
        ->and(EmployeeDocumentType::query()->count())->toBe(6);

    $academic = ModuleRegistry::find('academic');
    $staff = ModuleRegistry::find('staff');
    $hrPayroll = ModuleRegistry::find('hr_payroll');

    expect($academic)->not->toBeNull()
        ->and($staff)->not->toBeNull()
        ->and($hrPayroll)->not->toBeNull()
        ->and($hrPayroll['default_enabled'])->toBeFalse();
});

test('staff CRUD, encrypted national_id, account link/unlink isolation, and branch scoping work', function (): void {
    $ctx = staffTestBootstrap();

    $this->actingAs($ctx['admin'])
        ->post('/staff', [
            'first_name_en' => 'Ahmed',
            'last_name_en' => 'Hassan',
            'first_name_ar' => 'أحمد',
            'last_name_ar' => 'حسن',
            'national_id' => '29901011234567',
            'branch_id' => $ctx['branchA']->id,
            'job_title_en' => 'Math Teacher',
            'job_title_ar' => 'معلم رياضيات',
            'staff_type' => StaffType::Teacher->value,
            'hire_date' => '2026-09-01',
        ])
        ->assertRedirect();

    $staffA = StaffProfile::query()->firstOrFail();
    expect($staffA->employee_number)->toBe('Teach-0001')
        ->and($staffA->national_id)->toBe('29901011234567')
        ->and($staffA->teacherProfile)->not->toBeNull();

    $rawNationalId = DB::table('staff_profiles')->where('id', $staffA->id)->value('national_id');
    expect($rawNationalId)->not->toBe('29901011234567');

    // Link existing user without auto-granting roles or branch permissions
    $existingUser = User::factory()->create(['username' => 'ahmed.user', 'status' => AccountStatus::Active]);
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staffA->id}/link-account", ['user_id' => $existingUser->id])
        ->assertRedirect();

    expect($staffA->fresh()?->user_id)->toBe($existingUser->id)
        ->and($existingUser->fresh()?->roles()->count())->toBe(0)
        ->and(DB::table('user_branch_assignments')->where('user_id', $existingUser->id)->count())->toBe(0);

    // Duplicate user linking to another employee is blocked
    $staffB = StaffProfile::query()->create([
        'employee_number' => 'EMP-0002',
        'first_name_en' => 'Sara',
        'first_name_ar' => 'سارة',
        'branch_id' => $ctx['branchB']->id,
        'job_title_en' => 'Admin Officer',
        'job_title_ar' => 'موظفة إدارية',
        'staff_type' => StaffType::Administrative,
        'hire_date' => '2026-09-01',
        'status' => StaffStatus::Active,
    ]);

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staffB->id}/link-account", ['user_id' => $existingUser->id])
        ->assertSessionHasErrors('user_id');

    // Unlink account preserves both user and employee
    $this->actingAs($ctx['admin'])
        ->delete("/staff/{$staffA->id}/unlink-account")
        ->assertRedirect();

    expect($staffA->fresh()?->user_id)->toBeNull()
        ->and($existingUser->fresh())->not->toBeNull();

    // Branch Manager assigned to branchB cannot see branchA staff
    $branchManager = User::factory()->create(['username' => 'bm_north', 'status' => AccountStatus::Active]);
    $branchManager->assignRole('Branch Manager');
    DB::table('user_branch_assignments')->insert([
        'user_id' => $branchManager->id,
        'branch_id' => $ctx['branchB']->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($branchManager)->get("/staff/{$staffA->id}")->assertForbidden();
    $this->actingAs($branchManager)->get("/staff/{$staffB->id}")->assertOk();
});

test('classifications, employment records history, re-employment, and branch assignment overlap validation work', function (): void {
    $ctx = staffTestBootstrap();
    $category = StaffCategory::query()->where('code', 'TEACHING')->firstOrFail();
    $fullTime = EmploymentType::query()->where('code', 'FULL_TIME')->firstOrFail();

    // Create Job Position via controller
    $this->actingAs($ctx['admin'])
        ->post('/staff/classifications/positions', [
            'staff_category_id' => $category->id,
            'name_en' => 'Mathematics Teacher',
            'name_ar' => 'معلم رياضيات',
            'code' => 'MATH_T',
            'default_school_department_id' => $ctx['dept']->id,
        ])
        ->assertSessionHasNoErrors();

    $position = JobPosition::query()->where('code', 'MATH_T')->firstOrFail();

    $staff = StaffProfile::query()->create([
        'employee_number' => 'EMP-0101',
        'first_name_en' => 'Omar',
        'first_name_ar' => 'عمر',
        'branch_id' => $ctx['branchA']->id,
        'job_title_en' => 'Teacher',
        'job_title_ar' => 'معلم',
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2025-09-01',
        'status' => StaffStatus::Active,
    ]);

    // First active employment record succeeds
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/employment-records", [
            'job_position_id' => $position->id,
            'employment_type_id' => $fullTime->id,
            'school_department_id' => $ctx['dept']->id,
            'start_date' => '2025-09-01',
            'employment_status' => EmploymentRecordStatus::Active->value,
        ])
        ->assertSessionHasNoErrors();

    // Referenced job position cannot be destructively deleted
    $this->actingAs($ctx['admin'])
        ->delete("/staff/classifications/positions/{$position->id}")
        ->assertSessionHasErrors('position');

    // Second concurrent active employment record blocked
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/employment-records", [
            'job_position_id' => $position->id,
            'employment_type_id' => $fullTime->id,
            'start_date' => '2026-09-01',
            'employment_status' => EmploymentRecordStatus::Active->value,
        ])
        ->assertSessionHasErrors('employment_status');

    // Complete first record, then re-employment succeeds (preserves history)
    $rec1 = EmploymentRecord::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->patch("/staff/employment-records/{$rec1->id}/status", [
            'employment_status' => EmploymentRecordStatus::Completed->value,
            'end_date' => '2026-06-30',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/employment-records", [
            'job_position_id' => $position->id,
            'employment_type_id' => $fullTime->id,
            'start_date' => '2026-09-01',
            'employment_status' => EmploymentRecordStatus::Active->value,
        ])
        ->assertSessionHasNoErrors();

    expect(EmploymentRecord::query()->where('staff_profile_id', $staff->id)->count())->toBe(2);

    // Branch assignments: primary + secondary allowed; overlapping second primary blocked
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/branch-assignments", [
            'branch_id' => $ctx['branchA']->id,
            'is_primary' => true,
            'effective_from' => '2026-09-01',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/branch-assignments", [
            'branch_id' => $ctx['branchB']->id,
            'is_primary' => true,
            'effective_from' => '2026-10-01',
        ])
        ->assertSessionHasErrors('is_primary');

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/branch-assignments", [
            'branch_id' => $ctx['branchB']->id,
            'is_primary' => false,
            'effective_from' => '2026-10-01',
        ])
        ->assertSessionHasNoErrors();

    expect(EmployeeBranchAssignment::query()->where('staff_profile_id', $staff->id)->count())->toBe(2);
});

test('teacher specializations, availability rules, qualifications, experiences, and certifications work', function (): void {
    $ctx = staffTestBootstrap();

    SchoolSchedule::query()->create([
        'school_profile_id' => $ctx['school']->id,
        'branch_id' => $ctx['branchA']->id,
        'working_days' => [0, 1, 2, 3, 4],
        'opening_time' => '07:30',
        'closing_time' => '15:00',
    ]);

    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'الابتدائية', 'code' => 'PRI', 'display_order' => 1, 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 1', 'name_ar' => 'الصف الأول', 'code' => 'G1', 'display_order' => 1, 'default_capacity' => 30, 'status' => 'active']);
    $math = Subject::query()->create(['name_en' => 'Mathematics', 'name_ar' => 'الرياضيات', 'code' => 'MATH', 'subject_type' => 'core', 'display_order' => 1, 'status' => 'active']);

    $staff = StaffProfile::query()->create([
        'employee_number' => 'EMP-0201',
        'first_name_en' => 'Mona',
        'first_name_ar' => 'منى',
        'branch_id' => $ctx['branchA']->id,
        'job_title_en' => 'Teacher',
        'job_title_ar' => 'معلمة',
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2026-09-01',
        'status' => StaffStatus::Active,
    ]);
    TeacherProfile::query()->create(['staff_profile_id' => $staff->id]);

    // Teacher specialization + duplicate prevention
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/specializations", [
            'subject_id' => $math->id,
            'educational_stage_id' => $stage->id,
            'grade_level_id' => $grade->id,
            'is_primary' => true,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/specializations", [
            'subject_id' => $math->id,
            'educational_stage_id' => $stage->id,
            'grade_level_id' => $grade->id,
        ])
        ->assertSessionHasErrors('subject_id');

    expect(TeacherSubjectSpecialization::query()->count())->toBe(1);

    // Teacher availability: outside school hours rejected; valid accepted; overlapping rejected
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/availability", [
            'day_of_week' => 0,
            'start_time' => '06:00',
            'end_time' => '10:00',
            'availability_type' => AvailabilityType::Available->value,
        ])
        ->assertSessionHasErrors('start_time');

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/availability", [
            'day_of_week' => 0,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'availability_type' => AvailabilityType::Available->value,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/availability", [
            'day_of_week' => 0,
            'start_time' => '11:00',
            'end_time' => '14:00',
            'availability_type' => AvailabilityType::Preferred->value,
        ])
        ->assertSessionHasErrors('start_time');

    expect(TeacherAvailabilityRule::query()->count())->toBe(1);

    // Qualifications + Verification + Experience + Certification
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/employee-qualifications", [
            'qualification_name' => 'B.Sc. Mathematics',
            'qualification_type' => 'bachelor',
            'institution_name' => 'Cairo University',
        ])
        ->assertSessionHasNoErrors();

    $qual = EmployeeQualification::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->patch("/staff/qualifications/{$qual->id}/verify", ['verification_status' => VerificationStatus::Verified->value])
        ->assertSessionHasNoErrors();
    expect($qual->fresh()?->verification_status)->toBe(VerificationStatus::Verified);

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/employee-experiences", [
            'organization_name' => 'Al Amal Academy',
            'job_title' => 'Junior Teacher',
            'start_date' => '2022-09-01',
            'end_date' => '2025-06-30',
        ])
        ->assertSessionHasNoErrors();
    expect(EmployeeExperience::query()->count())->toBe(1);

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/employee-certifications", [
            'certificate_name' => 'STEM Teaching Certificate',
            'issuing_organization' => 'MOE',
            'issue_date' => '2025-01-10',
            'expiry_date' => '2028-01-10',
        ])
        ->assertSessionHasNoErrors();
    expect(EmployeeCertification::query()->count())->toBe(1);
});

test('contracts, private document upload, safe replacement, sensitive access restriction, and dashboard work', function (): void {
    Storage::fake(StoragePaths::DISK_PRIVATE);
    $ctx = staffTestBootstrap();

    $staff = StaffProfile::query()->create([
        'employee_number' => 'EMP-0301',
        'first_name_en' => 'Huda',
        'first_name_ar' => 'هدى',
        'branch_id' => $ctx['branchA']->id,
        'job_title_en' => 'HR Officer',
        'job_title_ar' => 'أخصائي موارد بشرية',
        'staff_type' => StaffType::Administrative,
        'hire_date' => '2026-09-01',
        'status' => StaffStatus::Active,
    ]);

    // Active contract uniqueness
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/contracts", [
            'contract_number' => 'CTR-2026-001',
            'contract_type' => 'fixed_term',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'status' => ContractStatus::Active->value,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/contracts", [
            'contract_number' => 'CTR-2026-002',
            'contract_type' => 'permanent',
            'start_date' => '2026-10-01',
            'status' => ContractStatus::Active->value,
        ])
        ->assertSessionHasErrors('status');

    expect(StaffContract::query()->count())->toBe(1);

    // Upload private document & verify safe replacement deletes old file only after storing new one
    $file1 = UploadedFile::fake()->create('degree.pdf', 120, 'application/pdf');
    $this->actingAs($ctx['admin'])
        ->post("/staff/{$staff->id}/documents", [
            'category' => 'qualification',
            'title' => 'Bachelor Degree',
            'file' => $file1,
        ])
        ->assertSessionHasNoErrors();

    $doc = StaffDocument::query()->firstOrFail();
    $oldPath = $doc->stored_path;
    Storage::disk(StoragePaths::DISK_PRIVATE)->assertExists($oldPath);

    $file2 = UploadedFile::fake()->create('degree-v2.pdf', 140, 'application/pdf');
    $this->actingAs($ctx['admin'])
        ->post("/staff/documents/{$doc->id}/replace", ['file' => $file2])
        ->assertSessionHasNoErrors();

    $doc->refresh();
    expect($doc->stored_path)->not->toBe($oldPath);
    Storage::disk(StoragePaths::DISK_PRIVATE)->assertMissing($oldPath);
    Storage::disk(StoragePaths::DISK_PRIVATE)->assertExists($doc->stored_path);

    // Unauthorized teacher cannot download
    $teacher = User::factory()->create(['username' => 'unauth_teacher', 'status' => AccountStatus::Active]);
    $teacher->assignRole('Teacher');
    $this->actingAs($teacher)->get("/staff/documents/{$doc->id}/download")->assertForbidden();

    // Admin can download and view Staff Dashboard
    $this->actingAs($ctx['admin'])->get("/staff/documents/{$doc->id}/download")->assertOk();
    $this->actingAs($ctx['admin'])->get('/staff/dashboard')->assertOk();

    // Deferred out-of-scope UI routes are hidden (404)
    $this->actingAs($ctx['admin'])->get('/staff/teaching-assignments')->assertNotFound();
    $this->actingAs($ctx['admin'])->get('/staff/floor-supervisors')->assertNotFound();
    $this->actingAs($ctx['admin'])->get('/staff/leave')->assertNotFound();
});
