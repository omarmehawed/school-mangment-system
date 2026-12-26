<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\StudentAffairs\Enums\CaseStatus;
use App\Modules\StudentAffairs\Enums\CertificateStatus;
use App\Modules\StudentAffairs\Enums\DisciplinaryStatus;
use App\Modules\StudentAffairs\Enums\NoteVisibility;
use App\Modules\StudentAffairs\Enums\RequestStatus;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\BehavioralIncidentCategory;
use App\Modules\StudentAffairs\Models\DisciplinaryAction;
use App\Modules\StudentAffairs\Models\DisciplinaryActionReview;
use App\Modules\StudentAffairs\Models\DisciplinaryActionType;
use App\Modules\StudentAffairs\Models\FollowUpAction;
use App\Modules\StudentAffairs\Models\ParentMeeting;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentAffairsCase;
use App\Modules\StudentAffairs\Models\StudentAffairsCaseType;
use App\Modules\StudentAffairs\Models\StudentAffairsNote;
use App\Modules\StudentAffairs\Models\StudentAffairsSetting;
use App\Modules\StudentAffairs\Models\StudentCertificate;
use App\Modules\StudentAffairs\Models\StudentCertificateType;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Models\StudentRequestType;
use App\Modules\StudentAffairs\Models\StudentTransferCase;
use App\Modules\StudentAffairs\Models\StudentWithdrawalCase;
use App\Modules\StudentAffairs\Models\SummonsStatusHistory;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\MovementType;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StudentAffairsCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function saTestBootstrap(): array
{
    (new RolesAndPermissionsSeeder)->run();
    (new StudentAffairsCatalogSeeder)->run();

    $admin = User::factory()->create(['username' => 'sa_admin', 'status' => AccountStatus::Active]);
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

    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'الابتدائية', 'code' => 'PRI', 'display_order' => 1, 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 1', 'name_ar' => 'الصف الأول', 'code' => 'G1', 'display_order' => 1, 'default_capacity' => 30, 'status' => 'active']);
    BranchGradeLevel::query()->create(['branch_id' => $branchA->id, 'grade_level_id' => $grade->id, 'is_available' => true]);
    BranchGradeLevel::query()->create(['branch_id' => $branchB->id, 'grade_level_id' => $grade->id, 'is_available' => true]);

    $classA1 = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'G1-A',
        'name_ar' => 'أول أ',
        'code' => 'G1-A',
        'section_name' => 'A',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classB1 = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchB->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'North G1-A',
        'name_ar' => 'شمال أول أ',
        'code' => 'NG1-A',
        'section_name' => 'A',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $student = Student::query()->create([
        'student_number' => 'STU-2026-0001',
        'first_name_en' => 'Ziad',
        'last_name_en' => 'Khaled',
        'first_name_ar' => 'زياد',
        'last_name_ar' => 'خالد',
        'status' => StudentStatus::Active,
    ]);

    $enrollment = StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA1->id,
        'enrollment_number' => 'ENR-2026-0001',
        'enrollment_source' => 'admission',
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active,
    ]);

    return compact('admin', 'school', 'branchA', 'branchB', 'year', 'stage', 'grade', 'classA1', 'classB1', 'student', 'enrollment');
}

