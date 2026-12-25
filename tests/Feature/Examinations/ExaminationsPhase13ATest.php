<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Auth\Models\Role;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamIncidentStatus;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamParticipationStatus;
use App\Modules\Examinations\Enums\ExamPeriodStatus;
use App\Modules\Examinations\Enums\ExamQuestionScoreStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Enums\ExamScoringRule;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Examinations\Enums\TimetableBehavior;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamCommitteeRoom;
use App\Modules\Examinations\Models\ExamGradingLog;
use App\Modules\Examinations\Models\ExamIncident;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Examinations\Models\ExamPaperVersion;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamPeriod;
use App\Modules\Examinations\Models\ExamQuestionScore;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Models\ExamSeatAllocationEvent;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Examinations\Models\QuestionTag;
use App\Modules\Examinations\Notifications\ExamScheduledNotification;
use App\Modules\Examinations\Notifications\ExamScoresPublishedNotification;
use App\Modules\Examinations\Notifications\ExamSeatAssignedNotification;
use App\Modules\Examinations\Services\ExamAllocationService;
use App\Modules\Examinations\Services\ExaminationScoreSummaryService;
use App\Modules\Examinations\Services\ExamReportService;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\Question;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Enums\LeaveRequestStatus;
use App\Modules\Staff\Models\LeaveRequest;
use App\Modules\Staff\Models\LeaveType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @return array<string, mixed>
 */
