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
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\TeacherPortal\Enums\RequestPriority;
use App\Modules\TeacherPortal\Enums\StudentReferralStatus;
use App\Modules\TeacherPortal\Enums\StudentReferralTarget;
use App\Modules\TeacherPortal\Enums\TeacherNoteCategory;
use App\Modules\TeacherPortal\Enums\TeacherNoteVisibility;
use App\Modules\TeacherPortal\Enums\TeacherRequestCategory;
use App\Modules\TeacherPortal\Enums\TeacherRequestStatus;
use App\Modules\TeacherPortal\Models\StudentReferral;
use App\Modules\TeacherPortal\Models\TeacherNote;
use App\Modules\TeacherPortal\Models\TeacherPortalPreference;
use App\Modules\TeacherPortal\Models\TeacherRequest;
use App\Modules\TeacherPortal\Models\TeacherRequestAttachment;
use App\Modules\Timetable\Enums\TeachingAssignmentRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{
 *   branchA: Branch,
 *   branchB: Branch,
 *   year: AcademicYear,
 *   subjectMath: Subject,
 *   subjectScience: Subject,
 *   subjectArt: Subject,
 *   classA1: SchoolClass,
 *   classB1: SchoolClass,
 *   classUnassigned: SchoolClass,
 *   teacherUser: User,
 *   teacherStaff: StaffProfile,
 *   teacherProfile: TeacherProfile,
 *   otherTeacherUser: User,
 *   otherTeacherStaff: StaffProfile,
 *   studentA: Student,
 *   studentB: Student,
 *   studentUnassigned: Student,
 * }
 */
