<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Enums\AdmissionPeriodStatus;
use App\Modules\Students\Enums\MovementType;
use App\Modules\Students\Enums\StudentDocumentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Enums\TransferApprovalStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionPeriod;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentDocument;
use App\Modules\Students\Models\StudentDocumentType;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentEnrollmentMovement;
use App\Modules\Students\Models\StudentGuardian;
use App\Modules\Students\Models\StudentImportBatch;
use App\Shared\Support\StoragePaths;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StudentDocumentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

function studentsTestBootstrap(): array
{
    (new RolesAndPermissionsSeeder)->run();
    (new StudentDocumentTypeSeeder)->run();

    $admin = User::factory()->create(['username' => 'stu_admin', 'status' => AccountStatus::Active]);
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

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '٢٠٢٦-٢٠٢٧',
        'code' => 'AY2627',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
        'status' => 'active',
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'الابتدائية',
        'code' => 'PRI',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade1 = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 1',
        'name_ar' => 'الصف الأول',
        'code' => 'G1',
        'display_order' => 1,
        'default_capacity' => 2,
        'status' => 'active',
    ]);

    BranchGradeLevel::query()->create(['branch_id' => $branchA->id, 'grade_level_id' => $grade1->id, 'is_available' => true]);
    BranchGradeLevel::query()->create(['branch_id' => $branchB->id, 'grade_level_id' => $grade1->id, 'is_available' => true]);

    $classA1 = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade1->id,
        'name_en' => 'Grade 1 - A',
        'name_ar' => 'الصف الأول - أ',
        'code' => 'G1-A',
        'section_name' => 'A',
        'capacity' => 2,
        'status' => 'active',
    ]);

    $classA2 = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade1->id,
        'name_en' => 'Grade 1 - B',
        'name_ar' => 'الصف الأول - ب',
        'code' => 'G1-B',
        'section_name' => 'B',
        'capacity' => 2,
        'status' => 'active',
    ]);

    $classB1 = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchB->id,
        'grade_level_id' => $grade1->id,
        'name_en' => 'North Grade 1 - A',
        'name_ar' => 'الشمالي الصف الأول - أ',
        'code' => 'NG1-A',
        'section_name' => 'A',
        'capacity' => 2,
        'status' => 'active',
    ]);

    return compact('admin', 'school', 'branchA', 'branchB', 'year', 'stage', 'grade1', 'classA1', 'classA2', 'classB1');
}