function setupExaminationsContext(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Al-Noor International Academy',
        'name_ar' => 'أكاديمية النور الدولية',
        'code' => 'EXM-SCH',
    ]);

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'EXM-MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'West Branch',
        'name_ar' => 'الفرع الغربي',
        'code' => 'EXM-WEST',
        'status' => 'active',
        'is_default' => false,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'EXM-AY26',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $term = AcademicTerm::query()->create([
        'academic_year_id' => $year->id,
        'name_en' => 'Term 1',
        'name_ar' => 'الفصل الأول',
        'code' => 'EXM-T1',
        'term_number' => 1,
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-20',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'الابتدائية',
        'code' => 'EXM-PRIM',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 5',
        'name_ar' => 'الصف الخامس',
        'code' => 'EXM-G5',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $dept = AcademicDepartment::query()->create([
        'name_en' => 'STEM Department',
        'name_ar' => 'قسم العلوم والرياضيات',
        'code' => 'EXM-STEM',
        'status' => 'active',
    ]);

    $math = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'EXM-MATH',
        'status' => 'active',
    ]);

    $science = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Science',
        'name_ar' => 'العلوم',
        'code' => 'EXM-SCI',
        'status' => 'active',
    ]);

    $classA = SchoolClass::query()->create([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 5A',
        'name_ar' => 'فصل 5أ',
        'section_name' => 'A',
        'code' => 'EXM-5A',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classB = SchoolClass::query()->create([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 5B',
        'name_ar' => 'فصل 5ب',
        'section_name' => 'B',
        'code' => 'EXM-5B',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classWest = SchoolClass::query()->create([
        'branch_id' => $branchB->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'West 5A',
        'name_ar' => 'غرب 5أ',
        'section_name' => 'A',
        'code' => 'EXM-W5A',
        'capacity' => 25,
        'status' => 'active',
    ]);

    $room1 = Classroom::query()->create([
        'branch_id' => $branchA->id,
        'name' => 'Hall 101',
        'code' => 'H101',
        'building' => 'Main',
        'floor' => '1',
        'room_type' => ClassroomType::cases()[0]->value,
        'capacity' => 20,
        'status' => 'active',
    ]);

    $room2 = Classroom::query()->create([
        'branch_id' => $branchA->id,
        'name' => 'Hall 102',
        'code' => 'H102',
        'building' => 'Main',
        'floor' => '1',
        'room_type' => ClassroomType::cases()[0]->value,
        'capacity' => 15,
        'status' => 'active',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $branchManagerA = User::factory()->create();
    $branchManagerA->assignRole('Branch Manager');
    StaffProfile::query()->create([
        'user_id' => $branchManagerA->id,
        'branch_id' => $branchA->id,
        'employee_number' => 'EMP-EXM-BM',
        'staff_type' => 'administrative',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Nadia',
        'last_name_en' => 'Manager',
        'first_name_ar' => 'نادية',
        'last_name_ar' => 'المديرة',
        'status' => 'active',
    ]);
    DB::table('user_branch_assignments')->insert([
        'user_id' => $branchManagerA->id,
        'branch_id' => $branchA->id,
        'is_primary' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $teacherUser = User::factory()->create();
    $teacherUser->assignRole('Teacher');
    $teacherStaff = StaffProfile::query()->create([
        'user_id' => $teacherUser->id,
        'branch_id' => $branchA->id,
        'employee_number' => 'EMP-EXM-1',
        'staff_type' => 'teacher',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Hassan',
        'last_name_en' => 'Teacher',
        'first_name_ar' => 'حسن',
        'last_name_ar' => 'المعلم',
        'status' => 'active',
    ]);
    $teacherProfile = TeacherProfile::query()->create(['staff_profile_id' => $teacherStaff->id]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'subject_id' => $math->id,
        'school_class_id' => $classA->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $invigilatorUser = User::factory()->create();
    $invigilatorUser->assignRole('Floor Supervisor');
    $invigilatorStaff = StaffProfile::query()->create([
        'user_id' => $invigilatorUser->id,
        'branch_id' => $branchA->id,
        'employee_number' => 'EMP-EXM-2',
        'staff_type' => 'administrative',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Salma',
        'last_name_en' => 'Invigilator',
        'first_name_ar' => 'سلمى',
        'last_name_ar' => 'المراقبة',
        'status' => 'active',
    ]);

    $onLeaveUser = User::factory()->create();
    $onLeaveUser->assignRole('Floor Supervisor');
    $onLeaveStaff = StaffProfile::query()->create([
        'user_id' => $onLeaveUser->id,
        'branch_id' => $branchA->id,
        'employee_number' => 'EMP-EXM-3',
        'staff_type' => 'administrative',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Tarek',
        'last_name_en' => 'OnLeave',
        'first_name_ar' => 'طارق',
        'last_name_ar' => 'إجازة',
        'status' => 'active',
    ]);

    $student1User = User::factory()->create();
    $student1User->assignRole('Student');
    $student1 = Student::query()->create([
        'user_id' => $student1User->id,
        'student_number' => 'STU-EXM-001',
        'first_name' => 'Youssef',
        'father_full_name' => 'Ahmed Ali',
        'first_name_en' => 'Youssef',
        'last_name_en' => 'Ahmed',
        'first_name_ar' => 'يوسف',
        'last_name_ar' => 'أحمد',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $enrollment1 = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EXM-001',
        'student_id' => $student1->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $student2User = User::factory()->create();
    $student2User->assignRole('Student');
    $student2 = Student::query()->create([
        'user_id' => $student2User->id,
        'student_number' => 'STU-EXM-002',
        'first_name' => 'Mariam',
        'father_full_name' => 'Samir Nour',
        'first_name_en' => 'Mariam',
        'last_name_en' => 'Samir',
        'first_name_ar' => 'مريم',
        'last_name_ar' => 'سمير',
        'gender' => 'female',
        'status' => 'active',
    ]);
    $enrollment2 = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EXM-002',
        'student_id' => $student2->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    // Student 3 in Class 5B (should not be auto-synced for a Class 5A-only exam)
    $student3User = User::factory()->create();
    $student3User->assignRole('Student');
    $student3 = Student::query()->create([
        'user_id' => $student3User->id,
        'student_number' => 'STU-EXM-003',
        'first_name' => 'Karim',
        'father_full_name' => 'Hany Adel',
        'first_name_en' => 'Karim',
        'last_name_en' => 'Hany',
        'first_name_ar' => 'كريم',
        'last_name_ar' => 'هاني',
        'gender' => 'male',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-EXM-003',
        'student_id' => $student3->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classB->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    // Two guardians for student1: one opts in, one opts out of school communications
    $guardianAllowedUser = User::factory()->create();
    $guardianAllowedUser->assignRole('Parent');
    $guardianAllowed = Guardian::query()->create([
        'user_id' => $guardianAllowedUser->id,
        'first_name_en' => 'Ahmed',
        'last_name_en' => 'Ali',
        'primary_phone' => '01011111111',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student1->id,
        'guardian_id' => $guardianAllowed->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_receive_school_communications' => true,
    ]);

    $guardianOptOutUser = User::factory()->create();
    $guardianOptOutUser->assignRole('Parent');
    $guardianOptOut = Guardian::query()->create([
        'user_id' => $guardianOptOutUser->id,
        'first_name_en' => 'Mona',
        'last_name_en' => 'Ali',
        'primary_phone' => '01022222222',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student1->id,
        'guardian_id' => $guardianOptOut->id,
        'relationship_type' => 'mother',
        'is_primary_contact' => false,
        'can_receive_school_communications' => false,
    ]);

    $examType = ExamType::query()->create([
        'code' => 'MIDTERM',
        'name_en' => 'Midterm Exam',
        'name_ar' => 'امتحان منتصف الفصل',
        'allows_online' => true,
        'allows_paper' => true,
        'needs_committees' => true,
        'needs_invigilators' => true,
        'retake_allowed' => true,
        'auto_grading_allowed' => true,
        'is_active' => true,
    ]);

    $examPeriod = ExamPeriod::query()->create([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'academic_term_id' => $term->id,
        'name_en' => 'Term 1 Midterms',
        'name_ar' => 'امتحانات منتصف الفصل الأول',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-15',
        'timetable_behavior' => TimetableBehavior::SuspendRegular,
        'status' => ExamPeriodStatus::Active,
    ]);

    return compact(
        'school',
        'branchA',
        'branchB',
        'year',
        'term',
        'grade',
        'math',
        'science',
        'classA',
        'classB',
        'classWest',
        'room1',
        'room2',
        'admin',
        'branchManagerA',
        'teacherUser',
        'teacherStaff',
        'invigilatorUser',
        'invigilatorStaff',
        'onLeaveUser',
        'onLeaveStaff',
        'student1User',
        'student1',
        'enrollment1',
        'student2User',
        'student2',
        'enrollment2',
        'student3User',
        'student3',
        'guardianAllowedUser',
        'guardianOptOutUser',
        'examType',
        'examPeriod',
    );
}

test('conflict validation detects Phase 05 holidays, class overlap, Phase 06 classroom double-booking, invigilator overlap, and Phase 07 approved leave', function (): void {
    $ctx = setupExaminationsContext();

    // Create a Phase 05 Official Holiday on 2026-11-10
    SchoolCalendarEvent::query()->create([
        'school_profile_id' => $ctx['school']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'name_en' => 'National Holiday',
        'name_ar' => 'إجازة رسمية',
        'event_type' => CalendarEventType::OfficialHoliday,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-10',
        'status' => 'active',
    ]);

    // Exam on the holiday date
    $holidayExam = Exam::query()->create([
        'code' => 'EXM-HOL-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Holiday Clash Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'window_start_at' => Carbon::parse('2026-11-10 09:00:00'),
        'window_end_at' => Carbon::parse('2026-11-10 10:00:00'),
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Draft,
        'created_by' => $ctx['admin']->id,
    ]);
    $holidayExam->targetClasses()->sync([$ctx['classA']->id]);

    $resp = $this->actingAs($ctx['admin'])
        ->postJson(route('examinations.exams.check-conflicts', $holidayExam));
    $resp->assertOk()
        ->assertJsonPath('has_conflicts', true);
    expect(collect($resp->json('conflicts'))->pluck('type')->all())->toContain('holiday_non_working_day');

    // Scheduling transition must be blocked by the holiday conflict
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.exams.transition', $holidayExam), [
            'to_status' => ExamLifecycleStatus::Scheduled->value,
        ])
        ->assertSessionHasErrors('conflicts');
    expect($holidayExam->refresh()->status)->toBe(ExamLifecycleStatus::Draft);

    // Create two overlapping exams on a regular working day (2026-11-12)
    $exam1 = Exam::query()->create([
        'code' => 'EXM-OV-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Math Exam 1',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'window_start_at' => Carbon::parse('2026-11-12 09:00:00'),
        'window_end_at' => Carbon::parse('2026-11-12 10:00:00'),
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $ctx['admin']->id,
    ]);
    $exam1->targetClasses()->sync([$ctx['classA']->id]);

    $committee = ExamCommittee::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'code' => 'COM-OV',
        'name_en' => 'Committee A',
        'name_ar' => 'لجنة أ',
        'type' => 'standard',
        'status' => 'active',
    ]);
    ExamCommitteeRoom::query()->create([
        'exam_committee_id' => $committee->id,
        'classroom_id' => $ctx['room1']->id,
        'exam_capacity' => 15,
    ]);
    ExamSeatAllocation::query()->create([
        'exam_id' => $exam1->id,
        'exam_committee_id' => $committee->id,
        'classroom_id' => $ctx['room1']->id,
        'student_id' => $ctx['student1']->id,
        'seat_number' => 'OV-0001',
        'allocated_by' => $ctx['admin']->id,
    ]);
    ExamInvigilatorAssignment::query()->create([
        'exam_id' => $exam1->id,
        'exam_committee_id' => $committee->id,
        'staff_profile_id' => $ctx['invigilatorStaff']->id,
        'role' => 'primary',
    ]);

    // Phase 07 approved leave for onLeaveStaff covering 2026-11-12
    $leaveType = LeaveType::query()->create([
        'code' => 'ANNUAL',
        'name_en' => 'Annual Leave',
        'name_ar' => 'إجازة سنوية',
        'is_paid' => true,
        'requires_approval' => true,
        'requires_attachment' => false,
        'allow_negative_balance' => false,
        'annual_allowance_days' => 21,
        'carry_over_days' => 0,
        'status' => 'active',
    ]);
    LeaveRequest::query()->create([
        'staff_profile_id' => $ctx['onLeaveStaff']->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-11',
        'end_date' => '2026-11-13',
        'is_half_day' => false,
        'days_count' => 3,
        'reason' => 'Family travel',
        'status' => LeaveRequestStatus::Approved,
        'submitted_by' => $ctx['onLeaveUser']->id,
        'reviewed_by' => $ctx['admin']->id,
        'reviewed_at' => now(),
    ]);

    $exam2 = Exam::query()->create([
        'code' => 'EXM-OV-2',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['science']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Science Overlapping Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'window_start_at' => Carbon::parse('2026-11-12 09:30:00'),
        'window_end_at' => Carbon::parse('2026-11-12 10:30:00'),
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Draft,
        'created_by' => $ctx['admin']->id,
    ]);

    $conflictCheck = $this->actingAs($ctx['admin'])
        ->postJson(route('examinations.exams.check-conflicts', $exam2), [
            'target_class_ids' => [$ctx['classA']->id],
            'classroom_ids' => [$ctx['room1']->id],
            'invigilator_staff_ids' => [$ctx['invigilatorStaff']->id, $ctx['onLeaveStaff']->id],
        ]);

    $conflictCheck->assertOk()->assertJsonPath('has_conflicts', true);
    $types = collect($conflictCheck->json('conflicts'))->pluck('type')->all();
    expect($types)->toContain('student_schedule_overlap')
        ->toContain('classroom_double_booking')
        ->toContain('invigilator_overlap')
        ->toContain('invigilator_on_approved_leave');

    // Assigning the on-leave invigilator directly must fail validation
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.invigilators.assign', $exam2), [
            'exam_committee_id' => $committee->id,
            'staff_profile_id' => $ctx['onLeaveStaff']->id,
            'role' => 'primary',
        ])
        ->assertSessionHasErrors('staff_profile_id');

    // Assigning the overlapping invigilator directly must also fail validation
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.invigilators.assign', $exam2), [
            'exam_committee_id' => $committee->id,
            'staff_profile_id' => $ctx['invigilatorStaff']->id,
            'role' => 'primary',
        ])
        ->assertSessionHasErrors('staff_profile_id');
});

test('committee room capacity enforcement, auto/manual seat allocation, audited reallocation, and XLSX export/import work end to end', function (): void {
    $ctx = setupExaminationsContext();

    $committee1 = ExamCommittee::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'code' => 'COM-1',
        'name_en' => 'Committee One',
        'name_ar' => 'اللجنة الأولى',
        'type' => 'standard',
        'status' => 'active',
    ]);

    $committee2 = ExamCommittee::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'code' => 'COM-2',
        'name_en' => 'Committee Two',
        'name_ar' => 'اللجنة الثانية',
        'type' => 'standard',
        'status' => 'active',
    ]);

    // room1.capacity is 20 -> exam_capacity 25 must be rejected
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.committees.rooms.store', $committee1), [
            'classroom_id' => $ctx['room1']->id,
            'exam_capacity' => 25,
        ])
        ->assertSessionHasErrors('exam_capacity');

    // Valid capacities <= classroom.capacity succeed
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.committees.rooms.store', $committee1), [
            'classroom_id' => $ctx['room1']->id,
            'exam_capacity' => 15,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.committees.rooms.store', $committee2), [
            'classroom_id' => $ctx['room2']->id,
            'exam_capacity' => 10,
        ])
        ->assertSessionHasNoErrors();

    $exam = Exam::query()->create([
        'code' => 'EXM-SEAT-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Seating Test Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'window_start_at' => Carbon::parse('2026-11-14 09:00:00'),
        'window_end_at' => Carbon::parse('2026-11-14 10:00:00'),
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $ctx['admin']->id,
    ]);
    $exam->targetClasses()->sync([$ctx['classA']->id]);

    // Auto-allocate seats for Class 5A students (student1, student2)
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.seats.auto-allocate', $exam), [
            'committee_ids' => [$committee1->id],
            'seat_prefix' => 'MID',
        ])
        ->assertSessionHasNoErrors();

    $allocations = ExamSeatAllocation::query()->where('exam_id', $exam->id)->get();
    expect($allocations)->toHaveCount(2);
    foreach ($allocations as $alloc) {
        expect($alloc->seat_number)->not->toBe($alloc->student->student_number);
    }
    expect(ExamSeatAllocationEvent::query()->where('exam_id', $exam->id)->where('event_type', 'allocated')->count())->toBe(2);

    // Manual allocation must reject seat_number equal to student_number
    expect(fn () => app(ExamAllocationService::class)->manualAllocateSeat(
        $exam,
        $ctx['student3']->id,
        $committee2->id,
        $ctx['room2']->id,
        $ctx['student3']->student_number,
        $ctx['admin'],
    ))->toThrow(ValidationException::class);

    // Reallocate student1 to committee2 / room2 and verify append-only event log
    $alloc1 = $allocations->firstWhere('student_id', $ctx['student1']->id);
    expect($alloc1)->not->toBeNull();
    $oldSeat = $alloc1->seat_number;

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.seats.reallocate', $alloc1), [
            'to_committee_id' => $committee2->id,
            'to_classroom_id' => $ctx['room2']->id,
            'to_seat_number' => 'MID-MOVE-01',
            'reason' => 'Medical accommodation near front door',
        ])
        ->assertSessionHasNoErrors();

    $alloc1->refresh();
    expect($alloc1->exam_committee_id)->toBe($committee2->id)
        ->and($alloc1->classroom_id)->toBe($ctx['room2']->id)
        ->and($alloc1->seat_number)->toBe('MID-MOVE-01');

    $reallocatedEvent = ExamSeatAllocationEvent::query()
        ->where('exam_seat_allocation_id', $alloc1->id)
        ->where('event_type', 'reallocated')
        ->latest('id')
        ->first();
    expect($reallocatedEvent)->not->toBeNull()
        ->and($reallocatedEvent->from_committee_id)->toBe($committee1->id)
        ->and($reallocatedEvent->to_committee_id)->toBe($committee2->id)
        ->and($reallocatedEvent->from_seat_number)->toBe($oldSeat)
        ->and($reallocatedEvent->to_seat_number)->toBe('MID-MOVE-01')
        ->and($reallocatedEvent->reason)->toBe('Medical accommodation near front door');

    // Prior 'allocated' event must remain untouched (append-only)
    expect(ExamSeatAllocationEvent::query()->where('exam_seat_allocation_id', $alloc1->id)->count())->toBe(2);

    // Export seats XLSX
    $exportResp = $this->actingAs($ctx['admin'])->get(route('examinations.seats.export', $exam));
    $exportResp->assertOk();
    $xlsxPath = $exportResp->getFile()->getPathname();
    $xlsxBytes = file_get_contents($xlsxPath);
    expect($xlsxBytes)->not->toBeFalse()
        ->and(str_starts_with((string) $xlsxBytes, 'PK'))->toBeTrue();

    // Import seats via CSV for student3
    $csvContent = "student_number,committee_code,classroom_code,seat_number\n"
        ."{$ctx['student3']->student_number},COM-2,H102,IMP-9001\n";
    $csvFile = UploadedFile::fake()->createWithContent('seats.csv', $csvContent);

    $importResp = $this->actingAs($ctx['admin'])
        ->post(route('examinations.seats.import', $exam), [
            'file' => $csvFile,
        ]);
    $importResp->assertOk()
        ->assertJsonPath('imported', 1)
        ->assertJsonPath('errors', []);

    expect(ExamSeatAllocation::query()
        ->where('exam_id', $exam->id)
        ->where('student_id', $ctx['student3']->id)
        ->value('seat_number'))->toBe('IMP-9001');
});

