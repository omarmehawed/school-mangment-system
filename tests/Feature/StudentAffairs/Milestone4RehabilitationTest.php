<?php

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\Portals\Models\LostAndFoundItem;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

test('admin lost and found supports full lifecycle and enforces branch isolation', function () {
    $school = SchoolProfile::query()->create(['name_en' => 'LF School', 'name_ar' => 'مدرسة', 'code' => 'LFS']);
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch A', 'name_ar' => 'أ', 'code' => 'LFA', 'status' => 'active']);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch B', 'name_ar' => 'ب', 'code' => 'LFB', 'status' => 'active']);

    $role = Role::create(['name' => 'Branch Affairs Officer', 'guard_name' => 'web', 'scope' => AuthorizationScope::BranchScoped, 'is_active' => true]);
    foreach (['student_affairs.view', 'student_affairs.cases.manage', 'lost_and_found.manage'] as $p) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
    }

    $officer = User::factory()->create();
    $officer->assignRole($role);
    DB::table('user_branch_assignments')->insert(['user_id' => $officer->id, 'branch_id' => $branchA->id, 'created_at' => now(), 'updated_at' => now()]);

    // Can create in Branch A
    $this->actingAs($officer)
        ->post('/student-affairs/lost-and-found', [
            'branch_id' => $branchA->id,
            'title' => 'Silver Watch',
            'description' => 'Found in courtyard',
            'found_date' => now()->toDateString(),
            'location_found' => 'Courtyard',
            'status' => 'published',
        ])
        ->assertRedirect();

    $item = LostAndFoundItem::query()->where('title', 'Silver Watch')->firstOrFail();

    // Cannot create in Branch B (403)
    $this->actingAs($officer)
        ->post('/student-affairs/lost-and-found', [
            'branch_id' => $branchB->id,
            'title' => 'Other Branch Item',
            'description' => 'Forbidden',
            'found_date' => now()->toDateString(),
            'location_found' => 'Hall',
            'status' => 'published',
        ])
        ->assertForbidden();

    // Can record claim & return
    $this->actingAs($officer)
        ->post("/student-affairs/lost-and-found/{$item->id}/return", [
            'claimed_by_name' => 'Youssef Tarek',
            'claimed_by_contact' => 'STU-001',
            'status' => 'returned',
        ])
        ->assertRedirect();

    expect($item->fresh()->status)->toBe(LostAndFoundItem::STATUS_RETURNED);
    expect($item->fresh()->claimed_by_name)->toBe('Youssef Tarek');
});

test('portal transfer request approval executes via EnrollmentService and prevents duplicate execution', function () {
    $adminRole = Role::firstOrCreate(['name' => Role::SCHOOL_ADMINISTRATOR, 'guard_name' => 'web'], ['scope' => AuthorizationScope::SchoolWide, 'is_active' => true]);
    foreach (['student_affairs.view', 'student_affairs.cases.manage', 'student_transfers.manage'] as $p) {
        $adminRole->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
    }
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $school = SchoolProfile::query()->create(['name_en' => 'TR School', 'name_ar' => 'مدرسة', 'code' => 'TRS']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'TRM', 'status' => 'active']);
    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'AYTR',
        'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active', 'is_current' => true,
    ]);
    $stage = EducationalStage::query()->create(['name_en' => 'Middle', 'name_ar' => 'إعدادي', 'code' => 'TRST', 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G8', 'name_ar' => '8', 'code' => 'TRG8', 'status' => 'active']);
    $classA = SchoolClass::query()->create(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '8A', 'name_ar' => '8أ', 'section_name' => 'A', 'code' => 'TR8A', 'capacity' => 30, 'status' => 'active']);
    $classB = SchoolClass::query()->create(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '8B', 'name_ar' => '8ب', 'section_name' => 'B', 'code' => 'TR8B', 'capacity' => 30, 'status' => 'active']);

    $studentUser = User::factory()->create();
    $student = Student::query()->create(['user_id' => $studentUser->id, 'student_number' => 'TR-STU-1', 'first_name' => 'Kareem', 'father_full_name' => 'Sami', 'gender' => 'male', 'status' => 'active']);
    $enrollment = StudentEnrollment::query()->create([
        'enrollment_number' => 'TR-ENR-1', 'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id,
        'grade_level_id' => $grade->id, 'school_class_id' => $classA->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active',
    ]);

    $transferReq = StudentTransferRequest::query()->create([
        'student_id' => $student->id,
        'from_school_class_id' => $classA->id,
        'requested_school_class_id' => $classB->id,
        'requested_by_user_id' => $studentUser->id,
        'reason' => 'Study group preference',
        'status' => StudentTransferRequest::STATUS_PENDING,
    ]);

    $this->actingAs($admin)
        ->get('/student-affairs/transfer-requests')
        ->assertOk();

    $this->actingAs($admin)
        ->post("/student-affairs/transfer-requests/{$transferReq->id}/approve", ['review_note' => 'Approved'])
        ->assertRedirect();

    expect($transferReq->fresh()->status)->toBe(StudentTransferRequest::STATUS_EXECUTED);
    expect($enrollment->fresh()->school_class_id)->toBe($classB->id);

    // Duplicate execution is rejected
    $this->actingAs($admin)
        ->post("/student-affairs/transfer-requests/{$transferReq->id}/approve", ['review_note' => 'Retry'])
        ->assertSessionHasErrors('status');
});

