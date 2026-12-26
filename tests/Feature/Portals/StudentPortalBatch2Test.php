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
use App\Modules\Auth\Models\Role;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Services\LearningSpaceSyncService;
use App\Modules\Portals\Models\LostAndFoundItem;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{
 *   admin: User,
 *   teacherUser: User,
 *   parentUser: User,
 *   studentUser: User,
 *   student: Student,
 *   enrollment: StudentEnrollment,
 *   branch: Branch,
 *   otherBranch: Branch,
 *   year: AcademicYear,
 *   grade: GradeLevel,
 *   schoolClass: SchoolClass,
 *   targetClass: SchoolClass,
 *   otherClass: SchoolClass,
 *   classroom: Classroom,
 *   enrolledSubject: Subject,
 *   unenrolledSubject: Subject,
 *   assignedTeacherProfile: TeacherProfile,
 *   unrelatedTeacherProfile: TeacherProfile,
 *   space: LearningSpace,
 * }
 */
function seedStudentPortalBatch2Fixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Batch 2 Academy',
        'name_ar' => 'أكاديمية الدفعة الثانية',
        'code' => 'B2ACAD',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN-B2',
        'status' => 'active',
        'is_default' => true,
    ]);

    $otherBranch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'North Branch',
        'name_ar' => 'الفرع الشمالي',
        'code' => 'NORTH-B2',
        'status' => 'active',
        'is_default' => false,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627-B2',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    AcademicTerm::query()->create([
        'academic_year_id' => $year->id,
        'name_en' => 'Term 1',
        'name_ar' => 'الفصل الأول',
        'code' => 'T1-B2',
        'term_number' => 1,
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-15',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Preparatory',
        'name_ar' => 'الإعدادية',
        'code' => 'PREP-B2',
        'display_order' => 1,
        'status' => 'active',
        'student_portal_enabled' => true,
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 8',
        'name_ar' => 'الصف الثامن',
        'code' => 'G8-B2',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $department = AcademicDepartment::query()->create([
        'name_en' => 'STEM Dept',
        'name_ar' => 'قسم العلوم والرياضيات',
        'code' => 'STEM-B2',
        'status' => 'active',
    ]);

    $enrolledSubject = Subject::query()->create([
        'academic_department_id' => $department->id,
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MATH-B2',
        'status' => 'active',
    ]);

    $unenrolledSubject = Subject::query()->create([
        'academic_department_id' => $department->id,
        'name_en' => 'French',
        'name_ar' => 'الفرنسية',
        'code' => 'FR-B2',
        'status' => 'active',
    ]);

    $schoolClass = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 8A',
        'name_ar' => 'فصل 8أ',
        'section_name' => 'A',
        'code' => '8A-B2',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $targetClass = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 8B',
        'name_ar' => 'فصل 8ب',
        'section_name' => 'B',
        'code' => '8B-B2',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $otherClass = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 8C',
        'name_ar' => 'فصل 8ج',
        'section_name' => 'C',
        'code' => '8C-B2',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classroom = Classroom::query()->create([
        'branch_id' => $branch->id,
        'name' => 'Hall 201',
        'code' => 'H201-B2',
        'building' => 'Main',
        'floor' => '2',
        'room_type' => ClassroomType::cases()[0]->value,
        'capacity' => 30,
        'status' => 'active',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $teacherUser = User::factory()->create();
    $teacherUser->assignRole('Teacher');
    $assignedStaff = StaffProfile::query()->create([
        'user_id' => $teacherUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-B2-1',
        'staff_type' => 'teacher',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Assigned',
        'last_name_en' => 'Teacher',
        'first_name_ar' => 'معلم',
        'last_name_ar' => 'معين',
        'status' => 'active',
    ]);
    $assignedTeacherProfile = TeacherProfile::query()->create(['staff_profile_id' => $assignedStaff->id]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $assignedTeacherProfile->id,
        'subject_id' => $enrolledSubject->id,
        'school_class_id' => $schoolClass->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $unrelatedTeacherUser = User::factory()->create();
    $unrelatedTeacherUser->assignRole('Teacher');
    $unrelatedStaff = StaffProfile::query()->create([
        'user_id' => $unrelatedTeacherUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-B2-2',
        'staff_type' => 'teacher',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Unrelated',
        'last_name_en' => 'Teacher',
        'first_name_ar' => 'معلم',
        'last_name_ar' => 'غير مرتبط',
        'status' => 'active',
    ]);
    $unrelatedTeacherProfile = TeacherProfile::query()->create(['staff_profile_id' => $unrelatedStaff->id]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $unrelatedTeacherProfile->id,
        'subject_id' => $unenrolledSubject->id,
        'school_class_id' => $otherClass->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $studentUser = User::factory()->create();
    $studentUser->assignRole('Student');
    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'STU-B2-001',
        'first_name' => 'Youssef',
        'father_full_name' => 'Tarek Mansour',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $enrollment = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-B2-001',
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $schoolClass->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $parentUser = User::factory()->create();
    $parentUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id,
        'first_name_en' => 'Tarek',
        'last_name_en' => 'Mansour',
        'primary_phone' => '01055555555',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_receive_school_communications' => true,
    ]);

    app(LearningSpaceSyncService::class)->syncFromTeachingAssignments($year->id, $admin);
    $space = LearningSpace::query()
        ->where('school_class_id', $schoolClass->id)
        ->where('subject_id', $enrolledSubject->id)
        ->firstOrFail();

    return [
        'admin' => $admin,
        'teacherUser' => $teacherUser,
        'parentUser' => $parentUser,
        'studentUser' => $studentUser,
        'student' => $student,
        'enrollment' => $enrollment,
        'branch' => $branch,
        'otherBranch' => $otherBranch,
        'year' => $year,
        'grade' => $grade,
        'schoolClass' => $schoolClass,
        'targetClass' => $targetClass,
        'otherClass' => $otherClass,
        'classroom' => $classroom,
        'enrolledSubject' => $enrolledSubject,
        'unenrolledSubject' => $unenrolledSubject,
        'assignedTeacherProfile' => $assignedTeacherProfile,
        'unrelatedTeacherProfile' => $unrelatedTeacherProfile,
        'space' => $space,
    ];
}

test('all 13 student portal GET routes return 200 for Student and 403 for Admin, Teacher, and Parent', function (): void {
    $fx = seedStudentPortalBatch2Fixture();

    $routes = [
        '/portal/student',
        '/portal/student/subjects',
        "/portal/student/subjects/{$fx['enrolledSubject']->id}",
        '/portal/student/homework',
        '/portal/student/timetable',
        '/portal/student/attendance',
        '/portal/student/exam-card',
        '/portal/student/results',
        '/portal/student/teachers',
        '/portal/student/transfers',
        '/portal/student/lost-and-found',
        '/portal/student/notifications',
        '/portal/student/profile',
    ];

    foreach ($routes as $url) {
        $this->actingAs($fx['studentUser'])->get($url)->assertOk();
        $this->actingAs($fx['admin'])->get($url)->assertForbidden();
        $this->actingAs($fx['teacherUser'])->get($url)->assertForbidden();
        $this->actingAs($fx['parentUser'])->get($url)->assertForbidden();
    }
});

test('subject workspace returns 403 when student is not enrolled in that subject', function (): void {
    $fx = seedStudentPortalBatch2Fixture();

    $this->actingAs($fx['studentUser'])
        ->get("/portal/student/subjects/{$fx['enrolledSubject']->id}")
        ->assertOk();

    $this->actingAs($fx['studentUser'])
        ->get("/portal/student/subjects/{$fx['unenrolledSubject']->id}")
        ->assertForbidden();
});

test('homework filters and counts distinguish deadline status vs submission status', function (): void {
    $fx = seedStudentPortalBatch2Fixture();

    // 1. Open + not submitted -> todo
    $todoHw = Homework::query()->create([
        'learning_space_id' => $fx['space']->id,
        'school_class_id' => $fx['schoolClass']->id,
        'subject_id' => $fx['enrolledSubject']->id,
        'academic_year_id' => $fx['year']->id,
        'title' => 'Open Todo HW',
        'submission_type' => HomeworkSubmissionType::Text,
        'due_at' => now()->addDays(3),
        'status' => HomeworkStatus::Published,
        'created_by' => $fx['teacherUser']->id,
    ]);

    // 2. Open + submitted -> submitted
    $submittedHw = Homework::query()->create([
        'learning_space_id' => $fx['space']->id,
        'school_class_id' => $fx['schoolClass']->id,
        'subject_id' => $fx['enrolledSubject']->id,
        'academic_year_id' => $fx['year']->id,
        'title' => 'Submitted HW',
        'submission_type' => HomeworkSubmissionType::Text,
        'due_at' => now()->addDays(2),
        'status' => HomeworkStatus::Published,
        'created_by' => $fx['teacherUser']->id,
    ]);
    HomeworkSubmission::query()->create([
        'homework_id' => $submittedHw->id,
        'student_id' => $fx['student']->id,
        'student_enrollment_id' => $fx['enrollment']->id,
        'status' => SubmissionStatus::Submitted,
        'text_response' => 'My answer',
        'submitted_at' => now(),
    ]);

    // 3. Past due + not submitted -> closed
    $closedHw = Homework::query()->create([
        'learning_space_id' => $fx['space']->id,
        'school_class_id' => $fx['schoolClass']->id,
        'subject_id' => $fx['enrolledSubject']->id,
        'academic_year_id' => $fx['year']->id,
        'title' => 'Past Due Closed HW',
        'submission_type' => HomeworkSubmissionType::Text,
        'due_at' => now()->subDays(2),
        'status' => HomeworkStatus::Published,
        'created_by' => $fx['teacherUser']->id,
    ]);

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/homework?status=all')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/homework')
            ->where('filter', 'all')
            ->where('counts.all', 3)
            ->where('counts.todo', 1)
            ->where('counts.submitted', 1)
            ->where('counts.closed', 1)
            ->has('homework', 3));

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/homework?status=todo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter', 'todo')
            ->has('homework', 1)
            ->where('homework.0.id', $todoHw->id)
            ->where('homework.0.bucket', 'todo'));

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/homework?status=submitted')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter', 'submitted')
            ->has('homework', 1)
            ->where('homework.0.id', $submittedHw->id)
            ->where('homework.0.bucket', 'submitted'));

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/homework?status=closed')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter', 'closed')
            ->has('homework', 1)
            ->where('homework.0.id', $closedHw->id)
            ->where('homework.0.bucket', 'closed'));
});