test('automatic exam_participations sync, invigilator roll call, and absent_excused attendance excuse linking', function (): void {
    $ctx = setupExaminationsContext();

    // Create exam via controller with target_class_ids => auto-syncs Class 5A active enrollments only
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.exams.store'), [
            'code' => 'EXM-SYNC-1',
            'exam_type_id' => $ctx['examType']->id,
            'exam_period_id' => $ctx['examPeriod']->id,
            'branch_id' => $ctx['branchA']->id,
            'academic_year_id' => $ctx['year']->id,
            'academic_term_id' => $ctx['term']->id,
            'subject_id' => $ctx['math']->id,
            'grade_level_id' => $ctx['grade']->id,
            'title' => 'Participation Sync Exam',
            'max_score' => 50,
            'pass_mark' => 25,
            'duration_minutes' => 60,
            'window_start_at' => '2026-11-15 09:00:00',
            'window_end_at' => '2026-11-15 10:00:00',
            'delivery_mode' => ExamDeliveryMode::Paper->value,
            'target_class_ids' => [$ctx['classA']->id],
        ])
        ->assertSessionHasNoErrors();

    $exam = Exam::query()->where('code', 'EXM-SYNC-1')->firstOrFail();
    $syncedIds = ExamParticipation::query()->where('exam_id', $exam->id)->pluck('student_id')->sort()->values()->all();
    expect($syncedIds)->toBe([$ctx['student1']->id, $ctx['student2']->id]);

    // Assign invigilator to this exam
    $committee = ExamCommittee::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'code' => 'COM-SYNC',
        'name_en' => 'Sync Committee',
        'name_ar' => 'لجنة المزامنة',
        'type' => 'standard',
        'status' => 'active',
    ]);
    ExamInvigilatorAssignment::query()->create([
        'exam_id' => $exam->id,
        'exam_committee_id' => $committee->id,
        'staff_profile_id' => $ctx['invigilatorStaff']->id,
        'role' => 'primary',
    ]);

    // Create an AttendanceExcuse for student2
    $session = AttendanceSession::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'school_class_id' => $ctx['classA']->id,
        'session_date' => '2026-11-15',
        'session_type' => SessionType::Daily,
        'status' => SessionStatus::Open,
        'recorded_by' => $ctx['admin']->id,
    ]);
    $attRecord = AttendanceRecord::query()->create([
        'attendance_session_id' => $session->id,
        'student_id' => $ctx['student2']->id,
        'student_enrollment_id' => $ctx['enrollment2']->id,
        'recorded_status' => RecordedStatus::Absent,
        'recorded_by' => $ctx['admin']->id,
        'recorded_at' => now(),
    ]);
    $excuseForStudent2 = AttendanceExcuse::query()->create([
        'attendance_record_id' => $attRecord->id,
        'student_id' => $ctx['student2']->id,
        'submitted_by' => $ctx['admin']->id,
        'reason' => 'Medical certificate',
        'status' => ExcuseStatus::Approved,
        'reviewed_by' => $ctx['admin']->id,
        'reviewed_at' => now(),
    ]);

    // Invigilator marks bulk roll call: student1 present, student2 absent_excused with excuse link
    $this->actingAs($ctx['invigilatorUser'])
        ->post(route('examinations.invigilator.roll-call', $exam), [
            'entries' => [
                [
                    'student_id' => $ctx['student1']->id,
                    'status' => ExamParticipationStatus::Present->value,
                ],
                [
                    'student_id' => $ctx['student2']->id,
                    'status' => ExamParticipationStatus::AbsentExcused->value,
                    'reason' => 'Hospitalized',
                    'attendance_excuse_id' => $excuseForStudent2->id,
                ],
            ],
        ])
        ->assertSessionHasNoErrors();

    $p1 = ExamParticipation::query()->where('exam_id', $exam->id)->where('student_id', $ctx['student1']->id)->firstOrFail();
    $p2 = ExamParticipation::query()->where('exam_id', $exam->id)->where('student_id', $ctx['student2']->id)->firstOrFail();

    expect($p1->status)->toBe(ExamParticipationStatus::Present)
        ->and($p2->status)->toBe(ExamParticipationStatus::AbsentExcused)
        ->and($p2->attendance_excuse_id)->toBe($excuseForStudent2->id);

    // Linking student2's excuse to student1 must fail validation
    $this->actingAs($ctx['invigilatorUser'])
        ->patch(route('examinations.invigilator.participations.update', $p1), [
            'status' => ExamParticipationStatus::AbsentExcused->value,
            'attendance_excuse_id' => $excuseForStudent2->id,
        ])
        ->assertSessionHasErrors('attendance_excuse_id');
});