test('student directory bulk status update respects branch scope', function () {
    $school = SchoolProfile::query()->create(['name_en' => 'Bulk School', 'name_ar' => 'مدرسة', 'code' => 'BLKS']);
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'BA', 'name_ar' => 'أ', 'code' => 'BLKA', 'status' => 'active']);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'BB', 'name_ar' => 'ب', 'code' => 'BLKB', 'status' => 'active']);
    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'AYBLK',
        'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active', 'is_current' => true,
    ]);
    $stage = EducationalStage::query()->create(['name_en' => 'Middle', 'name_ar' => 'إعدادي', 'code' => 'BST', 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'G8', 'name_ar' => '8', 'code' => 'BG8', 'status' => 'active']);
    $classA = SchoolClass::query()->create(['branch_id' => $branchA->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '8A', 'name_ar' => '8أ', 'section_name' => 'A', 'code' => 'B8A', 'capacity' => 30, 'status' => 'active']);
    $classB = SchoolClass::query()->create(['branch_id' => $branchB->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '8B', 'name_ar' => '8ب', 'section_name' => 'B', 'code' => 'B8B', 'capacity' => 30, 'status' => 'active']);

    $studentA = Student::query()->create(['student_number' => 'BLK-A', 'first_name' => 'A', 'father_full_name' => 'B', 'gender' => 'male', 'status' => 'active']);
    StudentEnrollment::query()->create(['enrollment_number' => 'BE-A', 'student_id' => $studentA->id, 'academic_year_id' => $year->id, 'branch_id' => $branchA->id, 'grade_level_id' => $grade->id, 'school_class_id' => $classA->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active']);

    $studentB = Student::query()->create(['student_number' => 'BLK-B', 'first_name' => 'C', 'father_full_name' => 'D', 'gender' => 'male', 'status' => 'active']);
    StudentEnrollment::query()->create(['enrollment_number' => 'BE-B', 'student_id' => $studentB->id, 'academic_year_id' => $year->id, 'branch_id' => $branchB->id, 'grade_level_id' => $grade->id, 'school_class_id' => $classB->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active']);

    $role = Role::create(['name' => 'Branch Registrar', 'guard_name' => 'web', 'scope' => AuthorizationScope::BranchScoped, 'is_active' => true]);
    $role->givePermissionTo(Permission::firstOrCreate(['name' => 'students.update', 'guard_name' => 'web']));

    $registrar = User::factory()->create();
    $registrar->assignRole($role);
    DB::table('user_branch_assignments')->insert(['user_id' => $registrar->id, 'branch_id' => $branchA->id, 'created_at' => now(), 'updated_at' => now()]);

    // Submit both studentA and studentB — only studentA (in Branch A) may be updated!
    $this->actingAs($registrar)
        ->post('/students/bulk-status', [
            'student_ids' => [$studentA->id, $studentB->id],
            'status' => 'inactive',
        ])
        ->assertRedirect();

    expect($studentA->fresh()->status->value)->toBe('inactive');
    expect($studentB->fresh()->status->value)->toBe('active');
});