test('student affairs cases, restricted notes, multi-student incidents, and disciplinary approval/appeal work', function (): void {
    $ctx = saTestBootstrap();
    $caseType = StudentAffairsCaseType::query()->firstOrFail();

    // Open & transition case
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/cases', [
            'student_id' => $ctx['student']->id,
            'case_type_id' => $caseType->id,
            'title' => 'Academic support plan',
            'description' => 'Requires follow-up sessions.',
            'priority' => 'high',
        ])
        ->assertSessionHasNoErrors();

    $case = StudentAffairsCase::query()->firstOrFail();
    expect($case->case_number)->toStartWith('CASE-')
        ->and($case->status)->toBe(CaseStatus::Open);

    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/cases/{$case->id}/status", [
            'status' => CaseStatus::Resolved->value,
            'note' => 'Completed follow-up.',
        ])
        ->assertSessionHasNoErrors();

    expect($case->fresh()?->status)->toBe(CaseStatus::Resolved)
        ->and($case->updates()->count())->toBe(2);

    // Restricted note saved
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/notes', [
            'student_id' => $ctx['student']->id,
            'record_type' => 'counseling',
            'title' => 'Confidential Note',
            'description' => 'Private counseling note',
            'record_date' => '2026-10-01',
            'visibility_level' => NoteVisibility::HighlyRestricted->value,
        ])
        ->assertSessionHasNoErrors();

    expect(StudentAffairsNote::query()->count())->toBe(1);

    // Behavioral incident with neutral reporting — NEVER auto-creates disciplinary action
    $cat = BehavioralIncidentCategory::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/incidents', [
            'incident_category_id' => $cat->id,
            'incident_date' => '2026-10-05',
            'location' => 'Playground',
            'description' => 'Disagreement reported.',
            'severity' => 'low',
            'student_ids' => [$ctx['student']->id],
        ])
        ->assertSessionHasNoErrors();

    $incident = BehavioralIncident::query()->firstOrFail();
    expect($incident->students()->count())->toBe(1)
        ->and(DisciplinaryAction::query()->count())->toBe(0);

    // Propose -> Approve -> Appeal -> Overturn disciplinary action
    $actionType = DisciplinaryActionType::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/discipline', [
            'student_id' => $ctx['student']->id,
            'behavioral_incident_id' => $incident->id,
            'action_type_id' => $actionType->id,
            'action_date' => '2026-10-06',
            'description' => 'Written warning',
            'reason' => 'Confirmed after review',
        ])
        ->assertSessionHasNoErrors();

    $action = DisciplinaryAction::query()->firstOrFail();
    $this->actingAs($ctx['admin'])->patch("/student-affairs/discipline/{$action->id}/approve")->assertSessionHasNoErrors();
    expect($action->fresh()?->status)->toBe(DisciplinaryStatus::Approved);

    $this->actingAs($ctx['admin'])
        ->post("/student-affairs/discipline/{$action->id}/reviews", ['reason' => 'Parent requested formal review'])
        ->assertSessionHasNoErrors();
    $review = DisciplinaryActionReview::query()->firstOrFail();

    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/discipline/reviews/{$review->id}/decide", [
            'outcome' => 'overturned',
            'review_notes' => 'Additional witness clarified event.',
        ])
        ->assertSessionHasNoErrors();

    expect($action->fresh()?->status)->toBe(DisciplinaryStatus::Overturned);
});

