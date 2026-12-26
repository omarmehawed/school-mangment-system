<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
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
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PortalTestAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $rolePermMap = [
            'Student' => ['portal.student.access', 'examinations.online.take', 'core.dashboard.view', 'timetable.view', 'homework.view', 'homework.submit', 'results.view'],
            'Teacher' => ['teacher_portal.access', 'core.dashboard.view', 'students.view', 'subjects.view', 'classes.view', 'timetable.view', 'attendance.view', 'attendance.record', 'homework.view', 'homework.create', 'homework.grade'],
            'Parent' => ['portal.parent.access', 'portal.requests.create', 'core.dashboard.view', 'attendance.view', 'homework.view', 'results.view', 'installments.view'],
        ];

        foreach ($rolePermMap as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            foreach ($perms as $permName) {
                $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
                $role->givePermissionTo($perm);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $school = SchoolProfile::query()->first() ?? SchoolProfile::query()->create([
            'name_en' => 'Al-Noor International School',
            'name_ar' => 'مدرسة النور الدولية',
            'code' => 'ALNOOR',
        ]);

        $branch = Branch::query()->first() ?? Branch::query()->create([
            'school_profile_id' => $school->id,
            'name_en' => 'Main Branch',
            'name_ar' => 'الفرع الرئيسي',
            'code' => 'MAIN',
            'status' => 'active',
            'is_default' => true,
        ]);

        $year = AcademicYear::query()->where('is_current', true)->first()
            ?? AcademicYear::query()->first()
            ?? AcademicYear::query()->create([
                'school_profile_id' => $school->id,
                'name_en' => '2026-2027',
                'name_ar' => '2026-2027',
                'code' => 'AY-2026',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'status' => 'active',
                'is_current' => true,
            ]);

        $stage = EducationalStage::query()->first() ?? EducationalStage::query()->create([
            'name_en' => 'Middle School',
            'name_ar' => 'المرحلة الإعدادية',
            'code' => 'MID',
            'status' => 'active',
        ]);

        $grade = GradeLevel::query()->first() ?? GradeLevel::query()->create([
            'educational_stage_id' => $stage->id,
            'name_en' => 'Grade 8',
            'name_ar' => 'الصف الثامن',
            'code' => 'G8',
            'status' => 'active',
        ]);

        $schoolClass = SchoolClass::query()->where('academic_year_id', $year->id)->first()
            ?? SchoolClass::query()->first()
            ?? SchoolClass::query()->create([
                'branch_id' => $branch->id,
                'academic_year_id' => $year->id,
                'grade_level_id' => $grade->id,
                'name_en' => 'Class 8A',
                'name_ar' => 'فصل 8أ',
                'section_name' => 'A',
                'code' => '8A',
                'capacity' => 30,
                'status' => 'active',
            ]);

        $department = AcademicDepartment::query()->first() ?? AcademicDepartment::query()->create([
            'name_en' => 'Mathematics',
            'name_ar' => 'الرياضيات',
            'code' => 'MATH',
            'status' => 'active',
        ]);

        $subject = Subject::query()->first() ?? Subject::query()->create([
            'academic_department_id' => $department->id,
            'name_en' => 'Mathematics',
            'name_ar' => 'الرياضيات',
            'code' => 'MATH-101',
            'status' => 'active',
        ]);

        // 1. Teacher Account
        $teacherUser = User::query()->updateOrCreate(
            ['email' => 'teacher@school.local'],
            [
                'name' => 'Ahmed Hassan (Teacher)',
                'username' => 'teacher.test',
                'password' => 'Password123!',
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
                'must_change_password' => false,
            ],
        );
        $teacherUser->syncRoles(['Teacher']);

        $staffProfile = StaffProfile::query()->firstOrCreate(
            ['user_id' => $teacherUser->id],
            [
                'branch_id' => $branch->id,
                'employee_number' => 'EMP-2026-001',
                'staff_type' => 'teacher',
                'hire_date' => '2026-09-01',
                'first_name_en' => 'Ahmed',
                'last_name_en' => 'Hassan',
                'first_name_ar' => 'أحمد',
                'last_name_ar' => 'حسن',
                'job_title_en' => 'Senior Mathematics Teacher',
                'job_title_ar' => 'معلم أول رياضيات',
                'status' => 'active',
            ],
        );

        $teacherProfile = TeacherProfile::query()->firstOrCreate([
            'staff_profile_id' => $staffProfile->id,
        ]);

        TeachingAssignment::query()->firstOrCreate(
            [
                'teacher_profile_id' => $teacherProfile->id,
                'subject_id' => $subject->id,
                'school_class_id' => $schoolClass->id,
                'academic_year_id' => $year->id,
            ],
            [
                'is_active' => true,
                'status' => 'active',
                'effective_from' => '2026-09-01',
            ],
        );

        // 2. Student Account
        $studentUser = User::query()->updateOrCreate(
            ['email' => 'student@school.local'],
            [
                'name' => 'Youssef Tarek (Student)',
                'username' => 'student.test',
                'password' => 'Password123!',
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
                'must_change_password' => false,
            ],
        );
        $studentUser->syncRoles(['Student']);

        $student = Student::query()->firstOrCreate(
            ['user_id' => $studentUser->id],
            [
                'student_number' => 'STU-2026-001',
                'first_name' => 'Youssef',
                'father_full_name' => 'Tarek Mansour',
                'gender' => 'male',
                'status' => 'active',
            ],
        );

        StudentEnrollment::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
            ],
            [
                'enrollment_number' => 'ENR-2026-001',
                'branch_id' => $branch->id,
                'grade_level_id' => $grade->id,
                'school_class_id' => $schoolClass->id,
                'start_date' => '2026-09-01',
                'enrollment_date' => '2026-09-01',
                'enrollment_status' => 'active',
            ],
        );

        // 3. Parent Account
        $parentUser = User::query()->updateOrCreate(
            ['email' => 'parent@school.local'],
            [
                'name' => 'Tarek Mansour (Parent)',
                'username' => 'parent.test',
                'password' => 'Password123!',
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
                'must_change_password' => false,
            ],
        );
        $parentUser->syncRoles(['Parent']);

        $guardian = Guardian::query()->firstOrCreate(
            ['user_id' => $parentUser->id],
            [
                'first_name_en' => 'Tarek',
                'last_name_en' => 'Mansour',
                'primary_phone' => '01055555555',
            ],
        );

        StudentGuardian::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'guardian_id' => $guardian->id,
            ],
            [
                'relationship_type' => 'father',
                'is_primary_contact' => true,
                'can_receive_school_communications' => true,
            ],
        );
    }
}
