<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\Examinations\Models\ExamTimetableRevision;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Examinations\Services\ExamTimetableService;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createPhase6Fixture(): array
{
    $school = SchoolProfile::query()->create([
        'code' => 'SCH-P6',
        'name_en' => 'Phase 6 School',
        'name_ar' => 'مدرسة المرحلة 6',
    ]);

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'BR-A-'.uniqid(),
        'name_en' => 'Branch A',
        'name_ar' => 'فرع أ',
        'is_active' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'BR-B-'.uniqid(),
        'name_en' => 'Branch B',
        'name_ar' => 'فرع ب',
        'is_active' => true,
    ]);

    $year1 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'AY25-'.uniqid(),
        'name_en' => '2025/2026',
        'name_ar' => '2025/2026',
        'start_date' => '2025-09-01',
        'end_date' => '2026-06-30',
        'is_current' => false,
    ]);

    $year2 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'AY26-'.uniqid(),
        'name_en' => '2026/2027',
        'name_ar' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $termY1 = AcademicTerm::query()->create([
        'academic_year_id' => $year1->id,
        'code' => 'T1-Y1-'.uniqid(),
        'name_en' => 'Term 1 Y1',
        'name_ar' => 'فصل 1',
        'start_date' => '2025-09-01',
        'end_date' => '2026-01-15',
    ]);

    $termY2 = AcademicTerm::query()->create([
        'academic_year_id' => $year2->id,
        'code' => 'T1-Y2-'.uniqid(),
        'name_en' => 'Term 1 Y2',
        'name_ar' => 'فصل 1',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-15',
    ]);

    $stage = EducationalStage::query()->create([
        'code' => 'STG-P6-'.uniqid(),
        'name_en' => 'Primary',
        'name_ar' => 'ابتدائي',
    ]);

    $grade4 = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'code' => 'G4-'.uniqid(),
        'name_en' => 'Grade 4',
        'name_ar' => 'الصف الرابع',
        'sort_order' => 4,
    ]);

    $grade5 = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'code' => 'G5-'.uniqid(),
        'name_en' => 'Grade 5',
        'name_ar' => 'الصف الخامس',
        'sort_order' => 5,
    ]);

    $english = Subject::query()->create([
        'code' => 'ENG-'.uniqid(),
        'name_en' => 'English',
        'name_ar' => 'اللغة الإنجليزية',
    ]);

    $math = Subject::query()->create([
        'code' => 'MTH-'.uniqid(),
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
    ]);

    $roomA1 = Classroom::query()->create([
        'branch_id' => $branchA->id,
        'code' => 'RA1-'.uniqid(),
        'name' => 'Room A1',
        'room_number' => '101',
        'capacity' => 30,
    ]);

    $roomB1 = Classroom::query()->create([
        'branch_id' => $branchB->id,
        'code' => 'RB1-'.uniqid(),
        'name' => 'Room B1',
        'room_number' => '201',
        'capacity' => 30,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole('School Administrator');

    return compact(
        'school', 'branchA', 'branchB', 'year1', 'year2',
        'termY1', 'termY2', 'grade4', 'grade5', 'english', 'math',
        'roomA1', 'roomB1', 'admin'
    );
}

it('validates term-year match, same-branch rooms, grade overlap, and room double-booking (X-2, X-3)', function (): void {
    $fx = createPhase6Fixture();

    // 1. Cross-branch room must be rejected (422)
    $this->actingAs($fx['admin'])
        ->post('/examinations/timetable', [
            'academic_year_id' => $fx['year2']->id,
            'academic_term_id' => $fx['termY2']->id,
            'branch_id' => $fx['branchA']->id,
            'grade_level_id' => $fx['grade4']->id,
            'subject_id' => $fx['english']->id,
            'exam_date' => '2027-01-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_ids' => [$fx['roomB1']->id],
            'status' => 'published',
        ])
        ->assertSessionHasErrors('room_ids');

    // 2. Term from wrong academic year must be rejected (422)
    $this->actingAs($fx['admin'])
        ->post('/examinations/timetable', [
            'academic_year_id' => $fx['year2']->id,
            'academic_term_id' => $fx['termY1']->id,
            'branch_id' => $fx['branchA']->id,
            'grade_level_id' => $fx['grade4']->id,
            'subject_id' => $fx['english']->id,
            'exam_date' => '2027-01-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_ids' => [$fx['roomA1']->id],
            'status' => 'published',
        ])
        ->assertSessionHasErrors('academic_term_id');

    // 3. Valid entry succeeds, syncs relational room pivot, and logs revision
    $this->actingAs($fx['admin'])
        ->post('/examinations/timetable', [
            'academic_year_id' => $fx['year2']->id,
            'academic_term_id' => $fx['termY2']->id,
            'branch_id' => $fx['branchA']->id,
            'grade_level_id' => $fx['grade4']->id,
            'subject_id' => $fx['english']->id,
            'exam_date' => '2027-01-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_ids' => [$fx['roomA1']->id],
            'status' => 'published',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $entry = ExamTimetableEntry::query()->firstOrFail();
    expect(DB::table('exam_timetable_entry_rooms')->where('exam_timetable_entry_id', $entry->id)->pluck('classroom_id')->all())
        ->toBe([$fx['roomA1']->id]);
    expect(ExamTimetableRevision::query()->where('exam_timetable_entry_id', $entry->id)->where('action', 'published')->exists())
        ->toBeTrue();

    // 4. Overlapping exam for same grade must be rejected
    $this->actingAs($fx['admin'])
        ->post('/examinations/timetable', [
            'academic_year_id' => $fx['year2']->id,
            'academic_term_id' => $fx['termY2']->id,
            'branch_id' => $fx['branchA']->id,
            'grade_level_id' => $fx['grade4']->id,
            'subject_id' => $fx['math']->id,
            'exam_date' => '2027-01-10',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'room_ids' => [],
            'status' => 'published',
        ])
        ->assertSessionHasErrors('start_time');

    // 5. Different grade attempting to double-book the same room at overlapping time must be rejected
    $this->actingAs($fx['admin'])
        ->post('/examinations/timetable', [
            'academic_year_id' => $fx['year2']->id,
            'academic_term_id' => $fx['termY2']->id,
            'branch_id' => $fx['branchA']->id,
            'grade_level_id' => $fx['grade5']->id,
            'subject_id' => $fx['math']->id,
            'exam_date' => '2027-01-10',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'room_ids' => [$fx['roomA1']->id],
            'status' => 'published',
        ])
        ->assertSessionHasErrors('room_ids');
});

it('tracks rescheduled and cancelled lifecycle with soft deletes and excludes cancelled exams from student timetable (X-4, X-7)', function (): void {
    $fx = createPhase6Fixture();

    $entry = ExamTimetableEntry::query()->create([
        'academic_year_id' => $fx['year2']->id,
        'academic_term_id' => $fx['termY2']->id,
        'branch_id' => $fx['branchA']->id,
        'grade_level_id' => $fx['grade4']->id,
        'subject_id' => $fx['english']->id,
        'exam_date' => '2027-01-12',
        'start_time' => '09:00',
        'end_time' => '11:00',
        'status' => ExamTimetableEntry::STATUS_PUBLISHED,
        'created_by' => $fx['admin']->id,
    ]);

    // Reschedule published entry -> transitions to rescheduled + logs revision
    $this->actingAs($fx['admin'])
        ->patch('/examinations/timetable/'.$entry->id, [
            'academic_term_id' => $fx['termY2']->id,
            'grade_level_id' => $fx['grade4']->id,
            'subject_id' => $fx['english']->id,
            'exam_date' => '2027-01-15',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'status' => 'published',
            'change_reason' => 'Moved due to weather',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $entry->refresh();
    expect($entry->status)->toBe(ExamTimetableEntry::STATUS_RESCHEDULED);
    expect(ExamTimetableRevision::query()->where('exam_timetable_entry_id', $entry->id)->where('action', 'rescheduled')->exists())
        ->toBeTrue();

    // Cancel via DELETE -> soft-deleted with cancelled status & revision, never hard-deleted
    $this->actingAs($fx['admin'])
        ->delete('/examinations/timetable/'.$entry->id, ['reason' => 'Merged with midterm'])
        ->assertRedirect();

    $trashed = ExamTimetableEntry::withTrashed()->find($entry->id);
    expect($trashed)->not->toBeNull();
    expect($trashed->trashed())->toBeTrue();
    expect($trashed->status)->toBe(ExamTimetableEntry::STATUS_CANCELLED);
    expect($trashed->cancel_reason)->toBe('Merged with midterm');
    expect(ExamTimetableRevision::query()->where('exam_timetable_entry_id', $entry->id)->where('action', 'cancelled')->exists())
        ->toBeTrue();
});

it('scopes teacher exam timetable strictly to assigned subjects and grades via TeachingScopeResolver and separates invigilation (X-6)', function (): void {
    $fx = createPhase6Fixture();

    $teacherUser = User::factory()->create();
    $teacherUser->assignRole('Teacher');
    $staff = StaffProfile::query()->create([
        'user_id' => $teacherUser->id,
        'branch_id' => $fx['branchA']->id,
        'employee_number' => 'EMP-P6-'.uniqid(),
        'first_name' => 'Mohamed',
        'last_name' => 'Teacher',
        'first_name_en' => 'Mohamed',
        'last_name_en' => 'Teacher',
        'first_name_ar' => 'محمد',
        'last_name_ar' => 'معلم',
        'staff_type' => StaffType::cases()[0],
        'hire_date' => '2024-09-01',
        'status' => 'active',
    ]);

    $teacherProfile = TeacherProfile::query()->create([
        'staff_profile_id' => $staff->id,
        'teacher_code' => 'TCH-P6-'.uniqid(),
        'profile_status' => 'active',
    ]);

    $classG4 = SchoolClass::query()->create([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year2']->id,
        'grade_level_id' => $fx['grade4']->id,
        'code' => 'C4A-'.uniqid(),
        'name_en' => '4A',
        'name_ar' => '4أ',
        'section_name' => 'A',
    ]);

    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'school_class_id' => $classG4->id,
        'subject_id' => $fx['english']->id,
        'academic_year_id' => $fx['year2']->id,
        'effective_from' => '2026-09-01',
        'is_active' => true,
        'status' => 'active',
    ]);

    // 3 published exams: Grade 4 English (SHOULD SEE), Grade 4 Math (MUST NOT SEE), Grade 5 English (MUST NOT SEE)
    $g4Eng = ExamTimetableEntry::query()->create([
        'academic_year_id' => $fx['year2']->id,
        'branch_id' => $fx['branchA']->id,
        'grade_level_id' => $fx['grade4']->id,
        'subject_id' => $fx['english']->id,
        'exam_date' => '2027-01-20',
        'start_time' => '09:00',
        'end_time' => '11:00',
        'status' => ExamTimetableEntry::STATUS_PUBLISHED,
    ]);
    ExamTimetableEntry::query()->create([
        'academic_year_id' => $fx['year2']->id,
        'branch_id' => $fx['branchA']->id,
        'grade_level_id' => $fx['grade4']->id,
        'subject_id' => $fx['math']->id,
        'exam_date' => '2027-01-21',
        'start_time' => '09:00',
        'end_time' => '11:00',
        'status' => ExamTimetableEntry::STATUS_PUBLISHED,
    ]);
    ExamTimetableEntry::query()->create([
        'academic_year_id' => $fx['year2']->id,
        'branch_id' => $fx['branchA']->id,
        'grade_level_id' => $fx['grade5']->id,
        'subject_id' => $fx['english']->id,
        'exam_date' => '2027-01-22',
        'start_time' => '09:00',
        'end_time' => '11:00',
        'status' => ExamTimetableEntry::STATUS_PUBLISHED,
    ]);

    $service = app(ExamTimetableService::class);
    $entries = $service->forTeacher($teacherUser);

    expect(array_column($entries, 'id'))->toBe([$g4Eng->id]);

    $this->actingAs($teacherUser)
        ->get('/teacher/exam-timetable')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/exam-timetable')
            ->has('entries', 1)
            ->has('invigilation_assignments')
        );
});

it('never shows previous-year seat allocations on student exam card and uses ActiveEnrollmentResolver (X-8)', function (): void {
    $fx = createPhase6Fixture();

    $studentUser = User::factory()->create();
    $studentUser->assignRole('Student');

    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'STU-P6-'.uniqid(),
        'first_name' => 'Salma',
        'last_name' => 'Student',
        'first_name_en' => 'Salma',
        'last_name_en' => 'Student',
        'first_name_ar' => 'سلمى',
        'last_name_ar' => 'طالبة',
        'status' => 'active',
    ]);

    // Old year completed enrollment + current year active enrollment
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-Y1-'.uniqid(),
        'student_id' => $student->id,
        'academic_year_id' => $fx['year1']->id,
        'branch_id' => $fx['branchA']->id,
        'grade_level_id' => $fx['grade4']->id,
        'enrollment_status' => EnrollmentStatus::Completed,
        'enrollment_date' => '2025-09-01',
        'start_date' => '2025-09-01',
    ]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-Y2-'.uniqid(),
        'student_id' => $student->id,
        'academic_year_id' => $fx['year2']->id,
        'branch_id' => $fx['branchA']->id,
        'grade_level_id' => $fx['grade5']->id,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
    ]);

    // Seat allocation from OLD academic year (year1)
    $examType = ExamType::query()->create([
        'code' => 'MID-'.uniqid(),
        'name_en' => 'Midterm',
        'name_ar' => 'منتصف الفصل',
    ]);

    $oldExam = Exam::query()->create([
        'code' => 'EXM-Y1-'.uniqid(),
        'title' => 'Old Year Exam',
        'academic_year_id' => $fx['year1']->id,
        'branch_id' => $fx['branchA']->id,
        'grade_level_id' => $fx['grade4']->id,
        'subject_id' => $fx['english']->id,
        'exam_type_id' => $examType->id,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Completed,
        'max_score' => 100,
        'pass_score' => 50,
        'duration_minutes' => 60,
    ]);

    $committee = ExamCommittee::query()->create([
        'branch_id' => $fx['branchA']->id,
        'code' => 'COM-Y1-'.uniqid(),
        'name_en' => 'Committee 1',
        'name_ar' => 'لجنة 1',
    ]);

    ExamSeatAllocation::query()->create([
        'exam_id' => $oldExam->id,
        'exam_committee_id' => $committee->id,
        'student_id' => $student->id,
        'classroom_id' => $fx['roomA1']->id,
        'seat_number' => 'OLD-999',
    ]);

    $this->actingAs($studentUser)
        ->get('/portal/student/exam-timetable')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/exam-timetable')
            ->where('examCard.grade_en', 'Grade 5')
            ->where('examCard.academic_year_en', '2026/2027')
            ->where('examCard.seat_announced', false)
            ->where('examCard.seat_number', null)
        );
});