test('parent summons respects guardian communication permission, meetings, requests, and immutable certificates work', function (): void {
    $ctx = saTestBootstrap();

    $guardianAllowed = Guardian::query()->create(['first_name_en' => 'Khaled', 'last_name_en' => 'Ali', 'primary_phone' => '01011112222']);
    $guardianBlocked = Guardian::query()->create(['first_name_en' => 'Other', 'last_name_en' => 'Guardian', 'primary_phone' => '01033334444']);

    StudentGuardian::query()->create([
        'student_id' => $ctx['student']->id,
        'guardian_id' => $guardianAllowed->id,
        'relationship_type' => 'father',
        'can_receive_school_communications' => true,
    ]);
    StudentGuardian::query()->create([
        'student_id' => $ctx['student']->id,
        'guardian_id' => $guardianBlocked->id,
        'relationship_type' => 'other',
        'can_receive_school_communications' => false,
    ]);

    // Blocked guardian rejected
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/summons', [
            'student_id' => $ctx['student']->id,
            'guardian_ids' => [$guardianBlocked->id],
            'summons_reason' => 'Follow up',
            'scheduled_date' => '2026-10-12',
            'scheduled_time' => '10:00',
            'location' => 'Admin Office',
            'contact_method' => 'phone_call',
        ])
        ->assertSessionHasErrors('guardian_ids');

    // Allowed guardian succeeds
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/summons', [
            'student_id' => $ctx['student']->id,
            'guardian_ids' => [$guardianAllowed->id],
            'summons_reason' => 'Academic review',
            'scheduled_date' => '2026-10-12',
            'scheduled_time' => '10:00',
            'location' => 'Admin Office',
            'contact_method' => 'phone_call',
        ])
        ->assertSessionHasNoErrors();

    $summons = ParentSummons::query()->firstOrFail();
    expect($summons->summons_status)->toBe(SummonsStatus::Scheduled);

    // Parent meeting (can link to summons)
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/meetings', [
            'student_id' => $ctx['student']->id,
            'guardian_id' => $guardianAllowed->id,
            'related_summons_id' => $summons->id,
            'meeting_date' => '2026-10-12',
            'meeting_time' => '10:15',
            'meeting_location' => 'Admin Office',
            'meeting_purpose' => 'Discuss study plan',
        ])
        ->assertSessionHasNoErrors();
    expect(ParentMeeting::query()->count())->toBe(1);

    // Student request: rejection without reason fails; completion succeeds
    $reqType = StudentRequestType::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/requests', [
            'student_id' => $ctx['student']->id,
            'request_type_id' => $reqType->id,
            'requester_type' => 'guardian',
            'description' => 'Need enrollment letter',
            'priority' => 'normal',
        ])
        ->assertSessionHasNoErrors();

    $req = StudentRequest::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/requests/{$req->id}/transition", ['status' => RequestStatus::Rejected->value])
        ->assertSessionHasErrors('reason');

    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/requests/{$req->id}/transition", ['status' => RequestStatus::Completed->value, 'resolution' => 'Issued'])
        ->assertSessionHasNoErrors();
    expect($req->fresh()?->status)->toBe(RequestStatus::Completed);

    // Official bilingual certificate freezes EN/AR snapshot from Phase 08 data
    $certType = StudentCertificateType::query()->where('code', 'ENROLLMENT_CERTIFICATE')->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/certificates', [
            'student_id' => $ctx['student']->id,
            'student_enrollment_id' => $ctx['enrollment']->id,
            'certificate_type_id' => $certType->id,
            'issue_immediately' => true,
        ])
        ->assertSessionHasNoErrors();

    $cert = StudentCertificate::query()->firstOrFail();
    expect($cert->status)->toBe(CertificateStatus::Issued)
        ->and($cert->rendered_snapshot_en)->toContain('Ziad Khaled')
        ->and($cert->rendered_snapshot_ar)->toContain('زياد خالد');
});

test('transfer case delegates strictly to Phase 08 EnrollmentService and withdrawal case updates Phase 08 without deleting history', function (): void {
    $ctx = saTestBootstrap();

    // Open & execute branch transfer case via Phase 08 EnrollmentService
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/transfer-cases', [
            'student_enrollment_id' => $ctx['enrollment']->id,
            'transfer_type' => MovementType::BranchTransfer->value,
            'destination_branch_id' => $ctx['branchB']->id,
            'destination_school_class_id' => $ctx['classB1']->id,
            'reason' => 'Family moved closer to North Branch',
        ])
        ->assertSessionHasNoErrors();

    $transferCase = StudentTransferCase::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/transfer-cases/{$transferCase->id}/execute")
        ->assertSessionHasNoErrors();

    $transferCase->refresh();
    $ctx['enrollment']->refresh();
    expect($transferCase->administrative_status)->toBe('executed')
        ->and($transferCase->phase08_movement_id)->not->toBeNull()
        ->and($ctx['enrollment']->branch_id)->toBe($ctx['branchB']->id)
        ->and($ctx['enrollment']->school_class_id)->toBe($ctx['classB1']->id);

    // Re-executing same transfer case is blocked
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/transfer-cases/{$transferCase->id}/execute")
        ->assertSessionHasErrors('administrative_status');

    // Withdrawal case with clearance checklist -> completes & updates Phase 08 while preserving student & enrollment
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/withdrawal-cases', [
            'student_enrollment_id' => $ctx['enrollment']->id,
            'effective_withdrawal_date' => '2026-12-15',
            'withdrawal_reason' => 'Relocating abroad',
        ])
        ->assertSessionHasNoErrors();

    $withdrawal = StudentWithdrawalCase::query()->firstOrFail();
    expect($withdrawal->clearanceItems()->count())->toBe(4);

    // Blocked clearance prevents completion
    $firstClearance = $withdrawal->clearanceItems()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/withdrawal-clearances/{$firstClearance->id}", ['status' => 'blocked'])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/withdrawal-cases/{$withdrawal->id}/complete")
        ->assertSessionHasErrors('clearance');

    // Clear item -> completion succeeds, student & enrollment marked withdrawn and preserved
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/withdrawal-clearances/{$firstClearance->id}", ['status' => 'cleared'])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/withdrawal-cases/{$withdrawal->id}/complete")
        ->assertSessionHasNoErrors();

    expect($withdrawal->fresh()?->administrative_status)->toBe('completed')
        ->and($ctx['enrollment']->fresh()?->enrollment_status)->toBe(EnrollmentStatus::Withdrawn)
        ->and($ctx['student']->fresh()?->status)->toBe(StudentStatus::Withdrawn)
        ->and(Student::query()->whereKey($ctx['student']->id)->exists())->toBeTrue();

    // Dashboard renders cleanly
    $this->actingAs($ctx['admin'])->get('/student-affairs/dashboard')->assertOk();
});

