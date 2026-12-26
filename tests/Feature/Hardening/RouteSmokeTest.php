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
use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Examinations\Services\ExamPaperSnapshotService;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\QuizAttemptStatus;
use App\Modules\Learning\Enums\QuizStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Models\LmsQuiz;
use App\Modules\Learning\Models\LmsQuizAttempt;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Services\LearningSpaceSyncService;
use App\Modules\Results\Enums\AcademicDocumentType;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\FloorSupervisorAssignment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\AdmissionPeriod;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;

test('every GET page route across all 8 roles returns no 500 and enforces 403 on forbidden routes', function (): void {
    (new RolesAndPermissionsSeeder)->run();

    // Seed realistic fixture graph for parameterized routes
    $school = SchoolProfile::query()->create([
        'name_en' => 'Smoke Academy',
        'name_ar' => 'أكاديمية الاختبار',
        'code' => 'SMOKE',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    AcademicTerm::query()->create([
        'academic_year_id' => $year->id,
        'name_en' => 'Term 1',
        'name_ar' => 'الفصل الأول',
        'code' => 'T1',
        'term_number' => 1,
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-15',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'الابتدائية',
        'code' => 'PRIM',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 4',
        'name_ar' => 'الصف الرابع',
        'code' => 'G4',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $department = AcademicDepartment::query()->create([
        'name_en' => 'Mathematics Dept',
        'name_ar' => 'قسم الرياضيات',
        'code' => 'MATH-D',
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'academic_department_id' => $department->id,
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MATH',
        'status' => 'active',
    ]);

    $schoolClass = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 4A',
        'name_ar' => 'فصل 4أ',
        'section_name' => 'A',
        'code' => '4A',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classroom = Classroom::query()->create([
        'branch_id' => $branch->id,
        'name' => 'Room 101',
        'code' => 'R101',
        'building' => 'Main',
        'floor' => '1',
        'room_type' => ClassroomType::cases()[0]->value,
        'capacity' => 30,
        'status' => 'active',
    ]);

    $roleModel = Role::query()->where('name', 'Teacher')->firstOrFail();

    // Create all 8 test users
    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $principal = User::factory()->create();
    $principal->assignRole('Principal');

    $branchManager = User::factory()->create();
    $branchManager->assignRole('Branch Manager');
    StaffProfile::query()->create([
        'user_id' => $branchManager->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-SMK-BM',
        'staff_type' => 'administrative',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Branch',
        'last_name_en' => 'Mgr',
        'first_name_ar' => 'مدير',
        'last_name_ar' => 'فرع',
        'status' => 'active',
    ]);

    $teacherUser = User::factory()->create();
    $teacherUser->assignRole('Teacher');
    $teacherStaff = StaffProfile::query()->create([
        'user_id' => $teacherUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-SMK-1',
        'staff_type' => 'teacher',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Teacher',
        'last_name_en' => 'One',
        'first_name_ar' => 'معلم',
        'last_name_ar' => 'أول',
        'status' => 'active',
    ]);
    $teacherProfile = TeacherProfile::query()->create(['staff_profile_id' => $teacherStaff->id]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'subject_id' => $subject->id,
        'school_class_id' => $schoolClass->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $supervisorUser = User::factory()->create();
    $supervisorUser->assignRole('Floor Supervisor');
    $supervisorStaff = StaffProfile::query()->create([
        'user_id' => $supervisorUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-SMK-2',
        'staff_type' => 'administrative',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Floor',
        'last_name_en' => 'Sup',
        'first_name_ar' => 'مشرف',
        'last_name_ar' => 'دور',
        'status' => 'active',
    ]);
    FloorSupervisorAssignment::query()->create([
        'staff_profile_id' => $supervisorStaff->id,
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'scope_type' => 'floor',
        'floor_name' => '1',
        'effective_from' => '2026-09-01',
        'is_active' => true,
    ]);

    $studentAffairsUser = User::factory()->create();
    $studentAffairsUser->assignRole('Student Affairs Officer');

    $studentUser = User::factory()->create();
    $studentUser->assignRole('Student');
    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'STU-SMK-1',
        'first_name' => 'Omar',
        'father_full_name' => 'Khaled Ali',
        'gender' => 'male',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-SMK-1',
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $schoolClass->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $guardianUser = User::factory()->create();
    $guardianUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $guardianUser->id,
        'first_name_en' => 'Khaled',
        'last_name_en' => 'Ali',
        'primary_phone' => '01099999999',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_receive_school_communications' => true,
    ]);

    // Admission application fixture
    $period = AdmissionPeriod::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'name_en' => 'Fall 2026',
        'name_ar' => 'خريف 2026',
        'start_date' => '2026-05-01',
        'end_date' => '2026-08-31',
        'status' => 'open',
    ]);
    $application = AdmissionApplication::query()->create([
        'application_number' => 'APP-SMK-1',
        'application_date' => '2026-06-01',
        'admission_period_id' => $period->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'requested_grade_level_id' => $grade->id,
        'student_first_name' => 'Nour',
        'student_father_full_name' => 'Tarek Hassan',
        'gender' => 'female',
        'guardian_first_name' => 'Tarek',
        'guardian_last_name' => 'Hassan',
        'guardian_phone' => '01088888888',
        'status' => 'submitted',
    ]);

    // Learning fixtures
    app(LearningSpaceSyncService::class)->syncFromTeachingAssignments($year->id, $admin);
    $space = LearningSpace::query()->firstOrFail();
    $contentSet = LearningContentSet::query()->firstOrFail();
    $lesson = Lesson::query()->create([
        'learning_content_set_id' => $contentSet->id,
        'title' => 'Smoke Lesson 1',
        'body' => '<p>Hello</p>',
        'display_order' => 1,
        'created_by' => $teacherUser->id,
    ]);
    LessonPublication::query()->create([
        'learning_space_id' => $space->id,
        'lesson_id' => $lesson->id,
        'status' => PublicationStatus::Published,
        'published_by' => $teacherUser->id,
        'published_at' => now(),
    ]);
    $homework = Homework::query()->create([
        'learning_space_id' => $space->id,
        'school_class_id' => $schoolClass->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $year->id,
        'title' => 'Smoke HW 1',
        'submission_type' => HomeworkSubmissionType::Text,
        'status' => HomeworkStatus::Published,
        'created_by' => $teacherUser->id,
    ]);
    $lmsQuiz = LmsQuiz::query()->create([
        'title' => 'Smoke LMS Quiz 1',
        'subject_id' => $subject->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'max_score' => 10,
        'pass_mark' => 5,
        'duration_minutes' => 15,
        'status' => QuizStatus::Published,
        'created_by' => $teacherUser->id,
    ]);
    $lmsQuiz->targetClasses()->sync([$schoolClass->id]);
    LmsQuizAttempt::query()->create([
        'lms_quiz_id' => $lmsQuiz->id,
        'student_id' => $student->id,
        'attempt_number' => 1,
        'status' => QuizAttemptStatus::InProgress,
        'started_at' => now(),
        'deadline_at' => now()->addMinutes(15),
        'random_seed' => 54321,
    ]);

    // Examinations fixtures
    $examType = ExamType::query()->create([
        'code' => 'SMK-MID',
        'name_en' => 'Midterm',
        'name_ar' => 'منتصف الفصل',
        'allows_online' => true,
        'allows_paper' => true,
        'needs_committees' => true,
        'needs_invigilators' => true,
        'retake_allowed' => false,
        'auto_grading_allowed' => true,
        'is_active' => true,
    ]);
    $exam = Exam::query()->create([
        'code' => 'EXM-SMK-1',
        'exam_type_id' => $examType->id,
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'subject_id' => $subject->id,
        'grade_level_id' => $grade->id,
        'title' => 'Smoke Math Exam',
        'max_score' => 50,
        'pass_mark' => 25,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'created_by' => $admin->id,
    ]);
    $exam->targetClasses()->sync([$schoolClass->id]);
    $question = Question::query()->create([
        'subject_id' => $subject->id,
        'type' => QuestionType::FillInBlank,
        'text' => '2 + 2 = ___',
        'default_points' => 2,
        'exact_match_answer' => '4',
        'status' => 'active',
        'created_by' => $teacherUser->id,
    ]);

    $onlineExam = Exam::query()->create([
        'code' => 'EXM-SMK-ONL',
        'exam_type_id' => $examType->id,
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'subject_id' => $subject->id,
        'grade_level_id' => $grade->id,
        'title' => 'Smoke Online Math Exam',
        'max_score' => 20,
        'pass_mark' => 10,
        'duration_minutes' => 30,
        'window_start_at' => now()->subMinutes(10),
        'window_end_at' => now()->addHours(2),
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::InProgress,
        'created_by' => $admin->id,
    ]);
    $onlineExam->targetClasses()->sync([$schoolClass->id]);
    $paperSvc = app(ExamPaperSnapshotService::class);
    $draftPaper = $paperSvc->saveDraftVersion(
        exam: $onlineExam,
        sectionsLayout: [['title' => 'Section 1', 'items' => [['question_id' => $question->id, 'points' => 20]]]],
        normalizeToMaxScore: true,
        actor: $teacherUser,
    );
    $paperSvc->approveVersion($draftPaper, $admin);

    $attempt = ExamAttempt::query()->create([
        'exam_id' => $onlineExam->id,
        'student_id' => $student->id,
        'attempt_number' => 1,
        'status' => AttemptLifecycleStatus::InProgress,
        'started_at' => now(),
        'deadline_at' => now()->addMinutes(30),
        'random_seed' => 12345,
    ]);

    $committee = ExamCommittee::query()->create([
        'branch_id' => $branch->id,
        'code' => 'SMK-COM-1',
        'name_en' => 'Smoke Committee 1',
        'name_ar' => 'لجنة الاختبار 1',
        'status' => 'active',
    ]);
    ExamInvigilatorAssignment::query()->create([
        'exam_id' => $onlineExam->id,
        'exam_committee_id' => $committee->id,
        'staff_profile_id' => $supervisorStaff->id,
        'role' => 'invigilator',
    ]);

    // Stage 14 (Results) fixtures
    $reportCardTemplate = ReportCardTemplate::query()->create([
        'branch_id' => $branch->id,
        'name_en' => 'Smoke Report Card',
        'name_ar' => 'شهادة الاختبار',
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'version' => 1,
        'layout_config' => ['blocks' => ['header', 'subjects_table', 'qr_verification']],
        'is_default' => true,
        'is_active' => true,
    ]);
    $issuedDocument = IssuedAcademicDocument::query()->create([
        'document_number' => 'DOC-SMK-0001',
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'template_id' => $reportCardTemplate->id,
        'template_version' => 1,
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'verification_token' => bin2hex(random_bytes(32)),
        'data_snapshot' => ['student_code' => $student->student_number],
        'status' => IssuedDocumentStatus::Issued->value,
        'issued_by' => $admin->id,
        'issued_at' => now(),
    ]);

    $paramFixtures = [
        'user' => $teacherUser->id,
        'role' => $roleModel->id,
        'staff' => $teacherStaff->id,
        'staffProfile' => $teacherStaff->id,
        'student' => $student->id,
        'application' => $application->id,
        'admissionApplication' => $application->id,
        'department' => $department->id,
        'academicDepartment' => $department->id,
        'subject' => $subject->id,
        'schoolClass' => $schoolClass->id,
        'class' => $schoolClass->id,
        'classroom' => $classroom->id,
        'space' => $space->id,
        'lesson' => $lesson->id,
        'homework' => $homework->id,
        'quiz' => $lmsQuiz->id,
        'exam' => $exam->id,
        'attempt' => $attempt->id,
        'question' => $question->id,
        'template' => $reportCardTemplate->id,
        'document' => $issuedDocument->id,
    ];

    $usersByRole = [
        'School Administrator' => $admin,
        'Principal' => $principal,
        'Branch Manager' => $branchManager,
        'Teacher' => $teacherUser,
        'Floor Supervisor' => $supervisorUser,
        'Student Affairs Officer' => $studentAffairsUser,
        'Student' => $studentUser,
        'Parent' => $guardianUser,
    ];

    $excludedPrefixes = [
        '_ignition', 'sanctum', 'horizon', 'up', 'storage', 'broadcasting',
        'login', 'register', 'forgot-password', 'reset-password', 'verify-email',
        'email/', 'two-factor', 'user/', 'confirm-password', 'password/',
        'api/', 'global-search', 'apply', 'admission/',
    ];

    $excludedSubstrings = [
        '/download', '/export', '/pdf', '/print', '/preview', '/card', '/qr', '/token',
    ];

    /** @var list<array{uri: string, resolved: string, permissions: list<string>}> $routesToTest */
    $routesToTest = [];

    /** @var LaravelRoute $route */
    foreach (Route::getRoutes() as $route) {
        if (! in_array('GET', $route->methods(), true)) {
            continue;
        }

        $uri = ltrim($route->uri(), '/');
        if ($uri === '' || $uri === '/') {
            continue;
        }

        $skip = false;
        foreach ($excludedPrefixes as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                $skip = true;
                break;
            }
        }
        if ($skip) {
            continue;
        }

        foreach ($excludedSubstrings as $sub) {
            if (str_contains('/'.$uri, $sub)) {
                $skip = true;
                break;
            }
        }
        if ($skip) {
            continue;
        }

        $middlewares = $route->gatherMiddleware();
        if (! in_array('auth', $middlewares, true)) {
            continue;
        }

        // Resolve route parameters from seeded fixtures
        $resolved = $uri;
        $missingParam = false;
        if (preg_match_all('/\{([^}?]+)\??\}/', $uri, $matches)) {
            foreach ($matches[1] as $paramName) {
                if (! array_key_exists($paramName, $paramFixtures)) {
                    $missingParam = true;
                    break;
                }
                $resolved = preg_replace('/\{'.preg_quote($paramName, '/').'\??\}/', (string) $paramFixtures[$paramName], $resolved);
            }
        }
        if ($missingParam) {
            continue;
        }

        // Add required query params for editor pages
        if ($resolved === 'learning/lessons/editor') {
            $resolved .= '?content_set_id='.$contentSet->id.'&space_id='.$space->id;
        } elseif ($resolved === 'learning/homework/editor') {
            $resolved .= '?space_id='.$space->id;
        }

        $permissions = [];
        foreach ($middlewares as $mw) {
            if (is_string($mw) && str_starts_with($mw, 'permission:')) {
                $permissions[] = substr($mw, strlen('permission:'));
            }
        }

        $routesToTest[] = [
            'uri' => '/'.$uri,
            'resolved' => '/'.$resolved,
            'permissions' => $permissions,
        ];
    }

    expect(count($routesToTest))->toBeGreaterThan(20);

    $failures = [];

    foreach ($routesToTest as $entry) {
        foreach ($usersByRole as $roleName => $user) {
            $response = $this->actingAs($user)->get($entry['resolved']);
            $status = $response->getStatusCode();

            if ($status >= 500) {
                $ex = $response->exception;
                $msg = $ex ? ($ex::class.': '.$ex->getMessage().' at '.$ex->getFile().':'.$ex->getLine()) : '500 Internal Server Error';
                $failures[] = "[500] {$roleName} GET {$entry['resolved']} -> {$msg}";

                continue;
            }

            // Verify forbidden routes return 403 (never leak 200)
            $lacksPermission = false;
            foreach ($entry['permissions'] as $permSpec) {
                $anyPerms = explode('|', $permSpec);
                $hasAny = false;
                foreach ($anyPerms as $p) {
                    if ($user->can(trim($p))) {
                        $hasAny = true;
                        break;
                    }
                }
                if (! $hasAny) {
                    $lacksPermission = true;
                    break;
                }
            }

            if ($lacksPermission && $status !== 403) {
                $failures[] = "[LEAK] {$roleName} GET {$entry['resolved']} expected 403, got {$status}";
            }
        }
    }

    $teacherPortalRoutes = [
        '/teacher',
        '/teacher/calendar',
        '/teacher/schedule',
        '/teacher/classes',
        '/teacher/students',
        '/teacher/subjects',
        '/teacher/attendance',
        '/teacher/lessons',
        '/teacher/resources',
        '/teacher/homework',
        '/teacher/question-bank',
        '/teacher/quizzes',
        '/teacher/examinations',
        '/teacher/gradebook',
        '/teacher/progress',
        '/teacher/notes',
        '/teacher/requests',
        '/teacher/profile',
    ];

    $parentPortalRoutes = [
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

    // Explicit allow/deny matrix per role (assert exact 200 for allowed and 403 for forbidden)
    $explicitMatrix = [
        'School Administrator' => [
            'allow' => [
                '/dashboard', '/admin/users', '/admin/roles', '/academic', '/staff', '/students',
                '/student-affairs/dashboard', '/timetable', '/attendance', '/learning',
                '/learning/quizzes', '/learning/quizzes/templates',
                '/examinations', '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/invigilator/exam-day', '/examinations/reports',
                '/examinations/online', "/examinations/exams/{$onlineExam->id}/live-monitor", '/examinations/accommodations',
                '/results', '/results/promotion-wizard', "/results/templates/{$reportCardTemplate->id}/designer",
                "/results/students/{$student->id}/academic-history", "/verify/document/{$issuedDocument->verification_token}",
                ...$teacherPortalRoutes,
                '/finance',
            ],
            'deny' => [
                "/examinations/online/{$onlineExam->id}/readiness",
                "/examinations/online/attempts/{$attempt->id}",
                '/portal/student',
                '/portal/student/subjects',
                "/portal/student/subjects/{$subject->id}",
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
                ...$parentPortalRoutes,
            ],
        ],
        'Principal' => [
            'allow' => [
                '/dashboard', '/students', '/timetable', '/attendance', '/learning',
                '/learning/quizzes', '/learning/quizzes/templates',
                '/examinations', '/examinations/reports',
                "/examinations/exams/{$onlineExam->id}/live-monitor", '/examinations/accommodations',
                '/results', '/results/promotion-wizard', "/results/templates/{$reportCardTemplate->id}/designer",
                "/results/students/{$student->id}/academic-history", "/verify/document/{$issuedDocument->verification_token}",
                '/finance',
            ],
            'deny' => [
                '/student/learning', '/student/learning/quizzes', '/guardian/learning', '/guardian/attendance',
                '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/invigilator/exam-day',
                '/examinations/online', "/examinations/online/{$onlineExam->id}/readiness", "/examinations/online/attempts/{$attempt->id}",
                '/portal/student', '/portal/student/subjects', '/portal/student/homework', '/portal/student/timetable',
                '/portal/student/attendance', '/portal/student/exam-card', '/portal/student/results', '/portal/student/teachers',
                '/portal/student/transfers', '/portal/student/lost-and-found', '/portal/student/notifications', '/portal/student/profile',
                ...$parentPortalRoutes,
                ...$teacherPortalRoutes,
            ],
        ],
        'Branch Manager' => [
            'allow' => [
                '/dashboard', '/staff', '/students', '/timetable', '/attendance', '/examinations', '/examinations/reports',
                "/examinations/exams/{$onlineExam->id}/live-monitor", '/examinations/accommodations',
                '/results', '/results/promotion-wizard', "/results/students/{$student->id}/academic-history",
                "/verify/document/{$issuedDocument->verification_token}",
                '/finance',
            ],
            'deny' => [
                '/student/learning', '/student/learning/quizzes', '/guardian/learning', '/guardian/attendance', '/admin/roles',
                '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/invigilator/exam-day',
                '/examinations/online', "/examinations/online/{$onlineExam->id}/readiness", "/examinations/online/attempts/{$attempt->id}",
                "/results/templates/{$reportCardTemplate->id}/designer",
                '/portal/student', '/portal/student/subjects', '/portal/student/homework', '/portal/student/timetable',
                '/portal/student/attendance', '/portal/student/exam-card', '/portal/student/results', '/portal/student/teachers',
                '/portal/student/transfers', '/portal/student/lost-and-found', '/portal/student/notifications', '/portal/student/profile',
                ...$parentPortalRoutes,
                ...$teacherPortalRoutes,
            ],
        ],
        'Teacher' => [
            'allow' => [
                '/dashboard', '/attendance', '/learning', "/learning/spaces/{$space->id}",
                '/learning/quizzes', '/learning/quizzes/templates',
                '/examinations', '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/invigilator/exam-day',
                "/examinations/exams/{$onlineExam->id}/live-monitor",
                '/results', "/results/students/{$student->id}/academic-history",
                "/verify/document/{$issuedDocument->verification_token}",
                ...$teacherPortalRoutes,
            ],
            'deny' => [
                '/admin/users', '/admin/roles', '/student/learning', '/student/learning/quizzes', '/guardian/learning', '/guardian/attendance', '/examinations/reports',
                '/examinations/online', "/examinations/online/{$onlineExam->id}/readiness", "/examinations/online/attempts/{$attempt->id}",
                '/examinations/accommodations',
                '/results/promotion-wizard', "/results/templates/{$reportCardTemplate->id}/designer",
                '/portal/student', '/portal/student/subjects', '/portal/student/homework', '/portal/student/timetable',
                '/portal/student/attendance', '/portal/student/exam-card', '/portal/student/results', '/portal/student/teachers',
                '/portal/student/transfers', '/portal/student/lost-and-found', '/portal/student/notifications', '/portal/student/profile',
                ...$parentPortalRoutes,
                '/finance',
            ],
        ],
        'Floor Supervisor' => [
            'allow' => [
                '/dashboard', '/attendance', '/students', '/examinations', '/examinations/invigilator/exam-day',
                "/examinations/exams/{$onlineExam->id}/live-monitor",
                "/verify/document/{$issuedDocument->verification_token}",
            ],
            'deny' => [
                '/admin/users', '/admin/roles', '/learning', '/learning/quizzes', '/learning/quizzes/templates', '/student/learning', '/student/learning/quizzes', '/guardian/learning',
                '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/reports',
                '/examinations/online', "/examinations/online/{$onlineExam->id}/readiness", "/examinations/online/attempts/{$attempt->id}",
                '/examinations/accommodations',
                '/results', '/results/promotion-wizard', "/results/templates/{$reportCardTemplate->id}/designer",
                "/results/students/{$student->id}/academic-history",
                '/portal/student', '/portal/student/subjects', '/portal/student/homework', '/portal/student/timetable',
                '/portal/student/attendance', '/portal/student/exam-card', '/portal/student/results', '/portal/student/teachers',
                '/portal/student/transfers', '/portal/student/lost-and-found', '/portal/student/notifications', '/portal/student/profile',
                ...$parentPortalRoutes,
                ...$teacherPortalRoutes,
                '/finance',
            ],
        ],
        'Student Affairs Officer' => [
            'allow' => [
                '/dashboard', '/students', '/student-affairs/dashboard', '/attendance', '/examinations/accommodations',
                '/results', '/results/promotion-wizard', "/results/students/{$student->id}/academic-history",
                "/verify/document/{$issuedDocument->verification_token}",
            ],
            'deny' => [
                '/admin/users', '/admin/roles', '/learning', '/learning/quizzes', '/learning/quizzes/templates', '/student/learning', '/student/learning/quizzes', '/guardian/learning',
                '/examinations', '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/invigilator/exam-day', '/examinations/reports',
                '/examinations/online', "/examinations/online/{$onlineExam->id}/readiness", "/examinations/online/attempts/{$attempt->id}",
                "/examinations/exams/{$onlineExam->id}/live-monitor",
                "/results/templates/{$reportCardTemplate->id}/designer",
                '/portal/student', '/portal/student/subjects', '/portal/student/homework', '/portal/student/timetable',
                '/portal/student/attendance', '/portal/student/exam-card', '/portal/student/results', '/portal/student/teachers',
                '/portal/student/transfers', '/portal/student/lost-and-found', '/portal/student/notifications', '/portal/student/profile',
                ...$parentPortalRoutes,
                ...$teacherPortalRoutes,
                '/finance',
            ],
        ],
        'Student' => [
            'allow' => [
                '/dashboard', '/student/learning', '/student/learning/quizzes', "/student/learning/spaces/{$space->id}", "/student/learning/lessons/{$lesson->id}",
                '/examinations/online', "/examinations/online/{$onlineExam->id}/readiness", "/examinations/online/attempts/{$attempt->id}",
                '/results', "/results/students/{$student->id}/academic-history",
                "/verify/document/{$issuedDocument->verification_token}",
                '/portal/student',
                '/portal/student/subjects',
                "/portal/student/subjects/{$subject->id}",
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
            ],
            'deny' => [
                '/admin/users', '/admin/roles', '/staff', '/attendance', '/learning', '/learning/quizzes', '/learning/quizzes/templates', '/guardian/learning', '/guardian/attendance',
                '/examinations', '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/invigilator/exam-day', '/examinations/reports',
                "/examinations/exams/{$onlineExam->id}/live-monitor", '/examinations/accommodations',
                '/results/promotion-wizard', "/results/templates/{$reportCardTemplate->id}/designer",
                ...$parentPortalRoutes,
                ...$teacherPortalRoutes,
                '/finance',
            ],
        ],
        'Parent' => [
            'allow' => [
                '/dashboard', '/guardian/attendance', '/guardian/learning', '/guardian/summons',
                '/results', "/results/students/{$student->id}/academic-history",
                "/verify/document/{$issuedDocument->verification_token}",
                ...$parentPortalRoutes,
            ],
            'deny' => [
                '/admin/users', '/admin/roles', '/staff', '/learning', '/learning/quizzes', '/learning/quizzes/templates', '/student/learning', '/student/learning/quizzes',
                '/examinations', '/examinations/question-bank', "/examinations/exams/{$exam->id}/paper-builder",
                "/examinations/exams/{$exam->id}/grading", '/examinations/invigilator/exam-day', '/examinations/reports',
                '/examinations/online', "/examinations/online/{$onlineExam->id}/readiness", "/examinations/online/attempts/{$attempt->id}",
                "/examinations/exams/{$onlineExam->id}/live-monitor", '/examinations/accommodations',
                '/results/promotion-wizard', "/results/templates/{$reportCardTemplate->id}/designer",
                '/portal/student',
                ...$teacherPortalRoutes,
                '/finance',
            ],
        ],
    ];

    foreach ($explicitMatrix as $roleName => $rules) {
        $user = $usersByRole[$roleName];
        foreach ($rules['allow'] as $url) {
            $resp = $this->actingAs($user)->get($url);
            if ($resp->getStatusCode() !== 200) {
                $failures[] = "[ALLOW-FAIL] {$roleName} GET {$url} expected 200, got {$resp->getStatusCode()}";
            }
        }
        foreach ($rules['deny'] as $url) {
            $resp = $this->actingAs($user)->get($url);
            if ($resp->getStatusCode() !== 403) {
                $failures[] = "[DENY-FAIL] {$roleName} GET {$url} expected 403, got {$resp->getStatusCode()}";
            }
        }
    }

    expect($failures)->toBeEmpty("Route smoke test failures:\n".implode("\n", $failures));
});
