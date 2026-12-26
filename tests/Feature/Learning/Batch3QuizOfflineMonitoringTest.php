<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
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
use App\Modules\Examinations\Models\ExamAttemptAnswer;
use App\Modules\Examinations\Models\ExamAttemptEvent;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Examinations\Services\ExamPaperSnapshotService;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\QuizAttemptStatus;
use App\Modules\Learning\Enums\QuizStatus;
use App\Modules\Learning\Models\LmsQuiz;
use App\Modules\Learning\Models\LmsQuizAttempt;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Services\QuizTemplateExcelService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Exports\XlsxExporter;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;

/**
 * @return array{
 *   admin: User,
 *   teacherUser: User,
 *   studentUser: User,
 *   student: Student,
 *   branch: Branch,
 *   year: AcademicYear,
 *   grade: GradeLevel,
 *   subject: Subject,
 *   schoolClass: SchoolClass,
 *   mcqQuestion: Question,
 *   mcqCorrectOption: QuestionOption,
 *   mcqWrongOption: QuestionOption,
 *   essayQuestion: Question,
 * }
 */
function seedBatch3Fixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Batch3 Academy',
        'name_ar' => 'أكاديمية الدفعة الثالثة',
        'code' => 'B3-ACAD',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'B3-MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY2627-B3',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Secondary',
        'name_ar' => 'الثانوية',
        'code' => 'SEC-B3',
        'display_order' => 1,
        'status' => 'active',
        'student_portal_enabled' => true,
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 10',
        'name_ar' => 'الصف العاشر',
        'code' => 'G10-B3',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $dept = AcademicDepartment::query()->create([
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MATH-B3',
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Algebra',
        'name_ar' => 'الجبر',
        'code' => 'ALG-B3',
        'status' => 'active',
    ]);

    $schoolClass = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => '10-A',
        'name_ar' => '10-أ',
        'section_name' => 'A',
        'code' => '10A-B3',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $teacherUser = User::factory()->create(['name' => 'Teacher B3']);
    $teacherUser->assignRole('Teacher');
    $teacherStaff = StaffProfile::query()->create([
        'employee_number' => 'EMP-B3-01',
        'user_id' => $teacherUser->id,
        'first_name_en' => 'Teacher',
        'last_name_en' => 'B3',
        'first_name_ar' => 'معلم',
        'last_name_ar' => 'ثالث',
        'branch_id' => $branch->id,
        'staff_type' => StaffType::Teacher,
        'hire_date' => '2025-09-01',
        'status' => StaffStatus::Active,
    ]);
    $teacherProfile = TeacherProfile::query()->create([
        'staff_profile_id' => $teacherStaff->id,
        'academic_department_id' => $dept->id,
        'teacher_code' => 'TCH-B3-01',
        'profile_status' => 'active',
    ]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'subject_id' => $subject->id,
        'school_class_id' => $schoolClass->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $studentUser = User::factory()->create(['name' => 'Student B3']);
    $studentUser->assignRole('Student');
    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'STU-B3-001',
        'first_name_en' => 'Adam',
        'last_name_en' => 'Nasser',
        'first_name_ar' => 'آدم',
        'last_name_ar' => 'ناصر',
        'gender' => 'male',
        'status' => 'active',
        'branch_id' => $branch->id,
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-B3-001',
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $schoolClass->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active,
    ]);

    $mcqQuestion = Question::query()->create([
        'subject_id' => $subject->id,
        'type' => QuestionType::Mcq,
        'text' => 'What is 5 + 7?',
        'default_points' => 5,
        'status' => 'active',
        'created_by' => $teacherUser->id,
    ]);
    $mcqCorrectOption = QuestionOption::query()->create([
        'question_id' => $mcqQuestion->id,
        'text' => '12',
        'is_correct' => true,
        'display_order' => 1,
    ]);
    $mcqWrongOption = QuestionOption::query()->create([
        'question_id' => $mcqQuestion->id,
        'text' => '11',
        'is_correct' => false,
        'display_order' => 2,
    ]);

    $essayQuestion = Question::query()->create([
        'subject_id' => $subject->id,
        'type' => QuestionType::Essay,
        'text' => 'Explain the commutative property of addition.',
        'default_points' => 5,
        'status' => 'active',
        'created_by' => $teacherUser->id,
    ]);

    return compact(
        'admin',
        'teacherUser',
        'studentUser',
        'student',
        'branch',
        'year',
        'grade',
        'subject',
        'schoolClass',
        'mcqQuestion',
        'mcqCorrectOption',
        'mcqWrongOption',
        'essayQuestion',
    );
}