test('parent summons state machine validates working days, holidays, transitions, no-show count, and closure notes', function (): void {
    $ctx = saTestBootstrap();

    $guardian = Guardian::query()->create(['first_name_en' => 'Hassan', 'last_name_en' => 'Omar', 'primary_phone' => '01099998888']);
    StudentGuardian::query()->create([
        'student_id' => $ctx['student']->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'can_receive_school_communications' => true,
    ]);

    // Working days: Sun(0)..Thu(4); Fri(5) and Sat(6) are weekend
    SchoolSchedule::query()->create([
        'school_profile_id' => $ctx['school']->id,
        'branch_id' => $ctx['branchA']->id,
        'working_days' => [0, 1, 2, 3, 4],
        'school_start_time' => '07:30:00',
        'school_end_time' => '14:30:00',
    ]);

    // Published holiday on Monday 2026-10-19
    SchoolCalendarEvent::query()->create([
        'school_profile_id' => $ctx['school']->id,
        'academic_year_id' => $ctx['year']->id,
        'branch_id' => $ctx['branchA']->id,
        'name_en' => 'National Holiday',
        'name_ar' => 'إجازة رسمية',
        'event_type' => CalendarEventType::OfficialHoliday->value,
        'start_date' => '2026-10-19',
        'end_date' => '2026-10-19',
        'status' => 'published',
    ]);

    // Friday 2026-10-16 rejected (non-working day)
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/summons', [
            'student_id' => $ctx['student']->id,
            'guardian_ids' => [$guardian->id],
            'summons_reason' => 'Weekend test',
            'scheduled_date' => '2026-10-16',
            'scheduled_time' => '10:00',
            'location' => 'Admin Office',
            'contact_method' => 'phone_call',
        ])
        ->assertSessionHasErrors('scheduled_date');

    // Monday 2026-10-19 rejected (published holiday)
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/summons', [
            'student_id' => $ctx['student']->id,
            'guardian_ids' => [$guardian->id],
            'summons_reason' => 'Holiday test',
            'scheduled_date' => '2026-10-19',
            'scheduled_time' => '10:00',
            'location' => 'Admin Office',
            'contact_method' => 'phone_call',
        ])
        ->assertSessionHasErrors('scheduled_date');

    // Tuesday 2026-10-20 succeeds
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/summons', [
            'student_id' => $ctx['student']->id,
            'guardian_ids' => [$guardian->id],
            'summons_reason' => 'Behavior follow-up',
            'scheduled_date' => '2026-10-20',
            'scheduled_time' => '10:00',
            'location' => 'Admin Office',
            'contact_method' => 'phone_call',
        ])
        ->assertSessionHasNoErrors();

    $summons = ParentSummons::query()->firstOrFail();

    // Mark No-Show increments no_show_count and records status history
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/summons/{$summons->id}/status", [
            'summons_status' => SummonsStatus::NoShow->value,
            'reason' => 'Guardian did not arrive',
        ])
        ->assertSessionHasNoErrors();

    expect($summons->fresh()?->no_show_count)->toBe(1)
        ->and(SummonsStatusHistory::query()->where('parent_summons_id', $summons->id)->count())->toBe(1);

    // Closing without closure_note fails
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/summons/{$summons->id}/status", [
            'summons_status' => SummonsStatus::Closed->value,
        ])
        ->assertSessionHasErrors('closure_note');

    // Closing with closure_note succeeds
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/summons/{$summons->id}/status", [
            'summons_status' => SummonsStatus::Closed->value,
            'closure_note' => 'Resolved via follow-up call.',
        ])
        ->assertSessionHasNoErrors();

    expect($summons->fresh()?->summons_status)->toBe(SummonsStatus::Closed)
        ->and($summons->fresh()?->closure_note)->toBe('Resolved via follow-up call.');

    // Transitioning out of Closed is rejected
    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/summons/{$summons->id}/status", [
            'summons_status' => SummonsStatus::Scheduled->value,
        ])
        ->assertSessionHasErrors('summons_status');
});