test('academic teachers returns only teachers assigned to student active class and subjects', function (): void {
    $fx = seedStudentPortalBatch2Fixture();

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/teachers')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/teachers')
            ->has('teachers', 1)
            ->where('teachers.0.id', $fx['assignedTeacherProfile']->id));
});

test('transfer request creates pending StudentTransferRequest and never mutates student_enrollments', function (): void {
    $fx = seedStudentPortalBatch2Fixture();
    $originalClassId = $fx['enrollment']->school_class_id;

    $this->actingAs($fx['studentUser'])
        ->post('/portal/student/transfers', [
            'requested_school_class_id' => $fx['targetClass']->id,
            'reason' => 'Requesting transfer to Class 8B to be closer to study group.',
        ])
        ->assertRedirect();

    $request = StudentTransferRequest::query()
        ->where('student_id', $fx['student']->id)
        ->first();

    expect($request)->not->toBeNull();
    expect($request->status)->toBe(StudentTransferRequest::STATUS_PENDING);
    expect($request->from_school_class_id)->toBe($originalClassId);
    expect($request->requested_school_class_id)->toBe($fx['targetClass']->id);

    $fx['enrollment']->refresh();
    expect($fx['enrollment']->school_class_id)->toBe($originalClassId);
});

test('lost and found returns only published items for the student branch', function (): void {
    $fx = seedStudentPortalBatch2Fixture();

    $publishedSameBranch = LostAndFoundItem::query()->create([
        'branch_id' => $fx['branch']->id,
        'title' => 'Blue Backpack',
        'description' => 'Found near library entrance',
        'found_date' => '2026-10-01',
        'location_found' => 'Library',
        'status' => LostAndFoundItem::STATUS_PUBLISHED,
        'published_by' => $fx['admin']->id,
    ]);

    LostAndFoundItem::query()->create([
        'branch_id' => $fx['branch']->id,
        'title' => 'Claimed Bottle',
        'description' => 'Already returned',
        'found_date' => '2026-10-02',
        'location_found' => 'Cafeteria',
        'status' => LostAndFoundItem::STATUS_CLAIMED,
        'published_by' => $fx['admin']->id,
    ]);

    LostAndFoundItem::query()->create([
        'branch_id' => $fx['otherBranch']->id,
        'title' => 'Other Branch Jacket',
        'description' => 'Found in North Branch',
        'found_date' => '2026-10-03',
        'location_found' => 'Gym',
        'status' => LostAndFoundItem::STATUS_PUBLISHED,
        'published_by' => $fx['admin']->id,
    ]);

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/lost-and-found')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/lost-and-found')
            ->has('items', 1)
            ->where('items.0.id', $publishedSameBranch->id)
            ->where('items.0.title', 'Blue Backpack'));
});

