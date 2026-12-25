<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Enums\SubjectType;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\AcademicDepartmentHead;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Timetable\Enums\EntryType;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableChangeRequest;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableEntryTeacher;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\TimetablePublishingService;
use App\Modules\Timetable\Services\TimetableQueryService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function setupTimetableFixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $school = SchoolProfile::query()->create([
        'name_en' => 'Al-Noor School',
        'name_ar' => 'مدرسة النور',
        'code' => 'NOOR-1',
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
        'working_days' => [0], // Single working day (Sunday) for concise completeness tests
        'opening_time' => '07:00',
        'closing_time' => '15:00',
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

    $roomA = Classroom::query()->create([
        'branch_id' => $branch->id,
        'name' => 'Room 101',
        'code' => 'R101',
        'room_type' => ClassroomType::Standard,
        'capacity' => 30,
        'status' => RecordStatus::Active,
    ]);

    $roomB = Classroom::query()->create([
        'branch_id' => $branch->id,
        'name' => 'Room 102',
        'code' => 'R102',
        'room_type' => ClassroomType::Standard,
        'capacity' => 30,
        'status' => RecordStatus::Active,
    ]);

    $classA = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'classroom_id' => $roomA->id,
        'name_en' => '4-A',
        'name_ar' => '4-أ',
        'code' => 'G4A',
        'section_name' => 'A',
        'capacity' => 25,
        'status' => RecordStatus::Active,
    ]);

    $classB = SchoolClass::query()->create([
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'classroom_id' => $roomB->id,
        'name_en' => '4-B',
        'name_ar' => '4-ب',
        'code' => 'G4B',
        'section_name' => 'B',
        'capacity' => 25,
        'status' => RecordStatus::Active,
    ]);

    $arabicDept = AcademicDepartment::query()->create([
        'name_en' => 'Arabic Department',
        'name_ar' => 'قسم اللغة العربية',
        'code' => 'ARB-DEPT',
        'status' => RecordStatus::Active,
    ]);

    $langDept = AcademicDepartment::query()->create([
        'name_en' => 'Languages Department',
        'name_ar' => 'قسم اللغات',
        'code' => 'LNG-DEPT',
        'status' => RecordStatus::Active,
    ]);

    $arabic = Subject::query()->create([
        'name_en' => 'Arabic',
        'name_ar' => 'اللغة العربية',
        'code' => 'ARB',
        'academic_department_id' => $arabicDept->id,
        'subject_type' => SubjectType::Core,
        'status' => RecordStatus::Active,
    ]);

    $english = Subject::query()->create([
        'name_en' => 'English',
        'name_ar' => 'اللغة الإنجليزية',
        'code' => 'ENG',
        'academic_department_id' => $langDept->id,
        'subject_type' => SubjectType::Core,
        'status' => RecordStatus::Active,
    ]);

    $arabicHeadUser = User::factory()->create(['email_verified_at' => now()]);
    $arabicHeadUser->assignRole('Department Head');
    $arabicStaff = StaffProfile::query()->create([
        'user_id' => $arabicHeadUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-ARB',
        'first_name_en' => 'Mr.',
        'last_name_en' => 'Mohamed',
        'first_name_ar' => 'أ.',
        'last_name_ar' => 'محمد',
        'staff_type' => 'teacher',
        'status' => 'active',
        'hire_date' => '2025-09-01',
    ]);
    $arabicTeacher = TeacherProfile::query()->create([
        'staff_profile_id' => $arabicStaff->id,
        'academic_department_id' => $arabicDept->id,
        'teacher_code' => 'T-ARB',
        'profile_status' => 'active',
        'years_of_experience' => 5,
    ]);
    AcademicDepartmentHead::query()->create([
        'academic_department_id' => $arabicDept->id,
        'teacher_profile_id' => $arabicTeacher->id,
        'started_at' => '2025-09-01',
        'is_active' => true,
    ]);

    $langHeadUser = User::factory()->create(['email_verified_at' => now()]);
    $langHeadUser->assignRole('Department Head');
    $langStaff = StaffProfile::query()->create([
        'user_id' => $langHeadUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-LNG',
        'first_name_en' => 'Ms.',
        'last_name_en' => 'Noha',
        'first_name_ar' => 'أ.',
        'last_name_ar' => 'نهى',
        'staff_type' => 'teacher',
        'status' => 'active',
        'hire_date' => '2025-09-01',
    ]);
    $langTeacher = TeacherProfile::query()->create([
        'staff_profile_id' => $langStaff->id,
        'academic_department_id' => $langDept->id,
        'teacher_code' => 'T-LNG',
        'profile_status' => 'active',
        'years_of_experience' => 4,
    ]);
    AcademicDepartmentHead::query()->create([
        'academic_department_id' => $langDept->id,
        'teacher_profile_id' => $langTeacher->id,
        'started_at' => '2025-09-01',
        'is_active' => true,
    ]);

    $template = TimetableTemplate::query()->create([
        'branch_id' => $branch->id,
        'name_en' => 'Morning',
        'name_ar' => 'صباحي',
        'code' => 'MORN',
        'status' => 'active',
    ]);

    $p1 = TimetableTemplatePeriod::query()->create([
        'timetable_template_id' => $template->id,
        'period_name_en' => 'First Period',
        'period_name_ar' => 'الحصة الأولى',
        'period_number' => 1,
        'start_time' => '07:45',
        'end_time' => '08:30',
        'period_type' => PeriodType::Teaching,
        'display_order' => 1,
        'status' => 'active',
    ]);

    $p2 = TimetableTemplatePeriod::query()->create([
        'timetable_template_id' => $template->id,
        'period_name_en' => 'Second Period',
        'period_name_ar' => 'الحصة الثانية',
        'period_number' => 2,
        'start_time' => '08:30',
        'end_time' => '09:15',
        'period_type' => PeriodType::Teaching,
        'display_order' => 2,
        'status' => 'active',
    ]);

    $version = TimetableVersion::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'timetable_template_id' => $template->id,
        'version_number' => 1,
        'name_en' => 'Draft v1',
        'name_ar' => 'مسودة 1',
        'status' => TimetableVersionStatus::Draft,
    ]);

    return compact(
        'admin',
        'branch',
        'year',
        'roomA',
        'roomB',
        'classA',
        'classB',
        'arabicDept',
        'langDept',
        'arabic',
        'english',
        'arabicHeadUser',
        'arabicTeacher',
        'langHeadUser',
        'langTeacher',
        'template',
        'p1',
        'p2',
        'version',
    );
}