test('student profiles, encrypted identification, duplicate check, guardians, emergency contacts, and previous schools work', function (): void {
    $ctx = studentsTestBootstrap();

    $this->actingAs($ctx['admin'])
        ->post('/students', [
            'first_name_en' => 'Youssef',
            'last_name_en' => 'Ali',
            'first_name_ar' => 'يوسف',
            'last_name_ar' => 'علي',
            'date_of_birth' => '2019-05-12',
            'identification_type' => 'national_id',
            'identification_number' => '31905121234567',
        ])
        ->assertRedirect();

    $student = Student::query()->firstOrFail();
    expect($student->status)->toBe(StudentStatus::Prospective)
        ->and($student->student_number)->toBeNull()
        ->and($student->identification_number)->toBe('31905121234567');

    // Verify encrypted at rest
    $rawId = DB::table('students')->where('id', $student->id)->value('identification_number');
    expect($rawId)->not->toBe('31905121234567');

    // Duplicate detection returns potential match without auto-merging
    $this->actingAs($ctx['admin'])
        ->postJson('/students/check-duplicates', [
            'first_name_en' => 'Youssef',
            'last_name_en' => 'Ali',
            'date_of_birth' => '2019-05-12',
        ])
        ->assertOk()
        ->assertJsonCount(1, 'matches');

    // Create Guardian and link to student; duplicate active link rejected; end link preserves history
    $this->actingAs($ctx['admin'])
        ->post('/students/guardians', [
            'first_name_en' => 'Ali',
            'last_name_en' => 'Mahmoud',
            'first_name_ar' => 'علي',
            'last_name_ar' => 'محمود',
            'primary_phone' => '01012345678',
        ])
        ->assertSessionHasNoErrors();

    $guardian = Guardian::query()->firstOrFail();

    $this->actingAs($ctx['admin'])
        ->post("/students/{$student->id}/guardians", [
            'guardian_id' => $guardian->id,
            'relationship_type' => 'father',
            'is_primary_contact' => true,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post("/students/{$student->id}/guardians", [
            'guardian_id' => $guardian->id,
            'relationship_type' => 'father',
        ])
        ->assertSessionHasErrors('guardian_id');

    $link = StudentGuardian::query()->firstOrFail();
    $this->actingAs($ctx['admin'])->patch("/students/guardian-links/{$link->id}/end")->assertSessionHasNoErrors();
    expect($link->fresh()?->effective_to)->not->toBeNull();

    // External emergency contact & previous school
    $this->actingAs($ctx['admin'])
        ->post("/students/{$student->id}/emergency-contacts", [
            'contact_name' => 'Uncle Khaled',
            'relationship' => 'uncle',
            'primary_phone' => '01099998888',
            'priority_order' => 1,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post("/students/{$student->id}/previous-schools", [
            'school_name' => 'Little Stars KG',
            'last_grade_name' => 'KG2',
            'leaving_date' => '2026-06-01',
        ])
        ->assertSessionHasNoErrors();

    expect($student->emergencyContacts()->count())->toBe(1)
        ->and($student->previousSchools()->count())->toBe(1);
});

test('admission periods, applications, review decisions, registration, and enrollment uniqueness work', function (): void {
    $ctx = studentsTestBootstrap();

    $student = Student::query()->create([
        'first_name_en' => 'Laila',
        'last_name_en' => 'Nour',
        'first_name_ar' => 'ليلى',
        'last_name_ar' => 'نور',
        'status' => StudentStatus::Prospective,
    ]);

    // Closed period rejects applications
    $closedPeriod = AdmissionPeriod::query()->create([
        'name_en' => 'Closed Window',
        'name_ar' => 'فترة مغلقة',
        'academic_year_id' => $ctx['year']->id,
        'branch_id' => $ctx['branchA']->id,
        'start_date' => '2026-01-01',
        'end_date' => '2026-02-01',
        'status' => AdmissionPeriodStatus::Closed,
    ]);

    $this->actingAs($ctx['admin'])
        ->post('/students/applications', [
            'student_id' => $student->id,
            'admission_period_id' => $closedPeriod->id,
            'requested_grade_level_id' => $ctx['grade1']->id,
        ])
        ->assertSessionHasErrors('admission_period_id');

    // Open period accepts application
    $openPeriod = AdmissionPeriod::query()->create([
        'name_en' => '2026-2027 Admission',
        'name_ar' => 'قبول ٢٠٢٦-٢٠٢٧',
        'academic_year_id' => $ctx['year']->id,
        'branch_id' => $ctx['branchA']->id,
        'start_date' => '2026-03-01',
        'end_date' => '2026-08-31',
        'status' => AdmissionPeriodStatus::Open,
    ]);
    $openPeriod->eligibleGradeLevels()->attach($ctx['grade1']->id);

    $this->actingAs($ctx['admin'])
        ->post('/students/applications', [
            'student_id' => $student->id,
            'admission_period_id' => $openPeriod->id,
            'requested_grade_level_id' => $ctx['grade1']->id,
        ])
        ->assertSessionHasNoErrors();

    $app = AdmissionApplication::query()->firstOrFail();
    expect($app->application_number)->toStartWith('ADM-')
        ->and($app->status)->toBe(AdmissionApplicationStatus::Submitted);

    // Reject without reason fails
    $this->actingAs($ctx['admin'])
        ->patch("/students/applications/{$app->id}/transition", ['status' => AdmissionApplicationStatus::Rejected->value])
        ->assertSessionHasErrors('reason');

    // Accept application: does NOT auto-create enrollment
    $this->actingAs($ctx['admin'])
        ->patch("/students/applications/{$app->id}/transition", [
            'status' => AdmissionApplicationStatus::Accepted->value,
            'reason' => 'Met all criteria',
        ])
        ->assertSessionHasNoErrors();

    expect($app->fresh()?->status)->toBe(AdmissionApplicationStatus::Accepted)
        ->and(StudentEnrollment::query()->count())->toBe(0);

    // Official registration assigns permanent student number & creates annual enrollment
    $this->actingAs($ctx['admin'])
        ->post("/students/applications/{$app->id}/register")
        ->assertSessionHasNoErrors();

    $student->refresh();
    expect($student->student_number)->toStartWith('STU-')
        ->and($student->status)->toBe(StudentStatus::Active)
        ->and(StudentEnrollment::query()->count())->toBe(1);

    // Duplicate registration for same academic year is blocked
    $this->actingAs($ctx['admin'])
        ->post("/students/applications/{$app->id}/register")
        ->assertSessionHasErrors('academic_year_id');
});

test('class placement, capacity lock, bulk placement, and class/branch transfer approval workflow work', function (): void {
    $ctx = studentsTestBootstrap();

    $s1 = Student::query()->create(['first_name_en' => 'S1', 'last_name_en' => 'One', 'status' => StudentStatus::Prospective]);
    $s2 = Student::query()->create(['first_name_en' => 'S2', 'last_name_en' => 'Two', 'status' => StudentStatus::Prospective]);
    $s3 = Student::query()->create(['first_name_en' => 'S3', 'last_name_en' => 'Three', 'status' => StudentStatus::Prospective]);

    foreach ([$s1, $s2, $s3] as $st) {
        $this->actingAs($ctx['admin'])
            ->post('/students/enrollments/direct', [
                'student_id' => $st->id,
                'academic_year_id' => $ctx['year']->id,
                'branch_id' => $ctx['branchA']->id,
                'grade_level_id' => $ctx['grade1']->id,
                'start_date' => '2026-09-01',
                'reason' => 'Direct transfer enrollment',
            ])
            ->assertSessionHasNoErrors();
    }

    $enrollments = StudentEnrollment::query()->orderBy('id')->get();

    // Branch mismatch class rejected
    $this->actingAs($ctx['admin'])
        ->patch("/students/enrollments/{$enrollments[0]->id}/place", ['school_class_id' => $ctx['classB1']->id])
        ->assertSessionHasErrors('school_class_id');

    // Bulk placement exceeding capacity (3 students into capacity-2 class) rejected
    $this->actingAs($ctx['admin'])
        ->post('/students/enrollments/bulk-place', [
            'school_class_id' => $ctx['classA1']->id,
            'enrollment_ids' => $enrollments->pluck('id')->all(),
        ])
        ->assertSessionHasErrors('enrollment_ids');

    // Bulk placement of 2 students succeeds
    $this->actingAs($ctx['admin'])
        ->post('/students/enrollments/bulk-place', [
            'school_class_id' => $ctx['classA1']->id,
            'enrollment_ids' => [$enrollments[0]->id, $enrollments[1]->id],
        ])
        ->assertSessionHasNoErrors();

    // 3rd student into full class rejected
    $this->actingAs($ctx['admin'])
        ->patch("/students/enrollments/{$enrollments[2]->id}/place", ['school_class_id' => $ctx['classA1']->id])
        ->assertSessionHasErrors('school_class_id');

    // Branch transfer request -> approval updates enrollment without duplicating annual enrollment
    $this->actingAs($ctx['admin'])
        ->post("/students/enrollments/{$enrollments[0]->id}/transfers", [
            'movement_type' => MovementType::BranchTransfer->value,
            'to_branch_id' => $ctx['branchB']->id,
            'to_school_class_id' => $ctx['classB1']->id,
            'effective_date' => '2026-10-01',
            'reason' => 'Family relocated to North district',
        ])
        ->assertSessionHasNoErrors();

    $movement = StudentEnrollmentMovement::query()->firstOrFail();
    expect($movement->approval_status)->toBe(TransferApprovalStatus::Pending);

    $this->actingAs($ctx['admin'])
        ->patch("/students/transfers/{$movement->id}/approve")
        ->assertSessionHasNoErrors();

    $enrollments[0]->refresh();
    expect($movement->fresh()?->approval_status)->toBe(TransferApprovalStatus::Approved)
        ->and($enrollments[0]->branch_id)->toBe($ctx['branchB']->id)
        ->and($enrollments[0]->school_class_id)->toBe($ctx['classB1']->id)
        ->and(StudentEnrollment::query()->where('student_id', $s1->id)->count())->toBe(1);
});

test('private student documents restrict unauthorized access, support safe replacement, and dashboard renders', function (): void {
    Storage::fake(StoragePaths::DISK_PRIVATE);
    $ctx = studentsTestBootstrap();

    $student = Student::query()->create(['first_name_en' => 'Nadia', 'last_name_en' => 'Sami', 'status' => StudentStatus::Active]);
    $birthCertType = StudentDocumentType::query()->where('code', 'BIRTH_CERT')->firstOrFail();

    $file1 = UploadedFile::fake()->create('birth.pdf', 100, 'application/pdf');
    $this->actingAs($ctx['admin'])
        ->post("/students/{$student->id}/documents", [
            'document_type_id' => $birthCertType->id,
            'title' => 'Birth Certificate',
            'file' => $file1,
        ])
        ->assertSessionHasNoErrors();

    $doc = StudentDocument::query()->firstOrFail();
    $oldPath = $doc->storage_path;
    Storage::disk(StoragePaths::DISK_PRIVATE)->assertExists($oldPath);

    // Safe replacement deletes previous file only after storing new file
    $file2 = UploadedFile::fake()->create('birth-v2.pdf', 110, 'application/pdf');
    $this->actingAs($ctx['admin'])
        ->post("/students/documents/{$doc->id}/replace", ['file' => $file2])
        ->assertSessionHasNoErrors();

    $doc->refresh();
    Storage::disk(StoragePaths::DISK_PRIVATE)->assertMissing($oldPath);
    Storage::disk(StoragePaths::DISK_PRIVATE)->assertExists($doc->storage_path);

    // Verify document
    $this->actingAs($ctx['admin'])
        ->patch("/students/documents/{$doc->id}/verify", ['verification_status' => StudentDocumentStatus::Accepted->value])
        ->assertSessionHasNoErrors();
    expect($doc->fresh()?->verification_status)->toBe(StudentDocumentStatus::Accepted);

    // Unauthorized teacher cannot download sensitive student document
    $teacher = User::factory()->create(['username' => 'stu_unauth_teacher', 'status' => AccountStatus::Active]);
    $teacher->assignRole('Teacher');
    $this->actingAs($teacher)->get("/students/documents/{$doc->id}/download")->assertForbidden();

    // Admin can download and view Student Dashboard
    $this->actingAs($ctx['admin'])->get("/students/documents/{$doc->id}/download")->assertOk();
    $this->actingAs($ctx['admin'])->get('/students/dashboard')->assertOk();
});

test('student class card, signed QR verification, admission interviews, waitlist promotion, guardian scope, and import/export work', function (): void {
    $ctx = studentsTestBootstrap();

    // ModuleRegistry has both students and admissions (depends on students)
    $admissionsMod = ModuleRegistry::find('admissions');
    expect($admissionsMod)->not->toBeNull()
        ->and($admissionsMod['dependencies'])->toContain('students');

    // Create student + guardian with user account & verify scopeVisibleToGuardianUser flags
    $parentUser = User::factory()->create(['username' => 'parent_user_1', 'status' => AccountStatus::Active]);
    $parentUser->assignRole('Parent');

    $student = Student::query()->create([
        'first_name_en' => 'Karim',
        'last_name_en' => 'Adel',
        'first_name_ar' => 'كريم',
        'last_name_ar' => 'عادل',
        'medical_allergies' => 'Peanuts',
        'has_chronic_conditions' => true,
        'status' => StudentStatus::Prospective,
    ]);

    $otherStudent = Student::query()->create([
        'first_name_en' => 'Unrelated',
        'last_name_en' => 'Child',
        'status' => StudentStatus::Active,
    ]);

    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id,
        'first_name_en' => 'Adel',
        'last_name_en' => 'Hassan',
        'primary_phone' => '01112223333',
    ]);

    StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_view_academic' => true,
        'can_view_financial' => false,
    ]);

    expect(Student::query()->visibleToGuardianUser($parentUser, 'can_view_academic')->pluck('id')->all())->toBe([$student->id])
        ->and(Student::query()->visibleToGuardianUser($parentUser, 'can_view_financial')->pluck('id')->all())->toBe([])
        ->and(Student::query()->visibleTo($parentUser)->pluck('id')->all())->not->toContain($otherStudent->id);

    // Admission interview + waitlist promotion
    $period = AdmissionPeriod::query()->create([
        'name_en' => 'Spring Intake',
        'name_ar' => 'قبول الربيع',
        'academic_year_id' => $ctx['year']->id,
        'branch_id' => $ctx['branchA']->id,
        'start_date' => '2026-03-01',
        'end_date' => '2026-08-31',
        'status' => AdmissionPeriodStatus::Open,
    ]);

    $this->actingAs($ctx['admin'])
        ->post('/students/applications', [
            'student_id' => $student->id,
            'admission_period_id' => $period->id,
            'requested_grade_level_id' => $ctx['grade1']->id,
        ])
        ->assertSessionHasNoErrors();

    $app = AdmissionApplication::query()->firstOrFail();

    $this->actingAs($ctx['admin'])
        ->post("/students/applications/{$app->id}/interviews", [
            'scheduled_at' => '2026-04-15 10:00:00',
            'location' => 'Room 101',
        ])
        ->assertSessionHasNoErrors();

    expect($app->interviews()->count())->toBe(1);

    // Waitlist -> promote from waitlist -> register -> Class Card & signed QR verification
    $this->actingAs($ctx['admin'])
        ->patch("/students/applications/{$app->id}/transition", ['status' => AdmissionApplicationStatus::Waitlisted->value])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->patch("/students/applications/{$app->id}/promote-waitlist")
        ->assertSessionHasNoErrors();

    expect($app->fresh()?->status)->toBe(AdmissionApplicationStatus::Accepted);

    $this->actingAs($ctx['admin'])->post("/students/applications/{$app->id}/register")->assertSessionHasNoErrors();
    $enrollment = StudentEnrollment::query()->firstOrFail();

    $this->actingAs($ctx['admin'])->get("/students/cards/enrollment/{$enrollment->id}")->assertOk();

    // Unsigned QR verification rejected (403); signed QR verified for authorized user
    $this->actingAs($ctx['admin'])->get("/students/cards/verify/{$enrollment->id}")->assertForbidden();
    $signedUrl = URL::signedRoute('students.cards.verify', ['enrollment' => $enrollment->id]);
    $this->actingAs($ctx['admin'])->getJson($signedUrl)->assertOk()->assertJsonPath('verified', true);

    // CSV template, preview, confirm import & export
    $this->actingAs($ctx['admin'])->get('/students/import/template')->assertOk();

    $csv = "first_name_en,last_name_en,first_name_ar,last_name_ar,date_of_birth,gender,guardian_name_en,guardian_phone,relationship\n"
        ."Omar,Tarek,عمر,طارق,2019-02-10,male,Tarek Mostafa,01223334444,father\n";
    $csvFile = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $previewRes = $this->actingAs($ctx['admin'])
        ->postJson('/students/import/preview', ['file' => $csvFile])
        ->assertOk()
        ->assertJsonPath('valid_count', 1);

    $this->actingAs($ctx['admin'])
        ->post('/students/import/confirm', [
            'filename' => 'students.csv',
            'skip_duplicates' => true,
            'rows' => $previewRes->json('rows'),
        ])
        ->assertSessionHasNoErrors();

    expect(StudentImportBatch::query()->count())->toBe(1)
        ->and(Student::query()->where('first_name_en', 'Omar')->exists())->toBeTrue();

    $this->actingAs($ctx['admin'])->get('/students/export')->assertOk();
});
