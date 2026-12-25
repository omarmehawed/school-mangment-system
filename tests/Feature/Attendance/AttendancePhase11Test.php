<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\HandoverStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Enums\SupervisionReason;
use App\Modules\Attendance\Jobs\AutoLockAttendanceSessionsJob;
use App\Modules\Attendance\Models\AttendanceDailySummary;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AuthorizedPickup;
use App\Modules\Attendance\Services\AttendanceCorrectionService;
use App\Modules\Attendance\Services\AttendanceFollowUpService;
use App\Modules\Attendance\Services\AttendancePolicyResolver;
use App\Modules\Attendance\Services\AttendanceRegisterService;
use App\Modules\Attendance\Services\AttendanceSummaryService;
use App\Modules\Attendance\Services\EarlyDepartureService;
use App\Modules\Attendance\Services\ExcuseService;
use App\Modules\Attendance\Services\FloorSupervisionService;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Enums\AttendanceMode;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\AttendancePolicy;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\StudentAffairs\Models\FollowUpAction;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function setupAttendanceFixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $school = SchoolProfile::query()->create([
        'name_en' => 'Al-Noor School',
        'name_ar' => 'مدرسة النور',
        'code' => 'NOOR-ATT',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN',
        'is_default' => true,
        'status' => 'active',
    ]);

    SchoolSchedule::query()->create([
        'school_profile_id' => $school->id,
        'branch_id' => $branch->id,
        'working_days' => [0, 1, 2, 3, 4], // Sun-Thu
        'opening_time' => '07:30',
        'closing_time' => '14:30',
    ]);

    $policy = AttendancePolicy::query()->create([
        'school_profile_id' => $school->id,
        'branch_id' => $branch->id,
        'name_en' => 'Main Branch Policy',
        'name_ar' => 'سياسة الفرع الرئيسي',
        'mode' => AttendanceMode::Daily,
        'register_default_mode' => 'prefill_present',
        'grace_period_minutes' => 10,
        'late_threshold_minutes' => 15,
        'repeated_late_alert_count' => 3,
        'excuse_required' => true,
        'parent_excuse_allowed' => true,
        'parent_early_departure_allowed' => true,
        'approval_required' => false,
        'auto_lock_after_minutes' => 60,
        'missing_attendance_alert_minutes' => 60,
        'auto_mark_missing_as_absent' => false,
        'repeated_absence_threshold' => 5,
        'repeated_absence_window_days' => 30,
        'consecutive_absence_followup_threshold' => 3,
        'guardian_notification_enabled' => true,
        'guardian_daily_digest_enabled' => true,
        'floor_supervisor_handover_required' => false,
        'effective_from' => '2026-01-01',
        'status' => 'active',
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => '2026-27',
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
        'status' => RecordStatus::Active,
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 4',
        'name_ar' => 'الصف الرابع',
        'code' => 'G4',
        'display_order' => 4,
        'default_capacity' => 30,
        'status' => RecordStatus::Active,
    ]);

    $class = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'name_en' => '4-A',
        'name_ar' => '4-أ',
        'code' => 'G4A',
        'section_name' => 'A',
        'capacity' => 25,
        'status' => RecordStatus::Active,
    ]);

    $student1 = Student::query()->create([
        'student_number' => 'STU-ATT-001',
        'first_name' => 'Omar',
        'father_full_name' => 'Hassan Ali',
        'status' => 'active',
    ]);

    $student2 = Student::query()->create([
        'student_number' => 'STU-ATT-002',
        'first_name' => 'Salma',
        'father_full_name' => 'Khaled Noor',
        'status' => 'active',
    ]);

    $unenrolledStudent = Student::query()->create([
        'student_number' => 'STU-ATT-999',
        'first_name' => 'Outsider',
        'father_full_name' => 'Not Enrolled',
        'status' => 'active',
    ]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-ATT-001',
        'student_id' => $student1->id,
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $class->id,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-ATT-002',
        'student_id' => $student2->id,
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $class->id,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $guardianUser = User::factory()->create(['email_verified_at' => now()]);
    $guardianUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $guardianUser->id,
        'first_name' => 'Hassan',
        'last_name' => 'Ali',
        'primary_phone' => '01000000001',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student1->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_pick_up' => true,
        'can_receive_school_communications' => true,
    ]);

    return compact(
        'admin',
        'school',
        'branch',
        'policy',
        'year',
        'class',
        'student1',
        'student2',
        'unenrolledStudent',
        'guardianUser',
        'guardian',
    );
}