function seedTeacherPortalPhase23Fixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Teacher Portal Academy',
        'name_ar' => 'أكاديمية بوابة المعلم',
        'code' => 'TPA-P23',
    ]);

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'North Campus',
        'name_ar' => 'الفرع الشمالي',
        'code' => 'NORTH-P23',
        'status' => 'active',
        'is_default' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'South Campus',
        'name_ar' => 'الفرع الجنوبي',
        'code' => 'SOUTH-P23',
        'status' => 'active',
        'is_default' => false,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627-P23',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Secondary',
        'name_ar' => 'الثانوية',
        'code' => 'SEC-P23',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 10',
        'name_ar' => 'الصف العاشر',
        'code' => 'G10-P23',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $dept = AcademicDepartment::query()->create([
        'name_en' => 'STEM Department',
        'name_ar' => 'قسم العلوم',
        'code' => 'STEM-P23',
        'status' => 'active',
    ]);

    $subjectMath = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MATH-P23',
        'status' => 'active',
    ]);

    $subjectScience = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Physics',
        'name_ar' => 'الفيزياء',
        'code' => 'PHYS-P23',
        'status' => 'active',
    ]);

    $subjectArt = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Fine Arts',
        'name_ar' => 'الفنون',
        'code' => 'ART-P23',
        'status' => 'active',
    ]);

    $classA1 = SchoolClass::query()->create([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'section_name' => 'A',
        'name_en' => '10-A',
        'name_ar' => '10-أ',
        'code' => '10A-P23',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classB1 = SchoolClass::query()->create([
        'branch_id' => $branchB->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'section_name' => 'B',
        'name_en' => '10-B',
        'name_ar' => '10-ب',
        'code' => '10B-P23',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classUnassigned = SchoolClass::query()->create([
        'branch_id' => $branchB->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'section_name' => 'C',
        'name_en' => '10-C',
        'name_ar' => '10-ج',
        'code' => '10C-P23',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $teacherUser = User::factory()->create([
        'name' => 'Sarah Teacher',
        'email' => 'sarah.teacher@example.com',
        'email_verified_at' => now(),
    ]);
    $teacherUser->assignRole('Teacher');

    $teacherStaff = StaffProfile::query()->create([
        'employee_number' => 'EMP-P23-001',
        'user_id' => $teacherUser->id,
        'first_name_en' => 'Sarah',
        'last_name_en' => 'Teacher',
        'first_name_ar' => 'سارة',
        'last_name_ar' => 'المعلمة',
        'branch_id' => $branchA->id,
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2024-09-01',
        'status' => StaffStatus::Active,
    ]);

    EmployeeBranchAssignment::query()->create([
        'staff_profile_id' => $teacherStaff->id,
        'branch_id' => $branchB->id,
        'is_primary' => false,
        'is_active' => true,
        'effective_from' => '2026-09-01',
    ]);

    $teacherProfile = TeacherProfile::query()->create([
        'staff_profile_id' => $teacherStaff->id,
        'academic_department_id' => $dept->id,
        'teacher_code' => 'TCH-P23-001',
        'years_of_experience' => 6,
        'profile_status' => 'active',
    ]);

    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'subject_id' => $subjectMath->id,
        'school_class_id' => $classA1->id,
        'academic_year_id' => $year->id,
        'weekly_periods' => 5,
        'assignment_role' => TeachingAssignmentRole::Primary,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'subject_id' => $subjectScience->id,
        'school_class_id' => $classB1->id,
        'academic_year_id' => $year->id,
        'weekly_periods' => 4,
        'assignment_role' => TeachingAssignmentRole::Primary,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $otherTeacherUser = User::factory()->create([
        'name' => 'Omar OtherTeacher',
        'email' => 'omar.teacher@example.com',
        'email_verified_at' => now(),
    ]);
    $otherTeacherUser->assignRole('Teacher');

    $otherTeacherStaff = StaffProfile::query()->create([
        'employee_number' => 'EMP-P23-002',
        'user_id' => $otherTeacherUser->id,
        'first_name_en' => 'Omar',
        'last_name_en' => 'Other',
        'first_name_ar' => 'عمر',
        'last_name_ar' => 'آخر',
        'branch_id' => $branchB->id,
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2024-09-01',
        'status' => StaffStatus::Active,
    ]);

    $otherTeacherProfile = TeacherProfile::query()->create([
        'staff_profile_id' => $otherTeacherStaff->id,
        'academic_department_id' => $dept->id,
        'teacher_code' => 'TCH-P23-002',
        'years_of_experience' => 4,
        'profile_status' => 'active',
    ]);

    TeachingAssignment::query()->create([
        'teacher_profile_id' => $otherTeacherProfile->id,
        'subject_id' => $subjectArt->id,
        'school_class_id' => $classUnassigned->id,
        'academic_year_id' => $year->id,
        'weekly_periods' => 3,
        'assignment_role' => TeachingAssignmentRole::Primary,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $studentA = Student::query()->create([
        'student_number' => 'STU-P23-001',
        'first_name_en' => 'Ali',
        'last_name_en' => 'Hassan',
        'first_name_ar' => 'علي',
        'last_name_ar' => 'حسن',
        'gender' => 'male',
        'date_of_birth' => '2011-05-10',
        'national_id' => '999888777666',
        'blood_type' => 'O+',
        'medical_notes' => 'CONFIDENTIAL-MEDICAL-ASTHMA',
        'status' => 'active',
        'branch_id' => $branchA->id,
    ]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P23-001',
        'student_id' => $studentA->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA1->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active,
    ]);

    $studentB = Student::query()->create([
        'student_number' => 'STU-P23-002',
        'first_name_en' => 'Lina',
        'last_name_en' => 'Kareem',
        'first_name_ar' => 'لينا',
        'last_name_ar' => 'كريم',
        'gender' => 'female',
        'date_of_birth' => '2011-08-12',
        'status' => 'active',
        'branch_id' => $branchB->id,
    ]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P23-002',
        'student_id' => $studentB->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchB->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classB1->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active,
    ]);

    $studentUnassigned = Student::query()->create([
        'student_number' => 'STU-P23-003',
        'first_name_en' => 'Zaid',
        'last_name_en' => 'Unassigned',
        'first_name_ar' => 'زيد',
        'last_name_ar' => 'غير معين',
        'gender' => 'male',
        'date_of_birth' => '2011-03-22',
        'status' => 'active',
        'branch_id' => $branchB->id,
    ]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P23-003',
        'student_id' => $studentUnassigned->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchB->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classUnassigned->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active,
    ]);

    return [
        'branchA' => $branchA,
        'branchB' => $branchB,
        'year' => $year,
        'subjectMath' => $subjectMath,
        'subjectScience' => $subjectScience,
        'subjectArt' => $subjectArt,
        'classA1' => $classA1,
        'classB1' => $classB1,
        'classUnassigned' => $classUnassigned,
        'teacherUser' => $teacherUser,
        'teacherStaff' => $teacherStaff,
        'teacherProfile' => $teacherProfile,
        'otherTeacherUser' => $otherTeacherUser,
        'otherTeacherStaff' => $otherTeacherStaff,
        'studentA' => $studentA,
        'studentB' => $studentB,
        'studentUnassigned' => $studentUnassigned,
    ];
}

it('isolates multi-branch multi-subject multi-class teacher dashboard to assigned classes and students only', function (): void {
    $this->withoutVite();
    $fx = seedTeacherPortalPhase23Fixture();

    $response = $this->actingAs($fx['teacherUser'])->get(route('teacher.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('teacher/dashboard')
        ->where('summary.assigned_subjects_count', 2)
        ->where('summary.assigned_classes_count', 2)
        ->where('summary.assigned_students_count', 2)
    );

    $studentsResponse = $this->actingAs($fx['teacherUser'])->get(route('teacher.students'));
    $studentsResponse->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('teacher/students')
        ->has('students.data', 2)
    );

    $studentNumbers = collect($studentsResponse->viewData('page')['props']['students']['data'])
        ->pluck('student_number')
        ->all();

    expect($studentNumbers)->toContain('STU-P23-001', 'STU-P23-002')
        ->not->toContain('STU-P23-003');
});

it('enforces strict IDOR 403 on unrelated student profile, unrelated note delete, and unrelated request cancel or attachment download', function (): void {
    Storage::fake('local');
    $fx = seedTeacherPortalPhase23Fixture();

    // Unrelated student profile -> 403
    $this->actingAs($fx['teacherUser'])
        ->getJson(route('teacher.students.show', $fx['studentUnassigned']))
        ->assertForbidden();

    // Unrelated teacher note delete -> 403
    $otherNote = TeacherNote::query()->create([
        'staff_profile_id' => $fx['otherTeacherStaff']->id,
        'student_id' => $fx['studentUnassigned']->id,
        'subject_id' => $fx['subjectArt']->id,
        'school_class_id' => $fx['classUnassigned']->id,
        'category' => TeacherNoteCategory::Academic,
        'content' => 'Private note by another teacher',
        'visibility' => TeacherNoteVisibility::TeacherOnly,
        'note_date' => '2026-10-01',
    ]);

    $this->actingAs($fx['teacherUser'])
        ->delete(route('teacher.notes.destroy', $otherNote))
        ->assertForbidden();

    expect(TeacherNote::query()->whereKey($otherNote->id)->exists())->toBeTrue();

    // Unrelated teacher request cancel & attachment download -> 403
    $otherRequest = TeacherRequest::query()->create([
        'request_number' => 'TRQ-20261001-9999',
        'staff_profile_id' => $fx['otherTeacherStaff']->id,
        'branch_id' => $fx['branchB']->id,
        'category' => TeacherRequestCategory::Leave,
        'title' => 'Other teacher leave request',
        'description' => 'Personal leave',
        'priority' => RequestPriority::Normal,
        'status' => TeacherRequestStatus::Submitted,
        'requested_date' => '2026-10-02',
    ]);

    $storedPath = 'teacher-requests/'.$otherRequest->id.'/secret.pdf';
    Storage::disk('local')->put($storedPath, '%PDF-1.4 secret');

    $otherAttachment = TeacherRequestAttachment::query()->create([
        'teacher_request_id' => $otherRequest->id,
        'file_path' => $storedPath,
        'original_name' => 'secret.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 15,
        'uploaded_by' => $fx['otherTeacherUser']->id,
    ]);

    $this->actingAs($fx['teacherUser'])
        ->post(route('teacher.requests.cancel', $otherRequest), ['comment' => 'Hijack attempt'])
        ->assertForbidden();

    $this->actingAs($fx['teacherUser'])
        ->get(route('teacher.requests.attachments.download', $otherAttachment))
        ->assertForbidden();
});

it('returns strictly academic scoped student profile without leaking finance, medical, or confidential guardian fields', function (): void {
    $fx = seedTeacherPortalPhase23Fixture();

    $response = $this->actingAs($fx['teacherUser'])
        ->getJson(route('teacher.students.show', $fx['studentA']))
        ->assertOk();

    /** @var array<string, mixed> $payload */
    $payload = $response->json();

    expect($payload)->toHaveKeys(['student', 'subjects_taught', 'grades', 'homework', 'attendance', 'notes', 'referrals']);
    expect($payload['student']['student_number'])->toBe('STU-P23-001');

    $serialized = json_encode($payload, JSON_THROW_ON_ERROR);
    expect($serialized)
        ->not->toContain('999888777666')
        ->not->toContain('CONFIDENTIAL-MEDICAL-ASTHMA')
        ->not->toContain('blood_type')
        ->not->toContain('medical_notes')
        ->not->toContain('national_id')
        ->not->toContain('guardians')
        ->not->toContain('invoices')
        ->not->toContain('balance');
});

it('supports teacher notes CRUD, student referrals (REF-), teacher requests (TRQ-) with private attachment download and cancel, and preferences persistence', function (): void {
    Storage::fake('local');
    $fx = seedTeacherPortalPhase23Fixture();

    // 1. Teacher Notes create & delete
    $this->actingAs($fx['teacherUser'])
        ->post(route('teacher.notes.store'), [
            'student_id' => $fx['studentA']->id,
            'subject_id' => $fx['subjectMath']->id,
            'school_class_id' => $fx['classA1']->id,
            'category' => TeacherNoteCategory::Academic->value,
            'content' => 'Strong improvement in algebra quiz.',
            'visibility' => TeacherNoteVisibility::TeacherOnly->value,
            'note_date' => '2026-10-05',
        ])
        ->assertRedirect();

    $note = TeacherNote::query()->where('student_id', $fx['studentA']->id)->firstOrFail();
    expect($note->content)->toBe('Strong improvement in algebra quiz.');

    $this->actingAs($fx['teacherUser'])
        ->delete(route('teacher.notes.destroy', $note))
        ->assertRedirect();

    expect(TeacherNote::query()->whereKey($note->id)->exists())->toBeFalse();

    // 2. Student Referral creation (REF-)
    $this->actingAs($fx['teacherUser'])
        ->post(route('teacher.referrals.store'), [
            'student_id' => $fx['studentB']->id,
            'subject_id' => $fx['subjectScience']->id,
            'school_class_id' => $fx['classB1']->id,
            'target_department' => StudentReferralTarget::Counselor->value,
            'reason' => 'Needs study plan support.',
            'priority' => RequestPriority::High->value,
        ])
        ->assertRedirect();

    $referral = StudentReferral::query()->where('student_id', $fx['studentB']->id)->firstOrFail();
    expect($referral->referral_number)->toStartWith('REF-')
        ->and($referral->status)->toBe(StudentReferralStatus::Submitted);

    // 3. Teacher Request creation (TRQ-) with private attachment download & cancel
    $fakePdf = UploadedFile::fake()->create('medical-note.pdf', 32, 'application/pdf');

    $this->actingAs($fx['teacherUser'])
        ->post(route('teacher.requests.store'), [
            'branch_id' => $fx['branchB']->id,
            'category' => TeacherRequestCategory::Maintenance->value,
            'title' => 'Lab microscope replacement',
            'description' => 'One microscope lens is cracked.',
            'priority' => RequestPriority::Normal->value,
            'requested_date' => '2026-10-06',
            'attachments' => [$fakePdf],
        ])
        ->assertRedirect();

    $teacherRequest = TeacherRequest::query()->where('staff_profile_id', $fx['teacherStaff']->id)->firstOrFail();
    expect($teacherRequest->request_number)->toStartWith('TRQ-')
        ->and($teacherRequest->status)->toBe(TeacherRequestStatus::Submitted);

    $attachment = $teacherRequest->attachments()->firstOrFail();
    Storage::disk('local')->assertExists($attachment->file_path);

    $this->actingAs($fx['teacherUser'])
        ->get(route('teacher.requests.attachments.download', $attachment))
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=medical-note.pdf');

    $this->actingAs($fx['teacherUser'])
        ->post(route('teacher.requests.cancel', $teacherRequest), [
            'comment' => 'Resolved internally.',
        ])
        ->assertRedirect();

    $teacherRequest->refresh();
    expect($teacherRequest->status)->toBe(TeacherRequestStatus::Cancelled)
        ->and($teacherRequest->reviews()->where('action', 'cancelled')->exists())->toBeTrue();

    // 4. Preferences persistence
    $this->actingAs($fx['teacherUser'])
        ->post(route('teacher.preferences.update'), [
            'default_branch_id' => $fx['branchB']->id,
            'calendar_view' => 'day',
            'notification_digest' => false,
        ])
        ->assertRedirect();

    $pref = TeacherPortalPreference::query()->where('user_id', $fx['teacherUser']->id)->firstOrFail();
    expect($pref->default_branch_id)->toBe($fx['branchB']->id)
        ->and($pref->calendar_view)->toBe('day')
        ->and($pref->notification_digest)->toBeFalse();
});
