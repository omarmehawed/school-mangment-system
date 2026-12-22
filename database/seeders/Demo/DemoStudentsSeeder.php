<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\AdmissionApplicationStatus;
use App\Modules\Students\Enums\AdmissionPeriodStatus;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\MovementType;
use App\Modules\Students\Enums\StudentDocumentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Enums\TransferApprovalStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionDecision;
use App\Modules\Students\Models\AdmissionDocumentRequirement;
use App\Modules\Students\Models\AdmissionInterview;
use App\Modules\Students\Models\AdmissionPeriod;
use App\Modules\Students\Models\AdmissionStatusHistory;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentDocument;
use App\Modules\Students\Models\StudentDocumentType;
use App\Modules\Students\Models\StudentEmergencyContact;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentEnrollmentMovement;
use App\Modules\Students\Models\StudentGuardian;
use App\Modules\Students\Models\StudentImportBatch;
use App\Modules\Students\Models\StudentPreviousSchool;
use App\Modules\Students\Models\StudentStatusHistory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoStudentsSeeder extends Seeder
{
    public function run(): void
    {
        $mainBranch = Branch::query()->where('code', 'MAIN')->firstOrFail();
        $eastBranch = Branch::query()->where('code', 'EAST')->firstOrFail();
        $currentYear = AcademicYear::query()->where('code', 'AY-2026-2027')->firstOrFail();
        $prevYear = AcademicYear::query()->where('code', 'AY-2025-2026')->firstOrFail();

        $grades = GradeLevel::query()->get()->keyBy('code');
        $classes = SchoolClass::query()->where('academic_year_id', $currentYear->id)->get()->keyBy('code');
        $docTypes = StudentDocumentType::query()->get()->keyBy('code');

        $admissionsOfficer = User::query()->where('username', 'admissions.officer')->first();
        $parentHassanUser = User::query()->where('username', 'parent.hassan')->first();
        $parentMansourUser = User::query()->where('username', 'parent.mansour')->first();
        $studentYoussefUser = User::query()->where('username', 'student.youssef')->first();
        $studentSalmaUser = User::query()->where('username', 'student.salma')->first();

        // 1. Guardians (12 realistic families; first 2 linked to portal users)
        $guardiansSpec = [
            ['key' => 'hassan', 'user_id' => $parentHassanUser?->id, 'fn_en' => 'Hassan', 'ln_en' => 'El-Shazly', 'fn_ar' => 'حسن', 'ln_ar' => 'الشاذلي', 'phone' => '+20 100 300 0001', 'email' => 'parent.hassan@school.local', 'occ' => 'Civil Engineer', 'work' => 'Orascom Construction', 'nid' => '27904120105511'],
            ['key' => 'mansour', 'user_id' => $parentMansourUser?->id, 'fn_en' => 'Amal', 'ln_en' => 'Mansour', 'fn_ar' => 'أمل', 'ln_ar' => 'منصور', 'phone' => '+20 100 300 0002', 'email' => 'parent.mansour@school.local', 'occ' => 'Pediatrician', 'work' => 'Dar Al-Fouad Hospital', 'nid' => '28308200106622'],
            ['key' => 'khalil', 'user_id' => null, 'fn_en' => 'Mohamed', 'ln_en' => 'Khalil', 'fn_ar' => 'محمد', 'ln_ar' => 'خليل', 'phone' => '+20 100 300 0003', 'email' => 'm.khalil@family.local', 'occ' => 'Software Architect', 'work' => 'Cairo Tech Hub', 'nid' => '28102150107733'],
            ['key' => 'nassar', 'user_id' => null, 'fn_en' => 'Hossam', 'ln_en' => 'Nassar', 'fn_ar' => 'حسام', 'ln_ar' => 'نصار', 'phone' => '+20 100 300 0004', 'email' => 'h.nassar@family.local', 'occ' => 'Financial Advisor', 'work' => 'CIB Egypt', 'nid' => '28009110108844'],
            ['key' => 'farid', 'user_id' => null, 'fn_en' => 'Sherif', 'ln_en' => 'Farid', 'fn_ar' => 'شريف', 'ln_ar' => 'فريد', 'phone' => '+20 100 300 0005', 'email' => 's.farid@family.local', 'occ' => 'Business Owner', 'work' => 'Farid Trading Co.', 'nid' => '27806140109955'],
            ['key' => 'sadek', 'user_id' => null, 'fn_en' => 'Nadia', 'ln_en' => 'Sadek', 'fn_ar' => 'نادية', 'ln_ar' => 'صادق', 'phone' => '+20 100 300 0006', 'email' => 'n.sadek@family.local', 'occ' => 'University Lecturer', 'work' => 'Ain Shams University', 'nid' => '28403280101166'],
            ['key' => 'galal', 'user_id' => null, 'fn_en' => 'Ayman', 'ln_en' => 'Galal', 'fn_ar' => 'أيمن', 'ln_ar' => 'جلال', 'phone' => '+20 100 300 0007', 'email' => 'a.galal@family.local', 'occ' => 'Pharmacist', 'work' => 'Al-Noor Pharmacy', 'nid' => '28211070102277'],
            ['key' => 'zaki', 'user_id' => null, 'fn_en' => 'Wael', 'ln_en' => 'Zaki', 'fn_ar' => 'وائل', 'ln_ar' => 'زكي', 'phone' => '+20 100 300 0008', 'email' => 'w.zaki@family.local', 'occ' => 'Architect', 'work' => 'Zaki Design Studio', 'nid' => '27707250103388'],
            ['key' => 'ragab', 'user_id' => null, 'fn_en' => 'Eman', 'ln_en' => 'Ragab', 'fn_ar' => 'إيمان', 'ln_ar' => 'رجب', 'phone' => '+20 100 300 0009', 'email' => 'e.ragab@family.local', 'occ' => 'HR Consultant', 'work' => 'Delta Group', 'nid' => '28605190104499'],
            ['key' => 'samy', 'user_id' => null, 'fn_en' => 'Tamer', 'ln_en' => 'Samy', 'fn_ar' => 'تامر', 'ln_ar' => 'سامي', 'phone' => '+20 100 300 0010', 'email' => 't.samy@family.local', 'occ' => 'Airline Pilot', 'work' => 'EgyptAir', 'nid' => '28001300105500'],
        ];

        $guardians = [];
        foreach ($guardiansSpec as $g) {
            $guardians[$g['key']] = Guardian::query()->updateOrCreate(
                ['primary_phone' => $g['phone']],
                [
                    'user_id' => $g['user_id'],
                    'first_name' => $g['fn_en'],
                    'last_name' => $g['ln_en'],
                    'full_four_part_name' => $g['fn_en'].' '.$g['ln_en'],
                    'first_name_en' => $g['fn_en'],
                    'last_name_en' => $g['ln_en'],
                    'first_name_ar' => $g['fn_ar'],
                    'last_name_ar' => $g['ln_ar'],
                    'national_id' => $g['nid'],
                    'email' => $g['email'],
                    'occupation' => $g['occ'],
                    'workplace' => $g['work'],
                    'address' => 'Fifth Settlement, New Cairo',
                    'city' => 'New Cairo',
                    'country' => 'Egypt',
                    'preferred_locale' => 'ar',
                ],
            );
        }

        // 2. Admission Periods
        $mainPeriod = AdmissionPeriod::query()->updateOrCreate(
            ['academic_year_id' => $currentYear->id, 'branch_id' => $mainBranch->id, 'name_en' => '2026-2027 Main Campus Admissions'],
            [
                'name_ar' => 'قبول العام الدراسي 2026-2027 — الفرع الرئيسي',
                'start_date' => '2026-03-01',
                'end_date' => '2027-01-31',
                'application_capacity' => 150,
                'status' => AdmissionPeriodStatus::Open,
                'description' => 'Open admission window for Primary, Preparatory, and Secondary stages.',
                'created_by' => $admissionsOfficer?->id,
            ],
        );

        $eastPeriod = AdmissionPeriod::query()->updateOrCreate(
            ['academic_year_id' => $currentYear->id, 'branch_id' => $eastBranch->id, 'name_en' => '2026-2027 East Campus Admissions'],
            [
                'name_ar' => 'قبول العام الدراسي 2026-2027 — فرع الشرق',
                'start_date' => '2026-03-01',
                'end_date' => '2027-01-31',
                'application_capacity' => 80,
                'status' => AdmissionPeriodStatus::Open,
                'description' => 'Open admission window for East Campus grades.',
                'created_by' => $admissionsOfficer?->id,
            ],
        );

        AdmissionPeriod::query()->updateOrCreate(
            ['academic_year_id' => $prevYear->id, 'branch_id' => $mainBranch->id, 'name_en' => '2025-2026 Main Campus Admissions'],
            [
                'name_ar' => 'قبول العام الدراسي 2025-2026 — الفرع الرئيسي',
                'start_date' => '2025-03-01',
                'end_date' => '2025-08-31',
                'application_capacity' => 120,
                'status' => AdmissionPeriodStatus::Closed,
                'created_by' => $admissionsOfficer?->id,
            ],
        );

        foreach ($grades as $code => $grade) {
            DB::table('admission_period_grade_levels')->updateOrInsert(
                ['admission_period_id' => $mainPeriod->id, 'grade_level_id' => $grade->id],
                ['created_at' => now(), 'updated_at' => now()],
            );
            if (in_array($code, ['G1', 'G4', 'G6', 'G7'], true)) {
                DB::table('admission_period_grade_levels')->updateOrInsert(
                    ['admission_period_id' => $eastPeriod->id, 'grade_level_id' => $grade->id],
                    ['created_at' => now(), 'updated_at' => now()],
                );
            }
        }

        foreach (['BIRTH_CERT', 'STUDENT_ID', 'STUDENT_PHOTO', 'VACCINATION'] as $dtCode) {
            AdmissionDocumentRequirement::query()->updateOrCreate(
                ['admission_period_id' => $mainPeriod->id, 'document_type_id' => $docTypes[$dtCode]->id, 'grade_level_id' => null],
                ['is_required' => true],
            );
        }

        // 3. Enrolled & Lifecycle Students (18 Active + 1 Graduated + 1 Withdrawn + 4 Prospective Applicants)
        $studentsSpec = [
            // Active enrolled students across all 8 classes
            ['num' => 'STU-2026-0001', 'user_id' => $studentYoussefUser?->id, 'fn_en' => 'Youssef', 'ln_en' => 'El-Shazly', 'fn_ar' => 'يوسف', 'ln_ar' => 'الشاذلي', 'gender' => 'male', 'dob' => '2014-03-14', 'guardian' => 'hassan', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G7', 'class' => 'G7-A', 'status' => StudentStatus::Active, 'allergy' => 'Peanuts (mild)'],
            ['num' => 'STU-2026-0002', 'user_id' => $studentSalmaUser?->id, 'fn_en' => 'Salma', 'ln_en' => 'El-Shazly', 'fn_ar' => 'سلمى', 'ln_ar' => 'الشاذلي', 'gender' => 'female', 'dob' => '2014-09-22', 'guardian' => 'hassan', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G7', 'class' => 'G7-B', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0003', 'user_id' => null, 'fn_en' => 'Adam', 'ln_en' => 'Khalil', 'fn_ar' => 'آدم', 'ln_ar' => 'خليل', 'gender' => 'male', 'dob' => '2014-05-10', 'guardian' => 'khalil', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G7', 'class' => 'G7-A', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0004', 'user_id' => null, 'fn_en' => 'Mariam', 'ln_en' => 'Nassar', 'fn_ar' => 'مريم', 'ln_ar' => 'نصار', 'gender' => 'female', 'dob' => '2014-07-08', 'guardian' => 'nassar', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G7', 'class' => 'G7-A', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0005', 'user_id' => null, 'fn_en' => 'Ziad', 'ln_en' => 'Farid', 'fn_ar' => 'زياد', 'ln_ar' => 'فريد', 'gender' => 'male', 'dob' => '2014-02-19', 'guardian' => 'farid', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G7', 'class' => 'G7-B', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0006', 'user_id' => null, 'fn_en' => 'Jana', 'ln_en' => 'Sadek', 'fn_ar' => 'جنى', 'ln_ar' => 'صادق', 'gender' => 'female', 'dob' => '2014-11-04', 'guardian' => 'sadek', 'rel' => 'mother', 'branch' => $mainBranch, 'grade' => 'G7', 'class' => 'G7-B', 'status' => StudentStatus::Active],

            ['num' => 'STU-2026-0007', 'user_id' => null, 'fn_en' => 'Hamza', 'ln_en' => 'Galal', 'fn_ar' => 'حمزة', 'ln_ar' => 'جلال', 'gender' => 'male', 'dob' => '2017-01-17', 'guardian' => 'galal', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G4', 'class' => 'G4-A', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0008', 'user_id' => null, 'fn_en' => 'Lina', 'ln_en' => 'Zaki', 'fn_ar' => 'لينا', 'ln_ar' => 'زكي', 'gender' => 'female', 'dob' => '2017-04-28', 'guardian' => 'zaki', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G4', 'class' => 'G4-A', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0009', 'user_id' => null, 'fn_en' => 'Malik', 'ln_en' => 'Ragab', 'fn_ar' => 'مالك', 'ln_ar' => 'رجب', 'gender' => 'male', 'dob' => '2017-06-15', 'guardian' => 'ragab', 'rel' => 'mother', 'branch' => $mainBranch, 'grade' => 'G4', 'class' => 'G4-B', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0010', 'user_id' => null, 'fn_en' => 'Farida', 'ln_en' => 'Samy', 'fn_ar' => 'فريدة', 'ln_ar' => 'سامي', 'gender' => 'female', 'dob' => '2017-08-03', 'guardian' => 'samy', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G4', 'class' => 'G4-B', 'status' => StudentStatus::Active],

            ['num' => 'STU-2026-0011', 'user_id' => null, 'fn_en' => 'Karim', 'ln_en' => 'Khalil', 'fn_ar' => 'كريم', 'ln_ar' => 'خليل', 'gender' => 'male', 'dob' => '2013-02-11', 'guardian' => 'khalil', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G8', 'class' => 'G8-A', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0012', 'user_id' => null, 'fn_en' => 'Hana', 'ln_en' => 'Nassar', 'fn_ar' => 'هنا', 'ln_ar' => 'نصار', 'gender' => 'female', 'dob' => '2013-09-30', 'guardian' => 'nassar', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G8', 'class' => 'G8-A', 'status' => StudentStatus::Active],

            ['num' => 'STU-2026-0013', 'user_id' => null, 'fn_en' => 'Seif', 'ln_en' => 'Farid', 'fn_ar' => 'سيف', 'ln_ar' => 'فريد', 'gender' => 'male', 'dob' => '2011-05-21', 'guardian' => 'farid', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G10', 'class' => 'G10-A', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0014', 'user_id' => null, 'fn_en' => 'Nour', 'ln_en' => 'Zaki', 'fn_ar' => 'نور', 'ln_ar' => 'زكي', 'gender' => 'female', 'dob' => '2011-10-12', 'guardian' => 'zaki', 'rel' => 'father', 'branch' => $mainBranch, 'grade' => 'G10', 'class' => 'G10-A', 'status' => StudentStatus::Active],

            // East Campus enrolled students
            ['num' => 'STU-2026-0015', 'user_id' => null, 'fn_en' => 'Omar', 'ln_en' => 'Mansour', 'fn_ar' => 'عمر', 'ln_ar' => 'منصور', 'gender' => 'male', 'dob' => '2017-03-09', 'guardian' => 'mansour', 'rel' => 'mother', 'branch' => $eastBranch, 'grade' => 'G4', 'class' => 'G4-E1', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0016', 'user_id' => null, 'fn_en' => 'Maya', 'ln_en' => 'Mansour', 'fn_ar' => 'مايا', 'ln_ar' => 'منصور', 'gender' => 'female', 'dob' => '2014-06-25', 'guardian' => 'mansour', 'rel' => 'mother', 'branch' => $eastBranch, 'grade' => 'G7', 'class' => 'G7-E1', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0017', 'user_id' => null, 'fn_en' => 'Ali', 'ln_en' => 'Galal', 'fn_ar' => 'علي', 'ln_ar' => 'جلال', 'gender' => 'male', 'dob' => '2017-12-01', 'guardian' => 'galal', 'rel' => 'father', 'branch' => $eastBranch, 'grade' => 'G4', 'class' => 'G4-E1', 'status' => StudentStatus::Active],
            ['num' => 'STU-2026-0018', 'user_id' => null, 'fn_en' => 'Talia', 'ln_en' => 'Samy', 'fn_ar' => 'تاليا', 'ln_ar' => 'سامي', 'gender' => 'female', 'dob' => '2014-08-19', 'guardian' => 'samy', 'rel' => 'father', 'branch' => $eastBranch, 'grade' => 'G7', 'class' => 'G7-E1', 'status' => StudentStatus::Active],

            // Lifecycle variety (Graduated + Withdrawn)
            ['num' => 'STU-2025-0091', 'user_id' => null, 'fn_en' => 'Mostafa', 'ln_en' => 'Sadek', 'fn_ar' => 'مصطفى', 'ln_ar' => 'صادق', 'gender' => 'male', 'dob' => '2008-04-12', 'guardian' => 'sadek', 'rel' => 'mother', 'branch' => $mainBranch, 'grade' => 'G10', 'class' => null, 'status' => StudentStatus::Graduated],
            ['num' => 'STU-2026-0019', 'user_id' => null, 'fn_en' => 'Rami', 'ln_en' => 'Ragab', 'fn_ar' => 'رامي', 'ln_ar' => 'رجب', 'gender' => 'male', 'dob' => '2013-11-18', 'guardian' => 'ragab', 'rel' => 'mother', 'branch' => $mainBranch, 'grade' => 'G8', 'class' => 'G8-A', 'status' => StudentStatus::Withdrawn],
        ];

        $studentsByNum = [];
        $enrollmentsByNum = [];

        foreach ($studentsSpec as $idx => $s) {
            $student = Student::query()->updateOrCreate(
                ['student_number' => $s['num']],
                [
                    'user_id' => $s['user_id'],
                    'first_name' => $s['fn_en'],
                    'last_name' => $s['ln_en'],
                    'father_full_name' => $guardians[$s['guardian']]->first_name.' '.$guardians[$s['guardian']]->last_name,
                    'first_name_en' => $s['fn_en'],
                    'last_name_en' => $s['ln_en'],
                    'first_name_ar' => $s['fn_ar'],
                    'last_name_ar' => $s['ln_ar'],
                    'date_of_birth' => $s['dob'],
                    'gender' => $s['gender'],
                    'nationality' => 'Egyptian',
                    'preferred_locale' => 'ar',
                    'place_of_birth' => 'Cairo, Egypt',
                    'identification_type' => 'national_id',
                    'identification_number' => '3140000000'.str_pad((string) ($idx + 1001), 4, '0', STR_PAD_LEFT),
                    'address' => 'New Cairo, Cairo, Egypt',
                    'city' => 'New Cairo',
                    'state_or_governorate' => 'Cairo',
                    'country' => 'Egypt',
                    'status' => $s['status'],
                    'admitted_at' => now()->subMonths(4),
                    'medical_allergies' => $s['allergy'] ?? null,
                    'has_chronic_conditions' => isset($s['allergy']),
                    'medical_emergency_notes' => isset($s['allergy']) ? 'Avoid peanut products in cafeteria.' : null,
                    'created_by' => $admissionsOfficer?->id,
                ],
            );
            $studentsByNum[$s['num']] = $student;

            $guardian = $guardians[$s['guardian']];
            StudentGuardian::query()->updateOrCreate(
                ['student_id' => $student->id, 'guardian_id' => $guardian->id],
                [
                    'relationship_type' => $s['rel'],
                    'is_primary_contact' => true,
                    'is_emergency_contact' => true,
                    'can_pick_up' => true,
                    'can_view_academic' => true,
                    'can_view_financial' => true,
                    'has_legal_custody' => true,
                    'can_receive_school_communications' => true,
                    'lives_with_student' => true,
                    'effective_from' => '2026-09-01',
                ],
            );

            StudentEmergencyContact::query()->updateOrCreate(
                ['student_id' => $student->id, 'priority_order' => 1],
                [
                    'guardian_id' => $guardian->id,
                    'contact_name' => $guardian->first_name_en.' '.$guardian->last_name_en,
                    'relationship' => $s['rel'],
                    'primary_phone' => $guardian->primary_phone,
                    'status' => 'active',
                ],
            );

            if ($idx < 6) {
                StudentPreviousSchool::query()->updateOrCreate(
                    ['student_id' => $student->id, 'school_name' => 'Cairo Future Language School'],
                    [
                        'school_type' => 'private',
                        'country' => 'Egypt',
                        'city' => 'Cairo',
                        'last_stage_name' => 'Primary Stage',
                        'last_grade_name' => 'Grade 6',
                        'last_academic_year' => '2025-2026',
                        'leaving_date' => '2026-06-25',
                        'leaving_reason' => 'Stage transition to Preparatory',
                        'previous_education_system' => 'National Bilingual',
                    ],
                );
            }

            // Student Document
            StudentDocument::query()->updateOrCreate(
                ['student_id' => $student->id, 'document_type_id' => $docTypes['BIRTH_CERT']->id],
                [
                    'title' => 'Birth Certificate — '.$s['fn_en'].' '.$s['ln_en'],
                    'reference_number' => 'BC-'.substr($s['num'], -4),
                    'storage_disk' => 'private',
                    'storage_path' => 'students/demo/'.strtolower($s['num']).'_birth_cert.pdf',
                    'original_filename' => strtolower($s['num']).'_birth_cert.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 192512,
                    'verification_status' => $idx % 5 === 0 ? StudentDocumentStatus::UnderReview : StudentDocumentStatus::Accepted,
                    'uploaded_by' => $admissionsOfficer?->id,
                    'uploaded_at' => now()->subMonths(3),
                    'verified_by' => $idx % 5 === 0 ? null : $admissionsOfficer?->id,
                    'verified_at' => $idx % 5 === 0 ? null : now()->subMonths(3),
                ],
            );

            // Annual Enrollment
            if ($s['status'] === StudentStatus::Active || $s['status'] === StudentStatus::Withdrawn) {
                $enroll = StudentEnrollment::query()->updateOrCreate(
                    ['enrollment_number' => 'ENR-2026-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT)],
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $currentYear->id,
                        'branch_id' => $s['branch']->id,
                        'grade_level_id' => $grades[$s['grade']]->id,
                        'school_class_id' => $s['class'] ? $classes[$s['class']]->id : null,
                        'enrollment_source' => 'admission',
                        'enrollment_date' => '2026-08-20',
                        'start_date' => '2026-09-01',
                        'end_date' => $s['status'] === StudentStatus::Withdrawn ? '2026-11-30' : null,
                        'enrollment_status' => $s['status'] === StudentStatus::Withdrawn ? EnrollmentStatus::Withdrawn : EnrollmentStatus::Active,
                        'created_by' => $admissionsOfficer?->id,
                    ],
                );
                $enrollmentsByNum[$s['num']] = $enroll;
            } elseif ($s['status'] === StudentStatus::Graduated) {
                StudentEnrollment::query()->updateOrCreate(
                    ['enrollment_number' => 'ENR-2025-0091'],
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $prevYear->id,
                        'branch_id' => $mainBranch->id,
                        'grade_level_id' => $grades['G10']->id,
                        'school_class_id' => null,
                        'enrollment_source' => 'direct',
                        'enrollment_date' => '2025-08-18',
                        'start_date' => '2025-09-01',
                        'end_date' => '2026-06-30',
                        'enrollment_status' => EnrollmentStatus::Completed,
                        'created_by' => $admissionsOfficer?->id,
                    ],
                );
            }

            if (StudentStatusHistory::query()->where('student_id', $student->id)->count() === 0) {
                StudentStatusHistory::query()->create([
                    'student_id' => $student->id,
                    'old_status' => 'prospective',
                    'new_status' => $s['status']->value,
                    'changed_by' => $admissionsOfficer?->id,
                    'reason' => 'Initial enrollment status recorded for demo.',
                ]);
            }
        }

        // 4. Enrollment Movements (1 approved class transfer + 1 pending branch transfer)
        if (isset($enrollmentsByNum['STU-2026-0005'])) {
            StudentEnrollmentMovement::query()->updateOrCreate(
                ['student_enrollment_id' => $enrollmentsByNum['STU-2026-0005']->id, 'movement_type' => MovementType::ClassTransfer],
                [
                    'from_branch_id' => $mainBranch->id,
                    'to_branch_id' => $mainBranch->id,
                    'from_grade_level_id' => $grades['G7']->id,
                    'to_grade_level_id' => $grades['G7']->id,
                    'from_school_class_id' => $classes['G7-A']->id,
                    'to_school_class_id' => $classes['G7-B']->id,
                    'effective_date' => '2026-10-01',
                    'reason' => 'Balanced section sizes and language elective grouping.',
                    'requested_by' => $admissionsOfficer?->id,
                    'approved_by' => $admissionsOfficer?->id,
                    'approval_status' => TransferApprovalStatus::Approved,
                ],
            );
        }

        if (isset($enrollmentsByNum['STU-2026-0008'])) {
            StudentEnrollmentMovement::query()->updateOrCreate(
                ['student_enrollment_id' => $enrollmentsByNum['STU-2026-0008']->id, 'movement_type' => MovementType::BranchTransfer],
                [
                    'from_branch_id' => $mainBranch->id,
                    'to_branch_id' => $eastBranch->id,
                    'from_grade_level_id' => $grades['G4']->id,
                    'to_grade_level_id' => $grades['G4']->id,
                    'from_school_class_id' => $classes['G4-A']->id,
                    'to_school_class_id' => $classes['G4-E1']->id,
                    'effective_date' => '2027-02-07',
                    'reason' => 'Family relocated to Madinaty near East Campus.',
                    'requested_by' => $admissionsOfficer?->id,
                    'approval_status' => TransferApprovalStatus::Pending,
                ],
            );
        }

        // 5. Prospective Applicants & Admission Applications across all statuses
        $applicantsSpec = [
            ['app' => 'APP-2026-0001', 'fn_en' => 'Zain', 'ln_en' => 'El-Khouly', 'fn_ar' => 'زين', 'ln_ar' => 'الخولي', 'gender' => 'male', 'dob' => '2020-05-12', 'grade' => 'G1', 'branch' => $mainBranch, 'period' => $mainPeriod, 'status' => AdmissionApplicationStatus::Submitted, 'source' => 'online', 'interview' => true],
            ['app' => 'APP-2026-0002', 'fn_en' => 'Lara', 'ln_en' => 'Tawfik', 'fn_ar' => 'لارا', 'ln_ar' => 'توفيق', 'gender' => 'female', 'dob' => '2017-02-18', 'grade' => 'G4', 'branch' => $mainBranch, 'period' => $mainPeriod, 'status' => AdmissionApplicationStatus::UnderReview, 'source' => 'walk_in', 'interview' => true],
            ['app' => 'APP-2026-0003', 'fn_en' => 'Eyad', 'ln_en' => 'Moustafa', 'fn_ar' => 'إياد', 'ln_ar' => 'مصطفى', 'gender' => 'male', 'dob' => '2014-07-04', 'grade' => 'G7', 'branch' => $eastBranch, 'period' => $eastPeriod, 'status' => AdmissionApplicationStatus::PendingDocuments, 'source' => 'referral', 'interview' => false],
            ['app' => 'APP-2026-0004', 'fn_en' => 'Malak', 'ln_en' => 'Hegazy', 'fn_ar' => 'ملك', 'ln_ar' => 'حجازي', 'gender' => 'female', 'dob' => '2020-08-22', 'grade' => 'G1', 'branch' => $mainBranch, 'period' => $mainPeriod, 'status' => AdmissionApplicationStatus::Waitlisted, 'source' => 'online', 'waitlist' => 1, 'interview' => true],
            ['app' => 'APP-2026-0005', 'fn_en' => 'Yassin', 'ln_en' => 'Badr', 'fn_ar' => 'ياسين', 'ln_ar' => 'بدر', 'gender' => 'male', 'dob' => '2014-01-30', 'grade' => 'G7', 'branch' => $mainBranch, 'period' => $mainPeriod, 'status' => AdmissionApplicationStatus::Accepted, 'source' => 'online', 'interview' => true, 'decision' => 'accepted'],
            ['app' => 'APP-2026-0006', 'fn_en' => 'Hossam', 'ln_en' => 'Fawzy', 'fn_ar' => 'حسام', 'ln_ar' => 'فوزي', 'gender' => 'male', 'dob' => '2011-04-11', 'grade' => 'G10', 'branch' => $mainBranch, 'period' => $mainPeriod, 'status' => AdmissionApplicationStatus::Rejected, 'source' => 'walk_in', 'interview' => true, 'decision' => 'rejected'],
        ];

        foreach ($applicantsSpec as $aIdx => $ap) {
            $prospectiveStudent = Student::query()->updateOrCreate(
                ['student_number' => 'PROS-2026-'.str_pad((string) ($aIdx + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'first_name_en' => $ap['fn_en'],
                    'last_name_en' => $ap['ln_en'],
                    'first_name_ar' => $ap['fn_ar'],
                    'last_name_ar' => $ap['ln_ar'],
                    'date_of_birth' => $ap['dob'],
                    'gender' => $ap['gender'],
                    'nationality' => 'Egyptian',
                    'preferred_locale' => 'ar',
                    'status' => StudentStatus::Prospective,
                    'created_by' => $admissionsOfficer?->id,
                ],
            );

            $application = AdmissionApplication::query()->updateOrCreate(
                ['application_number' => $ap['app']],
                [
                    'student_id' => $prospectiveStudent->id,
                    'admission_period_id' => $ap['period']->id,
                    'academic_year_id' => $currentYear->id,
                    'branch_id' => $ap['branch']->id,
                    'requested_grade_level_id' => $grades[$ap['grade']]->id,
                    'application_date' => now()->subDays(20 - $aIdx * 2)->toDateString(),
                    'application_source' => $ap['source'],
                    'contact_phone' => '+20 100 700 000'.($aIdx + 1),
                    'contact_email' => strtolower($ap['fn_en'].'.'.$ap['ln_en']).'@applicant.local',
                    'status' => $ap['status'],
                    'waitlist_position' => $ap['waitlist'] ?? null,
                    'documents_pending' => $ap['status'] === AdmissionApplicationStatus::Accepted || $ap['status'] === AdmissionApplicationStatus::PendingDocuments,
                    'submitted_at' => now()->subDays(19 - $aIdx * 2),
                    'created_by' => $admissionsOfficer?->id,
                    'notes' => 'Demo admission application for workflow testing.',
                    'form_payload' => [
                        'requested_grade_level_id' => $grades[$ap['grade']]->id,
                        'student' => [
                            'first_name' => $ap['fn_en'],
                            'father_full_name' => 'Ahmed '.$ap['ln_en'],
                            'date_of_birth' => $ap['dob'],
                            'gender' => $ap['gender'],
                            'nationality' => 'Egyptian',
                            'place_of_birth' => 'Egypt',
                            'enrollment_type' => $aIdx % 2 === 0 ? 'new' : 'transfer',
                            'second_language' => 'French',
                        ],
                        'contacts' => [
                            'father_phone' => '+20 100 700 000'.($aIdx + 1),
                            'father_email' => strtolower($ap['fn_en'].'.'.$ap['ln_en']).'@applicant.local',
                        ],
                    ],
                ],
            );

            if ($ap['interview']) {
                AdmissionInterview::query()->updateOrCreate(
                    ['admission_application_id' => $application->id],
                    [
                        'scheduled_at' => now()->addDays($aIdx - 2)->setTime(10, 0),
                        'interviewer_user_id' => $admissionsOfficer?->id,
                        'location' => 'Admissions Assessment Room 1',
                        'result' => isset($ap['decision']) ? ($ap['decision'] === 'accepted' ? 'passed' : 'failed') : 'pending',
                        'notes' => 'Standard academic readiness and parent interview.',
                    ],
                );
            }

            if (isset($ap['decision'])) {
                AdmissionDecision::query()->updateOrCreate(
                    ['admission_application_id' => $application->id],
                    [
                        'decision' => $ap['decision'],
                        'decision_date' => now()->subDays(3)->toDateString(),
                        'reviewed_by' => $admissionsOfficer?->id,
                        'reason' => $ap['decision'] === 'accepted'
                            ? 'Passed assessment interview and met grade requirements.'
                            : 'Grade 10 placement assessment below minimum threshold.',
                    ],
                );
            }

            if (AdmissionStatusHistory::query()->where('admission_application_id', $application->id)->count() === 0) {
                AdmissionStatusHistory::query()->create([
                    'admission_application_id' => $application->id,
                    'old_status' => 'draft',
                    'new_status' => $ap['status']->value,
                    'changed_by' => $admissionsOfficer?->id,
                    'change_reason' => 'Application progressed during demo seed.',
                ]);
            }
        }

        // 6. Sample Student Import Batch
        StudentImportBatch::query()->updateOrCreate(
            ['original_filename' => 'alnoor_2026_initial_roster.csv'],
            [
                'uploaded_by' => $admissionsOfficer?->id,
                'total_rows' => 20,
                'imported_rows' => 18,
                'skipped_rows' => 2,
                'failed_rows' => 0,
                'status' => 'completed',
                'report_json' => ['summary' => '18 students imported, 2 duplicates skipped.'],
            ],
        );
    }
}