test('guardian summons screen isolates own children, hides internal notes, and enforces receipt acknowledgement and reschedule rules', function (): void {
    $ctx = saTestBootstrap();

    $parentUserA = User::factory()->create(['username' => 'parent_a', 'status' => AccountStatus::Active]);
    $parentUserA->assignRole('Parent');
    $parentUserB = User::factory()->create(['username' => 'parent_b', 'status' => AccountStatus::Active]);
    $parentUserB->assignRole('Parent');

    $guardianA = Guardian::query()->create(['user_id' => $parentUserA->id, 'first_name_en' => 'Father A', 'last_name_en' => 'One', 'primary_phone' => '01011110001']);
    $guardianB = Guardian::query()->create(['user_id' => $parentUserB->id, 'first_name_en' => 'Father B', 'last_name_en' => 'Two', 'primary_phone' => '01011110002']);

    $otherStudent = Student::query()->create([
        'student_number' => 'STU-2026-0002',
        'first_name_en' => 'Nour',
        'last_name_en' => 'Samir',
        'first_name_ar' => 'نور',
        'last_name_ar' => 'سمير',
        'status' => StudentStatus::Active,
    ]);

    StudentGuardian::query()->create([
        'student_id' => $ctx['student']->id,
        'guardian_id' => $guardianA->id,
        'relationship_type' => 'father',
        'can_receive_school_communications' => true,
    ]);
    StudentGuardian::query()->create([
        'student_id' => $otherStudent->id,
        'guardian_id' => $guardianB->id,
        'relationship_type' => 'father',
        'can_receive_school_communications' => true,
    ]);

    $summonsA = ParentSummons::query()->create([
        'summons_number' => 'SUM-2026-0101',
        'student_id' => $ctx['student']->id,
        'academic_year_id' => $ctx['year']->id,
        'summons_reason' => 'Discuss study plan',
        'instructions_to_guardian' => 'Please bring student notebook.',
        'internal_notes' => 'STRICTLY INTERNAL STAFF NOTE',
        'scheduled_date' => '2026-10-22',
        'scheduled_time' => '09:30:00',
        'location' => 'Room 101',
        'summons_status' => SummonsStatus::Sent,
        'contact_method' => 'phone_call',
        'delivery_status' => 'sent',
        'issued_by' => $ctx['admin']->id,
    ]);

    $summonsB = ParentSummons::query()->create([
        'summons_number' => 'SUM-2026-0102',
        'student_id' => $otherStudent->id,
        'academic_year_id' => $ctx['year']->id,
        'summons_reason' => 'Other family summons',
        'internal_notes' => 'OTHER SECRET',
        'scheduled_date' => '2026-10-23',
        'scheduled_time' => '11:00:00',
        'location' => 'Room 102',
        'summons_status' => SummonsStatus::Sent,
        'contact_method' => 'phone_call',
        'delivery_status' => 'sent',
        'issued_by' => $ctx['admin']->id,
    ]);

    // Parent A sees ONLY own child's summons and NEVER sees internal_notes
    $this->actingAs($parentUserA)
        ->get('/guardian/summons')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/guardian-summons')
            ->has('summons', 1)
            ->where('summons.0.summons_number', 'SUM-2026-0101')
            ->where('summons.0.instructions_to_guardian', 'Please bring student notebook.')
            ->missing('summons.0.internal_notes')
        );

    // Parent A cannot acknowledge Parent B's summons (403)
    $this->actingAs($parentUserA)
        ->patch("/guardian/summons/{$summonsB->id}/acknowledge")
        ->assertForbidden();

    // Parent A acknowledges receipt of own child's summons
    $this->actingAs($parentUserA)
        ->patch("/guardian/summons/{$summonsA->id}/acknowledge")
        ->assertSessionHasNoErrors();

    expect($summonsA->fresh()?->summons_status)->toBe(SummonsStatus::Acknowledged)
        ->and($summonsA->fresh()?->acknowledged_at)->not->toBeNull();

    // Parent A requests reschedule while allowed
    $this->actingAs($parentUserA)
        ->patch("/guardian/summons/{$summonsA->id}/reschedule", ['reason' => 'Medical appointment at that hour'])
        ->assertSessionHasNoErrors();

    expect($summonsA->fresh()?->summons_status)->toBe(SummonsStatus::Rescheduled);

    // Disabling guardian_reschedule_allowed blocks further reschedule requests
    StudentAffairsSetting::current()->update(['guardian_reschedule_allowed' => false]);
    $this->actingAs($parentUserA)
        ->patch("/guardian/summons/{$summonsA->id}/reschedule", ['reason' => 'Another change'])
        ->assertForbidden();
});