test('shared question bank new types, normalized tags, paper builder, and frozen snapshot immutability after bank edit', function (): void {
    $ctx = setupExaminationsContext();

    // Create normalized QuestionTag
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.question-bank.tags.store'), [
            'name' => 'Algebra Core',
        ])
        ->assertSessionHasNoErrors();

    $tag = QuestionTag::query()->where('name', 'Algebra Core')->firstOrFail();
    expect($tag->slug)->toBe('algebra-core');

    // Create new question types: matching, fill_in_blank, numerical
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.question-bank.store'), [
            'subject_id' => $ctx['math']->id,
            'type' => QuestionType::Matching->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'text' => 'Match the operation to the result',
            'default_points' => 4,
            'extensible_meta' => [
                'pairs' => [
                    ['left' => '2+2', 'right' => '4'],
                    ['left' => '3*3', 'right' => '9'],
                ],
            ],
            'tag_ids' => [$tag->id],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.question-bank.store'), [
            'subject_id' => $ctx['math']->id,
            'type' => QuestionType::FillInBlank->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'text' => 'The square root of 81 is ___',
            'default_points' => 3,
            'exact_match_answer' => '9',
            'extensible_meta' => ['accepted_answers' => ['nine']],
            'tag_ids' => [$tag->id],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.question-bank.store'), [
            'subject_id' => $ctx['math']->id,
            'type' => QuestionType::Numerical->value,
            'difficulty' => QuestionDifficulty::Hard->value,
            'text' => 'Compute pi to two decimals',
            'default_points' => 3,
            'exact_match_answer' => '3.14',
            'extensible_meta' => ['correct_value' => 3.14, 'tolerance' => 0.01],
            'tag_ids' => [$tag->id],
        ])
        ->assertSessionHasNoErrors();

    $qMatching = Question::query()->where('type', QuestionType::Matching->value)->firstOrFail();
    $qFill = Question::query()->where('type', QuestionType::FillInBlank->value)->firstOrFail();
    $qNum = Question::query()->where('type', QuestionType::Numerical->value)->firstOrFail();

    expect($qMatching->tags()->pluck('question_tags.id')->all())->toContain($tag->id);

    $exam = Exam::query()->create([
        'code' => 'EXM-SNAP-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Snapshot Immutability Exam',
        'max_score' => 10,
        'pass_mark' => 5,
        'duration_minutes' => 45,
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::Draft,
        'created_by' => $ctx['admin']->id,
    ]);

    // Random pick by tag
    $pickResp = $this->actingAs($ctx['admin'])
        ->postJson(route('examinations.paper-builder.random-pick', $exam), [
            'tag_ids' => [$tag->id],
            'count' => 3,
        ]);
    $pickResp->assertOk();
    expect($pickResp->json('questions'))->toHaveCount(3);

    // Save draft paper version (4 + 3 + 3 = 10 == max_score)
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.paper-builder.save', $exam), [
            'title' => 'Math Midterm Paper',
            'normalize_to_max_score' => false,
            'sections' => [
                [
                    'title' => 'Section A',
                    'items' => [
                        ['question_id' => $qMatching->id, 'points' => 4, 'order' => 1],
                        ['question_id' => $qFill->id, 'points' => 3, 'order' => 2],
                        ['question_id' => $qNum->id, 'points' => 3, 'order' => 3],
                    ],
                ],
            ],
        ])
        ->assertSessionHasNoErrors();

    $version = ExamPaperVersion::query()->where('exam_id', $exam->id)->firstOrFail();

    // Approve & freeze snapshot
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.paper-builder.approve', [$exam, $version]))
        ->assertSessionHasNoErrors();

    $version->refresh();
    expect($version->status)->toBe('approved')
        ->and($version->frozen_snapshot)->toBeArray();

    $originalSnapshot = $version->frozen_snapshot;

    // Now mutate the bank question AFTER approval
    $this->actingAs($ctx['admin'])
        ->patch(route('examinations.question-bank.update', $qFill), [
            'subject_id' => $ctx['math']->id,
            'type' => QuestionType::FillInBlank->value,
            'difficulty' => QuestionDifficulty::Hard->value,
            'text' => 'MUTATED QUESTION TEXT AFTER APPROVAL',
            'default_points' => 99,
            'exact_match_answer' => '999',
        ])
        ->assertSessionHasNoErrors();

    // Verify frozen snapshot is 100% immutable
    $version->refresh();
    expect($version->frozen_snapshot)->toEqual($originalSnapshot);
    $frozenFill = collect($version->frozen_snapshot['sections'][0]['items'])
        ->firstWhere('question_id', $qFill->id);
    expect($frozenFill['text'])->toBe('The square root of 81 is ___')
        ->and($frozenFill['exact_match_answer'])->toBe('9')
        ->and((float) $frozenFill['points'])->toBe(3.0);
});

