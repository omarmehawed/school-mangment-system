<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Models\AuthenticationLog;
use App\Modules\Auth\Models\Role;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Services\LearningSpaceSyncService;
use App\Modules\Portals\Models\LostAndFoundItem;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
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

/**
 * Clean, single-school, single-branch full-system demo seeder.
 * Refuses to run in production.
 */
final class FullSystemSingleBranchDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('FullSystemSingleBranchDemoSeeder cannot run in production.');

            return;
        }

        // 1. Baseline catalogs & RBAC
        $this->call([
            RolesAndPermissionsSeeder::class,
            LeaveTypeSeeder::class,
            StaffClassificationSeeder::class,
            StudentDocumentTypeSeeder::class,
            StudentAffairsCatalogSeeder::class,
        ]);

        // Ensure portal permissions are synced on Student, Teacher, Parent roles
        $portalPerms = [
            'Student' => ['portal.student.access', 'examinations.online.take', 'core.dashboard.view', 'timetable.view', 'homework.view', 'homework.submit', 'results.view'],
            'Teacher' => ['teacher_portal.access', 'core.dashboard.view', 'students.view', 'subjects.view', 'classes.view', 'timetable.view', 'attendance.view', 'attendance.record', 'homework.view', 'homework.create', 'homework.grade'],
            'Parent' => ['portal.parent.access', 'portal.requests.create', 'core.dashboard.view', 'attendance.view', 'homework.view', 'results.view', 'installments.view'],
        ];
        foreach ($portalPerms as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            foreach ($perms as $permName) {
                $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
                $role->givePermissionTo($perm);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 2. Single School & Single Branch
        $school = SchoolProfile::query()->firstOrCreate(
            ['code' => 'ALNOOR'],
            [
                'name_en' => 'Al-Noor International School',
                'name_ar' => 'مدرسة النور الدولية',
                'setup_completed_at' => now(),
            ],
        );

        $school->branding()->firstOrCreate([], [
            'primary_color' => '#1d4ed8',
            'secondary_color' => '#0f172a',
            'accent_color' => '#0284c7',
        ]);

        $school->localization()->firstOrCreate([], [
            'default_locale' => 'en',
            'enabled_locales' => ['en', 'ar'],
            'timezone' => 'Africa/Cairo',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'week_start_day' => 0,
            'number_format' => 'western',
            'currency_code' => 'EGP',
        ]);

        foreach (ModuleRegistry::all() as $moduleDef) {
            SchoolModuleSetting::query()->firstOrCreate(
                ['school_profile_id' => $school->id, 'module_key' => $moduleDef['key']],
                ['is_enabled' => $moduleDef['availability'] === 'available'],
            );
        }

        $branch = Branch::query()->firstOrCreate(
            ['code' => 'MAIN'],
            [
                'school_profile_id' => $school->id,
                'name_en' => 'Main Campus',
                'name_ar' => 'الفرع الرئيسي',
                'status' => 'active',
                'is_default' => true,
            ],
        );

        $year = AcademicYear::query()->firstOrCreate(
            ['code' => 'AY-2026'],
            [
                'school_profile_id' => $school->id,
                'name_en' => '2026-2027',
                'name_ar' => '2026-2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'status' => 'active',
                'is_current' => true,
            ],
        );

        AcademicTerm::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'code' => 'T1-2026'],
            [
                'name_en' => 'First Term',
                'name_ar' => 'الفصل الدراسي الأول',
                'start_date' => '2026-09-01',
                'end_date' => '2027-01-20',
                'status' => 'active',
            ],
        );

        AcademicTerm::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'code' => 'T2-2026'],
            [
                'name_en' => 'Second Term',
                'name_ar' => 'الفصل الدراسي الثاني',
                'start_date' => '2027-02-01',
                'end_date' => '2027-06-30',
                'status' => 'planned',
            ],
        );

        // 3. Academic Structure (Single Branch)
        $stage = EducationalStage::query()->create([
            'name_en' => 'Middle School',
            'name_ar' => 'المرحلة الإعدادية',
            'code' => 'MID',
            'status' => 'active',
        ]);

        $grade = GradeLevel::query()->create([
            'educational_stage_id' => $stage->id,
            'name_en' => 'Grade 8',
            'name_ar' => 'الصف الثامن',
            'code' => 'G8',
            'status' => 'active',
        ]);

        $classA = SchoolClass::query()->create([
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

        $classB = SchoolClass::query()->create([
            'branch_id' => $branch->id,
            'academic_year_id' => $year->id,
            'grade_level_id' => $grade->id,
            'name_en' => 'Class 8B',
            'name_ar' => 'فصل 8ب',
            'section_name' => 'B',
            'code' => '8B',
            'capacity' => 30,
            'status' => 'active',
        ]);

        Classroom::query()->create([
            'branch_id' => $branch->id,
            'name' => 'Room 201',
            'code' => 'R201',
            'building' => 'Main Building',
            'floor' => '2',
            'room_type' => ClassroomType::cases()[0]->value,
            'capacity' => 30,
            'status' => 'active',
        ]);

        $mathDept = AcademicDepartment::query()->create([
            'name_en' => 'Mathematics & Science',
            'name_ar' => 'الرياضيات والعلوم',
            'code' => 'STEM',
            'status' => 'active',
        ]);

        $langDept = AcademicDepartment::query()->create([
            'name_en' => 'Languages',
            'name_ar' => 'اللغات',
            'code' => 'LANG',
            'status' => 'active',
        ]);

        $math = Subject::query()->create([
            'academic_department_id' => $mathDept->id,
            'name_en' => 'Mathematics',
            'name_ar' => 'الرياضيات',
            'code' => 'MATH-8',
            'status' => 'active',
        ]);

        $science = Subject::query()->create([
            'academic_department_id' => $mathDept->id,
            'name_en' => 'Science',
            'name_ar' => 'العلوم',
            'code' => 'SCI-8',
            'status' => 'active',
        ]);

        $english = Subject::query()->create([
            'academic_department_id' => $langDept->id,
            'name_en' => 'English Language',
            'name_ar' => 'اللغة الإنجليزية',
            'code' => 'ENG-8',
            'status' => 'active',
        ]);

        $arabic = Subject::query()->create([
            'academic_department_id' => $langDept->id,
            'name_en' => 'Arabic Language',
            'name_ar' => 'اللغة العربية',
            'code' => 'ARB-8',
            'status' => 'active',
        ]);

        // 4. Users & Profiles
        $admin = User::query()->create([
            'name' => 'Omar Al-Admin',
            'username' => 'admin',
            'email' => 'admin@school.local',
            'password' => 'Password123!',
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

        $teacher1User = User::query()->create([
            'name' => 'Ahmed Hassan',
            'username' => 'teacher',
            'email' => 'teacher@school.local',
            'password' => 'Password123!',
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        $teacher1User->assignRole('Teacher');

        $staff1 = StaffProfile::query()->create([
            'user_id' => $teacher1User->id,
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
        ]);
        $teacher1Profile = TeacherProfile::query()->create(['staff_profile_id' => $staff1->id]);

        $teacher2User = User::query()->create([
            'name' => 'Sara Ali',
            'username' => 'teacher2',
            'email' => 'teacher2@school.local',
            'password' => 'Password123!',
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        $teacher2User->assignRole('Teacher');

        $staff2 = StaffProfile::query()->create([
            'user_id' => $teacher2User->id,
            'branch_id' => $branch->id,
            'employee_number' => 'EMP-2026-002',
            'staff_type' => 'teacher',
            'hire_date' => '2026-09-01',
            'first_name_en' => 'Sara',
            'last_name_en' => 'Ali',
            'first_name_ar' => 'سارة',
            'last_name_ar' => 'علي',
            'job_title_en' => 'Languages Teacher',
            'job_title_ar' => 'معلمة لغات',
            'status' => 'active',
        ]);
        $teacher2Profile = TeacherProfile::query()->create(['staff_profile_id' => $staff2->id]);

        foreach ([$math, $science] as $subj) {
            TeachingAssignment::query()->create([
                'teacher_profile_id' => $teacher1Profile->id,
                'subject_id' => $subj->id,
                'school_class_id' => $classA->id,
                'academic_year_id' => $year->id,
                'is_active' => true,
                'status' => 'active',
                'effective_from' => '2026-09-01',
            ]);
        }

        foreach ([$english, $arabic] as $subj) {
            TeachingAssignment::query()->create([
                'teacher_profile_id' => $teacher2Profile->id,
                'subject_id' => $subj->id,
                'school_class_id' => $classA->id,
                'academic_year_id' => $year->id,
                'is_active' => true,
                'status' => 'active',
                'effective_from' => '2026-09-01',
            ]);
        }

        // Students
        $student1User = User::query()->create([
            'name' => 'Youssef Tarek',
            'username' => 'student',
            'email' => 'student@school.local',
            'password' => 'Password123!',
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        $student1User->assignRole('Student');

        $student1 = Student::query()->create([
            'user_id' => $student1User->id,
            'student_number' => 'STU-2026-001',
            'first_name' => 'Youssef',
            'father_full_name' => 'Tarek Mansour',
            'gender' => 'male',
            'status' => 'active',
        ]);

        StudentEnrollment::query()->create([
            'enrollment_number' => 'ENR-2026-001',
            'student_id' => $student1->id,
            'academic_year_id' => $year->id,
            'branch_id' => $branch->id,
            'grade_level_id' => $grade->id,
            'school_class_id' => $classA->id,
            'start_date' => '2026-09-01',
            'enrollment_date' => '2026-09-01',
            'enrollment_status' => 'active',
        ]);

        $student2User = User::query()->create([
            'name' => 'Mariam Tarek',
            'username' => 'student2',
            'email' => 'student2@school.local',
            'password' => 'Password123!',
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        $student2User->assignRole('Student');

        $student2 = Student::query()->create([
            'user_id' => $student2User->id,
            'student_number' => 'STU-2026-002',
            'first_name' => 'Mariam',
            'father_full_name' => 'Tarek Mansour',
            'gender' => 'female',
            'status' => 'active',
        ]);

        StudentEnrollment::query()->create([
            'enrollment_number' => 'ENR-2026-002',
            'student_id' => $student2->id,
            'academic_year_id' => $year->id,
            'branch_id' => $branch->id,
            'grade_level_id' => $grade->id,
            'school_class_id' => $classB->id,
            'start_date' => '2026-09-01',
            'enrollment_date' => '2026-09-01',
            'enrollment_status' => 'active',
        ]);

        // Parent linked to both children
        $parentUser = User::query()->create([
            'name' => 'Tarek Mansour',
            'username' => 'parent',
            'email' => 'parent@school.local',
            'password' => 'Password123!',
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        $parentUser->assignRole('Parent');

        $guardian = Guardian::query()->create([
            'user_id' => $parentUser->id,
            'first_name_en' => 'Tarek',
            'last_name_en' => 'Mansour',
            'primary_phone' => '01055555555',
        ]);

        foreach ([$student1, $student2] as $st) {
            StudentGuardian::query()->create([
                'student_id' => $st->id,
                'guardian_id' => $guardian->id,
                'relationship_type' => 'father',
                'is_primary_contact' => true,
                'can_receive_school_communications' => true,
            ]);
        }

        // 5. Learning Spaces & Homework
        app(LearningSpaceSyncService::class)->syncFromTeachingAssignments($year->id, $admin);
        $mathSpace = LearningSpace::query()->where('subject_id', $math->id)->first();
        if ($mathSpace !== null) {
            Homework::query()->create([
                'learning_space_id' => $mathSpace->id,
                'academic_year_id' => $year->id,
                'school_class_id' => $classA->id,
                'subject_id' => $math->id,
                'created_by' => $teacher1User->id,
                'title' => 'Algebra Worksheet #1',
                'instructions' => 'Complete exercises 1 through 10 on linear equations.',
                'submission_type' => HomeworkSubmissionType::Text,
                'status' => HomeworkStatus::Published,
                'max_score' => 20,
                'due_at' => now()->addDays(3),
                'published_at' => now()->subDay(),
            ]);
        }

        // 6. Lost & Found & Transfer Request
        LostAndFoundItem::query()->create([
            'branch_id' => $branch->id,
            'title' => 'Blue Casio Scientific Calculator',
            'description' => 'Found near Room 201 after the Mathematics period.',
            'found_date' => now()->subDay()->toDateString(),
            'location_found' => 'Main Building — Floor 2',
            'status' => LostAndFoundItem::STATUS_PUBLISHED,
            'published_by' => $admin->id,
        ]);

        StudentTransferRequest::query()->create([
            'student_id' => $student1->id,
            'from_school_class_id' => $classA->id,
            'requested_school_class_id' => $classB->id,
            'requested_by_user_id' => $student1User->id,
            'reason' => 'Prefer afternoon study group in Class 8B.',
            'status' => StudentTransferRequest::STATUS_PENDING,
        ]);

        // 7. Sample Authentication Log for Active Sessions display
        AuthenticationLog::query()->create([
            'user_id' => $admin->id,
            'attempted_identifier' => $admin->email,
            'event_type' => AuthEventType::LoginSucceeded,
            'result' => 'success',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0.0.0',
            'created_at' => now(),
        ]);

        $this->command?->info('FullSystemSingleBranchDemoSeeder completed successfully!');
    }
}