test('enforces enrollment validation, computes not-recorded vs absent, evaluates late grace, and preserves original status on excuse approval', function (): void {
    $f = setupAttendanceFixture();
    $register = app(AttendanceRegisterService::class);
    $excuseService = app(ExcuseService::class);

    // 2026-12-22 is Tuesday (working day)
    $session = $register->openOrFindSession($f['class'], '2026-12-22', SessionType::Daily, $f['admin']);

    // Reject non-enrolled student
    expect(fn () => $register->saveRecords($session, [
        ['student_id' => $f['unenrolledStudent']->id, 'recorded_status' => 'present'],
    ], $f['admin']))->toThrow(ValidationException::class);

    // Record only student1 as absent (student2 stays NOT RECORDED — never auto-absent)
    $register->saveRecords($session, [
        ['student_id' => $f['student1']->id, 'recorded_status' => 'absent'],
    ], $f['admin']);

    $summary = AttendanceDailySummary::query()->where('school_class_id', $f['class']->id)->whereDate('summary_date', '2026-12-22')->firstOrFail();
    expect($summary->expected)->toBe(2);
    expect($summary->absent)->toBe(1);
    expect($summary->not_recorded)->toBe(1);

    // Late arrival within 10m grace (07:38 vs 07:30 opening) -> stored as present
    $register->saveRecords($session, [
        ['student_id' => $f['student2']->id, 'recorded_status' => 'late', 'arrival_time' => '07:38'],
    ], $f['admin']);
    $rec2 = AttendanceRecord::query()->where('attendance_session_id', $session->id)->where('student_id', $f['student2']->id)->firstOrFail();
    expect($rec2->recorded_status)->toBe(RecordedStatus::Present);

    // Late arrival beyond grace (07:50 vs 07:30 -> 20m delay) -> stored as late
    $register->saveRecords($session, [
        ['student_id' => $f['student2']->id, 'recorded_status' => 'late', 'arrival_time' => '07:50'],
    ], $f['admin']);
    $rec2->refresh();
    expect($rec2->recorded_status)->toBe(RecordedStatus::Late);
    expect($rec2->delay_minutes)->toBe(20);

    // Submit & submit notifications to guardian
    $register->submitSession($session, $f['admin']);
    expect($f['guardianUser']->fresh()->notifications()->count())->toBe(1);

    // Excuse approval changes EFFECTIVE status to excused while keeping recorded_status = absent
    $rec1 = AttendanceRecord::query()->where('attendance_session_id', $session->id)->where('student_id', $f['student1']->id)->firstOrFail();
    $excuse = $excuseService->submit($rec1, $f['guardianUser'], 'Medical appointment', null, true);
    $excuseService->review($excuse, $f['admin'], ExcuseStatus::Approved, 'Doctor note verified');

    $rec1->refresh();
    expect($rec1->recorded_status)->toBe(RecordedStatus::Absent);
    expect($rec1->effective_status)->toBe('excused');

    $summary->refresh();
    expect($summary->excused)->toBe(1);
    expect($summary->absent)->toBe(0);
});