test('objective auto-grading, manual grading logs, anonymous codes, attempts_allowed + scoring_rule, offline entry/import, moderation, question cancellation recalculation, publish & audited withdraw', function (): void {
    $ctx = setupExaminationsContext();

    $qMcq = Question::query()->create([
        'subject_id' => $ctx['math']->id,
        'type' => QuestionType::Mcq,
        'difficulty' => QuestionDifficulty::Easy,
        'text' => '2 + 3 = ?',
        'default_points' => 5,
        'status' => 'active',
        'created_by' => $ctx['admin']->id,
    ]);
    $optCorrect = $qMcq->options()->create(['text' => '5', 'is_correct' => true, 'display_order' => 1]);
    $qMcq->options()->create(['text' => '6', 'is_correct' => false, 'display_order' => 2]);

    $qMatching = Question::query()->create([
        'subject_id' => $ctx['math']->id,
        'type' => QuestionType::Matching,
        'difficulty' => QuestionDifficulty::Medium,
        'text' => 'Match pairs',
        'default_points' => 4,
        'extensible_meta' => ['pairs' => [['left' => 'A', 'right' => '1'], ['left' => 'B', 'right' => '2']]],
        'status' => 'active',
        'created_by' => $ctx['admin']->id,
    ]);

    $qFill = Question::query()->create([
        'subject_id' => $ctx['math']->id,
        'type' => QuestionType::FillInBlank,
        'difficulty' => QuestionDifficulty::Easy,
        'text' => 'Capital of Egypt is ___',
        'default_points' => 3,
        'exact_match_answer' => 'Cairo',
        'status' => 'active',
        'created_by' => $ctx['admin']->id,
    ]);

    $qNum = Question::query()->create([
        'subject_id' => $ctx['math']->id,
        'type' => QuestionType::Numerical,
        'difficulty' => QuestionDifficulty::Medium,
        'text' => '10 / 4 = ?',
        'default_points' => 3,
        'exact_match_answer' => '2.5',
        'extensible_meta' => ['correct_value' => 2.5, 'tolerance' => 0.05],
        'status' => 'active',
        'created_by' => $ctx['admin']->id,
    ]);

    $qEssay = Question::query()->create([
        'subject_id' => $ctx['math']->id,
        'type' => QuestionType::Essay,
        'difficulty' => QuestionDifficulty::Hard,
        'text' => 'Explain the Pythagorean theorem',
        'default_points' => 5,
        'status' => 'active',
        'created_by' => $ctx['admin']->id,
    ]);

    // Total points = 5 + 4 + 3 + 3 + 5 = 20 == max_score
    $exam = Exam::query()->create([
        'code' => 'EXM-GRD-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Full Grading Lifecycle Exam',
        'max_score' => 20,
        'pass_mark' => 10,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Online,
        'attempts_allowed' => 1,
        'scoring_rule' => ExamScoringRule::Best,
        'status' => ExamLifecycleStatus::Completed,
        'created_by' => $ctx['admin']->id,
    ]);
    $exam->targetClasses()->sync([$ctx['classA']->id]);

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.exams.sync-participations', $exam))
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.paper-builder.save', $exam), [
            'normalize_to_max_score' => false,
            'sections' => [[
                'title' => 'All Questions',
                'items' => [
                    ['question_id' => $qMcq->id, 'points' => 5, 'order' => 1],
                    ['question_id' => $qMatching->id, 'points' => 4, 'order' => 2],
                    ['question_id' => $qFill->id, 'points' => 3, 'order' => 3],
                    ['question_id' => $qNum->id, 'points' => 3, 'order' => 4],
                    ['question_id' => $qEssay->id, 'points' => 5, 'order' => 5],
                ],
            ]],
        ])
        ->assertSessionHasNoErrors();

    $version = ExamPaperVersion::query()->where('exam_id', $exam->id)->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.paper-builder.approve', [$exam, $version]))
        ->assertSessionHasNoErrors();

    // Generate anonymous grading codes
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.anonymous-codes', $exam))
        ->assertSessionHasNoErrors();

    $score1 = ExamScore::query()->where('exam_id', $exam->id)->where('student_id', $ctx['student1']->id)->firstOrFail();
    expect($score1->anonymous_code)->toStartWith("ANON-{$exam->id}-");

    // Auto-grade student1 objective answers: MCQ (5), Matching half right (2), FillInBlank (3), Numerical within tolerance (3) => 13
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.auto-grade', $exam), [
            'student_id' => $ctx['student1']->id,
            'answers' => [
                $qMcq->id => $optCorrect->id,
                $qMatching->id => ['A' => '1', 'B' => 'wrong'],
                $qFill->id => 'cairo',
                $qNum->id => '2.52',
            ],
        ])
        ->assertSessionHasNoErrors();

    // Manual grade essay: 4 / 5 -> total 17 / 20
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.question', $exam), [
            'student_id' => $ctx['student1']->id,
            'question_id' => $qEssay->id,
            'points_awarded' => 4,
            'note' => 'Clear explanation',
        ])
        ->assertSessionHasNoErrors();

    $score1->refresh();
    expect((float) $score1->raw_score)->toBe(17.0)
        ->and((float) $score1->normalized_score)->toBe(17.0)
        ->and($exam->refresh()->grading_status)->toBe(GradingLifecycleStatus::InProgress);

    // Offline score import preview + commit for student2 via CSV
    $scoreCsv = "student_number,raw_score,reason\n{$ctx['student2']->student_number},16,Paper grading sheet\n";
    $previewResp = $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.import-scores', $exam), [
            'file' => UploadedFile::fake()->createWithContent('scores.csv', $scoreCsv),
            'commit' => false,
        ]);
    $previewResp->assertOk()
        ->assertJsonPath('valid_rows', 1)
        ->assertJsonPath('imported', 0);

    $commitResp = $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.import-scores', $exam), [
            'file' => UploadedFile::fake()->createWithContent('scores.csv', $scoreCsv),
            'commit' => true,
        ]);
    $commitResp->assertOk()
        ->assertJsonPath('imported', 1);

    $score2 = ExamScore::query()->where('exam_id', $exam->id)->where('student_id', $ctx['student2']->id)->firstOrFail();
    expect((float) $score2->raw_score)->toBe(16.0);

    // Submit for moderation
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.submit-moderation', $exam))
        ->assertSessionHasNoErrors();
    expect($exam->refresh()->grading_status)->toBe(GradingLifecycleStatus::Moderation);

    // Cancel a defective question with full credit (qMatching was 2/4 -> becomes 4/4, student1 total 17 -> 19)
    // Original score (2.00) must be preserved in exam_grading_logs
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.cancel-question', $exam), [
            'question_id' => $qMatching->id,
            'mode' => 'cancel_full_credit',
            'reason' => 'Ambiguous matching prompt',
        ])
        ->assertSessionHasNoErrors();

    $score1->refresh();
    expect((float) $score1->raw_score)->toBe(19.0);
    $qsMatching = ExamQuestionScore::query()
        ->where('exam_score_id', $score1->id)
        ->where('question_id', $qMatching->id)
        ->firstOrFail();
    expect($qsMatching->status)->toBe(ExamQuestionScoreStatus::Adjusted);

    $cancelLog = ExamGradingLog::query()
        ->where('exam_score_id', $score1->id)
        ->where('question_id', $qMatching->id)
        ->where('action', 'question_cancelled_full_credit')
        ->first();
    expect($cancelLog)->not->toBeNull()
        ->and((float) $cancelLog->old_score)->toBe(2.0)
        ->and((float) $cancelLog->new_score)->toBe(4.0);

    // Moderate student2 score with reason
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.moderate-score', $score2), [
            'raw_score' => 18,
            'reason' => 'Re-check addition error',
        ])
        ->assertSessionHasNoErrors();
    expect((float) $score2->refresh()->raw_score)->toBe(18.0)
        ->and($score2->status)->toBe(ExamScoreStatus::Moderated);

    // Approve grading -> Publish -> Withdraw (requires mandatory reason)
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.approve', $exam))
        ->assertSessionHasNoErrors();
    expect($exam->refresh()->grading_status)->toBe(GradingLifecycleStatus::Approved)
        ->and($score1->refresh()->status)->toBe(ExamScoreStatus::Approved);

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.publish', $exam))
        ->assertSessionHasNoErrors();
    expect($exam->refresh()->grading_status)->toBe(GradingLifecycleStatus::Published)
        ->and($exam->published_at)->not->toBeNull();

    // Withdraw without reason must fail validation
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.withdraw', $exam), [
            'reason' => '',
        ])
        ->assertSessionHasErrors('reason');

    // Withdraw with reason succeeds, returns to Moderation, clears published_at, and writes audit log
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.withdraw', $exam), [
            'reason' => 'Found late grading discrepancy in section B',
        ])
        ->assertSessionHasNoErrors();

    expect($exam->refresh()->grading_status)->toBe(GradingLifecycleStatus::Moderation)
        ->and($exam->published_at)->toBeNull()
        ->and(ExamGradingLog::query()
            ->where('exam_score_id', $score1->id)
            ->where('action', 'publication_withdrawn')
            ->where('reason', 'Found late grading discrepancy in section B')
            ->exists())->toBeTrue();

    // Multi-attempt scoring rule (`attempts_allowed = 2`, `scoring_rule = best`)
    $multiExam = Exam::query()->create([
        'code' => 'EXM-MULTI-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Multi-Attempt Retake Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 30,
        'delivery_mode' => ExamDeliveryMode::Online,
        'attempts_allowed' => 2,
        'scoring_rule' => ExamScoringRule::Best,
        'status' => ExamLifecycleStatus::Completed,
        'created_by' => $ctx['admin']->id,
    ]);

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.offline-score', $multiExam), [
            'student_id' => $ctx['student1']->id,
            'raw_score' => 30,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.offline-score', $multiExam), [
            'student_id' => $ctx['student1']->id,
            'raw_score' => 44,
        ])
        ->assertSessionHasNoErrors();

    // Third attempt must be rejected (exceeds attempts_allowed = 2)
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.offline-score', $multiExam), [
            'student_id' => $ctx['student1']->id,
            'raw_score' => 48,
        ])
        ->assertSessionHasErrors('raw_score');

    $multiScore = ExamScore::query()->where('exam_id', $multiExam->id)->where('student_id', $ctx['student1']->id)->firstOrFail();
    expect((float) $multiScore->raw_score)->toBe(44.0);
});