test('follow-up actions, student affairs settings, operational reports CSV export, and signed certificate verification work', function (): void {
    $ctx = saTestBootstrap();

    // Follow-up action creation, overdue detection, and completion
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/follow-ups', [
            'student_id' => $ctx['student']->id,
            'title' => 'Check homework progress',
            'description' => 'Weekly check-in with homeroom teacher',
            'assigned_to_user_id' => $ctx['admin']->id,
            'due_date' => now()->subDays(2)->toDateString(),
            'priority' => 'high',
        ])
        ->assertSessionHasNoErrors();

    $followUp = FollowUpAction::query()->firstOrFail();
    expect($followUp->isOverdue())->toBeTrue();

    $this->actingAs($ctx['admin'])
        ->get('/student-affairs/follow-ups?scope=mine')
        ->assertOk();

    $this->actingAs($ctx['admin'])
        ->patch("/student-affairs/follow-ups/{$followUp->id}/complete", [
            'completion_note' => 'Reviewed progress with teacher and guardian.',
        ])
        ->assertSessionHasNoErrors();

    expect($followUp->fresh()?->status)->toBe('completed')
        ->and($followUp->fresh()?->isOverdue())->toBeFalse();

    // Settings edit & update
    $this->actingAs($ctx['admin'])->get('/student-affairs/settings')->assertOk();
    $this->actingAs($ctx['admin'])
        ->put('/student-affairs/settings', [
            'summons_approval_required' => true,
            'guardian_reschedule_allowed' => false,
            'guardian_can_submit_requests' => true,
            'default_appointment_duration_minutes' => 45,
            'overdue_grace_hours' => 48,
            'repeated_no_show_threshold' => 3,
            'restricted_incident_default' => true,
            'document_language_policy' => 'both',
        ])
        ->assertSessionHasNoErrors();

    expect(StudentAffairsSetting::current()->default_appointment_duration_minutes)->toBe(45)
        ->and(StudentAffairsSetting::current()->summons_approval_required)->toBeTrue();

    // Reports & CSV export
    $this->actingAs($ctx['admin'])->get('/student-affairs/reports')->assertOk();
    $this->actingAs($ctx['admin'])
        ->get('/student-affairs/reports/export-summons')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    // Signed certificate verification: unsigned -> 403, signed -> 200 JSON
    $certType = StudentCertificateType::query()->where('code', 'ENROLLMENT_CERTIFICATE')->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->post('/student-affairs/certificates', [
            'student_id' => $ctx['student']->id,
            'student_enrollment_id' => $ctx['enrollment']->id,
            'certificate_type_id' => $certType->id,
            'issue_immediately' => true,
        ])
        ->assertSessionHasNoErrors();

    $cert = StudentCertificate::query()->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->get("/student-affairs/certificates/verify/{$cert->id}")
        ->assertForbidden();

    $signedUrl = URL::signedRoute('student-affairs.certificates.verify', ['certificate' => $cert->id]);
    $this->actingAs($ctx['admin'])
        ->get($signedUrl)
        ->assertOk()
        ->assertJsonPath('verified', true)
        ->assertJsonPath('certificate_number', $cert->certificate_number);
});
