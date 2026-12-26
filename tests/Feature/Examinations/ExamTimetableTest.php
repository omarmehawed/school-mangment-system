<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\Examinations\Models\ExamTimetableEntry;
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
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

test('exam timetable enforces branch isolation for admin, subject scoping for teachers, grade scoping for students, and child scoping for parents', function () {
    $school = SchoolProfile::query()->create(['name_en' => 'TT School', 'name_ar' => 'مدرسة', 'code' => 'TTS']);
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch A', 'name_ar' => 'أ', 'code' => 'TTA', 'status' => 'active']);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch B', 'name_ar' => 'ب', 'code' => 'TTB', 'status' => 'active']);
    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'AYTT',
        'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => 'active', 'is_current' => true,
    ]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'TTP', 'status' => 'active']);
    $grade4 = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 4', 'name_ar' => 'الصف الرابع', 'code' => 'TTG4', 'status' => 'active']);
    $grade5 = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 5', 'name_ar' => 'الصف الخامس', 'code' => 'TTG5', 'status' => 'active']);
    $class4A = SchoolClass::query()->create(['branch_id' => $branchA->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade4->id, 'name_en' => '4A', 'name_ar' => '4أ', 'section_name' => 'A', 'code' => 'TT4A', 'capacity' => 30, 'status' => 'active']);

    $dept = AcademicDepartment::query()->create(['name_en' => 'Core', 'name_ar' => 'أساسي', 'code' => 'TTCORE', 'status' => 'active']);
    $english = Subject::query()->create(['academic_department_id' => $dept->id, 'name_en' => 'English', 'name_ar' => 'الإنجليزية', 'code' => 'TTENG', 'status' => 'active']);
    $math = Subject::query()->create(['academic_department_id' => $dept->id, 'name_en' => 'Math', 'name_ar' => 'الرياضيات', 'code' => 'TTMATH', 'status' => 'active']);

    // Branch-scoped admin in Branch A
    $branchAdminRole = Role::create(['name' => 'Branch Exam Coord', 'guard_name' => 'web', 'scope' => AuthorizationScope::BranchScoped, 'is_active' => true]);
    foreach (['examinations.view', 'examinations.manage'] as $p) {
        $branchAdminRole->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
    }
    $branchAdmin = User::factory()->create();
    $branchAdmin->assignRole($branchAdminRole);
    DB::table('user_branch_assignments')->insert(['user_id' => $branchAdmin->id, 'branch_id' => $branchA->id, 'created_at' => now(), 'updated_at' => now()]);

    // Branch admin can create in Branch A
    $this->actingAs($branchAdmin)
        ->post('/examinations/timetable', [
            'academic_year_id' => $year->id,
            'branch_id' => $branchA->id,
            'grade_level_id' => $grade4->id,
            'subject_id' => $english->id,
            'exam_date' => now()->addDays(2)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_or_committee' => 'Hall 1',
            'status' => 'published',
        ])
        ->assertRedirect();

    // Branch admin CANNOT create in Branch B (403)
    $this->actingAs($branchAdmin)
        ->post('/examinations/timetable', [
            'academic_year_id' => $year->id,
            'branch_id' => $branchB->id,
            'grade_level_id' => $grade4->id,
            'subject_id' => $english->id,
            'exam_date' => now()->addDays(2)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'status' => 'published',
        ])
        ->assertForbidden();

    // Add a Math exam for Grade 4 and an English exam for Grade 5 (Branch A)
    ExamTimetableEntry::query()->create([
        'academic_year_id' => $year->id, 'branch_id' => $branchA->id, 'grade_level_id' => $grade4->id, 'subject_id' => $math->id,
        'exam_date' => now()->addDays(3)->toDateString(), 'start_time' => '09:00', 'end_time' => '11:00', 'status' => 'published',
    ]);
    ExamTimetableEntry::query()->create([
        'academic_year_id' => $year->id, 'branch_id' => $branchA->id, 'grade_level_id' => $grade5->id, 'subject_id' => $english->id,
        'exam_date' => now()->addDays(4)->toDateString(), 'start_time' => '09:00', 'end_time' => '11:00', 'status' => 'published',
    ]);

    // Teacher assigned ONLY to English in Grade 4 (Class 4A) -> must see ONLY 1 entry (Grade 4 English), NOT Math or Grade 5!
    $teacherRole = Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
    $teacherRole->givePermissionTo(Permission::firstOrCreate(['name' => 'teacher_portal.access', 'guard_name' => 'web']));
    $teacherUser = User::factory()->create();
    $teacherUser->assignRole($teacherRole);
    $staff = StaffProfile::query()->create([
        'user_id' => $teacherUser->id, 'branch_id' => $branchA->id, 'employee_number' => 'EMP-TT1', 'staff_type' => 'teacher',
        'hire_date' => '2026-09-01', 'first_name_en' => 'Eng', 'last_name_en' => 'Teacher', 'status' => 'active',
    ]);
    $tp = TeacherProfile::query()->create(['staff_profile_id' => $staff->id]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $tp->id, 'subject_id' => $english->id, 'school_class_id' => $class4A->id,
        'academic_year_id' => $year->id, 'is_active' => true, 'status' => 'active', 'effective_from' => '2026-09-01',
    ]);

    $this->actingAs($teacherUser)
        ->get('/teacher/exam-timetable')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/exam-timetable')
            ->has('entries', 1)
            ->where('entries.0.subject_id', $english->id)
            ->where('entries.0.grade_level_id', $grade4->id)
        );

    // Student in Grade 4 -> sees BOTH Grade 4 exams (English + Math), NOT Grade 5
    $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'web']);
    $studentRole->givePermissionTo(Permission::firstOrCreate(['name' => 'portal.student.access', 'guard_name' => 'web']));
    $studentUser = User::factory()->create();
    $studentUser->assignRole($studentRole);
    $student = Student::query()->create(['user_id' => $studentUser->id, 'student_number' => 'STU-TT1', 'first_name' => 'Zaid', 'father_full_name' => 'Ali', 'gender' => 'male', 'status' => 'active']);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-TT1', 'student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branchA->id,
        'grade_level_id' => $grade4->id, 'school_class_id' => $class4A->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active',
    ]);

    $this->actingAs($studentUser)
        ->get('/portal/student/exam-timetable')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/exam-timetable')
            ->has('entries', 2)
        );

    // Parent linked to Student -> sees exam_timetable on consolidated /portal/parent/exam-schedule
    $parentRole = Role::firstOrCreate(['name' => 'Parent', 'guard_name' => 'web']);
    $parentRole->givePermissionTo(Permission::firstOrCreate(['name' => 'portal.parent.access', 'guard_name' => 'web']));
    $parentUser = User::factory()->create();
    $parentUser->assignRole($parentRole);
    $guardian = Guardian::query()->create(['user_id' => $parentUser->id, 'first_name_en' => 'Ali', 'last_name_en' => 'Hassan', 'primary_phone' => '01099999999']);
    StudentGuardian::query()->create(['student_id' => $student->id, 'guardian_id' => $guardian->id, 'relationship_type' => 'father', 'is_primary_contact' => true, 'can_receive_school_communications' => true]);

    $this->actingAs($parentUser)
        ->get('/portal/parent/exam-schedule')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/exam-schedule')
            ->has('exam_timetable', 2)
        );
});