test('exam incident creation does NOT auto-create BehavioralIncident; explicit escalation creates and links Phase 09 BehavioralIncident', function (): void {
    $ctx = setupExaminationsContext();

    $exam = Exam::query()->create([
        'code' => 'EXM-INC-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Incident Isolation Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::InProgress,
        'created_by' => $ctx['admin']->id,
    ]);

    $this->actingAs($ctx['admin'])
        ->post(route('examinations.incidents.store'), [
            'exam_id' => $exam->id,
            'student_id' => $ctx['student1']->id,
            'incident_type' => 'unauthorized_notes',
            'description' => 'Student had a hidden formula sheet.',
        ])
        ->assertSessionHasNoErrors();

    $incident = ExamIncident::query()->where('exam_id', $exam->id)->firstOrFail();
    expect($incident->escalated_behavior_incident_id)->toBeNull()
        ->and(BehavioralIncident::query()->count())->toBe(0);

    // Explicit manual escalation
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.incidents.escalate', $incident), [
            'severity' => 'high',
            'notes' => 'Escalated after committee chair review.',
        ])
        ->assertSessionHasNoErrors();

    $incident->refresh();
    expect($incident->escalated_behavior_incident_id)->not->toBeNull()
        ->and($incident->status)->toBe(ExamIncidentStatus::UnderReview)
        ->and(BehavioralIncident::query()->count())->toBe(1);

    $behaviorIncident = BehavioralIncident::query()->findOrFail($incident->escalated_behavior_incident_id);
    expect($behaviorIncident->students()->where('students.id', $ctx['student1']->id)->exists())->toBeTrue();
});