it('supports full LMS Quiz lifecycle: CRUD, questions, publish, student start/monotonic autosave/submit, auto-grade + manual grade + publish grades', function (): void {
    $fx = seedBatch3Fixture();

    // 1. Create quiz as draft
    $createResp = $this->actingAs($fx['teacherUser'])
        ->postJson('/learning/quizzes', [
            'title' => 'Algebra Unit 1 Quiz',
            'description' => 'Check linear basics',
            'subject_id' => $fx['subject']->id,
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branch']->id,
            'target_class_ids' => [$fx['schoolClass']->id],
            'max_score' => 10,
            'pass_mark' => 5,
            'duration_minutes' => 20,
            'max_attempts' => 1,
        ])
        ->assertCreated();

    $quizId = (int) $createResp->json('id');
    $quiz = LmsQuiz::query()->findOrFail($quizId);
    expect($quiz->status)->toBe(QuizStatus::Draft);

    // 2. Sync questions (MCQ + Essay)
    $this->actingAs($fx['teacherUser'])
        ->postJson("/learning/quizzes/{$quiz->id}/questions", [
            'items' => [
                ['question_id' => $fx['mcqQuestion']->id, 'points' => 5, 'display_order' => 1],
                ['question_id' => $fx['essayQuestion']->id, 'points' => 5, 'display_order' => 2],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('questions_count', 2)
        ->assertJsonPath('manual_review_flag', true);

    // 3. Publish quiz
    $this->actingAs($fx['teacherUser'])
        ->postJson("/learning/quizzes/{$quiz->id}/publish")
        ->assertOk()
        ->assertJsonPath('status', QuizStatus::Published->value);

    // 4. Student starts attempt
    $startResp = $this->actingAs($fx['studentUser'])
        ->postJson("/student/learning/quizzes/{$quiz->id}/start")
        ->assertOk();

    $attemptId = (int) $startResp->json('attempt_id');
    $attempt = LmsQuizAttempt::query()->findOrFail($attemptId);

    // 5. Monotonic autosave: sequence 2 saves correct MCQ, stale sequence 1 with wrong option must NOT overwrite
    $this->actingAs($fx['studentUser'])
        ->postJson("/student/learning/quizzes/attempts/{$attempt->id}/autosave", [
            'question_id' => $fx['mcqQuestion']->id,
            'selected_option_id' => $fx['mcqCorrectOption']->id,
            'sequence_number' => 2,
        ])
        ->assertOk();

    $this->actingAs($fx['studentUser'])
        ->postJson("/student/learning/quizzes/attempts/{$attempt->id}/autosave", [
            'question_id' => $fx['mcqQuestion']->id,
            'selected_option_id' => $fx['mcqWrongOption']->id,
            'sequence_number' => 1,
        ])
        ->assertOk();

    $this->actingAs($fx['studentUser'])
        ->postJson("/student/learning/quizzes/attempts/{$attempt->id}/autosave", [
            'question_id' => $fx['essayQuestion']->id,
            'text_answer' => 'Order of addends does not change the sum: a + b = b + a.',
            'sequence_number' => 3,
        ])
        ->assertOk();

    $mcqAns = $attempt->answers()->where('question_id', $fx['mcqQuestion']->id)->firstOrFail();
    expect($mcqAns->selected_option_id)->toBe($fx['mcqCorrectOption']->id)
        ->and($mcqAns->sequence_number)->toBe(2);

    // 6. Submit quiz -> MCQ auto-graded (5/5), Essay awaits manual grading
    $this->actingAs($fx['studentUser'])
        ->postJson("/student/learning/quizzes/attempts/{$attempt->id}/submit")
        ->assertOk();

    $attempt->refresh();
    expect($attempt->status)->toBe(QuizAttemptStatus::Submitted)
        ->and((float) $attempt->auto_score)->toBe(5.0);

    // 7. Teacher grades written essay question + publishes grades
    $this->actingAs($fx['teacherUser'])
        ->postJson("/learning/quizzes/attempts/{$attempt->id}/grade", [
            'grades' => [
                [
                    'question_id' => $fx['essayQuestion']->id,
                    'earned_points' => 4,
                    'teacher_feedback' => 'Clear explanation.',
                ],
            ],
            'teacher_feedback' => 'Great work!',
            'publish' => false,
        ])
        ->assertOk();

    $attempt->refresh();
    expect($attempt->status)->toBe(QuizAttemptStatus::Graded)
        ->and((float) $attempt->earned_score)->toBe(9.0);

    $this->actingAs($fx['teacherUser'])
        ->postJson("/learning/quizzes/{$quiz->id}/publish-grades")
        ->assertOk();

    $attempt->refresh();
    $quiz->refresh();
    expect($attempt->status)->toBe(QuizAttemptStatus::Published)
        ->and($quiz->grades_published_at)->not->toBeNull();
});

it('exports quiz template xlsx without student data, rejects invalid rows on preview/confirm, and imports valid xlsx into an independent draft copy', function (): void {
    $fx = seedBatch3Fixture();

    $quiz = LmsQuiz::query()->create([
        'title' => 'Exportable Quiz',
        'subject_id' => $fx['subject']->id,
        'academic_year_id' => $fx['year']->id,
        'branch_id' => $fx['branch']->id,
        'max_score' => 5,
        'pass_mark' => 2.5,
        'duration_minutes' => 15,
        'status' => QuizStatus::Published,
        'created_by' => $fx['teacherUser']->id,
    ]);
    $quiz->targetClasses()->sync([$fx['schoolClass']->id]);
    $this->actingAs($fx['teacherUser'])
        ->postJson("/learning/quizzes/{$quiz->id}/questions", [
            'items' => [
                ['question_id' => $fx['mcqQuestion']->id, 'points' => 5, 'display_order' => 1],
            ],
        ])
        ->assertOk();

    // 1. Export .xlsx and verify valid ZIP/XLSX binary with zero student data
    $exportResp = $this->actingAs($fx['teacherUser'])
        ->get("/learning/quizzes/{$quiz->id}/export-xlsx")
        ->assertOk();

    $exportedPath = $exportResp->getFile()->getPathname();
    expect(file_exists($exportedPath))->toBeTrue();
    $zip = new ZipArchive;
    expect($zip->open($exportedPath))->toBeTrue();
    $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    expect($sheetXml)->toContain('What is 5 + 7?')
        ->not->toContain('STU-B3-001')
        ->not->toContain('Adam');

    // 2. Build an invalid .xlsx (invalid question_type + missing MCQ options) -> preview returns row errors & confirm rejects (never silently skips)
    $invalidFile = XlsxExporter::writeToTempFile(
        'QuizTemplate',
        QuizTemplateExcelService::HEADERS,
        [
            ['1.0', '1', 'mcq', 'Valid Q1?', '2', 'easy', 'Yes', 'No', '', '', 'A', ''],
            ['1.0', '2', 'unknown_type', '', '0', 'extreme', '', '', '', '', 'Z', ''],
        ],
    );
    $invalidUpload = new UploadedFile($invalidFile, 'invalid-quiz.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $previewInvalid = $this->actingAs($fx['teacherUser'])
        ->postJson('/learning/quizzes/templates/import/preview', ['file' => $invalidUpload])
        ->assertOk();

    expect($previewInvalid->json('valid'))->toBeFalse()
        ->and($previewInvalid->json('invalid_rows'))->toBeGreaterThan(0);

    $invalidUpload2 = new UploadedFile($invalidFile, 'invalid-quiz.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $this->actingAs($fx['teacherUser'])
        ->postJson('/learning/quizzes/templates/import/confirm', [
            'file' => $invalidUpload2,
            'target_type' => 'quiz',
            'title' => 'Should Fail Import',
            'subject_id' => $fx['subject']->id,
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branch']->id,
        ])
        ->assertUnprocessable();

    @unlink($invalidFile);

    // 3. Valid .xlsx import creates independent unpublished draft quiz
    $validFile = XlsxExporter::writeToTempFile(
        'QuizTemplate',
        QuizTemplateExcelService::HEADERS,
        [
            ['1.0', '1', 'mcq', 'Imported Q1: 3 * 4 = ?', '3', 'easy', '12', '10', '9', '14', 'A', '3 times 4 is 12'],
            ['1.0', '2', 'true_false', 'Imported Q2: 10 is even.', '2', 'easy', 'True', 'False', '', '', 'A', ''],
        ],
    );
    $validUpload = new UploadedFile($validFile, 'valid-quiz.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $confirmResp = $this->actingAs($fx['teacherUser'])
        ->postJson('/learning/quizzes/templates/import/confirm', [
            'file' => $validUpload,
            'target_type' => 'quiz',
            'title' => 'Imported Draft Copy',
            'subject_id' => $fx['subject']->id,
            'academic_year_id' => $fx['year']->id,
            'branch_id' => $fx['branch']->id,
            'target_class_ids' => [$fx['schoolClass']->id],
        ])
        ->assertCreated();

    $importedQuizId = (int) $confirmResp->json('quiz_id');
    $importedQuiz = LmsQuiz::query()->with('quizQuestions')->findOrFail($importedQuizId);
    expect($importedQuiz->id)->not->toBe($quiz->id)
        ->and($importedQuiz->status)->toBe(QuizStatus::Draft)
        ->and($importedQuiz->quizQuestions)->toHaveCount(2);

    @unlink($validFile);
});

it('syncs offline online-exam answers with monotonic sequence protection and grace window', function (): void {
    $fx = seedBatch3Fixture();

    $examType = ExamType::query()->create([
        'code' => 'B3-ONL',
        'name_en' => 'Online Exam',
        'name_ar' => 'اختبار إلكتروني',
        'allows_online' => true,
        'allows_paper' => false,
        'needs_committees' => false,
        'needs_invigilators' => false,
        'retake_allowed' => false,
        'auto_grading_allowed' => true,
        'is_active' => true,
    ]);

    $exam = Exam::query()->create([
        'code' => 'EXM-B3-SYNC',
        'exam_type_id' => $examType->id,
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $fx['year']->id,
        'subject_id' => $fx['subject']->id,
        'grade_level_id' => $fx['grade']->id,
        'title' => 'Offline Sync Exam',
        'max_score' => 10,
        'pass_mark' => 5,
        'duration_minutes' => 30,
        'window_start_at' => now()->subMinutes(10),
        'window_end_at' => now()->addHours(2),
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::InProgress,
        'created_by' => $fx['admin']->id,
    ]);
    $exam->targetClasses()->sync([$fx['schoolClass']->id]);

    $paperSvc = app(ExamPaperSnapshotService::class);
    $draftPaper = $paperSvc->saveDraftVersion(
        exam: $exam,
        sectionsLayout: [['title' => 'Section 1', 'items' => [['question_id' => $fx['mcqQuestion']->id, 'points' => 10]]]],
        normalizeToMaxScore: true,
        actor: $fx['teacherUser'],
    );
    $paperSvc->approveVersion($draftPaper, $fx['admin']);

    // Simulate attempt whose deadline just passed 30 seconds ago (well inside offline sync grace window)
    $attempt = ExamAttempt::query()->create([
        'exam_id' => $exam->id,
        'student_id' => $fx['student']->id,
        'attempt_number' => 1,
        'status' => AttemptLifecycleStatus::InProgress,
        'started_at' => now()->subMinutes(31),
        'deadline_at' => now()->subSeconds(30),
        'random_seed' => 98765,
        'last_sequence_number' => 2,
    ]);

    ExamAttemptAnswer::query()->create([
        'exam_attempt_id' => $attempt->id,
        'question_id' => $fx['mcqQuestion']->id,
        'answer_payload' => ['selected_option_id' => $fx['mcqWrongOption']->id],
        'sequence_number' => 2,
        'saved_at' => now()->subMinutes(2),
    ]);

    // Sync offline batch: includes stale seq=1 (must be ignored) and newer seq=3 (must win) + finalize
    $syncResp = $this->actingAs($fx['studentUser'])
        ->postJson("/examinations/online/attempts/{$attempt->id}/sync-offline", [
            'answers' => [
                [
                    'question_id' => $fx['mcqQuestion']->id,
                    'answer_payload' => ['selected_option_id' => $fx['mcqWrongOption']->id],
                    'sequence_number' => 1,
                ],
                [
                    'question_id' => $fx['mcqQuestion']->id,
                    'answer_payload' => ['selected_option_id' => $fx['mcqCorrectOption']->id],
                    'sequence_number' => 3,
                ],
            ],
            'local_finalized_at' => now()->subSeconds(45)->toIso8601String(),
            'finalize' => true,
        ])
        ->assertOk();

    $attempt->refresh();
    $savedAns = ExamAttemptAnswer::query()
        ->where('exam_attempt_id', $attempt->id)
        ->where('question_id', $fx['mcqQuestion']->id)
        ->firstOrFail();

    expect($savedAns->sequence_number)->toBe(3)
        ->and($savedAns->answer_payload['selected_option_id'] ?? null)->toBe($fx['mcqCorrectOption']->id)
        ->and(in_array($attempt->status, [
            AttemptLifecycleStatus::Submitted,
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::Graded,
        ], true))->toBeTrue();
});

it('enforces configurable anti-cheating monitoring (auto_submit vs flag_only) and never counts disconnected as a warning', function (): void {
    $fx = seedBatch3Fixture();

    $examType = ExamType::query()->create([
        'code' => 'B3-MON',
        'name_en' => 'Monitored Exam',
        'name_ar' => 'اختبار مراقب',
        'allows_online' => true,
        'allows_paper' => false,
        'needs_committees' => false,
        'needs_invigilators' => false,
        'retake_allowed' => false,
        'auto_grading_allowed' => true,
        'is_active' => true,
    ]);

    // Case A: warning_action = flag_only, max_warnings = 2
    $flagExam = Exam::query()->create([
        'code' => 'EXM-B3-FLAG',
        'exam_type_id' => $examType->id,
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $fx['year']->id,
        'subject_id' => $fx['subject']->id,
        'grade_level_id' => $fx['grade']->id,
        'title' => 'Flag-Only Monitored Exam',
        'max_score' => 10,
        'pass_mark' => 5,
        'duration_minutes' => 30,
        'window_start_at' => now()->subMinutes(5),
        'window_end_at' => now()->addHours(1),
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::InProgress,
        'fullscreen_required' => true,
        'copy_paste_restricted' => true,
        'warnings_enabled' => true,
        'max_warnings' => 2,
        'warning_action' => 'flag_only',
        'created_by' => $fx['admin']->id,
    ]);
    $flagExam->targetClasses()->sync([$fx['schoolClass']->id]);

    $paperSvc = app(ExamPaperSnapshotService::class);
    $draftFlag = $paperSvc->saveDraftVersion(
        exam: $flagExam,
        sectionsLayout: [['title' => 'S1', 'items' => [['question_id' => $fx['mcqQuestion']->id, 'points' => 10]]]],
        normalizeToMaxScore: true,
        actor: $fx['teacherUser'],
    );
    $paperSvc->approveVersion($draftFlag, $fx['admin']);

    $flagAttempt = ExamAttempt::query()->create([
        'exam_id' => $flagExam->id,
        'student_id' => $fx['student']->id,
        'attempt_number' => 1,
        'status' => AttemptLifecycleStatus::InProgress,
        'started_at' => now(),
        'deadline_at' => now()->addMinutes(30),
        'random_seed' => 11111,
    ]);

    // Network disconnect MUST NEVER increment warnings
    $this->actingAs($fx['studentUser'])
        ->postJson("/examinations/online/attempts/{$flagAttempt->id}/events", [
            'event_type' => ExamAttemptEvent::EVENT_DISCONNECTED,
        ])
        ->assertOk();

    $flagAttempt->refresh();
    expect($flagAttempt->warning_count)->toBe(0)
        ->and($flagAttempt->flagged_for_review)->toBeFalse();

    // Two violations -> flagged_for_review = true, still in_progress (flag_only)
    $this->actingAs($fx['studentUser'])
        ->postJson("/examinations/online/attempts/{$flagAttempt->id}/events", [
            'event_type' => 'fullscreen_exit',
        ])
        ->assertOk();

    $this->actingAs($fx['studentUser'])
        ->postJson("/examinations/online/attempts/{$flagAttempt->id}/events", [
            'event_type' => 'tab_switch',
        ])
        ->assertOk();

    $flagAttempt->refresh();
    expect($flagAttempt->warning_count)->toBe(2)
        ->and($flagAttempt->flagged_for_review)->toBeTrue()
        ->and($flagAttempt->status)->toBe(AttemptLifecycleStatus::InProgress);

    // Case B: warning_action = auto_submit, max_warnings = 2
    $autoExam = Exam::query()->create([
        'code' => 'EXM-B3-AUTO',
        'exam_type_id' => $examType->id,
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $fx['year']->id,
        'subject_id' => $fx['subject']->id,
        'grade_level_id' => $fx['grade']->id,
        'title' => 'Auto-Submit Monitored Exam',
        'max_score' => 10,
        'pass_mark' => 5,
        'duration_minutes' => 30,
        'window_start_at' => now()->subMinutes(5),
        'window_end_at' => now()->addHours(1),
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::InProgress,
        'fullscreen_required' => true,
        'copy_paste_restricted' => true,
        'warnings_enabled' => true,
        'max_warnings' => 2,
        'warning_action' => 'auto_submit',
        'created_by' => $fx['admin']->id,
    ]);
    $autoExam->targetClasses()->sync([$fx['schoolClass']->id]);

    $draftAuto = $paperSvc->saveDraftVersion(
        exam: $autoExam,
        sectionsLayout: [['title' => 'S1', 'items' => [['question_id' => $fx['mcqQuestion']->id, 'points' => 10]]]],
        normalizeToMaxScore: true,
        actor: $fx['teacherUser'],
    );
    $paperSvc->approveVersion($draftAuto, $fx['admin']);

    $autoAttempt = ExamAttempt::query()->create([
        'exam_id' => $autoExam->id,
        'student_id' => $fx['student']->id,
        'attempt_number' => 1,
        'status' => AttemptLifecycleStatus::InProgress,
        'started_at' => now(),
        'deadline_at' => now()->addMinutes(30),
        'random_seed' => 22222,
    ]);

    $this->actingAs($fx['studentUser'])
        ->postJson("/examinations/online/attempts/{$autoAttempt->id}/events", [
            'event_type' => 'copy_attempt',
        ])
        ->assertOk();

    $this->actingAs($fx['studentUser'])
        ->postJson("/examinations/online/attempts/{$autoAttempt->id}/events", [
            'event_type' => 'tab_switch',
        ])
        ->assertOk();

    $autoAttempt->refresh();
    expect($autoAttempt->warning_count)->toBe(2)
        ->and(in_array($autoAttempt->status, [
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::Graded,
        ], true))->toBeTrue();
});
