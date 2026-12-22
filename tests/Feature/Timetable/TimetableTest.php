<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\OfferingType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherAvailabilityRule;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Timetable\Enums\DeliveryMode;
use App\Modules\Timetable\Enums\ExceptionType;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Enums\TeachingAssignmentRole;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableException;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetableConflictDetector;
use App\Modules\Timetable\Services\TimetableGeneratorService;
use App\Modules\Timetable\Services\TimetablePublishingService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function timetableTestBootstrap(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $admin = User::factory()->create(['username' => 'tt_admin', 'status' => AccountStatus::Active]);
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

    SchoolSchedule::query()->create([
        'school_profile_id' => $school->id,
        'branch_id' => $branchA->id,
        'working_days' => [0, 1, 2, 3, 4], // Sun..Thu
        'opening_time' => '07:30:00',
        'closing_time' => '14:30:00',
    ]);

    SchoolSchedule::query()->create([
        'school_profile_id' => $school->id,
        'branch_id' => $branchB->id,
        'working_days' => [0, 1, 2, 3, 4],
        'opening_time' => '07:30:00',
        'closing_time' => '14:30:00',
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
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 1', 'name_ar' => 'الصف الأول', 'code' => 'G1', 'display_order' => 1, 'default_capacity' => 25, 'status' => 'active']);

    $classA = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'G1-A',
        'name_ar' => 'أول أ',
        'code' => 'G1-A',
        'section_name' => 'A',
        'capacity' => 25,
        'status' => 'active',
    ]);

    $classB = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchB->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'North G1-A',
        'name_ar' => 'شمال أول أ',
        'code' => 'NG1-A',
        'section_name' => 'A',
        'capacity' => 25,
        'status' => 'active',
    ]);

    $subjectMath = Subject::query()->create([
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MATH',
        'status' => RecordStatus::Active,
    ]);

    $offeringA = SubjectOffering::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'subject_id' => $subjectMath->id,
        'offering_type' => OfferingType::Required,
        'display_order' => 1,
        'status' => RecordStatus::Active,
    ]);

    $offeringB = SubjectOffering::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branchB->id,
        'grade_level_id' => $grade->id,
        'subject_id' => $subjectMath->id,
        'offering_type' => OfferingType::Required,
        'display_order' => 1,
        'status' => RecordStatus::Active,
    ]);

    $roomA = Classroom::query()->create([
        'branch_id' => $branchA->id,
        'name' => 'Room 101',
        'code' => 'R101',
        'room_type' => ClassroomType::Standard,
        'capacity' => 30,
        'status' => RecordStatus::Active,
    ]);

    $roomSmall = Classroom::query()->create([
        'branch_id' => $branchA->id,
        'name' => 'Tiny Room',
        'code' => 'RSMALL',
        'room_type' => ClassroomType::Standard,
        'capacity' => 1,
        'status' => RecordStatus::Active,
    ]);

    $roomB = Classroom::query()->create([
        'branch_id' => $branchB->id,
        'name' => 'North Room 201',
        'code' => 'NR201',
        'room_type' => ClassroomType::Standard,
        'capacity' => 30,
        'status' => RecordStatus::Active,
    ]);

    $staff = StaffProfile::query()->create([
        'employee_number' => 'EMP-TT-001',
        'first_name_en' => 'Tarek',
        'last_name_en' => 'Mansour',
        'first_name_ar' => 'طارق',
        'last_name_ar' => 'منصور',
        'branch_id' => $branchA->id,
        'job_title_en' => 'Mathematics Teacher',
        'job_title_ar' => 'معلم رياضيات',
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2025-09-01',
        'status' => StaffStatus::Active,
    ]);

    EmployeeBranchAssignment::query()->create([
        'staff_profile_id' => $staff->id,
        'branch_id' => $branchB->id,
        'is_primary' => false,
        'effective_from' => '2025-09-01',
        'status' => 'active',
    ]);

    $teacher = TeacherProfile::query()->create([
        'staff_profile_id' => $staff->id,
        'years_of_experience' => 5,
    ]);
    $teacher->teachableSubjects()->attach($subjectMath->id, ['is_primary' => true]);

    return compact('admin', 'school', 'branchA', 'branchB', 'year', 'stage', 'grade', 'classA', 'classB', 'subjectMath', 'offeringA', 'offeringB', 'roomA', 'roomSmall', 'roomB', 'staff', 'teacher');
}

