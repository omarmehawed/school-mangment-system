<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Auth\Models\Role;
use App\Modules\Portals\Models\PortalDocumentDownloadLog;
use App\Modules\Portals\Models\PortalNotificationPreference;
use App\Modules\Portals\Models\StudentRequestReply;
use App\Modules\Results\Enums\AcademicDocumentType;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Models\GradeAppeal;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{
 *   admin: User,
 *   stage: EducationalStage,
 *   grade: GradeLevel,
 *   branch: Branch,
 *   year: AcademicYear,
 *   term: AcademicTerm,
 *   subject: Subject,
 *   schoolClass: SchoolClass,
 *   studentAUser: User,
 *   studentA: Student,
 *   studentBUser: User,
 *   studentB: Student,
 *   guardianAUser: User,
 *   guardianA: Guardian,
 *   linkA: StudentGuardian,
 *   docA: IssuedAcademicDocument,
 *   docB: IssuedAcademicDocument,
 * }
 */
function seedPortalsPhase15Fixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Portals Academy',
        'name_ar' => 'أكاديمية البوابات',
        'code' => 'PORTALS',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN-P15',
        'status' => 'active',
        'is_default' => true,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627-P15',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $term = AcademicTerm::query()->create([
        'academic_year_id' => $year->id,
        'name_en' => 'Term 1',
        'name_ar' => 'الفصل الأول',
        'code' => 'T1-P15',
        'term_number' => 1,
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-15',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Preparatory',
        'name_ar' => 'الإعدادية',
        'code' => 'PREP-P15',
        'display_order' => 1,
        'status' => 'active',
        'student_portal_enabled' => true,
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 7',
        'name_ar' => 'الصف السابع',
        'code' => 'G7-P15',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $department = AcademicDepartment::query()->create([
        'name_en' => 'Science Dept',
        'name_ar' => 'قسم العلوم',
        'code' => 'SCI-P15',
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'academic_department_id' => $department->id,
        'name_en' => 'Science',
        'name_ar' => 'العلوم',
        'code' => 'SCI-101',
        'status' => 'active',
    ]);

    $schoolClass = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 7A',
        'name_ar' => 'فصل 7أ',
        'section_name' => 'A',
        'code' => '7A-P15',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $studentAUser = User::factory()->create();
    $studentAUser->assignRole('Student');
    $studentA = Student::query()->create([
        'user_id' => $studentAUser->id,
        'student_number' => 'STU-P15-A',
        'first_name' => 'Youssef',
        'father_full_name' => 'Karim Mansour',
        'gender' => 'male',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P15-A',
        'student_id' => $studentA->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $schoolClass->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $studentBUser = User::factory()->create();
    $studentBUser->assignRole('Student');
    $studentB = Student::query()->create([
        'user_id' => $studentBUser->id,
        'student_number' => 'STU-P15-B',
        'first_name' => 'Salma',
        'father_full_name' => 'Hany Nabil',
        'gender' => 'female',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P15-B',
        'student_id' => $studentB->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $schoolClass->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $guardianAUser = User::factory()->create();
    $guardianAUser->assignRole('Parent');
    $guardianA = Guardian::query()->create([
        'user_id' => $guardianAUser->id,
        'first_name_en' => 'Karim',
        'last_name_en' => 'Mansour',
        'primary_phone' => '01011112222',
    ]);
    $linkA = StudentGuardian::query()->create([
        'student_id' => $studentA->id,
        'guardian_id' => $guardianA->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_receive_school_communications' => true,
    ]);

    $template = ReportCardTemplate::query()->create([
        'branch_id' => $branch->id,
        'name_en' => 'Portals Report Card',
        'name_ar' => 'شهادة البوابات',
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'version' => 1,
        'layout_config' => ['blocks' => ['header', 'subjects_table', 'qr_verification']],
        'is_default' => true,
        'is_active' => true,
    ]);

    $docA = IssuedAcademicDocument::query()->create([
        'document_number' => 'DOC-P15-A',
        'student_id' => $studentA->id,
        'academic_year_id' => $year->id,
        'template_id' => $template->id,
        'template_version' => 1,
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'verification_token' => bin2hex(random_bytes(32)),
        'data_snapshot' => [
            'school' => ['name_en' => 'Portals Academy', 'name_ar' => 'أكاديمية البوابات'],
            'student' => ['name_en' => 'Youssef Karim Mansour', 'student_number' => 'STU-P15-A'],
            'subjects' => [],
        ],
        'status' => IssuedDocumentStatus::Issued->value,
        'issued_by' => $admin->id,
        'issued_at' => now(),
    ]);

    $docB = IssuedAcademicDocument::query()->create([
        'document_number' => 'DOC-P15-B',
        'student_id' => $studentB->id,
        'academic_year_id' => $year->id,
        'template_id' => $template->id,
        'template_version' => 1,
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'verification_token' => bin2hex(random_bytes(32)),
        'data_snapshot' => [
            'school' => ['name_en' => 'Portals Academy', 'name_ar' => 'أكاديمية البوابات'],
            'student' => ['name_en' => 'Salma Hany Nabil', 'student_number' => 'STU-P15-B'],
            'subjects' => [],
        ],
        'status' => IssuedDocumentStatus::Issued->value,
        'issued_by' => $admin->id,
        'issued_at' => now(),
    ]);

    return compact(
        'admin',
        'stage',
        'grade',
        'branch',
        'year',
        'term',
        'subject',
        'schoolClass',
        'studentAUser',
        'studentA',
        'studentBUser',
        'studentB',
        'guardianAUser',
        'guardianA',
        'linkA',
        'docA',
        'docB',
    );
}

test('educational_stages.student_portal_enabled = false returns 403 for student portal', function (): void {
    $fx = seedPortalsPhase15Fixture();

    $this->actingAs($fx['studentAUser'])
        ->get('/portal/student')
        ->assertOk();

    $fx['stage']->update(['student_portal_enabled' => false]);

    $this->actingAs($fx['studentAUser'])
        ->get('/portal/student')
        ->assertForbidden();
});

test('admin guardian block sets audit fields, hides blocked child, and blocks direct IDOR access', function (): void {
    $fx = seedPortalsPhase15Fixture();

    $this->actingAs($fx['admin'])
        ->post("/portal/admin/guardians/{$fx['linkA']->id}/block", [
            'blocked' => true,
            'reason' => 'Court custody order',
        ])
        ->assertRedirect();

    $fx['linkA']->refresh();
    expect($fx['linkA']->portal_access_blocked)->toBeTrue()
        ->and($fx['linkA']->portal_blocked_by)->toBe($fx['admin']->id)
        ->and($fx['linkA']->portal_blocked_at)->not->toBeNull()
        ->and($fx['linkA']->portal_block_reason)->toBe('Court custody order');

    // Blocked child is hidden from Parent Portal overview
    $this->actingAs($fx['guardianAUser'])
        ->get('/portal/parent')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/index')
            ->has('children', 0)
            ->where('selected_child_id', null)
        );

    // Direct IDOR attempt with child_id returns 403
    $this->actingAs($fx['guardianAUser'])
        ->get("/portal/parent?child_id={$fx['studentA']->id}")
        ->assertForbidden();

    // Direct document download for blocked child returns 403
    $this->actingAs($fx['guardianAUser'])
        ->get("/portal/parent/documents/{$fx['docA']->id}/download")
        ->assertForbidden();
});

test('strict IDOR prevents cross-student document downloads and unlinked guardian access or requests', function (): void {
    $fx = seedPortalsPhase15Fixture();

    // Student A cannot download Student B's document
    $this->actingAs($fx['studentAUser'])
        ->get("/portal/student/documents/{$fx['docB']->id}/download")
        ->assertForbidden();

    // Guardian A cannot view unlinked Student B
    $this->actingAs($fx['guardianAUser'])
        ->get("/portal/parent?child_id={$fx['studentB']->id}")
        ->assertForbidden();

    // Guardian A cannot download unlinked Student B's document
    $this->actingAs($fx['guardianAUser'])
        ->get("/portal/parent/documents/{$fx['docB']->id}/download")
        ->assertForbidden();

    // Guardian A cannot submit a request for unlinked Student B
    $requestType = StudentRequestType::query()->create([
        'code' => 'CERT-P15',
        'name_en' => 'Enrollment Certificate',
        'name_ar' => 'شهادة قيد',
        'category' => 'certificate',
        'is_active' => true,
    ]);

    $this->actingAs($fx['guardianAUser'])
        ->post('/portal/parent/requests', [
            'type' => 'student_request',
            'student_id' => $fx['studentB']->id,
            'request_type_id' => $requestType->id,
            'description' => 'Unauthorized request for another student',
        ])
        ->assertForbidden();
});

test('unified My Requests routes to Phase 09 student_requests with replies, Phase 11 excuses & early departures, and Phase 14 grade appeals', function (): void {
    $fx = seedPortalsPhase15Fixture();

    // 1. Phase 09 Student Request + Threaded Reply
    $requestType = StudentRequestType::query()->create([
        'code' => 'GEN-P15',
        'name_en' => 'General Inquiry',
        'name_ar' => 'استفسار عام',
        'category' => 'general',
        'is_active' => true,
    ]);

    $this->actingAs($fx['guardianAUser'])
        ->post('/portal/parent/requests', [
            'type' => 'student_request',
            'student_id' => $fx['studentA']->id,
            'request_type_id' => $requestType->id,
            'description' => 'Please issue an official enrollment letter.',
            'priority' => 'high',
        ])
        ->assertRedirect();

    $studentRequest = StudentRequest::query()
        ->where('student_id', $fx['studentA']->id)
        ->first();
    expect($studentRequest)->not->toBeNull()
        ->and($studentRequest->description)->toBe('Please issue an official enrollment letter.');

    $this->actingAs($fx['guardianAUser'])
        ->post("/portal/parent/requests/{$studentRequest->id}/reply", [
            'body' => 'Thank you, we need it before Thursday.',
        ])
        ->assertRedirect();

    expect(StudentRequestReply::query()
        ->where('student_request_id', $studentRequest->id)
        ->where('user_id', $fx['guardianAUser']->id)
        ->where('body', 'Thank you, we need it before Thursday.')
        ->exists())->toBeTrue();

    // 2. Phase 11 Attendance Excuse
    $session = AttendanceSession::query()->create([
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $fx['year']->id,
        'school_class_id' => $fx['schoolClass']->id,
        'session_date' => '2026-10-12',
        'session_type' => SessionType::Daily->value,
        'status' => SessionStatus::Submitted->value,
        'recorded_by' => $fx['admin']->id,
    ]);
    $enrollmentA = StudentEnrollment::query()->where('student_id', $fx['studentA']->id)->firstOrFail();
    $record = AttendanceRecord::query()->create([
        'attendance_session_id' => $session->id,
        'student_id' => $fx['studentA']->id,
        'student_enrollment_id' => $enrollmentA->id,
        'recorded_status' => RecordedStatus::Absent->value,
        'recorded_by' => $fx['admin']->id,
        'recorded_at' => now(),
    ]);

    $this->actingAs($fx['guardianAUser'])
        ->post('/portal/parent/requests', [
            'type' => 'excuse',
            'student_id' => $fx['studentA']->id,
            'attendance_record_id' => $record->id,
            'reason' => 'Medical appointment with pediatrician.',
        ])
        ->assertRedirect();

    expect(AttendanceExcuse::query()
        ->where('student_id', $fx['studentA']->id)
        ->where('attendance_record_id', $record->id)
        ->exists())->toBeTrue();

    // 3. Phase 11 Early Departure Request
    $this->actingAs($fx['guardianAUser'])
        ->post('/portal/parent/requests', [
            'type' => 'early_departure',
            'student_id' => $fx['studentA']->id,
            'request_date' => '2026-10-15',
            'expected_exit_time' => '12:30',
            'reason' => 'Family travel.',
        ])
        ->assertRedirect();

    expect(EarlyDepartureRequest::query()
        ->where('student_id', $fx['studentA']->id)
        ->whereDate('request_date', '2026-10-15')
        ->exists())->toBeTrue();

    // 4. Phase 14 Grade Appeal
    $policy = GradingPolicy::query()->create([
        'school_profile_id' => $fx['branch']->school_profile_id,
        'academic_year_id' => $fx['year']->id,
        'name_en' => 'Prep Policy',
        'name_ar' => 'سياسة الإعدادية',
        'code' => 'GP-P15',
        'grading_scale_type' => 'percentage',
        'pass_mark' => 50,
        'max_mark' => 100,
        'status' => 'active',
    ]);
    $subjectResult = SubjectResult::query()->create([
        'student_id' => $fx['studentA']->id,
        'student_enrollment_id' => $enrollmentA->id,
        'academic_year_id' => $fx['year']->id,
        'academic_term_id' => $fx['term']->id,
        'school_class_id' => $fx['schoolClass']->id,
        'subject_id' => $fx['subject']->id,
        'grading_policy_id' => $policy->id,
        'policy_version' => 1,
        'version' => 1,
        'is_current' => true,
        'is_dirty' => false,
        'inputs_snapshot' => [],
        'outputs_snapshot' => [],
        'final_score' => 72,
        'max_score' => 100,
        'percentage' => 72,
        'passed' => true,
        'status' => ResultStatus::Published->value,
        'published_at' => now(),
    ]);

    $this->actingAs($fx['guardianAUser'])
        ->post('/portal/parent/requests', [
            'type' => 'grade_appeal',
            'student_id' => $fx['studentA']->id,
            'subject_result_id' => $subjectResult->id,
            'reason' => 'Please re-verify question 4 grading.',
        ])
        ->assertRedirect();

    expect(GradeAppeal::query()
        ->where('student_id', $fx['studentA']->id)
        ->where('subject_result_id', $subjectResult->id)
        ->exists())->toBeTrue();
});

test('portal document download logs to portal_document_download_logs for student and guardian', function (): void {
    $fx = seedPortalsPhase15Fixture();

    $this->actingAs($fx['studentAUser'])
        ->get("/portal/student/documents/{$fx['docA']->id}/download")
        ->assertOk();

    expect(PortalDocumentDownloadLog::query()
        ->where('user_id', $fx['studentAUser']->id)
        ->where('student_id', $fx['studentA']->id)
        ->where('document_id', $fx['docA']->id)
        ->exists())->toBeTrue();

    $this->actingAs($fx['guardianAUser'])
        ->get("/portal/parent/documents/{$fx['docA']->id}/download")
        ->assertOk();

    expect(PortalDocumentDownloadLog::query()
        ->where('user_id', $fx['guardianAUser']->id)
        ->where('student_id', $fx['studentA']->id)
        ->where('document_id', $fx['docA']->id)
        ->exists())->toBeTrue();
});

test('notification preferences persist for both student and parent portals', function (): void {
    $fx = seedPortalsPhase15Fixture();

    $this->actingAs($fx['studentAUser'])
        ->post('/portal/student/preferences', [
            'digest_enabled' => false,
            'attendance_alerts' => true,
            'homework_alerts' => false,
            'exam_alerts' => true,
            'result_alerts' => true,
        ])
        ->assertRedirect();

    $studentPrefs = PortalNotificationPreference::query()->where('user_id', $fx['studentAUser']->id)->first();
    expect($studentPrefs)->not->toBeNull()
        ->and($studentPrefs->digest_enabled)->toBeFalse()
        ->and($studentPrefs->homework_alerts)->toBeFalse()
        ->and($studentPrefs->exam_alerts)->toBeTrue();

    $this->actingAs($fx['guardianAUser'])
        ->post('/portal/parent/preferences', [
            'digest_enabled' => true,
            'attendance_alerts' => false,
            'homework_alerts' => true,
            'exam_alerts' => false,
            'result_alerts' => true,
        ])
        ->assertRedirect();

    $parentPrefs = PortalNotificationPreference::query()->where('user_id', $fx['guardianAUser']->id)->first();
    expect($parentPrefs)->not->toBeNull()
        ->and($parentPrefs->digest_enabled)->toBeTrue()
        ->and($parentPrefs->attendance_alerts)->toBeFalse()
        ->and($parentPrefs->exam_alerts)->toBeFalse();
});

test('legacy GET /guardian redirects 302 to /portal/parent', function (): void {
    $fx = seedPortalsPhase15Fixture();

    $this->actingAs($fx['guardianAUser'])
        ->get('/guardian')
        ->assertRedirect('/portal/parent');
});

test('light PWA manifest and static-only service worker exist', function (): void {
    $manifestPath = public_path('manifest.webmanifest');
    $swPath = public_path('sw.js');

    expect(File::exists($manifestPath))->toBeTrue()
        ->and(File::exists($swPath))->toBeTrue();

    $manifest = json_decode((string) File::get($manifestPath), true);
    expect($manifest)->toBeArray()
        ->and($manifest['display'] ?? null)->toBe('standalone');

    $swContent = (string) File::get($swPath);
    expect($swContent)->toContain('/build/')
        ->and($swContent)->toContain('/manifest.webmanifest')
        ->and($swContent)->toContain('if (!isStaticAsset)');
});