test('ExaminationScoreSummaryService Phase 14 read-only contract includes approved scores and excludes unapproved scores', function (): void {
    $ctx = setupExaminationsContext();

    // Approved exam
    $approvedExam = Exam::query()->create([
        'code' => 'EXM-P14-APP',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Approved Math Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Completed,
        'grading_status' => GradingLifecycleStatus::Approved,
        'created_by' => $ctx['admin']->id,
    ]);
    ExamScore::query()->create([
        'exam_id' => $approvedExam->id,
        'student_id' => $ctx['student1']->id,
        'raw_score' => '40.00',
        'normalized_score' => '40.00',
        'status' => ExamScoreStatus::Approved,
        'grader_id' => $ctx['admin']->id,
        'graded_at' => now(),
    ]);

    // Unapproved exam (still in moderation / graded)
    $unapprovedExam = Exam::query()->create([
        'code' => 'EXM-P14-UNAPP',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Unapproved Math Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Completed,
        'grading_status' => GradingLifecycleStatus::Moderation,
        'created_by' => $ctx['admin']->id,
    ]);
    ExamScore::query()->create([
        'exam_id' => $unapprovedExam->id,
        'student_id' => $ctx['student1']->id,
        'raw_score' => '10.00',
        'normalized_score' => '10.00',
        'status' => ExamScoreStatus::Graded,
        'grader_id' => $ctx['admin']->id,
        'graded_at' => now(),
    ]);

    $summaryService = app(ExaminationScoreSummaryService::class);
    $summary = $summaryService->forStudentSubject(
        $ctx['student1']->id,
        $ctx['math']->id,
        $ctx['year']->id,
        $ctx['term']->id,
    );

    expect($summary['approved_exams_count'])->toBe(1)
        ->and($summary['total_normalized_score'])->toBe(40.0)
        ->and($summary['total_max_score'])->toBe(50.0)
        ->and($summary['average_percent'])->toBe(80.0);

    $byCode = collect($summary['exams'])->keyBy('exam_code');
    expect($byCode['EXM-P14-APP']['is_approved'])->toBeTrue()
        ->and($byCode['EXM-P14-UNAPP']['is_approved'])->toBeFalse();

    $classSummaries = $summaryService->forClassSubject(
        $ctx['classA']->id,
        $ctx['math']->id,
        $ctx['year']->id,
        $ctx['term']->id,
    );
    expect($classSummaries)->toHaveCount(2);
});

test('domain notifications are stored in notifications table and respect student_guardians.can_receive_school_communications', function (): void {
    $ctx = setupExaminationsContext();

    $committee = ExamCommittee::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'code' => 'COM-NOTIF',
        'name_en' => 'Notif Committee',
        'name_ar' => 'لجنة الإشعارات',
        'type' => 'standard',
        'status' => 'active',
    ]);
    ExamCommitteeRoom::query()->create([
        'exam_committee_id' => $committee->id,
        'classroom_id' => $ctx['room1']->id,
        'exam_capacity' => 15,
    ]);

    $exam = Exam::query()->create([
        'code' => 'EXM-NOTIF-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Notification Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'window_start_at' => Carbon::parse('2026-11-18 09:00:00'),
        'window_end_at' => Carbon::parse('2026-11-18 10:00:00'),
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Draft,
        'created_by' => $ctx['admin']->id,
    ]);
    $exam->targetClasses()->sync([$ctx['classA']->id]);

    // 1. Schedule exam -> ExamScheduledNotification
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.exams.transition', $exam), [
            'to_status' => ExamLifecycleStatus::Scheduled->value,
        ])
        ->assertSessionHasNoErrors();

    // 2. Assign seat -> ExamSeatAssignedNotification
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.seats.manual-allocate', $exam), [
            'student_id' => $ctx['student1']->id,
            'exam_committee_id' => $committee->id,
            'classroom_id' => $ctx['room1']->id,
            'seat_number' => 'NTF-001',
        ])
        ->assertSessionHasNoErrors();

    // 3. Record score, approve, and publish -> ExamScoresPublishedNotification
    $this->actingAs($ctx['admin'])
        ->post(route('examinations.grading.offline-score', $exam), [
            'student_id' => $ctx['student1']->id,
            'raw_score' => 45,
        ])
        ->assertSessionHasNoErrors();
    $this->actingAs($ctx['admin'])->post(route('examinations.grading.submit-moderation', $exam))->assertSessionHasNoErrors();
    $this->actingAs($ctx['admin'])->post(route('examinations.grading.approve', $exam))->assertSessionHasNoErrors();
    $this->actingAs($ctx['admin'])->post(route('examinations.grading.publish', $exam))->assertSessionHasNoErrors();

    $expectedTypes = [
        ExamScheduledNotification::class,
        ExamSeatAssignedNotification::class,
        ExamScoresPublishedNotification::class,
    ];

    $studentNotifTypes = DatabaseNotification::query()
        ->where('notifiable_id', $ctx['student1User']->id)
        ->pluck('type')
        ->all();
    $allowedGuardianNotifTypes = DatabaseNotification::query()
        ->where('notifiable_id', $ctx['guardianAllowedUser']->id)
        ->pluck('type')
        ->all();
    $optOutGuardianNotifCount = DatabaseNotification::query()
        ->where('notifiable_id', $ctx['guardianOptOutUser']->id)
        ->count();

    foreach ($expectedTypes as $type) {
        expect($studentNotifTypes)->toContain($type)
            ->and($allowedGuardianNotifTypes)->toContain($type);
    }

    expect($optOutGuardianNotifCount)->toBe(0);
});

