<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\PriceListStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\CashDrawerSession;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\FinancialDocument;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Models\PaymentAllocation;
use App\Modules\Finance\Models\PaymentAttempt;
use App\Modules\Finance\Models\PaymentEvent;
use App\Modules\Finance\Models\PaymentGateway;
use App\Modules\Finance\Models\PaymentGatewayCategoryRoute;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\PayrollItem;
use App\Modules\Finance\Models\PayrollRun;
use App\Modules\Finance\Models\PriceList;
use App\Modules\Finance\Models\PriceListItem;
use App\Modules\Finance\Models\StaffSalaryProfile;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Services\FinancialDocumentPdfService;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\Finance\Services\PayrollService;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolBranding;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class CompleteDemoVerificationSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $password = Hash::make('Password123!');

        // 1. School Setup, Branding, Localization & All Enabled Modules (by string key!)
        $profile = SchoolProfile::query()->updateOrCreate(
            ['singleton_key' => 1],
            [
                'code' => 'NOOR-INTL',
                'name_en' => 'Al-Noor International School',
                'name_ar' => 'مدرسة النور الدولية',
                'primary_phone' => '+20 100 555 0100',
                'email' => 'info@alnoor.edu.eg',
                'address' => '15 Education District, New Cairo, Egypt',
            ],
        );

        SchoolBranding::query()->updateOrCreate(
            ['school_profile_id' => $profile->id],
            [
                'primary_color' => '#1d4ed8',
                'secondary_color' => '#0f172a',
                'accent_color' => '#0284c7',
            ],
        );

        SchoolLocalizationSetting::query()->updateOrCreate(
            ['school_profile_id' => $profile->id],
            [
                'default_locale' => 'en',
                'enabled_locales' => ['en', 'ar'],
                'currency_code' => 'EGP',
                'timezone' => 'Africa/Cairo',
            ],
        );

        foreach (ModuleRegistry::all() as $moduleDef) {
            SchoolModuleSetting::query()->updateOrCreate(
                ['school_profile_id' => $profile->id, 'module_key' => $moduleDef['key']],
                ['is_enabled' => true],
            );
        }

        $branch = Branch::query()->updateOrCreate(
            ['code' => 'MAIN'],
            [
                'school_profile_id' => $profile->id,
                'name_en' => 'Main Campus',
                'name_ar' => 'الفرع الرئيسي',
                'status' => 'active',
                'is_default' => true,
            ],
        );

        $year = AcademicYear::query()->updateOrCreate(
            ['code' => 'AY-2026-2027'],
            [
                'school_profile_id' => $profile->id,
                'name_en' => '2026-2027',
                'name_ar' => '2026-2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'status' => 'active',
                'is_current' => true,
            ],
        );

        $term = AcademicTerm::query()->updateOrCreate(
            ['academic_year_id' => $year->id, 'code' => 'T1'],
            [
                'name_en' => 'First Term',
                'name_ar' => 'الفصل الدراسي الأول',
                'sequence' => 1,
                'start_date' => '2026-09-01',
                'end_date' => '2027-01-20',
                'status' => 'active',
            ],
        );

        // 2. Stages, Grades (G4, G5, G6, G10), Classes & Subjects
        $primaryStage = EducationalStage::query()->updateOrCreate(
            ['code' => 'PRIMARY'],
            ['name_en' => 'Primary Stage', 'name_ar' => 'المرحلة الابتدائية', 'display_order' => 1, 'status' => 'active', 'student_portal_enabled' => true],
        );
        $highStage = EducationalStage::query()->updateOrCreate(
            ['code' => 'SECONDARY'],
            ['name_en' => 'Secondary Stage', 'name_ar' => 'المرحلة الثانوية', 'display_order' => 2, 'status' => 'active', 'student_portal_enabled' => true],
        );

        $gradeDefs = [
            ['code' => 'G4', 'stage' => $primaryStage, 'en' => 'Grade 4', 'ar' => 'الصف الرابع الابتدائي', 'order' => 4, 'price' => '10000.00'],
            ['code' => 'G5', 'stage' => $primaryStage, 'en' => 'Grade 5', 'ar' => 'الصف الخامس الابتدائي', 'order' => 5, 'price' => '12000.00'],
            ['code' => 'G6', 'stage' => $primaryStage, 'en' => 'Grade 6', 'ar' => 'الصف السادس الابتدائي', 'order' => 6, 'price' => '14000.00'],
            ['code' => 'G10', 'stage' => $highStage, 'en' => 'Grade 10', 'ar' => 'الصف الأول الثانوي', 'order' => 10, 'price' => '18000.00'],
        ];

        $grades = [];
        $classes = [];
        foreach ($gradeDefs as $gd) {
            $grade = GradeLevel::query()->updateOrCreate(
                ['code' => $gd['code']],
                [
                    'educational_stage_id' => $gd['stage']->id,
                    'name_en' => $gd['en'],
                    'name_ar' => $gd['ar'],
                    'display_order' => $gd['order'],
                    'status' => 'active',
                ],
            );
            $grades[$gd['code']] = $grade;
            $roomNum = (string) (100 + $gd['order']);
            $room = \App\Modules\Academic\Models\Classroom::query()->updateOrCreate(
                ['branch_id' => $branch->id, 'code' => 'RM-'.$roomNum],
                [
                    'name' => 'Room '.$roomNum,
                    'building' => 'Building A',
                    'floor' => $gd['order'] <= 3 ? '1st Floor' : '2nd Floor',
                    'room_number' => $roomNum,
                    'room_type' => 'standard',
                    'capacity' => 30,
                    'status' => 'active',
                ],
            );
            $classes[$gd['code']] = SchoolClass::query()->updateOrCreate(
                ['code' => $gd['code'].'-A', 'academic_year_id' => $year->id],
                [
                    'branch_id' => $branch->id,
                    'grade_level_id' => $grade->id,
                    'classroom_id' => $room->id,
                    'capacity' => 30,
                    'section_name' => 'A',
                    'name_en' => $gd['code'].' - Class A',
                    'name_ar' => $gd['ar'].' - فصل أ',
                    'status' => 'active',
                ],
            );
        }

        // Seed 2 Grade 4 students intentionally unassigned to any class for Class Roster modal testing
        foreach ([['STU-2026-UN1', 'Adam', 'Tarek', 'آدم', 'طارق'], ['STU-2026-UN2', 'Salma', 'Wael', 'سلمى', 'وائل']] as $uDef) {
            $uStu = $this->upsertStudent(
                ['student_number' => $uDef[0]],
                [
                    'first_name' => $uDef[1],
                    'father_full_name' => $uDef[2],
                    'first_name_en' => $uDef[1],
                    'last_name_en' => $uDef[2],
                    'first_name_ar' => $uDef[3],
                    'last_name_ar' => $uDef[4],
                    'gender' => $uDef[0] === 'STU-2026-UN1' ? 'male' : 'female',
                    'date_of_birth' => '2016-06-15',
                    'identification_type' => 'national_id',
                    'identification_number' => $uDef[0] === 'STU-2026-UN1' ? '31606150109911' : '31606150109922',
                    'status' => 'active',
                ],
            );
            StudentEnrollment::query()->firstOrCreate(
                ['student_id' => $uStu->id, 'academic_year_id' => $year->id],
                [
                    'enrollment_number' => 'ENR-'.$uDef[0],
                    'branch_id' => $branch->id,
                    'grade_level_id' => $grades['G4']->id,
                    'school_class_id' => null,
                    'enrollment_status' => EnrollmentStatus::Active,
                    'enrollment_date' => '2026-09-01',
                    'start_date' => '2026-09-01',
                ],
            );
        }

        $english = Subject::query()->updateOrCreate(
            ['code' => 'ENG'],
            ['name_en' => 'English Language', 'name_ar' => 'اللغة الإنجليزية', 'status' => 'active'],
        );
        $math = Subject::query()->updateOrCreate(
            ['code' => 'MATH'],
            ['name_en' => 'Mathematics', 'name_ar' => 'الرياضيات', 'status' => 'active'],
        );

        // 3. Core Demo Accounts (Admin, Teacher, Multi-Child Parent, 2 Child Logins)
        $admin = $this->upsertUser(
            ['email' => 'admin@school.local'],
            ['name' => 'Omar Al-Admin', 'username' => 'admin', 'password' => $password, 'status' => 'active'],
        );
        $admin->syncRoles(['School Administrator']);

        $teacherUser = $this->upsertUser(
            ['email' => 'teacher@school.local'],
            ['name' => 'Mr. Mohamed English', 'username' => 'teacher', 'password' => $password, 'status' => 'active'],
        );
        $teacherUser->syncRoles(['Teacher']);

        $staffProfile = StaffProfile::query()->updateOrCreate(
            ['user_id' => $teacherUser->id],
            [
                'employee_number' => 'EMP-2026-001',
                'branch_id' => $branch->id,
                'first_name' => 'Mohamed',
                'last_name' => 'El-Sayed',
                'first_name_en' => 'Mohamed',
                'last_name_en' => 'El-Sayed',
                'first_name_ar' => 'محمد',
                'last_name_ar' => 'السيد',
                'job_title_en' => 'English Teacher',
                'job_title_ar' => 'معلم لغة إنجليزية',
                'staff_type' => 'teacher',
                'hire_date' => '2026-09-01',
                'status' => 'active',
            ],
        );

        $teacherProfile = \App\Modules\Staff\Models\TeacherProfile::query()->firstOrCreate(
            ['staff_profile_id' => $staffProfile->id],
        );

        foreach (['G4', 'G5', 'G6'] as $gCode) {
            TeachingAssignment::query()->updateOrCreate(
                [
                    'teacher_profile_id' => $teacherProfile->id,
                    'academic_year_id' => $year->id,
                    'school_class_id' => $classes[$gCode]->id,
                    'subject_id' => $english->id,
                ],
                [
                    'academic_term_id' => $term->id,
                    'weekly_periods' => 4,
                    'is_active' => true,
                    'status' => 'active',
                    'effective_from' => '2026-09-01',
                ],
            );
        }

        $parentUser = $this->upsertUser(
            ['email' => 'parent@school.local'],
            ['name' => 'Tarek Mansour', 'username' => 'parent', 'password' => $password, 'status' => 'active'],
        );
        $parentUser->syncRoles(['Parent']);

        $guardian = Guardian::query()->updateOrCreate(
            ['user_id' => $parentUser->id],
            [
                'first_name_en' => 'Tarek',
                'last_name_en' => 'Mansour',
                'first_name_ar' => 'طارق',
                'last_name_ar' => 'منصور',
                'primary_phone' => '01055555555',
                'email' => 'parent@school.local',
            ],
        );

        // Child 1: Active & Fully Paid
        $child1User = $this->upsertUser(
            ['email' => 'student@school.local'],
            ['name' => 'Youssef Tarek Mansour', 'username' => 'student', 'password' => $password, 'status' => 'active'],
        );
        $child1User->syncRoles(['Student']);

        $child1 = $this->upsertStudent(
            ['student_number' => 'STU-2026-001'],
            [
                'user_id' => $child1User->id,
                'first_name' => 'Youssef',
                'father_full_name' => 'Tarek Mansour',
                'first_name_en' => 'Youssef',
                'last_name_en' => 'Mansour',
                'first_name_ar' => 'يوسف',
                'last_name_ar' => 'منصور',
                'date_of_birth' => '2016-05-12',
                'gender' => 'male',
                'primary_phone' => '01011112222',
                'personal_email' => 'student@school.local',
                'status' => StudentStatus::Active,
                'is_platform_suspended' => false,
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ],
        );

        // Child 2: Overdue Fees & Platform Suspended
        $child2User = $this->upsertUser(
            ['email' => 'student2@school.local'],
            ['name' => 'Mariam Tarek Mansour', 'username' => 'student2', 'password' => $password, 'status' => 'active'],
        );
        $child2User->syncRoles(['Student']);

        $child2 = $this->upsertStudent(
            ['student_number' => 'STU-2026-002'],
            [
                'user_id' => $child2User->id,
                'first_name' => 'Mariam',
                'father_full_name' => 'Tarek Mansour',
                'first_name_en' => 'Mariam',
                'last_name_en' => 'Mansour',
                'first_name_ar' => 'مريم',
                'last_name_ar' => 'منصور',
                'date_of_birth' => '2015-03-18',
                'gender' => 'female',
                'primary_phone' => '01033334444',
                'personal_email' => 'student2@school.local',
                'status' => StudentStatus::Active,
                'is_platform_suspended' => true,
                'platform_suspension_type' => 'financial',
                'platform_suspended_reason' => 'Overdue tuition installment',
                'platform_suspended_at' => now()->subDays(2),
                'platform_suspended_by' => $admin->id,
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ],
        );

        // Child 3: Missing Official Documents Suspension (tests direct doc upload on suspension!)
        $child3User = $this->upsertUser(
            ['email' => 'student3@school.local'],
            ['name' => 'Hana Tarek Mansour', 'username' => 'student3', 'password' => $password, 'status' => 'active'],
        );
        $child3User->syncRoles(['Student']);

        $child3 = $this->upsertStudent(
            ['student_number' => 'STU-2026-003'],
            [
                'user_id' => $child3User->id,
                'first_name' => 'Hana',
                'father_full_name' => 'Tarek Mansour',
                'first_name_en' => 'Hana',
                'last_name_en' => 'Mansour',
                'first_name_ar' => 'هنا',
                'last_name_ar' => 'منصور',
                'date_of_birth' => '2014-09-10',
                'gender' => 'female',
                'primary_phone' => '01033335555',
                'personal_email' => 'student3@school.local',
                'status' => StudentStatus::Active,
                'is_platform_suspended' => true,
                'platform_suspension_type' => 'missing_documents',
                'platform_suspended_reason' => 'Birth certificate & transfer certificate required',
                'platform_suspended_at' => now()->subDay(),
                'platform_suspended_by' => $admin->id,
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ],
        );

        foreach ([[$child1, 'G4'], [$child2, 'G5'], [$child3, 'G6']] as [$stu, $gCode]) {
            StudentGuardian::query()->updateOrCreate(
                ['student_id' => $stu->id, 'guardian_id' => $guardian->id],
                [
                    'relationship_type' => 'father',
                    'is_primary_contact' => true,
                    'can_view_academic' => true,
                    'can_view_financial' => true,
                    'portal_access_blocked' => false,
                    'created_by' => $admin->id,
                ],
            );
            StudentEnrollment::query()->updateOrCreate(
                ['student_id' => $stu->id, 'academic_year_id' => $year->id],
                [
                    'enrollment_number' => 'ENR-2026-'.$stu->id,
                    'branch_id' => $branch->id,
                    'grade_level_id' => $grades[$gCode]->id,
                    'school_class_id' => $classes[$gCode]->id,
                    'enrollment_status' => EnrollmentStatus::Active,
                    'enrollment_date' => '2026-09-01',
                    'start_date' => '2026-09-01',
                ],
            );
        }

        // 10+ Additional Realistic Students (including a 16-year-old for Legal-Age National ID highlight)
        $extraStudents = [
            ['num' => 'STU-2026-016', 'en' => ['Karim', 'Adel'], 'ar' => ['كريم', 'عادل'], 'dob' => now()->subYears(16)->toDateString(), 'gender' => 'male', 'grade' => 'G10'],
            ['num' => 'STU-2026-017', 'en' => ['Nour', 'Hossam'], 'ar' => ['نور', 'حسام'], 'dob' => '2016-01-10', 'gender' => 'female', 'grade' => 'G4'],
            ['num' => 'STU-2026-018', 'en' => ['Adam', 'Sherif'], 'ar' => ['آدم', 'شريف'], 'dob' => '2015-07-22', 'gender' => 'male', 'grade' => 'G5'],
            ['num' => 'STU-2026-019', 'en' => ['Salma', 'Khaled'], 'ar' => ['سلمى', 'خالد'], 'dob' => '2014-11-05', 'gender' => 'female', 'grade' => 'G6'],
            ['num' => 'STU-2026-020', 'en' => ['Zein', 'Mostafa'], 'ar' => ['زين', 'مصطفى'], 'dob' => '2016-04-14', 'gender' => 'male', 'grade' => 'G4'],
            ['num' => 'STU-2026-021', 'en' => ['Laila', 'Ahmed'], 'ar' => ['ليلى', 'أحمد'], 'dob' => '2015-09-30', 'gender' => 'female', 'grade' => 'G5'],
            ['num' => 'STU-2026-022', 'en' => ['Hamza', 'Waleed'], 'ar' => ['حمزة', 'وليد'], 'dob' => '2014-02-19', 'gender' => 'male', 'grade' => 'G6'],
            ['num' => 'STU-2026-023', 'en' => ['Farida', 'Samir'], 'ar' => ['فريدة', 'سمير'], 'dob' => '2016-08-08', 'gender' => 'female', 'grade' => 'G4'],
            ['num' => 'STU-2026-024', 'en' => ['Yassin', 'Ayman'], 'ar' => ['ياسين', 'أيمن'], 'dob' => '2015-12-01', 'gender' => 'male', 'grade' => 'G5'],
            ['num' => 'STU-2026-025', 'en' => ['Jana', 'Hany'], 'ar' => ['جنى', 'هاني'], 'dob' => '2014-06-25', 'gender' => 'female', 'grade' => 'G6'],
        ];

        foreach ($extraStudents as $idx => $es) {
            $s = $this->upsertStudent(
                ['student_number' => $es['num']],
                [
                    'first_name' => $es['en'][0],
                    'father_full_name' => $es['en'][1],
                    'first_name_en' => $es['en'][0],
                    'last_name_en' => $es['en'][1],
                    'first_name_ar' => $es['ar'][0],
                    'last_name_ar' => $es['ar'][1],
                    'date_of_birth' => $es['dob'],
                    'gender' => $es['gender'],
                    'status' => StudentStatus::Active,
                    'created_by' => $admin->id,
                    'updated_by' => $admin->id,
                ],
            );
            StudentEnrollment::query()->updateOrCreate(
                ['student_id' => $s->id, 'academic_year_id' => $year->id],
                [
                    'enrollment_number' => 'ENR-2026-EXTRA-'.($idx + 1),
                    'branch_id' => $branch->id,
                    'grade_level_id' => $grades[$es['grade']]->id,
                    'school_class_id' => $classes[$es['grade']]->id,
                    'enrollment_status' => EnrollmentStatus::Active,
                    'enrollment_date' => '2026-09-01',
                    'start_date' => '2026-09-01',
                ],
            );
        }

        // 4. Published Exam Timetable (Upcoming +2d, +5d, and In-Progress Now)
        if (Schema::hasTable('exam_timetable_entries')) {
            $examRows = [
                ['grade' => 'G4', 'subject' => $english, 'date' => now()->addDays(2)->toDateString(), 'start' => '09:00', 'end' => '11:00', 'room' => 'Hall A1'],
                ['grade' => 'G4', 'subject' => $math, 'date' => now()->addDays(5)->toDateString(), 'start' => '09:00', 'end' => '11:00', 'room' => 'Hall A2'],
                ['grade' => 'G5', 'subject' => $english, 'date' => now()->addDays(2)->toDateString(), 'start' => '09:00', 'end' => '11:00', 'room' => 'Hall B1'],
                ['grade' => 'G6', 'subject' => $english, 'date' => now()->toDateString(), 'start' => now()->subMinutes(15)->format('H:i'), 'end' => now()->addMinutes(45)->format('H:i'), 'room' => 'Hall C1'],
            ];
            foreach ($examRows as $er) {
                ExamTimetableEntry::query()->updateOrCreate(
                    [
                        'academic_year_id' => $year->id,
                        'grade_level_id' => $grades[$er['grade']]->id,
                        'subject_id' => $er['subject']->id,
                    ],
                    [
                        'branch_id' => $branch->id,
                        'academic_term_id' => $term->id,
                        'exam_date' => $er['date'],
                        'start_time' => $er['start'],
                        'end_time' => $er['end'],
                        'room_or_committee' => $er['room'],
                        'status' => 'published',
                        'created_by' => $admin->id,
                    ],
                );
            }
        }

        // 5. Finance: Clean 2-Pillar Default Categories (Tuition & Other Fees) + Grade Fee Matrix (EGP)
        $catTuition = BillableCategory::query()->updateOrCreate(['code' => 'TUITION'], ['name_en' => 'Tuition Fees', 'name_ar' => 'المصروفات الدراسية', 'category_type' => 'tuition', 'sort_order' => 1]);
        $catOther = BillableCategory::query()->updateOrCreate(['code' => 'OTHER_FEES'], ['name_en' => 'Other Fees', 'name_ar' => 'المصروفات الأخرى', 'category_type' => 'other', 'sort_order' => 2]);

        $itemTuition = BillableItem::query()->updateOrCreate(['code' => 'TUI-ANNUAL'], ['billable_category_id' => $catTuition->id, 'name_en' => 'Annual Tuition Fees', 'name_ar' => 'المصروفات الدراسية السنوية', 'billing_frequency' => 'annual']);

        foreach ($gradeDefs as $gd) {
            $pl = PriceList::query()->updateOrCreate(
                ['code' => 'PL-2026-'.$gd['code']],
                [
                    'academic_year_id' => $year->id,
                    'grade_level_id' => $grades[$gd['code']]->id,
                    'name_en' => "{$gd['en']} (2026-2027)",
                    'name_ar' => "{$gd['ar']} (2026-2027)",
                    'status' => PriceListStatus::Published,
                    'effective_from' => '2026-09-01',
                    'currency_code' => 'EGP',
                    'created_by' => $admin->id,
                ],
            );
            PriceListItem::query()->updateOrCreate(
                ['price_list_id' => $pl->id, 'billable_item_id' => $itemTuition->id, 'student_category_code' => null],
                ['price' => $gd['price']],
            );
        }

        $syncedGateways = app(\App\Modules\Finance\Services\EnvPaymentGatewaySyncService::class)->sync(true);
        $primaryOnlineGateway = $syncedGateways->firstWhere('provider_type', 'online');
        if ($primaryOnlineGateway !== null) {
            PaymentGatewayCategoryRoute::query()->updateOrCreate(
                ['billable_category_id' => $catTuition->id],
                ['payment_gateway_id' => $primaryOnlineGateway->id, 'allowed_online_methods' => 'both'],
            );
            PaymentGatewayCategoryRoute::query()->updateOrCreate(
                ['billable_category_id' => $catOther->id],
                ['payment_gateway_id' => $primaryOnlineGateway->id, 'allowed_online_methods' => 'both'],
            );
        }

        // Open Cash Drawer + Sample Transactions across All 3 Channels
        $drawer = CashDrawerSession::query()->firstOrCreate(
            ['branch_id' => $branch->id, 'status' => CashDrawerStatus::Open->value],
            [
                'cashier_user_id' => $admin->id,
                'session_number' => 'CDR-DEMO-001',
                'opening_float' => '1000.00',
                'expected_cash_total' => '1000.00',
                'currency_code' => 'EGP',
                'opened_at' => now(),
            ],
        );

        $billing = app(FinanceBillingService::class);
        $ledger = app(PaymentLedgerService::class);
        $pdf = app(FinancialDocumentPdfService::class);

        // Reset Child 1 & Child 2 demo financial accounts cleanly so re-seeding always produces exact math:
        // Child 1: 10,000 billed / 10,000 paid (Cash) / 0 remaining
        // Child 2: 12,000 billed / 4,000 paid (POS Visa + slip) / 8,000 remaining (3x4,000: 1 paid, 1 overdue, 1 upcoming)
        // Combined (Parent All Children): 22,000 billed / 14,000 paid / 8,000 remaining
        $demoAccountIds = StudentFinancialAccount::query()
            ->whereIn('student_id', [$child1->id, $child2->id])
            ->pluck('id');
        if ($demoAccountIds->isNotEmpty()) {
            $txIds = PaymentTransaction::query()->whereIn('student_financial_account_id', $demoAccountIds)->pluck('id');
            $invIds = Invoice::query()->whereIn('student_financial_account_id', $demoAccountIds)->pluck('id');
            $planIds = InstallmentPlan::query()->whereIn('student_financial_account_id', $demoAccountIds)->pluck('id');
            if ($txIds->isNotEmpty()) {
                PaymentAllocation::query()->whereIn('payment_transaction_id', $txIds)->delete();
                PaymentEvent::query()->whereIn('payment_transaction_id', $txIds)->delete();
                PaymentAttempt::query()->whereIn('payment_transaction_id', $txIds)->delete();
                FinancialDocument::query()->whereIn('payment_transaction_id', $txIds)->delete();
                PaymentTransaction::query()->whereIn('id', $txIds)->delete();
            }
            if ($planIds->isNotEmpty()) {
                Installment::query()->whereIn('installment_plan_id', $planIds)->delete();
                InstallmentPlan::query()->whereIn('id', $planIds)->delete();
            }
            if ($invIds->isNotEmpty()) {
                FinancialDocument::query()->whereIn('invoice_id', $invIds)->delete();
                InvoiceItem::query()->whereIn('invoice_id', $invIds)->delete();
                Invoice::query()->whereIn('id', $invIds)->delete();
            }
            Charge::query()->whereIn('student_financial_account_id', $demoAccountIds)->delete();
            StudentFinancialAccount::query()->whereIn('id', $demoAccountIds)->update([
                'total_charged' => '0.00',
                'total_discounted' => '0.00',
                'total_paid' => '0.00',
                'total_refunded' => '0.00',
                'balance' => '0.00',
            ]);
        }

        // Child 1: 10,000 EGP Billed / 10,000 EGP Paid (Cash at School) / 0 EGP Remaining
        $c1Charge = $billing->createCharge('demo_seed', 'demo_child1_tuition_10k', $child1->id, $guardian->id, $itemTuition->id, [
            'academic_year_id' => $year->id,
            'branch_id' => $branch->id,
            'unit_amount' => '10000.00',
            'currency_code' => 'EGP',
            'created_by' => $admin->id,
            'bypass_module_check' => true,
        ]);
        if ($c1Charge !== null) {
            $billing->createInvoice(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'student_id' => $child1->id, 'guardian_id' => $guardian->id, 'charge_ids' => [$c1Charge->id]], $admin->id);
            $cashMethod = PaymentMethod::query()->firstOrCreate(['code' => 'cash_at_school'], ['name_en' => 'Cash at School', 'name_ar' => 'نقدي (كاش) بالمدرسة', 'channel_type' => 'cash', 'gateway_driver' => 'cash_at_school', 'requires_verification' => false, 'requires_cash_drawer' => true, 'is_active' => true]);
            $txCash = $ledger->recordManualPayment([
                'branch_id' => $branch->id,
                'student_financial_account_id' => $c1Charge->student_financial_account_id,
                'guardian_id' => $guardian->id,
                'payment_method_id' => $cashMethod->id,
                'cash_drawer_session_id' => $drawer->id,
                'payment_channel' => 'cash_at_school',
                'amount' => '10000.00',
                'currency_code' => 'EGP',
                'idempotency_key' => 'demo_child1_cash_paid_10k',
            ], $admin->id);
            $ledger->autoAllocateAndCheckUnlock($txCash, $admin->id);
            $pdf->issueReceipt($txCash->fresh() ?? $txCash, $admin->id);
        }

        // Child 2: 12,000 EGP Billed / 4,000 EGP Paid (POS Visa + private PNG slip) / 8,000 EGP Remaining
        // 3 x 4,000 EGP Installments: #1 Paid (-45d), #2 Overdue (-15d), #3 Upcoming (+15d)
        $c2Charge = $billing->createCharge('demo_seed', 'demo_child2_tuition_12k', $child2->id, $guardian->id, $itemTuition->id, [
            'academic_year_id' => $year->id,
            'branch_id' => $branch->id,
            'unit_amount' => '12000.00',
            'currency_code' => 'EGP',
            'due_date' => now()->subDays(15)->toDateString(),
            'created_by' => $admin->id,
            'bypass_module_check' => true,
        ]);
        if ($c2Charge !== null) {
            $c2Invoice = $billing->createInvoice(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'student_id' => $child2->id, 'guardian_id' => $guardian->id, 'charge_ids' => [$c2Charge->id], 'due_date' => now()->subDays(15)->toDateString()], $admin->id);
            $billing->createInstallmentPlan([
                'student_financial_account_id' => $c2Charge->student_financial_account_id,
                'invoice_id' => $c2Invoice->id,
                'charge_id' => $c2Charge->id,
                'academic_year_id' => $year->id,
                'name_en' => 'Annual Tuition (3 Installments)',
                'name_ar' => 'المصروفات السنوية (3 أقساط)',
                'total_planned_amount' => '12000.00',
                'installment_count' => 3,
                'first_due_date' => now()->subDays(45)->toDateString(),
                'interval_days' => 30,
            ], $admin->id);

            // Generate a real 1x1 PNG slip in private storage
            $slipPath = 'finance/pos-slips/demo-pos-slip.png';
            $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            Storage::disk('local')->put($slipPath, $tinyPng);

            $posMethod = PaymentMethod::query()->firstOrCreate(['code' => 'pos_visa_at_school'], ['name_en' => 'POS Visa at School', 'name_ar' => 'فيزا ماكينة POS بالمدرسة', 'channel_type' => 'pos_card', 'gateway_driver' => 'pos_visa_at_school', 'requires_verification' => false, 'requires_cash_drawer' => false, 'is_active' => true]);
            $txPos = $ledger->recordManualPayment([
                'branch_id' => $branch->id,
                'student_financial_account_id' => $c2Charge->student_financial_account_id,
                'guardian_id' => $guardian->id,
                'payment_method_id' => $posMethod->id,
                'payment_channel' => 'pos_visa_at_school',
                'pos_receipt_path' => $slipPath,
                'pos_reference_number' => 'POS-482910',
                'amount' => '4000.00',
                'currency_code' => 'EGP',
                'idempotency_key' => 'demo_child2_pos_partial_4k',
            ], $admin->id);
            $ledger->autoAllocateAndCheckUnlock($txPos, $admin->id);
            $pdf->issueReceipt($txPos->fresh() ?? $txPos, $admin->id);

            // Keep Child 2 financially suspended (overdue installment #2 = 4,000 EGP)
            $child2->update([
                'is_platform_suspended' => true,
                'platform_suspension_type' => 'financial',
                'platform_suspended_reason' => 'Overdue tuition installment #2 (4,000 EGP)',
                'platform_suspended_at' => now()->subDays(2),
                'platform_suspended_by' => $admin->id,
            ]);

            // Sample Gateway Monitor attempts (1 succeeded, 1 failed, 1 pending) with complete student/amount/provider ref & PaymentEvent rows
            if ($primaryOnlineGateway !== null) {
                $attOk = PaymentAttempt::query()->updateOrCreate(
                    ['attempt_reference' => 'ATT-DEMO-OK'],
                    [
                        'payment_transaction_id' => $txPos->id,
                        'payment_gateway_id' => $primaryOnlineGateway->id,
                        'attempt_number' => 1,
                        'gateway_code' => $primaryOnlineGateway->code,
                        'provider_reference' => 'GW-TX-2026-0001',
                        'payment_channel' => 'parent_portal_card',
                        'initiated_by_user_id' => $parentUser->id,
                        'idempotency_key' => 'att_demo_ok',
                        'status' => PaymentAttemptStatus::Completed,
                        'safe_metadata' => ['invoice_id' => $c2Invoice->id, 'amount' => '4000.00', 'method' => 'card'],
                        'initiated_at' => now()->subHours(5),
                        'completed_at' => now()->subHours(5),
                    ],
                );
                PaymentEvent::query()->firstOrCreate(
                    ['external_event_id' => 'evt_demo_ok_001'],
                    [
                        'payment_transaction_id' => $txPos->id,
                        'event_type' => 'payment.succeeded',
                        'source' => $primaryOnlineGateway->code,
                        'payload_snapshot' => ['provider_reference' => 'GW-TX-2026-0001', 'amount' => '4000.00', 'status' => 'succeeded'],
                        'occurred_at' => now()->subHours(5),
                    ],
                );

                $attFail = PaymentAttempt::query()->updateOrCreate(
                    ['attempt_reference' => 'ATT-DEMO-FAIL'],
                    [
                        'payment_transaction_id' => $txPos->id,
                        'payment_gateway_id' => $primaryOnlineGateway->id,
                        'attempt_number' => 2,
                        'gateway_code' => $primaryOnlineGateway->code,
                        'provider_reference' => 'GW-TX-2026-0002',
                        'payment_channel' => 'parent_portal_wallet',
                        'initiated_by_user_id' => $parentUser->id,
                        'idempotency_key' => 'att_demo_fail',
                        'status' => PaymentAttemptStatus::Failed,
                        'failure_reason' => 'Insufficient wallet balance (ERR_WALLET_INSUFFICIENT)',
                        'safe_metadata' => ['invoice_id' => $c2Invoice->id, 'amount' => '4000.00', 'method' => 'wallet'],
                        'initiated_at' => now()->subHours(3),
                        'completed_at' => now()->subHours(3),
                    ],
                );
                PaymentEvent::query()->firstOrCreate(
                    ['external_event_id' => 'evt_demo_fail_002'],
                    [
                        'payment_transaction_id' => $txPos->id,
                        'event_type' => 'payment.failed',
                        'source' => $primaryOnlineGateway->code,
                        'reason' => 'Insufficient wallet balance',
                        'payload_snapshot' => ['provider_reference' => 'GW-TX-2026-0002', 'error_code' => 'ERR_WALLET_INSUFFICIENT'],
                        'occurred_at' => now()->subHours(3),
                    ],
                );

                PaymentAttempt::query()->updateOrCreate(
                    ['attempt_reference' => 'ATT-DEMO-PEND'],
                    [
                        'payment_transaction_id' => $txPos->id,
                        'payment_gateway_id' => $primaryOnlineGateway->id,
                        'attempt_number' => 3,
                        'gateway_code' => $primaryOnlineGateway->code,
                        'provider_reference' => 'GW-TX-2026-0003',
                        'payment_channel' => 'parent_portal_card',
                        'initiated_by_user_id' => $parentUser->id,
                        'idempotency_key' => 'att_demo_pend',
                        'status' => PaymentAttemptStatus::Initiated,
                        'safe_metadata' => ['invoice_id' => $c2Invoice->id, 'amount' => '4000.00', 'method' => 'card'],
                        'initiated_at' => now()->subMinutes(20),
                    ],
                );
            }
        }

        // Previous Academic Year (2025-2026) Arrears on Child 3 (Hana) + Historical Context Demo Data
        $prevYear = AcademicYear::query()->firstOrCreate(
            ['school_profile_id' => $year->school_profile_id, 'code' => '2025-2026'],
            [
                'name_en' => '2025-2026',
                'name_ar' => '2025-2026',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
                'is_current' => false,
                'status' => 'archived',
            ],
        );

        // Historical 2025-2026 enrollment for Child 2 (was Grade 4 in 2025-2026 -> now Grade 5 in 2026-2027)
        StudentEnrollment::query()->firstOrCreate(
            ['student_id' => $child2->id, 'academic_year_id' => $prevYear->id],
            [
                'enrollment_number' => 'ENR-2025-CHILD2',
                'branch_id' => $branch->id,
                'grade_level_id' => $grades['G4']->id,
                'school_class_id' => null,
                'enrollment_status' => EnrollmentStatus::Active,
                'enrollment_date' => '2025-09-01',
                'start_date' => '2025-09-01',
            ],
        );

        // Departed / Transferred student enrolled ONLY in 2025-2026 (NOT in 2026-2027)
        $departedStudent = $this->upsertStudent(
            ['student_number' => 'STU-2025-DEP'],
            [
                'first_name' => 'Ziad',
                'father_full_name' => 'Nabil',
                'first_name_en' => 'Ziad',
                'last_name_en' => 'Nabil',
                'first_name_ar' => 'زياد',
                'last_name_ar' => 'نبيل',
                'gender' => 'male',
                'date_of_birth' => '2015-03-10',
                'status' => 'withdrawn',
            ],
        );
        StudentEnrollment::query()->firstOrCreate(
            ['student_id' => $departedStudent->id, 'academic_year_id' => $prevYear->id],
            [
                'enrollment_number' => 'ENR-2025-DEP',
                'branch_id' => $branch->id,
                'grade_level_id' => $grades['G4']->id,
                'school_class_id' => null,
                'enrollment_status' => EnrollmentStatus::Active,
                'enrollment_date' => '2025-09-01',
                'start_date' => '2025-09-01',
            ],
        );

        // Soft-deleted demo student & soft-deleted demo staff user with deleted_by populated for Trash verification
        $trashedStu = Student::withTrashed()->firstOrCreate(
            ['student_number' => 'STU-2026-TRASH'],
            [
                'first_name' => 'Tamer',
                'father_full_name' => 'Adel',
                'first_name_en' => 'Tamer',
                'last_name_en' => 'Adel',
                'first_name_ar' => 'تامر',
                'last_name_ar' => 'عادل',
                'gender' => 'male',
                'status' => 'inactive',
                'deleted_by' => $admin->id,
                'deletion_reason' => 'Duplicate registration removed by Admin',
            ],
        );
        if (! $trashedStu->trashed()) {
            $trashedStu->forceFill(['deleted_by' => $admin->id, 'deletion_reason' => 'Duplicate registration removed by Admin'])->saveQuietly();
            $trashedStu->delete();
        }

        $trashedUser = User::withTrashed()->firstOrCreate(
            ['email' => 'former.staff@school.local'],
            [
                'name' => 'Former Staff Member',
                'username' => 'former_staff',
                'password' => $password,
                'status' => 'disabled',
                'deleted_by' => $admin->id,
            ],
        );
        if (! $trashedUser->trashed()) {
            $trashedUser->forceFill(['deleted_by' => $admin->id])->saveQuietly();
            $trashedUser->delete();
        }
        $c3PriorCharge = $billing->createCharge('demo_seed', 'demo_child3_prior_year_arrears_2500', $child3->id, $guardian->id, $itemTuition->id, [
            'academic_year_id' => $prevYear->id,
            'branch_id' => $branch->id,
            'unit_amount' => '2500.00',
            'currency_code' => 'EGP',
            'due_date' => '2026-03-01',
            'created_by' => $admin->id,
            'bypass_module_check' => true,
        ]);
        if ($c3PriorCharge !== null && ! Invoice::query()->where('student_id', $child3->id)->where('academic_year_id', $prevYear->id)->exists()) {
            $billing->createInvoice([
                'branch_id' => $branch->id,
                'academic_year_id' => $prevYear->id,
                'student_id' => $child3->id,
                'guardian_id' => $guardian->id,
                'charge_ids' => [$c3PriorCharge->id],
                'due_date' => '2026-03-01',
            ], $admin->id);
        }

        // Ensure realistic 14-digit National IDs & DOBs for Ministry Readiness Check (Child 1 & Child 2 complete, Child 3 intentionally missing NID)
        $child1->update(['identification_type' => 'national_id', 'identification_number' => '31605120101234', 'date_of_birth' => '2016-05-12', 'gender' => 'male']);
        $child2->update(['identification_type' => 'national_id', 'identification_number' => '31508200105678', 'date_of_birth' => '2015-08-20', 'gender' => 'female']);
        $child3->update(['identification_type' => 'national_id', 'identification_number' => null, 'date_of_birth' => '2014-11-03', 'gender' => 'female']);

        // Digital Consent Forms Seeding (1 approve_or_decline with Child 1 signed + Child 2 pending, 1 acknowledge_only)
        if (Schema::hasTable('consent_forms') && ! \App\Modules\StudentAffairs\Models\ConsentForm::query()->where('title_en', 'Annual Science Museum Field Trip Consent')->exists()) {
            $consentSvc = app(\App\Modules\StudentAffairs\Services\ConsentFormService::class);

            $cf1 = \App\Modules\StudentAffairs\Models\ConsentForm::query()->create([
                'branch_id' => $branch->id,
                'academic_year_id' => $year->id,
                'title_en' => 'Annual Science Museum Field Trip Consent',
                'title_ar' => 'إقرار وموافقة الرحلة العلمية السنوية',
                'body_en' => 'I hereby authorize my child to participate in the supervised school educational visit.',
                'body_ar' => 'أقر أنا ولي أمر الطالب بالموافقة على مشاركة نجلي في الزيارة التعليمية المدرسية تحت إشراف المدرسة.',
                'response_mode' => 'approve_or_decline',
                'target_scope' => 'all_school',
                'deadline_at' => now()->addDays(10),
                'status' => 'draft',
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ]);
            $consentSvc->publish($cf1, $admin->id);

            $child1Resp = \App\Modules\StudentAffairs\Models\ConsentFormResponse::query()
                ->where('consent_form_id', $cf1->id)
                ->where('student_id', $child1->id)
                ->first();
            if ($child1Resp !== null && ! $child1Resp->isSigned()) {
                $sampleSig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FAP5FDvcfRYWgAAAAAElFTkSuQmCC';
                $consentSvc->signResponse($child1Resp, $parentUser, $guardian, 'approved', $sampleSig, 'Approved with pleasure', '127.0.0.1', 'DemoSeeder');
            }

            $cf2 = \App\Modules\StudentAffairs\Models\ConsentForm::query()->create([
                'branch_id' => $branch->id,
                'academic_year_id' => $year->id,
                'title_en' => 'Student Code of Conduct Acknowledgement',
                'title_ar' => 'إقرار العلم بلائحة الانضباط المدرسي',
                'body_en' => 'I acknowledge reading and agreeing to the school code of conduct for the 2026-2027 academic year.',
                'body_ar' => 'أقر بالعلم والالتزام بلائحة الانضباط المدرسي للعام الدراسي 2026-2027.',
                'response_mode' => 'acknowledge_only',
                'target_scope' => 'all_school',
                'deadline_at' => now()->addDays(14),
                'status' => 'draft',
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ]);
            $consentSvc->publish($cf2, $admin->id);
        }

        // 5a. Pillar 3 Dynamic Other Fees (1 Active Optional + 1 Expired Optional for auto-hide test)
        if (Schema::hasTable('school_other_fees')) {
            $threePillar = app(\App\Modules\Finance\Services\ThreePillarFinanceService::class);
            if (! \App\Modules\Finance\Models\SchoolOtherFee::query()->where('name_en', 'Optional Activity Package')->exists()) {
                $threePillar->createOtherFee([
                    'branch_id' => $branch->id,
                    'academic_year_id' => $year->id,
                    'name_en' => 'Optional Activity Package',
                    'name_ar' => 'باقة الأنشطة الاختيارية',
                    'amount' => '750.00',
                    'obligation_type' => 'optional',
                    'expires_at' => now()->addDays(20)->toDateString(),
                    'target_scope' => 'all_grades',
                    'payment_gateway_id' => $primaryOnlineGateway?->id,
                    'allowed_online_methods' => 'both',
                ], $admin->id);
            }
            if (! \App\Modules\Finance\Models\SchoolOtherFee::query()->where('name_en', 'Expired Optional Offering')->exists()) {
                $threePillar->createOtherFee([
                    'branch_id' => $branch->id,
                    'academic_year_id' => $year->id,
                    'name_en' => 'Expired Optional Offering',
                    'name_ar' => 'عرض اختياري منتهي',
                    'amount' => '300.00',
                    'obligation_type' => 'optional',
                    'expires_at' => now()->subDays(5)->toDateString(),
                    'target_scope' => 'all_grades',
                    'payment_gateway_id' => $primaryOnlineGateway?->id,
                    'allowed_online_methods' => 'card_only',
                ], $admin->id);
            }
        }

        // 5c. School Operating Expenses (3 Monthly [1 paid, 2 unpaid], 1 Annual, 2 One-Time [1 today])
        if (Schema::hasTable('school_expenses') && ! \App\Modules\Finance\Models\SchoolExpense::query()->where('branch_id', $branch->id)->exists()) {
            $expService = app(\App\Modules\Finance\Services\SchoolExpenseService::class);

            $m1 = $expService->createRecurringExpense([
                'branch_id' => $branch->id, 'title' => 'Electricity Bill', 'category' => 'Utilities',
                'frequency' => 'monthly', 'default_amount' => '4500.00', 'due_day_of_month' => 5,
            ], $admin->id);
            $expService->markRecurringPaid($m1, [
                'period_year' => (int) now()->year, 'period_month' => (int) now()->month,
                'amount_paid' => '4650.00', 'payment_method' => 'bank_transfer', 'paid_at' => now()->subDays(2),
            ], $admin->id);

            $expService->createRecurringExpense([
                'branch_id' => $branch->id, 'title' => 'Water & Gas Utilities', 'category' => 'Utilities',
                'frequency' => 'monthly', 'default_amount' => '1800.00', 'due_day_of_month' => 10,
            ], $admin->id);

            $expService->createRecurringExpense([
                'branch_id' => $branch->id, 'title' => 'Fiber Internet & Telecom', 'category' => 'Telecom',
                'frequency' => 'monthly', 'default_amount' => '1200.00', 'due_day_of_month' => 15,
            ], $admin->id);

            $expService->createRecurringExpense([
                'branch_id' => $branch->id, 'title' => 'Annual Campus Insurance', 'category' => 'Insurance',
                'frequency' => 'annual', 'default_amount' => '24000.00', 'due_month' => 9,
            ], $admin->id);

            $expService->recordOneTimeExpense([
                'branch_id' => $branch->id, 'title' => 'Classroom Supplies Purchase', 'category' => 'Supplies',
                'amount_paid' => '850.00', 'payment_method' => 'cash', 'paid_at' => now(),
            ], $admin->id);

            $expService->recordOneTimeExpense([
                'branch_id' => $branch->id, 'title' => 'AC Maintenance Visit', 'category' => 'Maintenance',
                'amount_paid' => '1400.00', 'payment_method' => 'cash', 'paid_at' => now()->subDays(4),
            ], $admin->id);
        }

        // 5b. Staff & Teacher Payroll Seeding (Salary Profiles + 1 Paid Run + 1 Draft Run)
        if (Schema::hasTable('staff_salary_profiles') && Schema::hasTable('payroll_runs')) {
            $accountantUser = $this->upsertUser(
                ['email' => 'accountant@school.local'],
                ['name' => 'Sara El-Masry', 'username' => 'accountant', 'password' => $password, 'status' => 'active'],
            );
            $accountantUser->syncRoles(['Accountant']);

            $accountantStaff = StaffProfile::query()->updateOrCreate(
                ['user_id' => $accountantUser->id],
                [
                    'employee_number' => 'EMP-DEMO-ACC',
                    'branch_id' => $branch->id,
                    'first_name' => 'Sara',
                    'last_name' => 'El-Masry',
                    'first_name_en' => 'Sara',
                    'last_name_en' => 'El-Masry',
                    'first_name_ar' => 'سارة',
                    'last_name_ar' => 'المصري',
                    'job_title_en' => 'Senior School Accountant',
                    'job_title_ar' => 'محاسبة أولى بالمدرسة',
                    'staff_type' => 'administrative',
                    'hire_date' => '2026-09-01',
                    'status' => 'active',
                ],
            );

            $payrollService = app(PayrollService::class);
            $payrollService->upsertSalaryProfile($staffProfile->id, [
                'base_salary' => '9000.00',
                'housing_allowance' => '1500.00',
                'transport_allowance' => '750.00',
                'other_allowances' => '250.00',
                'social_insurance_deduction' => '650.00',
                'tax_deduction' => '350.00',
                'default_payment_method' => 'bank_transfer',
                'bank_name' => 'CIB Egypt',
                'bank_account_number' => 'EG380019000500000000263180002',
                'effective_from' => '2026-09-01',
            ], $admin->id);

            $payrollService->upsertSalaryProfile($accountantStaff->id, [
                'base_salary' => '11000.00',
                'housing_allowance' => '1500.00',
                'transport_allowance' => '1000.00',
                'other_allowances' => '0.00',
                'social_insurance_deduction' => '800.00',
                'tax_deduction' => '500.00',
                'default_payment_method' => 'bank_transfer',
                'bank_name' => 'National Bank of Egypt',
                'bank_account_number' => 'EG800002000156789012345180002',
                'effective_from' => '2026-09-01',
            ], $admin->id);

            // Last month: Paid Payroll Run
            $lastMonth = now()->subMonth();
            $paidRun = PayrollRun::query()->where('branch_id', $branch->id)->where('year', (int) $lastMonth->year)->where('month', (int) $lastMonth->month)->first();
            if ($paidRun === null) {
                $paidRun = $payrollService->generateMonthlyRun($branch->id, (int) $lastMonth->year, (int) $lastMonth->month, $admin->id);
                $paidRun = $payrollService->approveRun($paidRun, $admin->id);
                $payrollService->payAllItems($paidRun, $admin->id, 'PAY-BATCH-'.$lastMonth->format('Ym'));
            }

            // Current month: Draft Payroll Run
            $curMonth = now();
            if (! PayrollRun::query()->where('branch_id', $branch->id)->where('year', (int) $curMonth->year)->where('month', (int) $curMonth->month)->exists()) {
                $payrollService->generateMonthlyRun($branch->id, (int) $curMonth->year, (int) $curMonth->month, $admin->id);
            }
        }

        // 6. Sample Admin Announcement & In-App Notifications
        if (Schema::hasTable('admin_announcements') && ! \App\Models\AdminAnnouncement::query()->where('title_en', 'Welcome to Academic Year 2026-2027')->exists()) {
            $ann = \App\Models\AdminAnnouncement::query()->create([
                'title_en' => 'Welcome to Academic Year 2026-2027',
                'title_ar' => 'أهلاً بكم في العام الدراسي 2026-2027',
                'body_en' => 'Exam timetables and tuition schedules are now live across all portals.',
                'body_ar' => 'تم نشر جداول الامتحانات والمصروفات الدراسية عبر جميع البوابات.',
                'priority' => 'important',
                'target_scope' => 'everyone',
                'recipients_count' => 5,
                'published_by' => $admin->id,
                'published_at' => now()->subHours(2),
            ]);
            $notif = new \App\Notifications\SystemInAppNotification(
                titleEn: $ann->title_en,
                titleAr: $ann->title_ar,
                bodyEn: $ann->body_en,
                bodyAr: $ann->body_ar,
                category: 'announcement',
                priority: 'important',
                actionUrl: '/notifications',
                meta: ['announcement_id' => $ann->id],
            );
            foreach ([$admin, $teacherUser, $parentUser, $child1User] as $u) {
                $u->notify($notif);
            }
        }

        // 7. Sample Custom Functional Roles & Demo Accounts (Dynamic Dashboard Verification)
        $admissionsRole = \App\Modules\Auth\Models\Role::query()->updateOrCreate(
            ['name' => 'Admissions & Student Files Officer', 'guard_name' => 'web'],
            [
                'display_name_en' => 'Admissions & Student Files Officer',
                'display_name_ar' => 'مسؤول القبول وملفات الطلاب',
                'description_en' => 'Custom functional role scoped strictly to Students and Admissions.',
                'description_ar' => 'دور وظيفي مخصص لشؤون الطلاب والقبول فقط.',
                'scope' => \App\Modules\Auth\Enums\AuthorizationScope::BranchScoped,
                'is_protected' => false,
            ],
        );
        $admissionsRole->syncPermissions(
            \Spatie\Permission\Models\Permission::query()
                ->whereIn('name', [
                    'core.dashboard.view',
                    'students.view',
                    'students.create',
                    'students.update',
                    'students.profile.view',
                    'students.profile.edit',
                    'students.platform_access.manage',
                    'admission_applications.view',
                    'student_affairs.view',
                ])
                ->pluck('name')
                ->all(),
        );

        $admissionsUser = $this->upsertUser(
            ['email' => 'admissions.officer@school.local'],
            ['name' => 'Nadia Admissions', 'username' => 'admissions_officer', 'password' => $password, 'status' => 'active'],
        );
        $admissionsUser->syncRoles([$admissionsRole->name]);

        $financeOfficerRole = \App\Modules\Auth\Models\Role::query()->updateOrCreate(
            ['name' => 'School Finance Specialist', 'guard_name' => 'web'],
            [
                'display_name_en' => 'School Finance Specialist',
                'display_name_ar' => 'أخصائي الشؤون المالية والمرتبات',
                'description_en' => 'Custom functional role scoped strictly to Finance and Payroll.',
                'description_ar' => 'دور وظيفي مخصص للشؤون المالية والمرتبات فقط.',
                'scope' => \App\Modules\Auth\Enums\AuthorizationScope::BranchScoped,
                'is_protected' => false,
            ],
        );
        $financeOfficerRole->syncPermissions(
            \Spatie\Permission\Models\Permission::query()
                ->whereIn('name', [
                    'core.dashboard.view',
                    'finance.view',
                    'finance.dashboard.view',
                    'finance.invoices.view',
                    'finance.invoices.manage',
                    'finance.charges.manage',
                    'finance.payments.record',
                    'finance.payments.view',
                    'finance.payroll.view',
                    'finance.payroll.manage',
                ])
                ->pluck('name')
                ->all(),
        );

        $financeOfficerUser = $this->upsertUser(
            ['email' => 'finance.officer@school.local'],
            ['name' => 'Khaled Finance', 'username' => 'finance_officer', 'password' => $password, 'status' => 'active'],
        );
        $financeOfficerUser->syncRoles([$financeOfficerRole->name]);

        // Terminal Summary Table
        if ($this->command !== null) {
            $this->command->info('');
            $this->command->info('=== CompleteDemoVerificationSeeder — Demo Accounts (Password: Password123!) ===');
            $this->command->table(
                ['Email', 'Role', 'What to Test'],
                [
                    ['admin@school.local', 'School Administrator', 'Full Dynamic Dashboard, Finance 3-Channel Desk + Payroll, Student Profile, Multi-Reason Suspension'],
                    ['admissions.officer@school.local', 'Admissions & Student Files Officer (Custom)', 'Permission-Driven Dynamic Dashboard showing ONLY Students & Admissions'],
                    ['finance.officer@school.local', 'School Finance Specialist (Custom)', 'Permission-Driven Dynamic Dashboard showing ONLY Finance & Payroll'],
                    ['teacher@school.local', 'Teacher (English G4-G6)', 'Teacher Portal, My Payslips, Subject-Scoped Exam Timetable + Live Countdown'],
                    ['parent@school.local', 'Parent (3 Children)', 'Youssef (10k Paid), Mariam (12k / 4k Paid / 8k Due, Financial Hold), Hana (Missing Docs Hold)'],
                    ['student@school.local', 'Student (Active)', 'Full Student Portal, Exam Timetable Countdown, Read-only Official Photo'],
                    ['student2@school.local', 'Student (Financial Hold)', 'Immediate redirect to /portal/student/suspended (Financial Hold)'],
                    ['student3@school.local', 'Student (Missing Docs Hold)', 'Immediate redirect to /portal/student/suspended (Missing Documents Hold)'],
                ],
            );
        }
    }

    /**
     * Soft-delete-safe User upsert so re-running the seeder never crashes with 1062 Duplicate entry.
     *
     * @param  array<string, mixed>  $lookup
     * @param  array<string, mixed>  $attributes
     */
    private function upsertUser(array $lookup, array $attributes): User
    {
        $query = User::withTrashed();
        $email = $lookup['email'] ?? $attributes['email'] ?? null;
        $username = $lookup['username'] ?? $attributes['username'] ?? null;

        $existing = $query
            ->where(static function ($q) use ($lookup, $email, $username): void {
                foreach ($lookup as $col => $val) {
                    $q->orWhere($col, $val);
                }
                if ($email !== null) {
                    $q->orWhere('email', $email);
                }
                if ($username !== null) {
                    $q->orWhere('username', $username);
                }
            })
            ->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->forceFill(array_merge($lookup, $attributes, ['deleted_by' => null]))->save();

            return $existing;
        }

        return User::query()->create(array_merge($lookup, $attributes));
    }

    /**
     * Soft-delete-safe Student upsert so re-running the seeder never crashes with 1062 Duplicate entry.
     *
     * @param  array<string, mixed>  $lookup
     * @param  array<string, mixed>  $attributes
     */
    private function upsertStudent(array $lookup, array $attributes): Student
    {
        $existing = Student::withTrashed()->where($lookup)->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->forceFill(array_merge($lookup, $attributes, ['deleted_by' => null]))->save();

            return $existing;
        }

        return Student::query()->create(array_merge($lookup, $attributes));
    }
}