test('timetable templates, periods, requirements, and Phase 07 teaching_assignments reuse work with strict validation', function (): void {
    $ctx = timetableTestBootstrap();

    // Create template
    $this->actingAs($ctx['admin'])
        ->post('/timetable/templates', [
            'branch_id' => $ctx['branchA']->id,
            'name_en' => 'Morning Shift',
            'name_ar' => 'الفترة الصباحية',
            'code' => 'MORN-A',
            'shift_name' => 'Morning',
        ])
        ->assertSessionHasNoErrors();

    $tpl = TimetableTemplate::query()->firstOrFail();

    // Period outside branch operating hours (06:00 < 07:30) rejected
    $this->actingAs($ctx['admin'])
        ->post("/timetable/templates/{$tpl->id}/periods", [
            'period_name_en' => 'Early',
            'period_name_ar' => 'مبكر',
            'period_number' => 1,
            'start_time' => '06:00',
            'end_time' => '06:45',
            'period_type' => PeriodType::Teaching->value,
            'display_order' => 1,
        ])
        ->assertSessionHasErrors('start_time');

    // Valid period 1 & break
    $this->actingAs($ctx['admin'])
        ->post("/timetable/templates/{$tpl->id}/periods", [
            'period_name_en' => 'Period 1',
            'period_name_ar' => 'الحصة الأولى',
            'period_number' => 1,
            'start_time' => '08:00',
            'end_time' => '08:45',
            'period_type' => PeriodType::Teaching->value,
            'display_order' => 1,
        ])
        ->assertSessionHasNoErrors();

    // Overlapping period rejected
    $this->actingAs($ctx['admin'])
        ->post("/timetable/templates/{$tpl->id}/periods", [
            'period_name_en' => 'Overlap',
            'period_name_ar' => 'متداخلة',
            'period_number' => 2,
            'start_time' => '08:30',
            'end_time' => '09:15',
            'period_type' => PeriodType::Teaching->value,
            'display_order' => 2,
        ])
        ->assertSessionHasErrors('start_time');

    // Requirement with cross-branch offering rejected
    $this->actingAs($ctx['admin'])
        ->post('/timetable/requirements', [
            'school_class_id' => $ctx['classA']->id,
            'subject_offering_id' => $ctx['offeringB']->id,
            'weekly_periods_required' => 2,
            'delivery_mode' => DeliveryMode::InPerson->value,
        ])
        ->assertSessionHasErrors('subject_offering_id');

    // Valid requirement + duplicate rejected
    $this->actingAs($ctx['admin'])
        ->post('/timetable/requirements', [
            'school_class_id' => $ctx['classA']->id,
            'subject_offering_id' => $ctx['offeringA']->id,
            'weekly_periods_required' => 2,
            'delivery_mode' => DeliveryMode::InPerson->value,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post('/timetable/requirements', [
            'school_class_id' => $ctx['classA']->id,
            'subject_offering_id' => $ctx['offeringA']->id,
            'weekly_periods_required' => 2,
            'delivery_mode' => DeliveryMode::InPerson->value,
        ])
        ->assertSessionHasErrors('subject_offering_id');

    $req = ClassSubjectRequirement::query()->firstOrFail();

    // Teaching assignment writes into extended Phase 07 teaching_assignments table
    $this->actingAs($ctx['admin'])
        ->post('/timetable/assignments', [
            'class_subject_requirement_id' => $req->id,
            'teacher_profile_id' => $ctx['teacher']->id,
            'assignment_role' => TeachingAssignmentRole::Primary->value,
            'effective_from' => '2026-09-01',
        ])
        ->assertSessionHasNoErrors();

    $ta = TeachingAssignment::query()->firstOrFail();
    expect($ta->class_subject_requirement_id)->toBe($req->id)
        ->and($ta->school_class_id)->toBe($ctx['classA']->id)
        ->and($ta->subject_id)->toBe($ctx['subjectMath']->id)
        ->and($ta->assignment_role)->toBe(TeachingAssignmentRole::Primary);
});

test('conflict detector enforces break, availability, capacity, cross-branch teacher overlap, and travel buffer', function (): void {
    $ctx = timetableTestBootstrap();

    $tplA = TimetableTemplate::query()->create(['branch_id' => $ctx['branchA']->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'M1', 'status' => 'active']);
    $p1A = TimetableTemplatePeriod::query()->create(['timetable_template_id' => $tplA->id, 'period_name_en' => 'P1', 'period_name_ar' => 'ح1', 'period_number' => 1, 'start_time' => '08:00:00', 'end_time' => '08:45:00', 'period_type' => PeriodType::Teaching, 'display_order' => 1, 'status' => 'active']);
    $brkA = TimetableTemplatePeriod::query()->create(['timetable_template_id' => $tplA->id, 'period_name_en' => 'Break', 'period_name_ar' => 'فسحة', 'period_number' => 2, 'start_time' => '08:45:00', 'end_time' => '09:05:00', 'period_type' => PeriodType::Break, 'display_order' => 2, 'status' => 'active']);

    $tplB = TimetableTemplate::query()->create(['branch_id' => $ctx['branchB']->id, 'name_en' => 'North', 'name_ar' => 'شمال', 'code' => 'N1', 'status' => 'active']);
    $p1B = TimetableTemplatePeriod::query()->create(['timetable_template_id' => $tplB->id, 'period_name_en' => 'NP1', 'period_name_ar' => 'ش1', 'period_number' => 1, 'start_time' => '08:15:00', 'end_time' => '09:00:00', 'period_type' => PeriodType::Teaching, 'display_order' => 1, 'status' => 'active']);

    $reqA = ClassSubjectRequirement::query()->create(['school_class_id' => $ctx['classA']->id, 'subject_offering_id' => $ctx['offeringA']->id, 'weekly_periods_required' => 1, 'requires_physical_classroom' => true, 'delivery_mode' => DeliveryMode::InPerson, 'status' => 'active']);
    $reqB = ClassSubjectRequirement::query()->create(['school_class_id' => $ctx['classB']->id, 'subject_offering_id' => $ctx['offeringB']->id, 'weekly_periods_required' => 1, 'requires_physical_classroom' => true, 'delivery_mode' => DeliveryMode::InPerson, 'status' => 'active']);

    $taA = TeachingAssignment::query()->create(['class_subject_requirement_id' => $reqA->id, 'teacher_profile_id' => $ctx['teacher']->id, 'school_class_id' => $ctx['classA']->id, 'subject_id' => $ctx['subjectMath']->id, 'academic_year_id' => $ctx['year']->id, 'assignment_role' => TeachingAssignmentRole::Primary, 'is_active' => true, 'status' => 'active', 'effective_from' => '2026-09-01']);
    $taB = TeachingAssignment::query()->create(['class_subject_requirement_id' => $reqB->id, 'teacher_profile_id' => $ctx['teacher']->id, 'school_class_id' => $ctx['classB']->id, 'subject_id' => $ctx['subjectMath']->id, 'academic_year_id' => $ctx['year']->id, 'assignment_role' => TeachingAssignmentRole::Primary, 'is_active' => true, 'status' => 'active', 'effective_from' => '2026-09-01']);

    $vA = TimetableVersion::query()->create(['name' => 'Main V1', 'code' => 'MV1', 'academic_year_id' => $ctx['year']->id, 'branch_id' => $ctx['branchA']->id, 'timetable_template_id' => $tplA->id, 'version_number' => 1, 'effective_from' => '2026-09-01', 'effective_to' => '2027-06-30', 'status' => TimetableVersionStatus::Draft]);
    $vB = TimetableVersion::query()->create(['name' => 'North V1', 'code' => 'NV1', 'academic_year_id' => $ctx['year']->id, 'branch_id' => $ctx['branchB']->id, 'timetable_template_id' => $tplB->id, 'version_number' => 1, 'effective_from' => '2026-09-01', 'effective_to' => '2027-06-30', 'status' => TimetableVersionStatus::Draft]);

    $detector = app(TimetableConflictDetector::class);

    // 1. Scheduling in Break period -> hard conflict
    $resBreak = $detector->evaluateEntry($vA, $ctx['classA']->id, $reqA->id, $brkA->id, 0, $ctx['roomA']->id, [$taA->id]);
    expect(array_column($resBreak['hard'], 'code'))->toContain('non_teaching_period');

    // 2. Non-working day (Friday = 5) -> hard conflict
    $resFri = $detector->evaluateEntry($vA, $ctx['classA']->id, $reqA->id, $p1A->id, 5, $ctx['roomA']->id, [$taA->id]);
    expect(array_column($resFri['hard'], 'code'))->toContain('non_working_day');

    // 3. Real Phase 08 active student enrollment exceeds roomSmall capacity (2 > 1) -> hard conflict
    for ($i = 1; $i <= 2; $i++) {
        $st = Student::query()->create(['student_number' => "STU-CAP-{$i}", 'first_name_en' => "S{$i}", 'last_name_en' => 'Test', 'status' => StudentStatus::Active]);
        StudentEnrollment::query()->create(['student_id' => $st->id, 'academic_year_id' => $ctx['year']->id, 'branch_id' => $ctx['branchA']->id, 'grade_level_id' => $ctx['grade']->id, 'school_class_id' => $ctx['classA']->id, 'enrollment_number' => "ENR-CAP-{$i}", 'enrollment_source' => 'admission', 'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01', 'enrollment_status' => EnrollmentStatus::Active]);
    }
    $resCap = $detector->evaluateEntry($vA, $ctx['classA']->id, $reqA->id, $p1A->id, 0, $ctx['roomSmall']->id, [$taA->id]);
    expect(array_column($resCap['hard'], 'code'))->toContain('classroom_capacity_exceeded');

    // 4. Teacher explicit Unavailable rule -> hard conflict
    TeacherAvailabilityRule::query()->create(['teacher_profile_id' => $ctx['teacher']->id, 'day_of_week' => 1, 'start_time' => '08:00:00', 'end_time' => '09:00:00', 'availability_type' => AvailabilityType::Unavailable]);
    $resUnavail = $detector->evaluateEntry($vA, $ctx['classA']->id, $reqA->id, $p1A->id, 1, $ctx['roomA']->id, [$taA->id]);
    expect(array_column($resUnavail['hard'], 'code'))->toContain('teacher_unavailable');

    // 5. Cross-branch / Cross-template / Cross-published-version Teacher time-range overlap (08:00-08:45 vs 08:15-09:00)
    $this->actingAs($ctx['admin'])->post("/timetable/versions/{$vA->id}/entries", [
        'school_class_id' => $ctx['classA']->id,
        'class_subject_requirement_id' => $reqA->id,
        'timetable_template_period_id' => $p1A->id,
        'day_of_week' => 0,
        'classroom_id' => $ctx['roomA']->id,
        'teaching_assignment_ids' => [$taA->id],
    ])->assertSessionHasNoErrors();

    app(TimetablePublishingService::class)->publish($vA, $ctx['admin']);
    expect($vA->fresh()?->status)->toBe(TimetableVersionStatus::Published);

    $resCrossBranch = $detector->evaluateEntry($vB, $ctx['classB']->id, $reqB->id, $p1B->id, 0, $ctx['roomB']->id, [$taB->id]);
    expect(array_column($resCrossBranch['hard'], 'code'))->toContain('teacher_conflict');
});

test('assisted generator, versioning, supersession, immutability, temporary exceptions, and all 10 UI pages work', function (): void {
    $ctx = timetableTestBootstrap();

    $tpl = TimetableTemplate::query()->create(['branch_id' => $ctx['branchA']->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'GEN1', 'status' => 'active']);
    TimetableTemplatePeriod::query()->create(['timetable_template_id' => $tpl->id, 'period_name_en' => 'P1', 'period_name_ar' => 'ح1', 'period_number' => 1, 'start_time' => '08:00:00', 'end_time' => '08:45:00', 'period_type' => PeriodType::Teaching, 'display_order' => 1, 'status' => 'active']);
    TimetableTemplatePeriod::query()->create(['timetable_template_id' => $tpl->id, 'period_name_en' => 'P2', 'period_name_ar' => 'ح2', 'period_number' => 2, 'start_time' => '08:50:00', 'end_time' => '09:35:00', 'period_type' => PeriodType::Teaching, 'display_order' => 2, 'status' => 'active']);

    $req = ClassSubjectRequirement::query()->create(['school_class_id' => $ctx['classA']->id, 'subject_offering_id' => $ctx['offeringA']->id, 'weekly_periods_required' => 2, 'requires_physical_classroom' => true, 'delivery_mode' => DeliveryMode::InPerson, 'status' => 'active']);
    TeachingAssignment::query()->create(['class_subject_requirement_id' => $req->id, 'teacher_profile_id' => $ctx['teacher']->id, 'school_class_id' => $ctx['classA']->id, 'subject_id' => $ctx['subjectMath']->id, 'academic_year_id' => $ctx['year']->id, 'assignment_role' => TeachingAssignmentRole::Primary, 'is_active' => true, 'status' => 'active', 'effective_from' => '2026-09-01']);

    $v1 = TimetableVersion::query()->create(['name' => 'V1', 'code' => 'V1-GEN', 'academic_year_id' => $ctx['year']->id, 'branch_id' => $ctx['branchA']->id, 'timetable_template_id' => $tpl->id, 'version_number' => 1, 'effective_from' => '2026-09-01', 'effective_to' => '2027-06-30', 'status' => TimetableVersionStatus::Draft]);

    // Assisted Generator places both required periods and stays Draft (never auto-publishes)
    $report = app(TimetableGeneratorService::class)->generateDraft($v1, $ctx['admin']);
    expect($report['required_periods'])->toBe(2)
        ->and($report['scheduled_periods'])->toBe(2)
        ->and($report['unscheduled_periods'])->toBe(0)
        ->and($v1->fresh()?->status)->toBe(TimetableVersionStatus::Draft);

    // Publish V1 -> immutable afterwards
    $publisher = app(TimetablePublishingService::class);
    $publisher->publish($v1, $ctx['admin']);
    expect($v1->fresh()?->status)->toBe(TimetableVersionStatus::Published);

    $entry = TimetableEntry::query()->where('timetable_version_id', $v1->id)->firstOrFail();
    $this->actingAs($ctx['admin'])->delete("/timetable/entries/{$entry->id}")->assertSessionHasErrors('version');

    // Temporary Exception on V1 preserves recurring entry intact
    $this->actingAs($ctx['admin'])->post('/timetable/exceptions', [
        'timetable_version_id' => $v1->id,
        'timetable_entry_id' => $entry->id,
        'exception_date' => '2026-10-12',
        'exception_type' => ExceptionType::Cancelled->value,
        'reason' => 'School assembly event',
    ])->assertSessionHasNoErrors();
    expect(TimetableException::query()->count())->toBe(1)
        ->and(TimetableEntry::query()->whereKey($entry->id)->exists())->toBeTrue();

    // Clone V1 -> V2 -> Publish V2 supersedes V1 while preserving V1 history
    $v2 = $publisher->cloneToDraft($v1, $ctx['admin'], 'V2', '2026-09-01', '2027-06-30');
    $publisher->publish($v2, $ctx['admin']);
    expect($v2->fresh()?->status)->toBe(TimetableVersionStatus::Published)
        ->and($v1->fresh()?->status)->toBe(TimetableVersionStatus::Superseded);

    // All 11 Timetable Inertia pages (including dedicated /timetable/settings) render 200 OK for authorized user
    foreach (['/timetable/dashboard', '/timetable/settings', '/timetable/templates', '/timetable/requirements', '/timetable/assignments', '/timetable/versions', '/timetable/builder', '/timetable/generator', '/timetable/views', '/timetable/history', '/timetable/exceptions'] as $url) {
        $this->actingAs($ctx['admin'])->get($url)->assertOk();
    }

    // Unauthorized user gets 403
    $noPermUser = User::factory()->create(['username' => 'no_tt_perm', 'status' => AccountStatus::Active]);
    $this->actingAs($noPermUser)->get('/timetable/dashboard')->assertForbidden();
    $this->actingAs($noPermUser)->get('/timetable/settings')->assertForbidden();
});

test('unified assignment matrix upsert and real-time slot-availability endpoint work end-to-end', function (): void {
    $ctx = timetableTestBootstrap();

    // Upsert matrix cell creates both ClassSubjectRequirement and TeachingAssignment in one call
    $this->actingAs($ctx['admin'])
        ->post('/timetable/assignments/matrix-cell', [
            'school_class_id' => $ctx['classA']->id,
            'subject_offering_id' => $ctx['offeringA']->id,
            'weekly_periods_required' => 3,
            'teacher_profile_id' => $ctx['teacher']->id,
            'assignment_role' => TeachingAssignmentRole::Primary->value,
        ])
        ->assertSessionHasNoErrors();

    $req = ClassSubjectRequirement::query()->where('school_class_id', $ctx['classA']->id)->firstOrFail();
    $ta = TeachingAssignment::query()->where('class_subject_requirement_id', $req->id)->firstOrFail();
    expect($req->weekly_periods_required)->toBe(3)
        ->and($ta->teacher_profile_id)->toBe($ctx['teacher']->id);

    // Build template, period, and draft version to test real-time slot-availability
    $tpl = TimetableTemplate::query()->create(['branch_id' => $ctx['branchA']->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'SLOT1', 'status' => 'active']);
    $p1 = TimetableTemplatePeriod::query()->create(['timetable_template_id' => $tpl->id, 'period_name_en' => 'P1', 'period_name_ar' => 'ح1', 'period_number' => 1, 'start_time' => '08:00:00', 'end_time' => '08:45:00', 'period_type' => PeriodType::Teaching, 'display_order' => 1, 'status' => 'active']);
    $v1 = TimetableVersion::query()->create(['name' => 'Draft Slot', 'code' => 'SLOT-V1', 'academic_year_id' => $ctx['year']->id, 'branch_id' => $ctx['branchA']->id, 'timetable_template_id' => $tpl->id, 'version_number' => 1, 'effective_from' => '2026-09-01', 'effective_to' => '2027-06-30', 'status' => TimetableVersionStatus::Draft]);

    // Before scheduling: 3 remaining periods, teacher & room available
    $this->actingAs($ctx['admin'])
        ->getJson("/timetable/versions/{$v1->id}/slot-availability?school_class_id={$ctx['classA']->id}&day_of_week=0&timetable_template_period_id={$p1->id}")
        ->assertOk()
        ->assertJsonPath('requirements.0.remaining_periods', 3)
        ->assertJsonPath('requirements.0.teachers.0.available', true)
        ->assertJsonPath('classrooms.0.available', true);

    // Schedule P1 on Sunday -> remaining drops to 2 and slot shows conflict/busy
    $this->actingAs($ctx['admin'])->post("/timetable/versions/{$v1->id}/entries", [
        'school_class_id' => $ctx['classA']->id,
        'class_subject_requirement_id' => $req->id,
        'timetable_template_period_id' => $p1->id,
        'day_of_week' => 0,
        'classroom_id' => $ctx['roomA']->id,
        'teaching_assignment_ids' => [$ta->id],
    ])->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->getJson("/timetable/versions/{$v1->id}/slot-availability?school_class_id={$ctx['classA']->id}&day_of_week=0&timetable_template_period_id={$p1->id}")
        ->assertOk()
        ->assertJsonPath('requirements.0.remaining_periods', 2)
        ->assertJsonPath('requirements.0.teachers.0.available', false);
});