test('enforces daily-only mode, holiday blocking, auto-lock idempotency, reopen reason, and locked correction audit', function (): void {
    $f = setupAttendanceFixture();
    $register = app(AttendanceRegisterService::class);
    $correctionService = app(AttendanceCorrectionService::class);

    // Daily-only policy rejects period session
    expect(fn () => $register->openOrFindSession($f['class'], '2026-12-22', SessionType::Period, $f['admin']))
        ->toThrow(ValidationException::class);

    // Non-working day (Friday 2026-12-25) blocked without override reason
    expect(fn () => $register->openOrFindSession($f['class'], '2026-12-25', SessionType::Daily, $f['admin']))
        ->toThrow(ValidationException::class);

    // Holiday event blocked without override reason
    SchoolCalendarEvent::query()->create([
        'school_profile_id' => $f['school']->id,
        'branch_id' => $f['branch']->id,
        'name_en' => 'National Holiday',
        'name_ar' => 'إجازة رسمية',
        'event_type' => 'official_holiday',
        'start_date' => '2026-12-23',
        'end_date' => '2026-12-23',
        'status' => 'active',
    ]);
    expect(fn () => $register->openOrFindSession($f['class'], '2026-12-23', SessionType::Daily, $f['admin']))
        ->toThrow(ValidationException::class);

    // With override permission + reason -> allowed
    $session = $register->openOrFindSession($f['class'], '2026-12-23', SessionType::Daily, $f['admin'], null, null, 'Make-up exam day');
    $register->saveRecords($session, [['student_id' => $f['student1']->id, 'recorded_status' => 'absent']], $f['admin']);
    $register->submitSession($session, $f['admin']);

    // Simulate past auto-lock deadline (policy = 60m)
    $session->update(['submitted_at' => now()->subMinutes(90)]);
    $job = new AutoLockAttendanceSessionsJob;
    $lockedFirst = $job->handle(app(AttendancePolicyResolver::class), $register);
    $lockedSecond = $job->handle(app(AttendancePolicyResolver::class), $register);
    expect($lockedFirst)->toBe(1);
    expect($lockedSecond)->toBe(0); // idempotent
    expect($session->fresh()->status)->toBe(SessionStatus::Locked);

    // Locked session rejects direct edit -> requires Correction Request
    expect(fn () => $register->saveRecords($session->fresh(), [['student_id' => $f['student1']->id, 'recorded_status' => 'present']], $f['admin']))
        ->toThrow(ValidationException::class);

    $corr = $correctionService->requestCorrection($session->fresh(), $f['student1']->id, ['recorded_status' => 'present'], 'Student was in nurse room', $f['admin']);
    $correctionService->reviewCorrection($corr, $f['admin'], CorrectionStatus::Approved, 'Verified');

    $rec = AttendanceRecord::query()->where('attendance_session_id', $session->id)->where('student_id', $f['student1']->id)->firstOrFail();
    expect($rec->recorded_status)->toBe(RecordedStatus::Present);

    // Reopen requires mandatory reason & records append-only reopen history
    $reopened = $register->reopenSession($session->fresh(), $f['admin'], 'Late transfer enrollment sync');
    expect($reopened->status)->toBe(SessionStatus::Open);
    expect($reopened->reopen_count)->toBe(1);
    expect($reopened->reopens()->count())->toBe(1);
});

test('enforces 3-step early departure, pickup verification, supervision handover, idempotent absence follow-ups, day close, and global search scope', function (): void {
    $f = setupAttendanceFixture();
    $earlyDep = app(EarlyDepartureService::class);
    $supervision = app(FloorSupervisionService::class);
    $followUp = app(AttendanceFollowUpService::class);
    $register = app(AttendanceRegisterService::class);
    $summaryService = app(AttendanceSummaryService::class);

    // 1. Early Departure 3-step integrity
    $req = $earlyDep->createRequest($f['student1'], $f['guardianUser'], '2026-12-22', '11:30', 'Dentist', true);
    expect($req->status)->toBe(EarlyDepartureStatus::Requested);

    // Cannot record exit before approval
    expect(fn () => $earlyDep->recordExit($req, $f['admin'], null, $f['guardian']->id, 'Hassan Ali', true))
        ->toThrow(ValidationException::class);

    $req = $earlyDep->decide($req, $f['admin'], EarlyDepartureStatus::Approved, 'Approved');

    // Unauthorized receiver without override reason -> blocked
    expect(fn () => $earlyDep->recordExit($req, $f['admin'], null, null, 'Unknown Uncle', true, null, null))
        ->toThrow(ValidationException::class);

    // Authorized pickup succeeds and marks completed + updates summary left_early
    $pickup = AuthorizedPickup::query()->create([
        'student_id' => $f['student1']->id,
        'full_name' => 'Uncle Tarek',
        'relationship' => 'Uncle',
        'phone' => '01099999999',
        'national_id' => '29901011234567',
        'is_active' => true,
        'is_verified' => true,
    ]);
    $exit = $earlyDep->recordExit($req, $f['admin'], $pickup->id, null, 'Uncle Tarek', true);
    expect($exit->id)->toBeGreaterThan(0);
    expect($req->fresh()->status)->toBe(EarlyDepartureStatus::Completed);

    $sum = AttendanceDailySummary::query()->where('school_class_id', $f['class']->id)->whereDate('summary_date', '2026-12-22')->firstOrFail();
    expect($sum->left_early)->toBe(1);

    // 2. Floor supervision + register handover return reopens session
    $sup = $supervision->startSupervision($f['class'], $f['admin'], '2026-12-22', SupervisionReason::TeacherAbsent);
    $sup = $supervision->handOverSupervision($sup, $f['admin']->id, 'Substitute arrived');
    expect($sup->ended_at)->not->toBeNull();

    $sess = $register->openOrFindSession($f['class'], '2026-12-22', SessionType::Daily, $f['admin']);
    $register->saveRecords($sess, [['student_id' => $f['student1']->id, 'recorded_status' => 'absent']], $f['admin']);
    $register->submitSession($sess, $f['admin']);

    $ho = $supervision->handOverRegister($sess->fresh(), $f['admin']);
    $ho = $supervision->returnHandover($ho, $f['admin'], 'Missing student2');
    expect($ho->status)->toBe(HandoverStatus::Returned);
    expect($sess->fresh()->status)->toBe(SessionStatus::Open);

    // 3. Absence Follow-Up automation (3 consecutive unexcused absences -> 1 idempotent FollowUpAction)
    foreach (['2026-12-20', '2026-12-21'] as $d) {
        $s = $register->openOrFindSession($f['class'], $d, SessionType::Daily, $f['admin']);
        $register->saveRecords($s, [['student_id' => $f['student1']->id, 'recorded_status' => 'absent']], $f['admin']);
    }
    $task1 = $followUp->evaluateStudent($f['student1']->id, $f['branch']->id, '2026-12-22', $f['admin']->id);
    $task2 = $followUp->evaluateStudent($f['student1']->id, $f['branch']->id, '2026-12-22', $f['admin']->id);
    expect($task1)->not->toBeNull();
    expect($task2?->id)->toBe($task1?->id); // idempotent
    expect(FollowUpAction::query()->where('student_id', $f['student1']->id)->count())->toBe(1);

    // 4. Day closing flags missing registers without converting missing students to absent
    $close = $summaryService->closeDayForBranch($f['branch']->id, '2026-12-24', $f['admin']);
    expect($close['closed_classes'])->toBe(1);
    expect($close['missing_registers'])->toHaveCount(1);

    // 5. Global Search scope & HTTP smoke checks
    $this->actingAs($f['admin'])->getJson('/global-search?q=Omar')->assertOk()->assertJsonCount(1, 'students');
    $this->actingAs($f['guardianUser'])->getJson('/global-search?q=Omar')->assertForbidden();
    $this->actingAs($f['admin'])->get('/attendance')->assertOk();
    $this->actingAs($f['guardianUser'])->get('/guardian/attendance')->assertOk();
    // Guardian cannot view another child's attendance
    $this->actingAs($f['guardianUser'])->get("/guardian/attendance?student_id={$f['student2']->id}")->assertForbidden();
});

