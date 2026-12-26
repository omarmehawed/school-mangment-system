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
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamCommitteeRoom;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Portals\Models\LostAndFoundItem;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{
 *   school: SchoolProfile,
 *   branchA: Branch,
 *   branchB: Branch,
 *   year: AcademicYear,
 *   grade: GradeLevel,
 *   subject: Subject,
 *   classA: SchoolClass,
 *   classB: SchoolClass,
 *   studentUser: User,
 *   student: Student,
 *   enrollment: StudentEnrollment,
 *   teacherUser: User,
 *   parentUser: User,
 *   guardian: Guardian,
 *   link: StudentGuardian,
 * }
 */
function seedBatch5ParentPortalFixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Batch5 Academy',
        'name_ar' => 'أكاديمية الدفعة الخامسة',
        'code' => 'B5-ACAD',
    ]);

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Branch A',
        'name_ar' => 'فرع أ',
        'code' => 'B5-A',
        'status' => 'active',
        'is_default' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Branch B',
        'name_ar' => 'فرع ب',
        'code' => 'B5-B',
        'status' => 'active',
        'is_default' => false,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627-B5',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Preparatory',
        'name_ar' => 'الإعدادية',
        'code' => 'PREP-B5',
        'display_order' => 1,
        'status' => 'active',
        'student_portal_enabled' => true,
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 8',
        'name_ar' => 'الصف الثامن',
        'code' => 'G8-B5',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $dept = AcademicDepartment::query()->create([
        'name_en' => 'Math Dept',
        'name_ar' => 'قسم الرياضيات',
        'code' => 'MATH-B5',
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MTH-B5',
        'status' => 'active',
    ]);

    $classA = SchoolClass::query()->create([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => '8-A',
        'name_ar' => '8-أ',
        'section_name' => 'A',
        'code' => '8A-B5',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classB = SchoolClass::query()->create([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => '8-B',
        'name_ar' => '8-ب',
        'section_name' => 'B',
        'code' => '8B-B5',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $studentUser = User::factory()->create(['name' => 'Student B5']);
    $studentUser->assignRole('Student');
    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'STU-B5-001',
        'first_name_en' => 'Nour',
        'last_name_en' => 'Khaled',
        'first_name_ar' => 'نور',
        'last_name_ar' => 'خالد',
        'gender' => 'female',
        'status' => 'active',
        'branch_id' => $branchA->id,
    ]);
    $enrollment = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-B5-001',
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active,
    ]);

    $teacherUser = User::factory()->create(['name' => 'Teacher B5']);
    $teacherUser->assignRole('Teacher');
    $staff = StaffProfile::query()->create([
        'employee_number' => 'EMP-B5-01',
        'user_id' => $teacherUser->id,
        'first_name_en' => 'Teacher',
        'last_name_en' => 'B5',
        'branch_id' => $branchA->id,
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2025-09-01',
        'status' => StaffStatus::Active,
    ]);
    TeacherProfile::query()->create([
        'staff_profile_id' => $staff->id,
        'academic_department_id' => $dept->id,
        'teacher_code' => 'TCH-B5-01',
        'profile_status' => 'active',
    ]);

    $parentUser = User::factory()->create(['name' => 'Parent B5']);
    $parentUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id,
        'first_name_en' => 'Khaled',
        'last_name_en' => 'Guardian',
        'primary_phone' => '01099887766',
    ]);
    $link = StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_receive_school_communications' => true,
        'can_view_financial' => true,
    ]);

    return compact(
        'school',
        'branchA',
        'branchB',
        'year',
        'grade',
        'subject',
        'classA',
        'classB',
        'studentUser',
        'student',
        'enrollment',
        'teacherUser',
        'parentUser',
        'guardian',
        'link',
    );
}

it('returns 200 for all 16 /portal/parent/* GET routes for Parent and 403 for Student and Teacher', function (): void {
    $this->withoutVite();
    $fx = seedBatch5ParentPortalFixture();

    $routes = [
        '/portal/parent',
        '/portal/parent/children',
        '/portal/parent/attendance',
        '/portal/parent/timetable',
        '/portal/parent/homework',
        '/portal/parent/online-exams',
        '/portal/parent/exam-schedule',
        '/portal/parent/results',
        '/portal/parent/fees',
        '/portal/parent/payments',
        '/portal/parent/requests',
        '/portal/parent/transfers',
        '/portal/parent/summons',
        '/portal/parent/lost-and-found',
        '/portal/parent/notifications',
        '/portal/parent/profile',
    ];

    expect($routes)->toHaveCount(16);

    foreach ($routes as $url) {
        $this->actingAs($fx['parentUser'])->get($url)->assertOk();
        $this->actingAs($fx['studentUser'])->get($url)->assertForbidden();
        $this->actingAs($fx['teacherUser'])->get($url)->assertForbidden();
    }
});

it('enforces can_view_financial and finance module toggle on My Fees and Payments', function (): void {
    $this->withoutVite();
    $fx = seedBatch5ParentPortalFixture();

    // 1. Finance module disabled -> finance_enabled = false
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $fx['school']->id, 'module_key' => 'finance'],
        ['is_enabled' => false],
    );

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/fees')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/fees')
            ->where('financeEnabled', false)
        );

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/payments')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/payments')
            ->where('financeEnabled', false)
        );

    // 2. Finance module enabled, but guardian link has can_view_financial = false
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $fx['school']->id, 'module_key' => 'finance'],
        ['is_enabled' => true],
    );
    $fx['link']->update(['can_view_financial' => false]);

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/fees')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/fees')
            ->where('financeEnabled', true)
            ->where('canViewFinancial', false)
        );

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/payments')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/payments')
            ->where('financeEnabled', true)
            ->where('canViewFinancial', false)
        );

    // 3. Both enabled -> full access
    $fx['link']->update(['can_view_financial' => true]);

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/fees')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/fees')
            ->where('financeEnabled', true)
            ->where('canViewFinancial', true)
        );
});