test('blocks real-time teacher double-booking across classes in the same period', function (): void {
    $f = setupTimetableFixture();

    // Assign Mr. Mohamed to 4-A Sunday Period 1
    $this->actingAs($f['admin'])
        ->post("/timetable/versions/{$f['version']->id}/entries", [
            'school_class_id' => $f['classA']->id,
            'day_of_week' => 0,
            'timetable_template_period_id' => $f['p1']->id,
            'entry_type' => EntryType::Teaching->value,
            'subject_id' => $f['arabic']->id,
            'teacher_profile_ids' => [$f['arabicTeacher']->id],
            'classroom_id' => $f['roomA']->id,
        ])
        ->assertSessionHasNoErrors();

    // Attempt to assign Mr. Mohamed to 4-B at the exact same Sunday Period 1 -> blocked with conflict
    $this->actingAs($f['admin'])
        ->post("/timetable/versions/{$f['version']->id}/entries", [
            'school_class_id' => $f['classB']->id,
            'day_of_week' => 0,
            'timetable_template_period_id' => $f['p1']->id,
            'entry_type' => EntryType::Teaching->value,
            'subject_id' => $f['arabic']->id,
            'teacher_profile_ids' => [$f['arabicTeacher']->id],
            'classroom_id' => $f['roomB']->id,
        ])
        ->assertSessionHasErrors('conflict');

    expect(TimetableEntry::query()->where('school_class_id', $f['classB']->id)->count())->toBe(0);
});

test('enforces academic department head ownership and inter-department change request workflow', function (): void {
    $f = setupTimetableFixture();

    // Head of Arabic Department schedules Arabic in 4-A Period 1 -> Allowed
    $this->actingAs($f['arabicHeadUser'])
        ->post("/timetable/versions/{$f['version']->id}/entries", [
            'school_class_id' => $f['classA']->id,
            'day_of_week' => 0,
            'timetable_template_period_id' => $f['p1']->id,
            'entry_type' => EntryType::Teaching->value,
            'subject_id' => $f['arabic']->id,
            'teacher_profile_ids' => [$f['arabicTeacher']->id],
            'classroom_id' => $f['roomA']->id,
        ])
        ->assertSessionHasNoErrors();

    $entry = TimetableEntry::query()->firstOrFail();

    // Head of Languages Department tries to delete Arabic Dept's entry -> 403 Forbidden
    $this->actingAs($f['langHeadUser'])
        ->delete("/timetable/entries/{$entry->id}")
        ->assertForbidden();

    // Head of Languages Department submits a Schedule Change Request -> Allowed
    $this->actingAs($f['langHeadUser'])
        ->post("/timetable/entries/{$entry->id}/change-requests", [
            'reason' => 'Need Period 1 for English teacher availability',
        ])
        ->assertSessionHasNoErrors();

    $req = TimetableChangeRequest::query()->firstOrFail();
    expect($req->target_department_id)->toBe($f['arabicDept']->id);

    // Head of Arabic Department approves and releases the slot -> Entry deleted
    $this->actingAs($f['arabicHeadUser'])
        ->patch("/timetable/change-requests/{$req->id}", [
            'status' => 'approved',
            'release_entry' => true,
        ])
        ->assertSessionHasNoErrors();

    expect(TimetableEntry::query()->find($entry->id))->toBeNull();
});