test('all 6 examination reports return 15-row paginated JSON, non-empty XLSX, and non-empty PDF', function (): void {
    $ctx = setupExaminationsContext();

    $exam = Exam::query()->create([
        'code' => 'EXM-REP-1',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Reporting Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'window_start_at' => Carbon::parse('2026-11-20 09:00:00'),
        'window_end_at' => Carbon::parse('2026-11-20 10:00:00'),
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $ctx['admin']->id,
    ]);
    $exam->targetClasses()->sync([$ctx['classA']->id]);

    $committee = ExamCommittee::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'code' => 'COM-REP',
        'name_en' => 'Report Committee',
        'name_ar' => 'لجنة التقارير',
        'type' => 'standard',
        'status' => 'active',
    ]);
    ExamCommitteeRoom::query()->create([
        'exam_committee_id' => $committee->id,
        'classroom_id' => $ctx['room1']->id,
        'exam_capacity' => 15,
    ]);
    ExamSeatAllocation::query()->create([
        'exam_id' => $exam->id,
        'exam_committee_id' => $committee->id,
        'classroom_id' => $ctx['room1']->id,
        'student_id' => $ctx['student1']->id,
        'seat_number' => 'REP-001',
        'allocated_by' => $ctx['admin']->id,
    ]);
    ExamScore::query()->create([
        'exam_id' => $exam->id,
        'student_id' => $ctx['student1']->id,
        'raw_score' => '42.00',
        'normalized_score' => '42.00',
        'status' => ExamScoreStatus::Graded,
        'grader_id' => $ctx['admin']->id,
        'graded_at' => now(),
    ]);
    ExamIncident::query()->create([
        'exam_id' => $exam->id,
        'exam_committee_id' => $committee->id,
        'student_id' => $ctx['student1']->id,
        'incident_type' => 'late_arrival',
        'description' => 'Arrived 10 minutes late.',
        'status' => ExamIncidentStatus::Open,
        'reported_by' => $ctx['admin']->id,
    ]);

    foreach (ExamReportService::VALID_REPORT_TYPES as $reportType) {
        $jsonResp = $this->actingAs($ctx['admin'])
            ->getJson(route('examinations.reports.index', ['report_type' => $reportType]));
        $jsonResp->assertOk()
            ->assertJsonPath('report_type', $reportType)
            ->assertJsonPath('data.per_page', 15);
        expect($jsonResp->json('data.data'))->toBeArray()->not->toBeEmpty();

        $xlsxResp = $this->actingAs($ctx['admin'])
            ->get(route('examinations.reports.export.xlsx', ['report_type' => $reportType]));
        $xlsxResp->assertOk();
        $xlsxBytes = file_get_contents($xlsxResp->getFile()->getPathname());
        expect($xlsxBytes)->not->toBeFalse()
            ->and(strlen((string) $xlsxBytes))->toBeGreaterThan(200)
            ->and(str_starts_with((string) $xlsxBytes, 'PK'))->toBeTrue();

        $pdfResp = $this->actingAs($ctx['admin'])
            ->get(route('examinations.reports.export.pdf', ['report_type' => $reportType]));
        $pdfResp->assertOk();
        $pdfBytes = $pdfResp->getContent();
        expect(strlen((string) $pdfBytes))->toBeGreaterThan(1000)
            ->and(str_starts_with((string) $pdfBytes, '%PDF-'))->toBeTrue();
    }
});

test('strict authorization and IDOR enforcement across teacher, invigilator, branch manager, student, and parent', function (): void {
    $ctx = setupExaminationsContext();

    // Exam A: Math + Class 5A in Branch A (assigned to teacherUser)
    $assignedExam = Exam::query()->create([
        'code' => 'EXM-AUTH-A',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Assigned Math Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $ctx['admin']->id,
    ]);
    $assignedExam->targetClasses()->sync([$ctx['classA']->id]);

    // Exam B: Science + Class 5B in Branch A (NOT assigned to teacherUser, NOT assigned to invigilatorUser)
    $unassignedExam = Exam::query()->create([
        'code' => 'EXM-AUTH-B',
        'exam_type_id' => $ctx['examType']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'branch_id' => $ctx['branchA']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['science']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Unassigned Science Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $ctx['admin']->id,
    ]);
    $unassignedExam->targetClasses()->sync([$ctx['classB']->id]);

    // Exam C: Branch B (West) exam -> Branch Manager A must NOT access it
    $branchBExam = Exam::query()->create([
        'code' => 'EXM-AUTH-WEST',
        'exam_type_id' => $ctx['examType']->id,
        'branch_id' => $ctx['branchB']->id,
        'academic_year_id' => $ctx['year']->id,
        'academic_term_id' => $ctx['term']->id,
        'subject_id' => $ctx['math']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'West Branch Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $ctx['admin']->id,
    ]);
    $branchBExam->targetClasses()->sync([$ctx['classWest']->id]);

    // Assign invigilatorUser ONLY to assignedExam
    $committee = ExamCommittee::query()->create([
        'branch_id' => $ctx['branchA']->id,
        'exam_period_id' => $ctx['examPeriod']->id,
        'code' => 'COM-AUTH',
        'name_en' => 'Auth Committee',
        'name_ar' => 'لجنة الصلاحيات',
        'type' => 'standard',
        'status' => 'active',
    ]);
    ExamInvigilatorAssignment::query()->create([
        'exam_id' => $assignedExam->id,
        'exam_committee_id' => $committee->id,
        'staff_profile_id' => $ctx['invigilatorStaff']->id,
        'role' => 'primary',
    ]);

    // 1. Teacher: allowed on assignedExam, forbidden (403) on unassignedExam and branchBExam
    $this->actingAs($ctx['teacherUser'])
        ->post(route('examinations.grading.offline-score', $assignedExam), [
            'student_id' => $ctx['student1']->id,
            'raw_score' => 40,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['teacherUser'])
        ->post(route('examinations.grading.offline-score', $unassignedExam), [
            'student_id' => $ctx['student3']->id,
            'raw_score' => 40,
        ])
        ->assertForbidden();

    $this->actingAs($ctx['teacherUser'])
        ->postJson(route('examinations.exams.check-conflicts', $branchBExam))
        ->assertForbidden();

    // 2. Invigilator: allowed roll call on assignedExam, forbidden (403) on unassignedExam
    $this->actingAs($ctx['invigilatorUser'])
        ->post(route('examinations.invigilator.roll-call', $assignedExam), [
            'entries' => [
                ['student_id' => $ctx['student1']->id, 'status' => ExamParticipationStatus::Present->value],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['invigilatorUser'])
        ->post(route('examinations.invigilator.roll-call', $unassignedExam), [
            'entries' => [
                ['student_id' => $ctx['student3']->id, 'status' => ExamParticipationStatus::Present->value],
            ],
        ])
        ->assertForbidden();

    // 3. Branch Manager A: allowed on Branch A, forbidden (403) on Branch B
    $this->actingAs($ctx['branchManagerA'])
        ->postJson(route('examinations.exams.check-conflicts', $assignedExam))
        ->assertOk();

    $this->actingAs($ctx['branchManagerA'])
        ->postJson(route('examinations.exams.check-conflicts', $branchBExam))
        ->assertForbidden();

    $this->actingAs($ctx['branchManagerA'])
        ->post(route('examinations.committees.store'), [
            'branch_id' => $ctx['branchB']->id,
            'code' => 'COM-WEST-FORBIDDEN',
            'name_en' => 'West Forbidden',
            'name_ar' => 'لجنة ممنوعة',
        ])
        ->assertForbidden();

    // 4. Student & Parent: 403 on all admin/grading/invigilator/committee/report endpoints
    foreach ([$ctx['student1User'], $ctx['guardianAllowedUser']] as $externalUser) {
        $this->actingAs($externalUser)->get(route('examinations.index'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('examinations.question-bank.index'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('examinations.grading.show', $assignedExam))->assertForbidden();
        $this->actingAs($externalUser)->get(route('examinations.paper-builder.show', $assignedExam))->assertForbidden();
        $this->actingAs($externalUser)->get(route('examinations.invigilator.exam-day'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('examinations.reports.index'))->assertForbidden();
        $this->actingAs($externalUser)->post(route('examinations.grading.offline-score', $assignedExam), [
            'student_id' => $ctx['student1']->id,
            'raw_score' => 50,
        ])->assertForbidden();
    }
});