it('displays Exam Card seat allocations and issuance state on /portal/parent/exam-schedule', function (): void {
    $this->withoutVite();
    $fx = seedBatch5ParentPortalFixture();

    // Before seat allocation -> not issued
    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/exam-schedule')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/exam-schedule')
            ->where('exam_card.is_issued', false)
            ->has('exam_card.allocations', 0)
        );

    // Create exam + committee + room + seat allocation
    $examType = ExamType::query()->create([
        'code' => 'B5-FIN',
        'name_en' => 'Final Exam',
        'name_ar' => 'الاختبار النهائي',
        'allows_online' => false,
        'allows_paper' => true,
        'needs_committees' => true,
        'needs_invigilators' => true,
        'retake_allowed' => false,
        'auto_grading_allowed' => false,
        'is_active' => true,
    ]);

    $exam = Exam::query()->create([
        'code' => 'EXM-B5-1',
        'exam_type_id' => $examType->id,
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year']->id,
        'subject_id' => $fx['subject']->id,
        'grade_level_id' => $fx['grade']->id,
        'title' => 'Final Math Exam',
        'max_score' => 100,
        'pass_mark' => 50,
        'duration_minutes' => 90,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
    ]);
    $exam->targetClasses()->sync([$fx['classA']->id]);

    $committee = ExamCommittee::query()->create([
        'branch_id' => $fx['branchA']->id,
        'code' => 'COM-B5-1',
        'name_en' => 'Hall 1',
        'name_ar' => 'قاعة 1',
        'status' => 'active',
    ]);
    $classroom = Classroom::query()->create([
        'branch_id' => $fx['branchA']->id,
        'name' => 'Room 101',
        'code' => 'R101-B5',
        'building' => 'Main',
        'floor' => '1',
        'room_type' => ClassroomType::cases()[0]->value,
        'capacity' => 30,
        'status' => 'active',
    ]);
    $room = ExamCommitteeRoom::query()->create([
        'exam_committee_id' => $committee->id,
        'classroom_id' => $classroom->id,
        'exam_capacity' => 25,
    ]);

    ExamSeatAllocation::query()->create([
        'exam_id' => $exam->id,
        'student_id' => $fx['student']->id,
        'exam_committee_id' => $committee->id,
        'classroom_id' => $classroom->id,
        'seat_number' => 'A-14',
    ]);

    // After seat allocation -> issued with allocation details
    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/exam-schedule')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/exam-schedule')
            ->where('exam_card.is_issued', true)
            ->has('exam_card.allocations', 1)
            ->where('exam_card.allocations.0.seat_number', 'A-14')
        );
});

it('creates a pending student_transfer_requests row without mutating student_enrollments', function (): void {
    $fx = seedBatch5ParentPortalFixture();

    $this->actingAs($fx['parentUser'])
        ->post('/portal/parent/transfers', [
            'student_id' => $fx['student']->id,
            'requested_school_class_id' => $fx['classB']->id,
            'reason' => 'Requesting class transfer to join sibling schedule.',
        ])
        ->assertRedirect();

    $transfer = StudentTransferRequest::query()
        ->where('student_id', $fx['student']->id)
        ->first();

    expect($transfer)->not->toBeNull()
        ->and($transfer->status)->toBe(StudentTransferRequest::STATUS_PENDING)
        ->and($transfer->from_school_class_id)->toBe($fx['classA']->id)
        ->and($transfer->requested_school_class_id)->toBe($fx['classB']->id);

    // Active enrollment MUST remain untouched (classA)
    $fx['enrollment']->refresh();
    expect($fx['enrollment']->school_class_id)->toBe($fx['classA']->id);
});

it('scopes Lost & Found to published items in the selected child branch only', function (): void {
    $this->withoutVite();
    $fx = seedBatch5ParentPortalFixture();

    LostAndFoundItem::query()->create([
        'branch_id' => $fx['branchA']->id,
        'title' => 'Blue Backpack',
        'description' => 'Navy blue backpack with math notebook inside.',
        'location_found' => 'Playground',
        'found_date' => '2026-10-10',
        'status' => LostAndFoundItem::STATUS_PUBLISHED,
    ]);

    LostAndFoundItem::query()->create([
        'branch_id' => $fx['branchA']->id,
        'title' => 'Claimed Watch',
        'description' => 'Black digital watch.',
        'location_found' => 'Library',
        'found_date' => '2026-10-09',
        'status' => LostAndFoundItem::STATUS_CLAIMED,
    ]);

    LostAndFoundItem::query()->create([
        'branch_id' => $fx['branchB']->id,
        'title' => 'Other Branch Jacket',
        'description' => 'Red winter jacket.',
        'location_found' => 'Gym',
        'found_date' => '2026-10-08',
        'status' => LostAndFoundItem::STATUS_PUBLISHED,
    ]);

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/lost-and-found')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/lost-and-found')
            ->has('items', 1)
            ->where('items.0.title', 'Blue Backpack')
        );
});