test('strictly blocks publishing incomplete timetables and locks template once published', function (): void {
    $f = setupTimetableFixture();
    $publisher = app(TimetablePublishingService::class);

    // Only fill 1 of 4 required cells (2 classes × 1 day × 2 periods = 4 cells)
    $e1 = TimetableEntry::query()->create([
        'timetable_version_id' => $f['version']->id,
        'school_class_id' => $f['classA']->id,
        'day_of_week' => 0,
        'timetable_template_period_id' => $f['p1']->id,
        'subject_id' => $f['arabic']->id,
        'academic_department_id' => $f['arabicDept']->id,
        'classroom_id' => $f['roomA']->id,
        'entry_type' => EntryType::Teaching,
    ]);
    TimetableEntryTeacher::query()->create([
        'timetable_entry_id' => $e1->id,
        'teacher_profile_id' => $f['arabicTeacher']->id,
        'role' => 'primary',
    ]);

    // Attempting to publish with 3 empty cells MUST throw ValidationException
    expect(fn () => $publisher->publishVersion($f['version'], $f['admin']))
        ->toThrow(ValidationException::class);

    // Fill the remaining 3 cells cleanly (no conflicts)
    $remaining = [
        [$f['classA']->id, $f['p2']->id, $f['arabic']->id, $f['arabicDept']->id, $f['arabicTeacher']->id, $f['roomA']->id],
        [$f['classB']->id, $f['p1']->id, $f['english']->id, $f['langDept']->id, $f['langTeacher']->id, $f['roomB']->id],
        [$f['classB']->id, $f['p2']->id, $f['english']->id, $f['langDept']->id, $f['langTeacher']->id, $f['roomB']->id],
    ];
    foreach ($remaining as [$cid, $pid, $sid, $did, $tid, $rid]) {
        $e = TimetableEntry::query()->create([
            'timetable_version_id' => $f['version']->id,
            'school_class_id' => $cid,
            'day_of_week' => 0,
            'timetable_template_period_id' => $pid,
            'subject_id' => $sid,
            'academic_department_id' => $did,
            'classroom_id' => $rid,
            'entry_type' => EntryType::Teaching,
        ]);
        TimetableEntryTeacher::query()->create([
            'timetable_entry_id' => $e->id,
            'teacher_profile_id' => $tid,
            'role' => 'primary',
        ]);
    }

    // Now 100% complete -> publish succeeds!
    $published = $publisher->publishVersion($f['version'], $f['admin']);
    expect($published->status)->toBe(TimetableVersionStatus::Published);

    // Template is now locked against retroactive timing edits
    expect($f['template']->fresh()->isLockedByPublishedVersion())->toBeTrue();

    // Consecutive identical periods (P1 + P2 Arabic for Mr. Mohamed in 4-A) merge visually in Teacher view while staying 2 DB rows
    $teacherProjection = app(TimetableQueryService::class)->forTeacher($published, $f['arabicTeacher']->id);
    expect($teacherProjection['total_sessions'])->toBe(2);
    expect($teacherProjection['merged_by_day'][0])->toHaveCount(1);
    expect($teacherProjection['merged_by_day'][0][0]['span'])->toBe(2);
    expect($teacherProjection['merged_by_day'][0][0]['start_time'])->toBe('07:45');
    expect($teacherProjection['merged_by_day'][0][0]['end_time'])->toBe('09:15');
});

test('all timetable workspace and portal GET pages render 200 OK', function (): void {
    $f = setupTimetableFixture();

    foreach ([
        '/timetable',
        '/timetable/basic-timings',
        '/timetable/class-planning',
        '/timetable/class-planning?tab=teacher-allocation',
        '/timetable/builder',
        '/timetable/publishing',
        '/timetable/views',
        '/timetable/views?mode=teacher',
        '/timetable/views?mode=classroom',
        '/timetable/views?mode=availability',
        '/timetable/views?mode=daily',
        '/timetable/history',
        '/timetable/my',
        '/timetable/student',
    ] as $url) {
        $this->actingAs($f['admin'])->get($url)->assertOk();
    }

    // Student portal with active enrollment queries enrollment_status cleanly and never exposes draft versions
    $studentUser = User::factory()->create(['email_verified_at' => now()]);
    $studentUser->assignRole('Student');
    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'STU-TT-001',
        'first_name' => 'Ali',
        'father_full_name' => 'Karim',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-TT-001',
        'student_id' => $student->id,
        'branch_id' => $f['branch']->id,
        'academic_year_id' => $f['year']->id,
        'grade_level_id' => $f['classA']->grade_level_id,
        'school_class_id' => $f['classA']->id,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);
    $this->actingAs($studentUser)->get('/timetable/student')->assertOk();
});
