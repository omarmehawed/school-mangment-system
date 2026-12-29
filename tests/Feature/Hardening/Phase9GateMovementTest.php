<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\SchoolGateDevice;
use App\Modules\Attendance\Models\StudentGateMovement;
use App\Modules\Attendance\Services\GateMovementService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\AssertsQueryBudget;

uses(RefreshDatabase::class, AssertsQueryBudget::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('authenticates gate devices, deduplicates batch events, blocks cross-branch devices, blocks students/parents from writing, and computes daily exceptions (GA-1..GA-5)', function (): void {
    $school = SchoolProfile::query()->create(['code' => 'SCH-P9', 'name_en' => 'Phase 9 School', 'name_ar' => 'مدرسة المرحلة 9']);
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'code' => 'BR-P9A-'.uniqid(), 'name_en' => 'Branch A', 'name_ar' => 'فرع أ', 'is_active' => true]);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'code' => 'BR-P9B-'.uniqid(), 'name_en' => 'Branch B', 'name_ar' => 'فرع ب', 'is_active' => true]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'code' => 'AY-P9-'.uniqid(),
        'name_en' => '2026/2027', 'name_ar' => '2026/2027',
        'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create(['code' => 'STG-P9-'.uniqid(), 'name_en' => 'Primary', 'name_ar' => 'ابتدائي']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'code' => 'G4-P9-'.uniqid(), 'name_en' => 'Grade 4', 'name_ar' => 'الصف الرابع', 'sort_order' => 4]);
    $classA = SchoolClass::query()->create(['branch_id' => $branchA->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'code' => 'C4-P9-'.uniqid(), 'name_en' => '4A', 'name_ar' => '4أ', 'section_name' => 'A']);

    $admin = User::factory()->create();
    $admin->assignRole('School Administrator');

    $studentUser = User::factory()->create();
    $studentUser->assignRole('Student');
    $studentA = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'GATE-STU-1001',
        'first_name' => 'Youssef', 'last_name' => 'Gate',
        'first_name_en' => 'Youssef', 'last_name_en' => 'Gate',
        'first_name_ar' => 'يوسف', 'last_name_ar' => 'بوابة',
        'status' => 'active',
    ]);
    $enrollmentA = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P9-1', 'student_id' => $studentA->id,
        'academic_year_id' => $year->id, 'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id, 'school_class_id' => $classA->id,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01',
    ]);

    $parentUser = User::factory()->create();
    $parentUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id, 'first_name' => 'Parent', 'last_name' => 'Gate',
        'first_name_en' => 'Parent', 'last_name_en' => 'Gate',
        'first_name_ar' => 'ولي', 'last_name_ar' => 'أمر',
        'email' => $parentUser->email, 'primary_phone' => '01000000009',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $studentA->id, 'guardian_id' => $guardian->id,
        'relationship_type' => 'father', 'is_primary_contact' => true,
        'can_view_academic' => true, 'can_view_financial' => true, 'portal_access_blocked' => false,
    ]);

    $otherChild = Student::query()->create([
        'student_number' => 'GATE-STU-OTHER',
        'first_name' => 'Other', 'last_name' => 'Child',
        'first_name_en' => 'Other', 'last_name_en' => 'Child',
        'first_name_ar' => 'طالب', 'last_name_ar' => 'آخر',
        'status' => 'active',
    ]);

    // Register Branch A device and Branch B device
    $pairA = SchoolGateDevice::generateTokenPair();
    $deviceA = SchoolGateDevice::query()->create([
        'branch_id' => $branchA->id, 'name' => 'Main Turnstile A', 'type' => 'turnstile',
        'api_token_hash' => $pairA['hash'], 'is_active' => true,
    ]);

    $pairB = SchoolGateDevice::generateTokenPair();
    SchoolGateDevice::query()->create([
        'branch_id' => $branchB->id, 'name' => 'Branch B Scanner', 'type' => 'qr_scanner',
        'api_token_hash' => $pairB['hash'], 'is_active' => true,
    ]);

    $today = now()->toDateString();

    // 1. Unauthenticated device token -> 401
    $this->postJson('/api/gate/events', [
        'events' => [[
            'card_identifier' => 'GATE-STU-1001',
            'direction' => 'in',
            'occurred_at' => "{$today} 07:45:00",
            'idempotency_key' => 'ev-unauth',
        ]],
    ], ['Authorization' => 'Bearer invalid-token'])
        ->assertUnauthorized();

    // 2. Device from Branch B trying to log Branch A student -> rejected (branch_mismatch)
    $this->postJson('/api/gate/events', [
        'events' => [[
            'card_identifier' => 'GATE-STU-1001',
            'direction' => 'in',
            'occurred_at' => "{$today} 07:45:00",
            'idempotency_key' => 'ev-branch-b-1',
        ]],
    ], ['Authorization' => 'Bearer '.$pairB['plain']])
        ->assertOk()
        ->assertJsonPath('recorded', 0)
        ->assertJsonPath('rejected.0.reason', 'branch_mismatch');

    // 3. Valid Branch A device ingests IN + duplicate IN + OUT
    $this->postJson('/api/gate/events', [
        'events' => [
            [
                'card_identifier' => 'GATE-STU-1001',
                'direction' => 'in',
                'occurred_at' => "{$today} 07:50:00",
                'idempotency_key' => 'ev-a-1',
            ],
            [
                'card_identifier' => 'GATE-STU-1001',
                'direction' => 'in',
                'occurred_at' => "{$today} 07:50:00",
                'idempotency_key' => 'ev-a-1',
            ],
            [
                'card_identifier' => 'GATE-STU-1001',
                'direction' => 'out',
                'occurred_at' => "{$today} 11:30:00",
                'idempotency_key' => 'ev-a-2',
            ],
        ],
    ], ['Authorization' => 'Bearer '.$pairA['plain']])
        ->assertOk()
        ->assertJsonPath('recorded', 2)
        ->assertJsonPath('duplicates', 1);

    expect(StudentGateMovement::query()->where('student_id', $studentA->id)->count())->toBe(2);
    expect($deviceA->fresh()->last_seen_at)->not->toBeNull();

    // 4. Student and Parent CANNOT create manual gate movements (403)
    $this->actingAs($studentUser)
        ->post('/attendance/gate-movements', ['student_id' => $studentA->id, 'direction' => 'in', 'reason' => 'Self check-in'])
        ->assertForbidden();

    $this->actingAs($parentUser)
        ->post('/attendance/gate-movements', ['student_id' => $studentA->id, 'direction' => 'in', 'reason' => 'Parent check-in'])
        ->assertForbidden();

    // 5. Authorized staff manual fallback works with reason and rejects empty reason (422)
    $this->actingAs($admin)
        ->post('/attendance/gate-movements', ['student_id' => $studentA->id, 'direction' => 'in', 'reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($admin)
        ->post('/attendance/gate-movements', ['student_id' => $studentA->id, 'direction' => 'in', 'reason' => 'Forgot RFID badge'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    // 6. Exceptions report:
    // - Initially: entered with NO lesson attendance AND exited without early departure
    $reportBefore = app(GateMovementService::class)->dailyExceptionsReport($branchA->id, $today);
    expect(array_column($reportBefore['entered_no_lesson_attendance'], 'student_id'))->toContain($studentA->id);
    expect(array_column($reportBefore['exited_without_early_departure'], 'student_id'))->toContain($studentA->id);

    // - Now mark student ABSENT in a lesson session -> moves to entered_marked_absent!
    $session = AttendanceSession::query()->create([
        'branch_id' => $branchA->id, 'academic_year_id' => $year->id,
        'school_class_id' => $classA->id, 'session_date' => $today,
        'session_type' => SessionType::cases()[0], 'status' => SessionStatus::Submitted,
    ]);
    AttendanceRecord::query()->create([
        'attendance_session_id' => $session->id,
        'student_id' => $studentA->id,
        'student_enrollment_id' => $enrollmentA->id,
        'recorded_status' => RecordedStatus::Absent,
    ]);

    $reportAfter = app(GateMovementService::class)->dailyExceptionsReport($branchA->id, $today);
    expect(array_column($reportAfter['entered_no_lesson_attendance'], 'student_id'))->not->toContain($studentA->id);
    expect(array_column($reportAfter['entered_marked_absent'], 'student_id'))->toContain($studentA->id);

    // 7. Read-only views & Parent child_id tampering protection + Query Budget
    $this->actingAs($studentUser)
        ->get('/portal/student/gate-movements')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('portals/student/gate-movements')->where('movements.total', 3));

    $this->actingAs($parentUser)
        ->get('/portal/parent/gate-movements?child_id='.$studentA->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('portals/parent/gate-movements')->where('movements.total', 3));

    $this->actingAs($parentUser)
        ->get('/portal/parent/gate-movements?child_id='.$otherChild->id)
        ->assertForbidden();

    $this->assertQueryCountLessThan(40, function () use ($admin, $branchA, $today): void {
        $this->actingAs($admin)
            ->get("/attendance/gate-movements?branch_id={$branchA->id}&date={$today}")
            ->assertOk();
    }, 'Staff daily gate movements log');
});