test('exam card shows is_issued false when no allocations exist and per-subject allocations when issued', function (): void {
    $fx = seedStudentPortalBatch2Fixture();

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/exam-card')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/exam-card')
            ->where('is_issued', false)
            ->has('allocations', 0));

    $examType = ExamType::query()->create([
        'code' => 'B2-FIN',
        'name_en' => 'Final',
        'name_ar' => 'نهائي',
        'allows_online' => false,
        'allows_paper' => true,
        'needs_committees' => true,
        'needs_invigilators' => true,
        'retake_allowed' => false,
        'auto_grading_allowed' => false,
        'is_active' => true,
    ]);

    $exam = Exam::query()->create([
        'code' => 'EXM-B2-MATH',
        'exam_type_id' => $examType->id,
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $fx['year']->id,
        'subject_id' => $fx['enrolledSubject']->id,
        'grade_level_id' => $fx['grade']->id,
        'title' => 'Final Math Exam',
        'max_score' => 100,
        'pass_mark' => 50,
        'duration_minutes' => 90,
        'window_start_at' => now()->addDays(5),
        'window_end_at' => now()->addDays(5)->addMinutes(90),
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $fx['admin']->id,
    ]);

    $committee = ExamCommittee::query()->create([
        'branch_id' => $fx['branch']->id,
        'code' => 'COM-B2-1',
        'name_en' => 'Committee A',
        'name_ar' => 'لجنة أ',
        'status' => 'active',
    ]);

    ExamSeatAllocation::query()->create([
        'exam_id' => $exam->id,
        'exam_committee_id' => $committee->id,
        'classroom_id' => $fx['classroom']->id,
        'student_id' => $fx['student']->id,
        'seat_number' => 'A-12',
    ]);

    $this->actingAs($fx['studentUser'])
        ->get('/portal/student/exam-card')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/exam-card')
            ->where('is_issued', true)
            ->has('allocations', 1)
            ->where('allocations.0.exam_code', 'EXM-B2-MATH')
            ->where('allocations.0.committee_name_en', 'Committee A')
            ->where('allocations.0.seat_number', 'A-12'));
});