test('supports all 6 P1 attendance reports with CSV export, Student Profile attendance tab & pickups, and Phase 09 summons database notifications', function (): void {
    $f = setupAttendanceFixture();
    $register = app(AttendanceRegisterService::class);
    $sess = $register->openOrFindSession($f['class'], '2026-12-22', SessionType::Daily, $f['admin']);
    $register->saveRecords($sess, [['student_id' => $f['student1']->id, 'recorded_status' => 'absent']], $f['admin']);
    $register->submitSession($sess, $f['admin']);

    // All 6 P1 reports render 200 OK & CSV export returns 200
    foreach (['daily', 'monthly', 'student_history', 'late_repeated', 'excuses_departures', 'corrections'] as $type) {
        $this->actingAs($f['admin'])->get("/attendance?tab=reports&report_type={$type}&date=2026-12-22")->assertOk();
        $this->actingAs($f['admin'])->get("/attendance/reports/export?report_type={$type}&date=2026-12-22")->assertOk();
    }

    // Student Profile Attendance tab & Authorized Pickup creation
    $this->actingAs($f['admin'])->get("/students/{$f['student1']->id}")->assertOk();
    $this->actingAs($f['admin'])
        ->post("/attendance/students/{$f['student1']->id}/pickups", [
            'full_name' => 'Aunt Mona',
            'relationship' => 'Aunt',
            'phone' => '01088888888',
            'is_verified' => true,
        ])
        ->assertSessionHasNoErrors();
    expect(AuthorizedPickup::query()->where('student_id', $f['student1']->id)->where('full_name', 'Aunt Mona')->exists())->toBeTrue();

    // Phase 09 Parent Summons persists a database notification readable by the guardian
    $beforeNotifCount = $f['guardianUser']->fresh()->notifications()->count();
    $this->actingAs($f['admin'])
        ->post('/student-affairs/summons', [
            'student_id' => $f['student1']->id,
            'guardian_ids' => [$f['guardian']->id],
            'summons_reason' => 'Discuss attendance pattern',
            'scheduled_date' => '2026-12-24',
            'scheduled_time' => '10:00',
            'location' => 'Student Affairs Office',
            'contact_method' => 'in_app',
        ])
        ->assertSessionHasNoErrors();

    $guardianNotifs = $f['guardianUser']->fresh()->notifications()->get();
    expect($guardianNotifs->count())->toBe($beforeNotifCount + 1);
    expect($guardianNotifs->contains(static fn ($n): bool => ($n->data['event_type'] ?? null) === 'parent_summons.scheduled'))->toBeTrue();
});
