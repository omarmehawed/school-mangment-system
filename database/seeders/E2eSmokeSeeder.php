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
use App\Modules\Auth\Models\Role;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamPeriodStatus;
use App\Modules\Examinations\Enums\ExamScoringRule;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Examinations\Enums\TimetableBehavior;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamPeriod;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Examinations\Services\ExamPaperSnapshotService;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Services\LearningSpaceSyncService;
use App\Modules\Results\Enums\AcademicDocumentType;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\FloorSupervisorAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Database\Seeder;

/**
 * Dedicated E2E seeder for the isolated `school_management_e2e` database.
 * Reads generated credentials strictly from environment variables (never hardcoded passwords).
 */
class E2eSmokeSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) (getenv('E2E_PASSWORD') ?: '');
        if (strlen($password) < 8) {
            throw new \RuntimeException('E2E_PASSWORD env variable (min 8 chars) is required to run E2eSmokeSeeder.');
        }

        (new RolesAndPermissionsSeeder)->run();

        $school = SchoolProfile::query()->firstOrCreate(
            ['code' => 'E2E-SCH'],
            ['name_en' => 'E2E Academy', 'name_ar' => 'أكاديمية الاختبار'],
        );

        $branch = Branch::query()->firstOrCreate(
            ['code' => 'E2E-MAIN'],
            ['school_profile_id' => $school->id, 'name_en' => 'Main Branch', 'name_ar' => 'الفرع الرئيسي', 'status' => 'active', 'is_default' => true],
        );

        $year = AcademicYear::query()->firstOrCreate(
            ['code' => 'E2E-AY26'],
            ['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true],
        );

        $stage = EducationalStage::query()->firstOrCreate(
            ['code' => 'E2E-PRIM'],
            ['name_en' => 'Primary', 'name_ar' => 'الابتدائية', 'display_order' => 1, 'status' => 'active'],
        );

        $grade = GradeLevel::query()->firstOrCreate(
            ['code' => 'E2E-G4'],
            ['educational_stage_id' => $stage->id, 'name_en' => 'Grade 4', 'name_ar' => 'الصف الرابع', 'display_order' => 1, 'status' => 'active'],
        );

        $dept = AcademicDepartment::query()->firstOrCreate(
            ['code' => 'E2E-MATHD'],
            ['name_en' => 'Mathematics', 'name_ar' => 'الرياضيات', 'status' => 'active'],
        );

        $subject = Subject::query()->firstOrCreate(
            ['code' => 'E2E-MATH'],
            ['academic_department_id' => $dept->id, 'name_en' => 'Mathematics', 'name_ar' => 'الرياضيات', 'status' => 'active'],
        );

        $class = SchoolClass::query()->firstOrCreate(
            ['code' => 'E2E-4A'],
            ['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => 'Class 4A', 'name_ar' => 'فصل 4أ', 'section_name' => 'A', 'capacity' => 30, 'status' => 'active'],
        );

        $makeUser = static function (string $email, string $username, string $name, string $roleName) use ($password): User {
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'username' => $username,
                    'name' => $name,
                    'password' => $password,
                    'email_verified_at' => now(),
                    'password_changed_at' => now(),
                    'must_change_password' => false,
                ],
            );
            $user->syncRoles([$roleName]);

            return $user;
        };

        $admin = $makeUser('e2e.admin@school.test', 'e2e_admin', 'E2E Admin', Role::SCHOOL_ADMINISTRATOR);
        $teacherUser = $makeUser('e2e.teacher@school.test', 'e2e_teacher', 'E2E Teacher', 'Teacher');
        $supervisorUser = $makeUser('e2e.supervisor@school.test', 'e2e_supervisor', 'E2E Supervisor', 'Floor Supervisor');
        $makeUser('e2e.affairs@school.test', 'e2e_affairs', 'E2E Student Affairs', 'Student Affairs Officer');
        $studentUser = $makeUser('e2e.student@school.test', 'e2e_student', 'E2E Student', 'Student');
        $guardianUser = $makeUser('e2e.parent@school.test', 'e2e_parent', 'E2E Parent', 'Parent');

        $teacherStaff = StaffProfile::query()->firstOrCreate(
            ['employee_number' => 'E2E-EMP-1'],
            ['user_id' => $teacherUser->id, 'branch_id' => $branch->id, 'staff_type' => 'teacher', 'hire_date' => '2026-09-01', 'first_name_en' => 'E2E', 'last_name_en' => 'Teacher', 'first_name_ar' => 'معلم', 'last_name_ar' => 'اختبار', 'status' => 'active'],
        );
        $teacherProfile = TeacherProfile::query()->firstOrCreate(['staff_profile_id' => $teacherStaff->id]);
        TeachingAssignment::query()->firstOrCreate(
            ['teacher_profile_id' => $teacherProfile->id, 'subject_id' => $subject->id, 'school_class_id' => $class->id, 'academic_year_id' => $year->id],
            ['is_active' => true, 'status' => 'active', 'effective_from' => '2026-09-01'],
        );

        $supStaff = StaffProfile::query()->firstOrCreate(
            ['employee_number' => 'E2E-EMP-2'],
            ['user_id' => $supervisorUser->id, 'branch_id' => $branch->id, 'staff_type' => 'administrative', 'hire_date' => '2026-09-01', 'first_name_en' => 'E2E', 'last_name_en' => 'Supervisor', 'first_name_ar' => 'مشرف', 'last_name_ar' => 'اختبار', 'status' => 'active'],
        );
        FloorSupervisorAssignment::query()->firstOrCreate(
            ['staff_profile_id' => $supStaff->id, 'branch_id' => $branch->id, 'academic_year_id' => $year->id, 'scope_type' => 'floor'],
            ['effective_from' => '2026-09-01', 'is_active' => true],
        );

        $student = Student::query()->firstOrCreate(
            ['student_number' => 'E2E-STU-1'],
            ['user_id' => $studentUser->id, 'first_name' => 'Youssef', 'father_full_name' => 'Ali E2E', 'gender' => 'male', 'status' => 'active'],
        );
        StudentEnrollment::query()->firstOrCreate(
            ['enrollment_number' => 'E2E-ENR-1'],
            ['student_id' => $student->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'school_class_id' => $class->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active'],
        );

        $guardian = Guardian::query()->firstOrCreate(
            ['user_id' => $guardianUser->id],
            ['first_name_en' => 'Ali', 'last_name_en' => 'E2E', 'primary_phone' => '01000009999'],
        );
        StudentGuardian::query()->firstOrCreate(
            ['student_id' => $student->id, 'guardian_id' => $guardian->id],
            ['relationship_type' => 'father', 'is_primary_contact' => true, 'can_receive_school_communications' => true],
        );

        app(LearningSpaceSyncService::class)->syncFromTeachingAssignments($year->id, $admin);

        Classroom::query()->firstOrCreate(
            ['code' => 'E2E-R101'],
            ['branch_id' => $branch->id, 'name' => 'Hall 101', 'building' => 'Main', 'floor' => '1', 'room_type' => ClassroomType::cases()[0]->value, 'capacity' => 30, 'status' => 'active'],
        );

        $examType = ExamType::query()->firstOrCreate(
            ['code' => 'E2E-MID'],
            ['name_en' => 'Midterm Exam', 'name_ar' => 'امتحان منتصف الفصل', 'allows_online' => true, 'allows_paper' => true, 'needs_committees' => true, 'needs_invigilators' => true, 'retake_allowed' => false, 'auto_grading_allowed' => true, 'is_active' => true],
        );

        $examPeriod = ExamPeriod::query()->firstOrCreate(
            ['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'name_en' => 'E2E Term 1 Midterms'],
            ['name_ar' => 'امتحانات منتصف الفصل', 'start_date' => '2026-11-01', 'end_date' => '2026-11-15', 'timetable_behavior' => TimetableBehavior::SuspendRegular, 'status' => ExamPeriodStatus::Active],
        );

        $exam = Exam::query()->firstOrCreate(
            ['code' => 'E2E-EXM-1'],
            [
                'exam_type_id' => $examType->id,
                'exam_period_id' => $examPeriod->id,
                'branch_id' => $branch->id,
                'academic_year_id' => $year->id,
                'subject_id' => $subject->id,
                'grade_level_id' => $grade->id,
                'title' => 'E2E Math Midterm',
                'max_score' => 50,
                'pass_mark' => 25,
                'duration_minutes' => 60,
                'window_start_at' => '2026-11-10 09:00:00',
                'window_end_at' => '2026-11-10 10:00:00',
                'delivery_mode' => ExamDeliveryMode::Paper,
                'status' => ExamLifecycleStatus::Scheduled,
                'created_by' => $admin->id,
            ],
        );
        $exam->targetClasses()->syncWithoutDetaching([$class->id]);

        // Stage 13B: Active online exam with an approved frozen paper targeted at the E2E student's class
        $onlineExam = Exam::query()->updateOrCreate(
            ['code' => 'E2E-ONL-1'],
            [
                'exam_type_id' => $examType->id,
                'exam_period_id' => $examPeriod->id,
                'branch_id' => $branch->id,
                'academic_year_id' => $year->id,
                'subject_id' => $subject->id,
                'grade_level_id' => $grade->id,
                'title' => 'E2E Online Math Quiz',
                'instructions' => 'Answer all questions carefully. Your progress is saved automatically.',
                'max_score' => 20,
                'pass_mark' => 10,
                'duration_minutes' => 45,
                'attempts_allowed' => 3,
                'scoring_rule' => ExamScoringRule::Best,
                'window_start_at' => now()->subHour(),
                'window_end_at' => now()->addHours(4),
                'delivery_mode' => ExamDeliveryMode::Online,
                'status' => ExamLifecycleStatus::InProgress,
                'created_by' => $admin->id,
            ],
        );
        $onlineExam->targetClasses()->syncWithoutDetaching([$class->id]);

        $q1 = Question::query()->firstOrCreate(
            ['subject_id' => $subject->id, 'text' => 'What is 5 + 5?'],
            [
                'type' => QuestionType::Mcq,
                'difficulty' => QuestionDifficulty::Easy,
                'default_points' => 10,
                'explanation' => 'Five plus five equals ten.',
                'status' => 'active',
                'created_by' => $teacherUser->id,
            ],
        );
        if ($q1->options()->count() === 0) {
            QuestionOption::query()->create(['question_id' => $q1->id, 'text' => '8', 'is_correct' => false, 'display_order' => 1]);
            QuestionOption::query()->create(['question_id' => $q1->id, 'text' => '10', 'is_correct' => true, 'display_order' => 2]);
            QuestionOption::query()->create(['question_id' => $q1->id, 'text' => '12', 'is_correct' => false, 'display_order' => 3]);
        }

        $q2 = Question::query()->firstOrCreate(
            ['subject_id' => $subject->id, 'text' => 'What is 3 * 4?'],
            [
                'type' => QuestionType::Mcq,
                'difficulty' => QuestionDifficulty::Easy,
                'default_points' => 10,
                'explanation' => 'Three multiplied by four equals twelve.',
                'status' => 'active',
                'created_by' => $teacherUser->id,
            ],
        );
        if ($q2->options()->count() === 0) {
            QuestionOption::query()->create(['question_id' => $q2->id, 'text' => '9', 'is_correct' => false, 'display_order' => 1]);
            QuestionOption::query()->create(['question_id' => $q2->id, 'text' => '12', 'is_correct' => true, 'display_order' => 2]);
            QuestionOption::query()->create(['question_id' => $q2->id, 'text' => '15', 'is_correct' => false, 'display_order' => 3]);
        }

        $paperService = app(ExamPaperSnapshotService::class);
        if ($onlineExam->paperVersions()->where('status', 'approved')->doesntExist()) {
            $draft = $paperService->saveDraftVersion(
                exam: $onlineExam,
                sectionsLayout: [
                    [
                        'title' => 'Part 1: Arithmetic',
                        'instructions' => 'Choose the correct answer.',
                        'items' => [
                            ['question_id' => $q1->id, 'points' => 10],
                            ['question_id' => $q2->id, 'points' => 10],
                        ],
                    ],
                ],
                normalizeToMaxScore: true,
                actor: $teacherUser,
            );
            $paperService->approveVersion($draft, $admin);
        }

        // Stage 14: Default report card template for E2E Results Hub
        ReportCardTemplate::query()->firstOrCreate(
            ['name_en' => 'E2E Term Report Card'],
            [
                'name_ar' => 'شهادة الفصل الدراسي',
                'document_type' => AcademicDocumentType::TermReportCard->value,
                'version' => 1,
                'layout_config' => ['blocks' => ['header', 'subjects_table', 'qr_verification']],
                'is_active' => true,
            ],
        );
    }
}
