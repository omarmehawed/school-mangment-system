<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Enums\ContractStatus;
use App\Modules\Staff\Enums\ContractType;
use App\Modules\Staff\Enums\DocumentCategory;
use App\Modules\Staff\Enums\EmploymentRecordStatus;
use App\Modules\Staff\Enums\LeaveRequestStatus;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\ClassTeacherAssignment;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\EmployeeCertification;
use App\Modules\Staff\Models\EmployeeDocumentType;
use App\Modules\Staff\Models\EmployeeExperience;
use App\Modules\Staff\Models\EmployeeQualification;
use App\Modules\Staff\Models\EmploymentRecord;
use App\Modules\Staff\Models\EmploymentType;
use App\Modules\Staff\Models\FloorSupervisorAssignment;
use App\Modules\Staff\Models\JobPosition;
use App\Modules\Staff\Models\LeaveBalance;
use App\Modules\Staff\Models\LeaveRequest;
use App\Modules\Staff\Models\LeaveRequestEvent;
use App\Modules\Staff\Models\LeaveType;
use App\Modules\Staff\Models\StaffActivityLog;
use App\Modules\Staff\Models\StaffCategory;
use App\Modules\Staff\Models\StaffContract;
use App\Modules\Staff\Models\StaffDocument;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherAvailabilityRule;
use App\Modules\Staff\Models\TeacherCertification;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeacherQualification;
use App\Modules\Staff\Models\TeacherSubjectSpecialization;
use App\Modules\Staff\Models\TeacherWorkExperience;
use App\Modules\Staff\Models\TeachingAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        $mainBranch = Branch::query()->where('code', 'MAIN')->firstOrFail();
        $eastBranch = Branch::query()->where('code', 'EAST')->firstOrFail();
        $currentYear = AcademicYear::query()->where('code', 'AY-2026-2027')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->first();

        $schoolDepts = SchoolDepartment::query()->get()->keyBy('code');
        $acadDepts = AcademicDepartment::query()->get()->keyBy('code');
        $subjects = Subject::query()->get()->keyBy('code');
        $classes = SchoolClass::query()->where('academic_year_id', $currentYear->id)->get()->keyBy('code');
        $stages = EducationalStage::query()->get()->keyBy('code');
        $grades = GradeLevel::query()->get()->keyBy('code');

        $staffCats = StaffCategory::query()->get()->keyBy('code');
        $empTypes = EmploymentType::query()->get()->keyBy('code');
        $docTypes = EmployeeDocumentType::query()->get()->keyBy('code');
        $leaveTypes = LeaveType::query()->get()->keyBy('code');

        // 1. Job Positions
        $positions = [];
        foreach ([
            ['code' => 'POS-PRINCIPAL', 'cat' => 'MANAGEMENT', 'dept' => 'DEPT-EXEC', 'en' => 'School Principal', 'ar' => 'مدير المدرسة', 'order' => 1],
            ['code' => 'POS-BR-MGR', 'cat' => 'MANAGEMENT', 'dept' => 'DEPT-EAST', 'en' => 'Branch Manager', 'ar' => 'مدير الفرع', 'order' => 2],
            ['code' => 'POS-HR-MGR', 'cat' => 'ADMIN', 'dept' => 'DEPT-HR', 'en' => 'HR Manager', 'ar' => 'مدير الموارد البشرية', 'order' => 3],
            ['code' => 'POS-AFFAIRS', 'cat' => 'ADMIN', 'dept' => 'DEPT-STAF', 'en' => 'Student Affairs Officer', 'ar' => 'مسؤول شؤون الطلاب', 'order' => 4],
            ['code' => 'POS-ADMISSIONS', 'cat' => 'ADMIN', 'dept' => 'DEPT-STAF', 'en' => 'Admissions Officer', 'ar' => 'مسؤول القبول والتسجيل', 'order' => 5],
            ['code' => 'POS-FLOOR-SUP', 'cat' => 'OPERATIONS', 'dept' => 'DEPT-ACAD', 'en' => 'Floor Supervisor', 'ar' => 'مشرف الدور', 'order' => 6],
            ['code' => 'POS-SR-TEACHER', 'cat' => 'TEACHING', 'dept' => 'DEPT-ACAD', 'en' => 'Senior Teacher', 'ar' => 'معلم أول', 'order' => 7],
            ['code' => 'POS-TEACHER', 'cat' => 'TEACHING', 'dept' => 'DEPT-ACAD', 'en' => 'Subject Teacher', 'ar' => 'معلم مادة', 'order' => 8],
        ] as $p) {
            $positions[$p['code']] = JobPosition::query()->updateOrCreate(
                ['code' => $p['code']],
                [
                    'staff_category_id' => $staffCats[$p['cat']]->id,
                    'default_school_department_id' => $schoolDepts[$p['dept']]->id,
                    'name_en' => $p['en'],
                    'name_ar' => $p['ar'],
                    'display_order' => $p['order'],
                    'status' => 'active',
                ],
            );
        }

        // 2. Staff Profiles (14 realistic staff members)
        $staffSpecs = [
            ['emp' => 'EMP-0001', 'user' => 'principal', 'fn_en' => 'Khaled', 'ln_en' => 'El-Masry', 'fn_ar' => 'خالد', 'ln_ar' => 'المصري', 'gender' => 'male', 'branch' => $mainBranch, 'dept' => 'DEPT-EXEC', 'pos' => 'POS-PRINCIPAL', 'type' => StaffType::Administrative, 'title_en' => 'School Principal', 'title_ar' => 'مدير المدرسة', 'hire' => '2019-08-01', 'status' => StaffStatus::Active, 'nid' => '27505120101234', 'phone' => '+20 100 100 0001'],
            ['emp' => 'EMP-0002', 'user' => 'branch.east', 'fn_en' => 'Mona', 'ln_en' => 'Abdelrahman', 'fn_ar' => 'منى', 'ln_ar' => 'عبدالرحمن', 'gender' => 'female', 'branch' => $eastBranch, 'dept' => 'DEPT-EAST', 'pos' => 'POS-BR-MGR', 'type' => StaffType::Administrative, 'title_en' => 'East Campus Manager', 'title_ar' => 'مديرة فرع الشرق', 'hire' => '2020-09-01', 'status' => StaffStatus::Active, 'nid' => '28203190105678', 'phone' => '+20 100 100 0002'],
            ['emp' => 'EMP-0003', 'user' => 'hr.manager', 'fn_en' => 'Rania', 'ln_en' => 'Farouk', 'fn_ar' => 'رانيا', 'ln_ar' => 'فاروق', 'gender' => 'female', 'branch' => $mainBranch, 'dept' => 'DEPT-HR', 'pos' => 'POS-HR-MGR', 'type' => StaffType::Administrative, 'title_en' => 'HR Manager', 'title_ar' => 'مديرة الموارد البشرية', 'hire' => '2021-01-15', 'status' => StaffStatus::Active, 'nid' => '28507220103344', 'phone' => '+20 100 100 0003'],
            ['emp' => 'EMP-0004', 'user' => 'affairs.officer', 'fn_en' => 'Tarek', 'ln_en' => 'Soliman', 'fn_ar' => 'طارق', 'ln_ar' => 'سليمان', 'gender' => 'male', 'branch' => $mainBranch, 'dept' => 'DEPT-STAF', 'pos' => 'POS-AFFAIRS', 'type' => StaffType::Administrative, 'title_en' => 'Student Affairs Officer', 'title_ar' => 'مسؤول شؤون الطلاب', 'hire' => '2021-09-01', 'status' => StaffStatus::Active, 'nid' => '28611050107788', 'phone' => '+20 100 100 0004'],
            ['emp' => 'EMP-0005', 'user' => 'admissions.officer', 'fn_en' => 'Nourhan', 'ln_en' => 'Adel', 'fn_ar' => 'نورهان', 'ln_ar' => 'عادل', 'gender' => 'female', 'branch' => $mainBranch, 'dept' => 'DEPT-STAF', 'pos' => 'POS-ADMISSIONS', 'type' => StaffType::Administrative, 'title_en' => 'Admissions Officer', 'title_ar' => 'مسؤولة القبول والتسجيل', 'hire' => '2022-08-15', 'status' => StaffStatus::Active, 'nid' => '29204150109911', 'phone' => '+20 100 100 0005'],
            ['emp' => 'EMP-0006', 'user' => 'floor.sup', 'fn_en' => 'Mahmoud', 'ln_en' => 'Hassan', 'fn_ar' => 'محمود', 'ln_ar' => 'حسن', 'gender' => 'male', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-FLOOR-SUP', 'type' => StaffType::Support, 'title_en' => 'Preparatory Floor Supervisor', 'title_ar' => 'مشرف الدور الإعدادي', 'hire' => '2022-09-01', 'status' => StaffStatus::Active, 'nid' => '28808120102233', 'phone' => '+20 100 100 0006'],

            // 8 Teachers (Teach-XXXX prefix)
            ['emp' => 'Teach-0001', 'user' => 'teacher.math', 'fn_en' => 'Ahmed', 'ln_en' => 'El-Sayed', 'fn_ar' => 'أحمد', 'ln_ar' => 'السيد', 'gender' => 'male', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-SR-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Senior Mathematics Teacher', 'title_ar' => 'معلم أول رياضيات', 'hire' => '2020-09-01', 'status' => StaffStatus::Active, 'nid' => '28701140104455', 'phone' => '+20 100 200 0001', 't_code' => 'TCH-001', 'acad_dept' => 'AD-MATH', 'spec_en' => 'Pure & Applied Mathematics', 'spec_ar' => 'الرياضيات البحتة والتطبيقية', 'exp' => 11, 'subjects' => ['MATH']],
            ['emp' => 'Teach-0002', 'user' => 'teacher.english', 'fn_en' => 'Sarah', 'ln_en' => 'Mansour', 'fn_ar' => 'سارة', 'ln_ar' => 'منصور', 'gender' => 'female', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-SR-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Senior English Teacher', 'title_ar' => 'معلمة أولى لغة إنجليزية', 'hire' => '2020-09-01', 'status' => StaffStatus::Active, 'nid' => '29006250105566', 'phone' => '+20 100 200 0002', 't_code' => 'TCH-002', 'acad_dept' => 'AD-LANG', 'spec_en' => 'English Literature & TESOL', 'spec_ar' => 'الأدب الإنجليزي وتدريس اللغة', 'exp' => 9, 'subjects' => ['ENG']],
            ['emp' => 'Teach-0003', 'user' => 'teacher.arabic', 'fn_en' => 'Mustafa', 'ln_en' => 'Kamel', 'fn_ar' => 'مصطفى', 'ln_ar' => 'كامل', 'gender' => 'male', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Arabic Language Teacher', 'title_ar' => 'معلم لغة عربية', 'hire' => '2021-09-01', 'status' => StaffStatus::Active, 'nid' => '28409100106677', 'phone' => '+20 100 200 0003', 't_code' => 'TCH-003', 'acad_dept' => 'AD-LANG', 'spec_en' => 'Arabic Grammar & Rhetoric', 'spec_ar' => 'النحو والبلاغة العربية', 'exp' => 12, 'subjects' => ['ARB']],
            ['emp' => 'Teach-0004', 'user' => 'teacher.science', 'fn_en' => 'Dina', 'ln_en' => 'Ibrahim', 'fn_ar' => 'دينا', 'ln_ar' => 'إبراهيم', 'gender' => 'female', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Science & Lab Teacher', 'title_ar' => 'معلمة العلوم والمعامل', 'hire' => '2022-09-01', 'status' => StaffStatus::Active, 'nid' => '29112030107799', 'phone' => '+20 100 200 0004', 't_code' => 'TCH-004', 'acad_dept' => 'AD-SCI', 'spec_en' => 'Chemistry & Integrated Science', 'spec_ar' => 'الكيمياء والعلوم المتكاملة', 'exp' => 7, 'subjects' => ['SCI']],
            ['emp' => 'Teach-0005', 'user' => 'teacher.cs', 'fn_en' => 'Omar', 'ln_en' => 'Sherif', 'fn_ar' => 'عمر', 'ln_ar' => 'شريف', 'gender' => 'male', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Computer Science Teacher', 'title_ar' => 'معلم الحاسب الآلي', 'hire' => '2023-09-01', 'status' => StaffStatus::Active, 'nid' => '29402180108811', 'phone' => '+20 100 200 0005', 't_code' => 'TCH-005', 'acad_dept' => 'AD-TECH', 'spec_en' => 'Computer Science & Robotics', 'spec_ar' => 'علوم الحاسب والروبوتات', 'exp' => 5, 'subjects' => ['CS']],
            ['emp' => 'Teach-0006', 'user' => 'teacher.islamic', 'fn_en' => 'Yasser', 'ln_en' => 'Nabil', 'fn_ar' => 'ياسر', 'ln_ar' => 'نبيل', 'gender' => 'male', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Islamic Studies Teacher', 'title_ar' => 'معلم التربية الإسلامية', 'hire' => '2021-09-01', 'status' => StaffStatus::Active, 'nid' => '28307040109922', 'phone' => '+20 100 200 0006', 't_code' => 'TCH-006', 'acad_dept' => 'AD-HUM', 'spec_en' => 'Islamic Studies & Quran', 'spec_ar' => 'الدراسات الإسلامية والقرآن الكريم', 'exp' => 10, 'subjects' => ['ISL']],
            ['emp' => 'Teach-0007', 'user' => 'teacher.history', 'fn_en' => 'Heba', 'ln_en' => 'El-Gamal', 'fn_ar' => 'هبة', 'ln_ar' => 'الجمل', 'gender' => 'female', 'branch' => $mainBranch, 'dept' => 'DEPT-ACAD', 'pos' => 'POS-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Social Studies Teacher', 'title_ar' => 'معلمة الدراسات الاجتماعية', 'hire' => '2022-09-01', 'status' => StaffStatus::OnLeave, 'nid' => '28905210101133', 'phone' => '+20 100 200 0007', 't_code' => 'TCH-007', 'acad_dept' => 'AD-HUM', 'spec_en' => 'History & Geography', 'spec_ar' => 'التاريخ والجغرافيا', 'exp' => 8, 'subjects' => ['SOC']],
            ['emp' => 'Teach-0008', 'user' => 'teacher.art', 'fn_en' => 'Laila', 'ln_en' => 'Tarek', 'fn_ar' => 'ليلى', 'ln_ar' => 'طارق', 'gender' => 'female', 'branch' => $eastBranch, 'dept' => 'DEPT-EAST', 'pos' => 'POS-TEACHER', 'type' => StaffType::Teacher, 'title_en' => 'Art & Design Teacher', 'title_ar' => 'معلمة التربية الفنية', 'hire' => '2023-09-01', 'status' => StaffStatus::Active, 'nid' => '29508300102244', 'phone' => '+20 100 200 0008', 't_code' => 'TCH-008', 'acad_dept' => 'AD-TECH', 'spec_en' => 'Fine Arts & Visual Design', 'spec_ar' => 'الفنون الجميلة والتصميم البصري', 'exp' => 4, 'subjects' => ['ART', 'SCI']],
        ];

        $staffByEmp = [];
        $teachersByCode = [];

        foreach ($staffSpecs as $spec) {
            $user = User::query()->where('username', $spec['user'])->first();
            $staff = StaffProfile::query()->updateOrCreate(
                ['employee_number' => $spec['emp']],
                [
                    'user_id' => $user?->id,
                    'first_name' => $spec['fn_en'],
                    'last_name' => $spec['ln_en'],
                    'first_name_en' => $spec['fn_en'],
                    'last_name_en' => $spec['ln_en'],
                    'first_name_ar' => $spec['fn_ar'],
                    'last_name_ar' => $spec['ln_ar'],
                    'staff_category_id' => $spec['type'] === StaffType::Teacher ? $staffCats['TEACHING']->id : ($spec['type'] === StaffType::Support ? $staffCats['OPERATIONS']->id : $staffCats['ADMIN']->id),
                    'gender' => $spec['gender'],
                    'date_of_birth' => '1988-05-15',
                    'nationality' => 'Egyptian',
                    'marital_status' => 'married',
                    'national_id' => $spec['nid'],
                    'phone' => $spec['phone'],
                    'personal_email' => strtolower($spec['fn_en'].'.'.$spec['ln_en']).'@personal.local',
                    'address' => 'New Cairo, Cairo, Egypt',
                    'emergency_contact_name' => 'Family Emergency Contact',
                    'emergency_contact_phone' => '+20 111 555 0000',
                    'emergency_contact_relation' => 'Spouse',
                    'branch_id' => $spec['branch']->id,
                    'school_department_id' => $schoolDepts[$spec['dept']]->id,
                    'job_title_en' => $spec['title_en'],
                    'job_title_ar' => $spec['title_ar'],
                    'staff_type' => $spec['type'],
                    'hire_date' => $spec['hire'],
                    'status' => $spec['status'],
                ],
            );
            $staffByEmp[$spec['emp']] = $staff;

            // Employment Record
            $empRecord = EmploymentRecord::query()->updateOrCreate(
                ['staff_profile_id' => $staff->id, 'start_date' => $spec['hire']],
                [
                    'job_position_id' => $positions[$spec['pos']]->id,
                    'employment_type_id' => $empTypes['FULL_TIME']->id,
                    'school_department_id' => $schoolDepts[$spec['dept']]->id,
                    'reporting_to_staff_id' => $spec['emp'] === 'EMP-0001' ? null : ($staffByEmp['EMP-0001']->id ?? null),
                    'employment_status' => $spec['status'] === StaffStatus::OnLeave ? EmploymentRecordStatus::OnLeave : EmploymentRecordStatus::Active,
                    'created_by' => $admin?->id,
                ],
            );

            // Employee Branch Assignment
            EmployeeBranchAssignment::query()->updateOrCreate(
                ['staff_profile_id' => $staff->id, 'branch_id' => $spec['branch']->id],
                [
                    'employment_record_id' => $empRecord->id,
                    'is_primary' => true,
                    'effective_from' => $spec['hire'],
                    'status' => 'active',
                ],
            );

            // Contract
            $isExpiringSoon = $spec['emp'] === 'Teach-0005';
            StaffContract::query()->updateOrCreate(
                ['contract_number' => 'CNT-2026-'.strtoupper($spec['emp'])],
                [
                    'staff_profile_id' => $staff->id,
                    'employment_record_id' => $empRecord->id,
                    'contract_type' => $isExpiringSoon ? ContractType::FixedTerm : ContractType::Permanent,
                    'start_date' => $spec['hire'],
                    'end_date' => $isExpiringSoon ? now()->addDays(25)->toDateString() : '2028-08-31',
                    'status' => $isExpiringSoon ? ContractStatus::Expiring : ContractStatus::Active,
                    'working_hours_per_week' => 40,
                    'terms_notes' => 'Standard bilingual academy faculty/staff contract.',
                    'created_by' => $admin?->id,
                ],
            );

            // Staff Document metadata
            StaffDocument::query()->updateOrCreate(
                ['staff_profile_id' => $staff->id, 'reference_number' => 'DOC-ID-'.substr($spec['emp'], -4)],
                [
                    'document_type_id' => $docTypes['NATIONAL_ID']->id,
                    'category' => DocumentCategory::Id,
                    'title' => 'National ID Copy — '.$spec['fn_en'].' '.$spec['ln_en'],
                    'original_filename' => strtolower($spec['emp']).'_national_id.pdf',
                    'stored_path' => 'staff/demo/'.strtolower($spec['emp']).'_national_id.pdf',
                    'storage_disk' => 'private',
                    'mime_type' => 'application/pdf',
                    'size_bytes' => 245760,
                    'issue_date' => '2022-01-10',
                    'expires_at' => '2029-01-10',
                    'verification_status' => 'verified',
                    'uploaded_by' => $admin?->id,
                    'uploaded_at' => now()->subMonths(4),
                ],
            );

            // Leave Balances for 2026
            foreach (['ANNUAL' => 21.0, 'SICK' => 15.0, 'EMERGENCY' => 6.0] as $ltCode => $days) {
                LeaveBalance::query()->updateOrCreate(
                    [
                        'staff_profile_id' => $staff->id,
                        'leave_type_id' => $leaveTypes[$ltCode]->id,
                        'year' => 2026,
                    ],
                    [
                        'allocated_days' => $days,
                        'carried_over_days' => $ltCode === 'ANNUAL' ? 3.0 : 0.0,
                        'used_days' => $ltCode === 'ANNUAL' && $spec['emp'] === 'Teach-0001' ? 4.0 : 0.0,
                    ],
                );
            }

            // Teacher Profile & academic metadata
            if ($spec['type'] === StaffType::Teacher) {
                $teacher = TeacherProfile::query()->updateOrCreate(
                    ['staff_profile_id' => $staff->id],
                    [
                        'academic_department_id' => $acadDepts[$spec['acad_dept']]->id,
                        'teacher_code' => $spec['t_code'],
                        'specialization_en' => $spec['spec_en'],
                        'specialization_ar' => $spec['spec_ar'],
                        'qualifications_summary' => 'B.Sc. / B.A. with Educational Diploma in '.$spec['spec_en'],
                        'professional_bio' => 'Dedicated educator specializing in '.$spec['spec_en'].' with '.$spec['exp'].' years of classroom experience.',
                        'preferred_teaching_language' => in_array($spec['t_code'], ['TCH-003', 'TCH-006', 'TCH-007'], true) ? 'ar' : 'en',
                        'teaching_license_number' => 'LIC-EG-'.$spec['t_code'],
                        'teaching_license_expiry_date' => '2028-12-31',
                        'years_of_experience' => $spec['exp'],
                        'profile_status' => 'active',
                    ],
                );
                $teachersByCode[$spec['t_code']] = $teacher;

                foreach ($spec['subjects'] as $sIdx => $sCode) {
                    DB::table('teacher_subjects')->updateOrInsert(
                        ['teacher_profile_id' => $teacher->id, 'subject_id' => $subjects[$sCode]->id],
                        [
                            'proficiency_level' => $sIdx === 0 ? 'expert' : 'proficient',
                            'is_primary' => $sIdx === 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    );

                    TeacherSubjectSpecialization::query()->updateOrCreate(
                        ['teacher_profile_id' => $teacher->id, 'subject_id' => $subjects[$sCode]->id],
                        [
                            'educational_stage_id' => $stages['PREP']->id,
                            'grade_level_id' => $grades['G7']->id,
                            'experience_years' => $spec['exp'],
                            'proficiency_level' => 'expert',
                            'is_primary' => $sIdx === 0,
                        ],
                    );
                }

                TeacherQualification::query()->updateOrCreate(
                    ['teacher_profile_id' => $teacher->id, 'degree' => 'Bachelor of Education — '.$spec['spec_en']],
                    ['institution' => 'Cairo University', 'graduation_year' => 2015, 'grade_or_honors' => 'Very Good with Honors'],
                );

                EmployeeQualification::query()->updateOrCreate(
                    ['staff_profile_id' => $staff->id, 'qualification_name' => 'Bachelor of Education — '.$spec['spec_en']],
                    [
                        'qualification_type' => 'bachelor',
                        'institution_name' => 'Cairo University',
                        'field_of_study' => $spec['spec_en'],
                        'country' => 'Egypt',
                        'graduation_date' => '2015-06-30',
                        'grade_or_result' => 'Very Good with Honors',
                        'verification_status' => 'verified',
                        'verified_by' => $admin?->id,
                        'verified_at' => now()->subMonths(3),
                    ],
                );

                TeacherCertification::query()->updateOrCreate(
                    ['teacher_profile_id' => $teacher->id, 'name' => 'Cambridge Teaching Skills Certificate'],
                    ['issuer' => 'Cambridge Assessment International Education', 'issued_at' => '2023-05-10', 'expires_at' => '2028-05-10'],
                );

                EmployeeCertification::query()->updateOrCreate(
                    ['staff_profile_id' => $staff->id, 'certificate_name' => 'Cambridge Teaching Skills Certificate'],
                    [
                        'issuing_organization' => 'Cambridge Assessment International Education',
                        'certificate_number' => 'CAMB-'.$spec['t_code'],
                        'issue_date' => '2023-05-10',
                        'expiry_date' => '2028-05-10',
                        'verification_status' => 'verified',
                    ],
                );

                TeacherWorkExperience::query()->updateOrCreate(
                    ['teacher_profile_id' => $teacher->id, 'organization' => 'Modern International School Cairo'],
                    ['role_title' => $spec['title_en'], 'start_date' => '2016-09-01', 'end_date' => '2020-08-31'],
                );

                EmployeeExperience::query()->updateOrCreate(
                    ['staff_profile_id' => $staff->id, 'organization_name' => 'Modern International School Cairo'],
                    ['job_title' => $spec['title_en'], 'employment_type' => 'full_time', 'start_date' => '2016-09-01', 'end_date' => '2020-08-31', 'is_current' => false],
                );

                // Availability Rules (Sun-Thu 07:30-14:45)
                foreach ([0, 1, 2, 3, 4] as $day) {
                    TeacherAvailabilityRule::query()->updateOrCreate(
                        ['teacher_profile_id' => $teacher->id, 'day_of_week' => $day, 'start_time' => '07:30:00'],
                        [
                            'end_time' => '14:45:00',
                            'availability_type' => $day === 0 && $spec['t_code'] === 'TCH-001' ? AvailabilityType::Preferred : AvailabilityType::Available,
                            'effective_from' => '2026-09-01',
                            'effective_to' => '2027-06-30',
                        ],
                    );
                }
            }
        }

        // 3. Teaching Assignments (aligned with Academic classes & Timetable requirements)
        $assignmentsSpec = [
            // MAIN G4-A & G4-B
            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G4-A', 'periods' => 4],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G4-A', 'periods' => 4],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G4-A', 'periods' => 4],
            ['teacher' => 'TCH-004', 'subject' => 'SCI', 'class' => 'G4-A', 'periods' => 3],
            ['teacher' => 'TCH-006', 'subject' => 'ISL', 'class' => 'G4-A', 'periods' => 2],
            ['teacher' => 'TCH-008', 'subject' => 'ART', 'class' => 'G4-A', 'periods' => 2],

            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G4-B', 'periods' => 4],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G4-B', 'periods' => 4],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G4-B', 'periods' => 4],
            ['teacher' => 'TCH-004', 'subject' => 'SCI', 'class' => 'G4-B', 'periods' => 3],
            ['teacher' => 'TCH-006', 'subject' => 'ISL', 'class' => 'G4-B', 'periods' => 2],
            ['teacher' => 'TCH-008', 'subject' => 'ART', 'class' => 'G4-B', 'periods' => 2],

            // MAIN G7-A & G7-B
            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G7-A', 'periods' => 4],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G7-A', 'periods' => 4],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G7-A', 'periods' => 4],
            ['teacher' => 'TCH-004', 'subject' => 'SCI', 'class' => 'G7-A', 'periods' => 4],
            ['teacher' => 'TCH-005', 'subject' => 'CS', 'class' => 'G7-A', 'periods' => 2],
            ['teacher' => 'TCH-006', 'subject' => 'ISL', 'class' => 'G7-A', 'periods' => 2],
            ['teacher' => 'TCH-007', 'subject' => 'SOC', 'class' => 'G7-A', 'periods' => 2],

            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G7-B', 'periods' => 4],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G7-B', 'periods' => 4],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G7-B', 'periods' => 4],
            ['teacher' => 'TCH-004', 'subject' => 'SCI', 'class' => 'G7-B', 'periods' => 4],
            ['teacher' => 'TCH-005', 'subject' => 'CS', 'class' => 'G7-B', 'periods' => 2],
            ['teacher' => 'TCH-006', 'subject' => 'ISL', 'class' => 'G7-B', 'periods' => 2],
            ['teacher' => 'TCH-007', 'subject' => 'SOC', 'class' => 'G7-B', 'periods' => 2],

            // MAIN G8-A & G10-A
            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G8-A', 'periods' => 3],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G8-A', 'periods' => 3],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G8-A', 'periods' => 4],
            ['teacher' => 'TCH-004', 'subject' => 'SCI', 'class' => 'G8-A', 'periods' => 3],
            ['teacher' => 'TCH-005', 'subject' => 'CS', 'class' => 'G8-A', 'periods' => 2],
            ['teacher' => 'TCH-007', 'subject' => 'SOC', 'class' => 'G8-A', 'periods' => 2],

            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G10-A', 'periods' => 3],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G10-A', 'periods' => 3],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G10-A', 'periods' => 4],
            ['teacher' => 'TCH-004', 'subject' => 'SCI', 'class' => 'G10-A', 'periods' => 3],
            ['teacher' => 'TCH-005', 'subject' => 'CS', 'class' => 'G10-A', 'periods' => 3],

            // EAST G4-E1 & G7-E1
            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G4-E1', 'periods' => 3],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G4-E1', 'periods' => 3],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G4-E1', 'periods' => 3],
            ['teacher' => 'TCH-008', 'subject' => 'ART', 'class' => 'G4-E1', 'periods' => 2],

            ['teacher' => 'TCH-003', 'subject' => 'ARB', 'class' => 'G7-E1', 'periods' => 3],
            ['teacher' => 'TCH-002', 'subject' => 'ENG', 'class' => 'G7-E1', 'periods' => 3],
            ['teacher' => 'TCH-001', 'subject' => 'MATH', 'class' => 'G7-E1', 'periods' => 3],
            ['teacher' => 'TCH-005', 'subject' => 'CS', 'class' => 'G7-E1', 'periods' => 2],
        ];

        foreach ($assignmentsSpec as $a) {
            TeachingAssignment::query()->updateOrCreate(
                [
                    'teacher_profile_id' => $teachersByCode[$a['teacher']]->id,
                    'subject_id' => $subjects[$a['subject']]->id,
                    'school_class_id' => $classes[$a['class']]->id,
                    'academic_year_id' => $currentYear->id,
                ],
                [
                    'weekly_periods' => $a['periods'],
                    'is_co_teacher' => false,
                    'assignment_role' => 'primary',
                    'is_active' => true,
                    'status' => 'active',
                    'effective_from' => '2026-09-01',
                    'assigned_by' => $admin?->id,
                ],
            );
        }

        // 4. Class Teacher (Homeroom) Assignments
        $homerooms = [
            'G4-A' => 'TCH-003',
            'G4-B' => 'TCH-006',
            'G7-A' => 'TCH-001',
            'G7-B' => 'TCH-002',
            'G8-A' => 'TCH-004',
            'G10-A' => 'TCH-005',
            'G4-E1' => 'TCH-008',
            'G7-E1' => 'TCH-002',
        ];
        foreach ($homerooms as $clsCode => $tchCode) {
            ClassTeacherAssignment::query()->updateOrCreate(
                [
                    'school_class_id' => $classes[$clsCode]->id,
                    'academic_year_id' => $currentYear->id,
                    'is_active' => true,
                ],
                [
                    'teacher_profile_id' => $teachersByCode[$tchCode]->id,
                    'effective_from' => '2026-09-01',
                    'assigned_by' => $admin?->id,
                ],
            );
        }

        // 5. Floor Supervisor Assignment
        $floorSup = FloorSupervisorAssignment::query()->updateOrCreate(
            [
                'staff_profile_id' => $staffByEmp['EMP-0006']->id,
                'branch_id' => $mainBranch->id,
                'academic_year_id' => $currentYear->id,
            ],
            [
                'scope_type' => 'classes',
                'floor_label' => '2nd Floor — Preparatory Wing',
                'effective_from' => '2026-09-01',
                'is_active' => true,
                'assigned_by' => $admin?->id,
                'notes' => 'Supervises Grade 7 and Grade 8 sections on Main Campus 2nd floor.',
            ],
        );
        foreach (['G7-A', 'G7-B', 'G8-A'] as $clsCode) {
            DB::table('floor_supervisor_classes')->updateOrInsert(
                ['floor_supervisor_assignment_id' => $floorSup->id, 'school_class_id' => $classes[$clsCode]->id],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }

        // 6. Leave Requests across statuses
        $hrUser = User::query()->where('username', 'hr.manager')->first();
        $leaveSpecs = [
            ['emp' => 'Teach-0001', 'lt' => 'ANNUAL', 'start' => '2026-11-01', 'end' => '2026-11-04', 'days' => 4.0, 'status' => LeaveRequestStatus::Approved, 'reason' => 'Family travel during November week.', 'note' => 'Approved; substitute arranged.'],
            ['emp' => 'Teach-0002', 'lt' => 'EMERGENCY', 'start' => '2026-12-27', 'end' => '2026-12-28', 'days' => 2.0, 'status' => LeaveRequestStatus::Submitted, 'reason' => 'Urgent personal family matter requiring two days off.', 'note' => null],
            ['emp' => 'Teach-0007', 'lt' => 'SICK', 'start' => '2026-12-20', 'end' => '2026-12-24', 'days' => 5.0, 'status' => LeaveRequestStatus::Approved, 'reason' => 'Medical recovery with clinic certificate.', 'note' => 'Approved per medical report.'],
            ['emp' => 'Teach-0005', 'lt' => 'ANNUAL', 'start' => '2027-01-11', 'end' => '2027-01-14', 'days' => 4.0, 'status' => LeaveRequestStatus::Rejected, 'reason' => 'Personal vacation request.', 'note' => 'Overlaps with Term 1 final examination week.'],
        ];

        foreach ($leaveSpecs as $ls) {
            $staff = $staffByEmp[$ls['emp']];
            $lr = LeaveRequest::query()->updateOrCreate(
                [
                    'staff_profile_id' => $staff->id,
                    'leave_type_id' => $leaveTypes[$ls['lt']]->id,
                    'start_date' => $ls['start'],
                ],
                [
                    'end_date' => $ls['end'],
                    'is_half_day' => false,
                    'days_count' => $ls['days'],
                    'reason' => $ls['reason'],
                    'status' => $ls['status'],
                    'submitted_by' => $staff->user_id,
                    'reviewed_by' => $ls['status'] === LeaveRequestStatus::Submitted ? null : $hrUser?->id,
                    'reviewed_at' => $ls['status'] === LeaveRequestStatus::Submitted ? null : now()->subDays(2),
                    'review_note' => $ls['note'],
                ],
            );

            if (LeaveRequestEvent::query()->where('leave_request_id', $lr->id)->count() === 0) {
                LeaveRequestEvent::query()->create([
                    'leave_request_id' => $lr->id,
                    'actor_user_id' => $staff->user_id,
                    'event_type' => 'submitted',
                    'from_status' => null,
                    'to_status' => 'submitted',
                    'note' => 'Leave request submitted.',
                ]);

                if ($ls['status'] !== LeaveRequestStatus::Submitted) {
                    LeaveRequestEvent::query()->create([
                        'leave_request_id' => $lr->id,
                        'actor_user_id' => $hrUser?->id,
                        'event_type' => $ls['status']->value,
                        'from_status' => 'submitted',
                        'to_status' => $ls['status']->value,
                        'note' => $ls['note'],
                    ]);
                }
            }
        }

        // 7. Staff Activity Log entries
        if (StaffActivityLog::query()->count() === 0) {
            foreach (['EMP-0001', 'Teach-0001', 'Teach-0002', 'Teach-0007'] as $empCode) {
                StaffActivityLog::query()->create([
                    'staff_profile_id' => $staffByEmp[$empCode]->id,
                    'actor_user_id' => $admin?->id,
                    'event_type' => 'profile_verified',
                    'summary' => 'Staff profile, contract, and academic year assignments verified for 2026-2027.',
                    'metadata' => ['academic_year' => 'AY-2026-2027'],
                ]);
            }
        }
    }
}
