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
use App\Modules\Examinations\Enums\ExamParticipationStatus;
use App\Modules\Examinations\Enums\ExamScoringRule;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Examinations\Jobs\AutoGradeExamAttemptJob;
use App\Modules\Examinations\Jobs\AutoSubmitExpiredExamAttemptsJob;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamAccommodation;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExamAttemptAnswer;
use App\Modules\Examinations\Models\ExamAttemptEvent;
use App\Modules\Examinations\Models\ExaminationSetting;
use App\Modules\Examinations\Models\ExamParticipation;
use App\Modules\Examinations\Models\ExamQuestionScore;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Examinations\Services\ExamGradingService;
use App\Modules\Examinations\Services\ExamPaperSnapshotService;
use App\Modules\Examinations\Services\OnlineExamEngineService;
use App\Modules\Examinations\StateMachines\AttemptLifecycleMachine;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;

/**
 * @return array<string, mixed>
 */
function setupOnlineExam13BContext(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Online Exam Academy',
        'name_ar' => 'أكاديمية الاختبارات الإلكترونية',
        'code' => 'ONL-SCH',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'ONL-MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'ONL-AY26',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'الابتدائية',
        'code' => 'ONL-PRIM',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 6',
        'name_ar' => 'الصف السادس',
        'code' => 'ONL-G6',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $dept = AcademicDepartment::query()->create([
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'ONL-MATHD',
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'ONL-MATH',
        'status' => 'active',
    ]);

    $classA = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 6A',
        'name_ar' => 'فصل 6أ',
        'section_name' => 'A',
        'code' => 'ONL-6A',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $classB = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 6B',
        'name_ar' => 'فصل 6ب',
        'section_name' => 'B',
        'code' => 'ONL-6B',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $teacher = User::factory()->create(['email_verified_at' => now()]);
    $teacher->assignRole('Teacher');
    $teacherStaff = StaffProfile::query()->create([
        'user_id' => $teacher->id,
        'branch_id' => $branch->id,
        'employee_number' => 'ONL-EMP-1',
        'staff_type' => 'teacher',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Hossam',
        'last_name_en' => 'Tarek',
        'first_name_ar' => 'حسام',
        'last_name_ar' => 'طارق',
        'status' => 'active',
    ]);
    $teacherProfile = TeacherProfile::query()->create(['staff_profile_id' => $teacherStaff->id]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id,
        'subject_id' => $subject->id,
        'school_class_id' => $classA->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $studentUserA = User::factory()->create(['email_verified_at' => now()]);
    $studentUserA->assignRole('Student');
    $studentA = Student::query()->create([
        'user_id' => $studentUserA->id,
        'student_number' => 'ONL-STU-A',
        'first_name' => 'Omar',
        'father_full_name' => 'Mahmoud Hassan',
        'gender' => 'male',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ONL-ENR-A',
        'student_id' => $studentA->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $studentUserB = User::factory()->create(['email_verified_at' => now()]);
    $studentUserB->assignRole('Student');
    $studentB = Student::query()->create([
        'user_id' => $studentUserB->id,
        'student_number' => 'ONL-STU-B',
        'first_name' => 'Salma',
        'father_full_name' => 'Karim Adel',
        'gender' => 'female',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ONL-ENR-B',
        'student_id' => $studentB->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $studentUserOtherClass = User::factory()->create(['email_verified_at' => now()]);
    $studentUserOtherClass->assignRole('Student');
    $studentOtherClass = Student::query()->create([
        'user_id' => $studentUserOtherClass->id,
        'student_number' => 'ONL-STU-C',
        'first_name' => 'Ziad',
        'father_full_name' => 'Nabil Sami',
        'gender' => 'male',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ONL-ENR-C',
        'student_id' => $studentOtherClass->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classB->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $examType = ExamType::query()->create([
        'code' => 'ONL-QUIZ',
        'name_en' => 'Online Quiz',
        'name_ar' => 'اختبار إلكتروني',
        'allows_online' => true,
        'allows_paper' => false,
        'needs_committees' => false,
        'needs_invigilators' => false,
        'retake_allowed' => true,
        'auto_grading_allowed' => true,
        'is_active' => true,
    ]);

    ExaminationSetting::query()->create([
        'branch_id' => $branch->id,
        'autosave_grace_seconds' => 15,
        'focus_loss_logging_enabled' => false,
    ]);

    // Build 4 objective questions (MCQ, TrueFalse, FillInBlank, Numerical) with explanations and answer keys
    $qMcq = Question::query()->create([
        'subject_id' => $subject->id,
        'type' => QuestionType::Mcq,
        'difficulty' => QuestionDifficulty::Easy,
        'text' => 'What is 7 * 8?',
        'default_points' => 5,
        'explanation' => 'SECRET_EXPLANATION_MCQ_56',
        'status' => 'active',
        'created_by' => $teacher->id,
    ]);
    $mcqOptWrong1 = QuestionOption::query()->create(['question_id' => $qMcq->id, 'text' => '54', 'is_correct' => false, 'display_order' => 1]);
    $mcqOptCorrect = QuestionOption::query()->create(['question_id' => $qMcq->id, 'text' => '56', 'is_correct' => true, 'display_order' => 2]);
    $mcqOptWrong2 = QuestionOption::query()->create(['question_id' => $qMcq->id, 'text' => '64', 'is_correct' => false, 'display_order' => 3]);
    $mcqOptWrong3 = QuestionOption::query()->create(['question_id' => $qMcq->id, 'text' => '48', 'is_correct' => false, 'display_order' => 4]);

    $qTf = Question::query()->create([
        'subject_id' => $subject->id,
        'type' => QuestionType::TrueFalse,
        'difficulty' => QuestionDifficulty::Easy,
        'text' => 'Is 17 a prime number?',
        'default_points' => 5,
        'explanation' => 'SECRET_EXPLANATION_TF_PRIME',
        'status' => 'active',
        'created_by' => $teacher->id,
    ]);
    $tfOptTrue = QuestionOption::query()->create(['question_id' => $qTf->id, 'text' => 'True', 'is_correct' => true, 'display_order' => 1]);
    $tfOptFalse = QuestionOption::query()->create(['question_id' => $qTf->id, 'text' => 'False', 'is_correct' => false, 'display_order' => 2]);

    $qFill = Question::query()->create([
        'subject_id' => $subject->id,
        'type' => QuestionType::FillInBlank,
        'difficulty' => QuestionDifficulty::Medium,
        'text' => 'The capital of Egypt is ___.',
        'default_points' => 5,
        'exact_match_answer' => 'SECRET_EXACT_CAIRO',
        'explanation' => 'SECRET_EXPLANATION_FILL',
        'status' => 'active',
        'created_by' => $teacher->id,
    ]);

    $qNum = Question::query()->create([
        'subject_id' => $subject->id,
        'type' => QuestionType::Numerical,
        'difficulty' => QuestionDifficulty::Medium,
        'text' => 'Compute 100 / 4',
        'default_points' => 5,
        'exact_match_answer' => '25',
        'explanation' => 'SECRET_EXPLANATION_NUM',
        'status' => 'active',
        'created_by' => $teacher->id,
    ]);

    return compact(
        'school', 'branch', 'year', 'stage', 'grade', 'dept', 'subject',
        'classA', 'classB', 'admin', 'teacher',
        'studentUserA', 'studentA', 'studentUserB', 'studentB',
        'studentUserOtherClass', 'studentOtherClass',
        'examType', 'qMcq', 'mcqOptCorrect', 'mcqOptWrong1', 'mcqOptWrong2', 'mcqOptWrong3',
        'qTf', 'tfOptTrue', 'tfOptFalse', 'qFill', 'qNum',
    );
}

/**
 * Helper to create an online exam with an approved frozen paper.
 *
 * @param  array<string, mixed>  $ctx
 * @param  array<string, mixed>  $overrides
 */
function createApprovedOnlineExam(array $ctx, array $overrides = []): Exam
{
    $now = Carbon::now();

    $exam = Exam::query()->create(array_merge([
        'code' => 'ONL-EXM-'.random_int(1000, 9999),
        'exam_type_id' => $ctx['examType']->id,
        'branch_id' => $ctx['branch']->id,
        'academic_year_id' => $ctx['year']->id,
        'subject_id' => $ctx['subject']->id,
        'grade_level_id' => $ctx['grade']->id,
        'title' => 'Stage 13B Online Math Exam',
        'max_score' => 20,
        'pass_mark' => 10,
        'duration_minutes' => 30,
        'attempts_allowed' => 1,
        'scoring_rule' => ExamScoringRule::Best,
        'window_start_at' => $now->copy()->subMinutes(10),
        'window_end_at' => $now->copy()->addHours(2),
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::InProgress,
        'created_by' => $ctx['admin']->id,
    ], $overrides));

    $exam->targetClasses()->sync([$ctx['classA']->id]);

    $paperService = app(ExamPaperSnapshotService::class);
    $draft = $paperService->saveDraftVersion(
        exam: $exam,
        sectionsLayout: [
            [
                'title' => 'Section A',
                'instructions' => 'Answer all questions.',
                'items' => [
                    ['question_id' => $ctx['qMcq']->id, 'points' => 5],
                    ['question_id' => $ctx['qTf']->id, 'points' => 5],
                    ['question_id' => $ctx['qFill']->id, 'points' => 5],
                    ['question_id' => $ctx['qNum']->id, 'points' => 5],
                ],
            ],
        ],
        normalizeToMaxScore: true,
        actor: $ctx['teacher'],
    );
    $paperService->approveVersion($draft, $ctx['admin']);

    return $exam->refresh();
}

test('eligibility and window enforcement restrict online exam visibility and starting', function (): void {
    $ctx = setupOnlineExam13BContext();
    $now = Carbon::now();

    $activeExam = createApprovedOnlineExam($ctx, ['title' => 'Active Window Exam']);
    $futureExam = createApprovedOnlineExam($ctx, [
        'title' => 'Future Window Exam',
        'window_start_at' => $now->copy()->addHour(),
        'window_end_at' => $now->copy()->addHours(2),
    ]);
    $pastExam = createApprovedOnlineExam($ctx, [
        'title' => 'Past Window Exam',
        'window_start_at' => $now->copy()->subHours(3),
        'window_end_at' => $now->copy()->subHour(),
    ]);
    $paperExam = createApprovedOnlineExam($ctx, [
        'title' => 'Paper Only Exam',
        'delivery_mode' => ExamDeliveryMode::Paper,
    ]);

    /** @var OnlineExamEngineService $engine */
    $engine = app(OnlineExamEngineService::class);

    // Student A in target class A sees ONLY the active online exam inside window
    $eligibleForA = $engine->eligibleExamsForStudent($ctx['studentA']);
    expect($eligibleForA->pluck('id')->all())->toBe([$activeExam->id]);

    // Student in Class B (not targeted) sees 0 exams and cannot start activeExam
    $eligibleForOther = $engine->eligibleExamsForStudent($ctx['studentOtherClass']);
    expect($eligibleForOther)->toHaveCount(0);

    $this->actingAs($ctx['studentUserOtherClass'])
        ->postJson(route('examinations.online.start', $activeExam))
        ->assertStatus(422);

    // Student A cannot start future, past, or paper exams
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $futureExam))
        ->assertStatus(422);

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $pastExam))
        ->assertStatus(422);

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $paperExam))
        ->assertStatus(422);

    // Withdrawn participation blocks Student A from seeing or starting activeExam
    ExamParticipation::query()->create([
        'exam_id' => $activeExam->id,
        'student_id' => $ctx['studentA']->id,
        'status' => ExamParticipationStatus::Withdrawn,
    ]);

    expect($engine->eligibleExamsForStudent($ctx['studentA']))->toHaveCount(0);

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $activeExam))
        ->assertStatus(422);
});

test('server-only timer enforcement accepts autosave inside grace window and rejects with 422 deadline_exceeded after grace', function (): void {
    $ctx = setupOnlineExam13BContext();
    $start = Carbon::parse('2026-11-10 10:00:00');
    Carbon::setTestNow($start);

    $exam = createApprovedOnlineExam($ctx, [
        'duration_minutes' => 30,
        'window_start_at' => $start->copy()->subMinutes(5),
        'window_end_at' => $start->copy()->addHours(2),
    ]);

    $startResp = $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk();

    $attemptId = (int) $startResp->json('attempt_id');
    $attempt = ExamAttempt::query()->findOrFail($attemptId);

    // Server deadline must be strictly start + 30 minutes
    expect($attempt->deadline_at?->toIso8601String())->toBe($start->copy()->addMinutes(30)->toIso8601String());

    // Client sending arbitrary extra fields (e.g. deadline_at / extra_time_minutes) cannot extend time
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $attempt), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptCorrect']->id],
            'sequence_number' => 1,
            'deadline_at' => $start->copy()->addHours(5)->toIso8601String(),
            'extra_time_minutes' => 120,
        ])
        ->assertOk()
        ->assertJson(['accepted' => true, 'current_sequence' => 1]);

    expect($attempt->refresh()->deadline_at?->toIso8601String())->toBe($start->copy()->addMinutes(30)->toIso8601String());

    // Inside grace window: deadline + 10s (grace is 15s) -> ACCEPTED
    Carbon::setTestNow($start->copy()->addMinutes(30)->addSeconds(10));
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $attempt), [
            'question_id' => $ctx['qTf']->id,
            'answer_payload' => ['selected_option_id' => $ctx['tfOptTrue']->id],
            'sequence_number' => 2,
        ])
        ->assertOk()
        ->assertJson(['accepted' => true, 'server_remaining_seconds' => 0]);

    // After grace window: deadline + 16s (grace is 15s) -> REJECTED 422 deadline_exceeded
    Carbon::setTestNow($start->copy()->addMinutes(30)->addSeconds(16));
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $attempt), [
            'question_id' => $ctx['qFill']->id,
            'answer_payload' => ['text' => 'SECRET_EXACT_CAIRO'],
            'sequence_number' => 3,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['deadline_exceeded']);

    Carbon::setTestNow();
});

test('atomic conditional upsert autosave prevents duplicate and out-of-order overwrites and resumes exact saved answers', function (): void {
    $ctx = setupOnlineExam13BContext();
    $exam = createApprovedOnlineExam($ctx);

    $attemptId = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $attempt = ExamAttempt::query()->findOrFail($attemptId);

    // Save sequence 5 first
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $attempt), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptCorrect']->id],
            'sequence_number' => 5,
            'flagged_for_review' => true,
        ])
        ->assertOk()
        ->assertJson(['accepted' => true, 'current_sequence' => 5]);

    // Stale out-of-order sequence 3 must NOT overwrite sequence 5
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $attempt), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptWrong1']->id],
            'sequence_number' => 3,
            'flagged_for_review' => false,
        ])
        ->assertOk()
        ->assertJson(['accepted' => false, 'current_sequence' => 5]);

    // Duplicate sequence 5 must NOT overwrite sequence 5
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $attempt), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptWrong2']->id],
            'sequence_number' => 5,
        ])
        ->assertOk()
        ->assertJson(['accepted' => false, 'current_sequence' => 5]);

    // Verify DB holds exact sequence 5 answer
    $saved = ExamAttemptAnswer::query()
        ->where('exam_attempt_id', $attempt->id)
        ->where('question_id', $ctx['qMcq']->id)
        ->firstOrFail();

    expect($saved->sequence_number)->toBe(5)
        ->and($saved->answer_payload)->toBe(['selected_option_id' => $ctx['mcqOptCorrect']->id])
        ->and($saved->flagged_for_review)->toBeTrue();

    // Resuming attempt returns same attempt_id and take page returns exact saved answers
    $resumeResp = $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk();
    expect((int) $resumeResp->json('attempt_id'))->toBe($attempt->id);

    $this->actingAs($ctx['studentUserA'])
        ->get(route('examinations.online.take', $attempt))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('examinations/online/take')
            ->where("saved_answers.{$ctx['qMcq']->id}.sequence_number", 5)
            ->where("saved_answers.{$ctx['qMcq']->id}.answer_payload.selected_option_id", $ctx['mcqOptCorrect']->id)
            ->where("saved_answers.{$ctx['qMcq']->id}.flagged_for_review", true)
        );
});

test('AutoSubmitExpiredExamAttemptsJob is idempotent and transitions expired attempts without altering saved answers', function (): void {
    Bus::fake([AutoGradeExamAttemptJob::class]);

    $ctx = setupOnlineExam13BContext();
    $start = Carbon::parse('2026-11-10 09:00:00');
    Carbon::setTestNow($start);

    $exam = createApprovedOnlineExam($ctx, [
        'duration_minutes' => 20,
        'window_start_at' => $start->copy()->subMinutes(5),
        'window_end_at' => $start->copy()->addHours(2),
    ]);

    $attemptId = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $attempt = ExamAttempt::query()->findOrFail($attemptId);

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $attempt), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptCorrect']->id],
            'sequence_number' => 1,
        ])
        ->assertOk();

    // Within grace period (deadline + 10s): job must NOT auto-submit yet
    Carbon::setTestNow($start->copy()->addMinutes(20)->addSeconds(10));
    (new AutoSubmitExpiredExamAttemptsJob)->handle(app(AttemptLifecycleMachine::class));
    expect($attempt->refresh()->status)->toBe(AttemptLifecycleStatus::InProgress);
    Bus::assertNotDispatched(AutoGradeExamAttemptJob::class);

    // Past grace period (deadline + 20s): job transitions in_progress -> auto_submitted
    Carbon::setTestNow($start->copy()->addMinutes(20)->addSeconds(20));
    (new AutoSubmitExpiredExamAttemptsJob)->handle(app(AttemptLifecycleMachine::class));

    $attempt->refresh();
    expect($attempt->status)->toBe(AttemptLifecycleStatus::AutoSubmitted);
    Bus::assertDispatchedTimes(AutoGradeExamAttemptJob::class, 1);

    // Saved answer must remain completely untouched
    $saved = ExamAttemptAnswer::query()
        ->where('exam_attempt_id', $attempt->id)
        ->where('question_id', $ctx['qMcq']->id)
        ->firstOrFail();
    expect($saved->answer_payload)->toBe(['selected_option_id' => $ctx['mcqOptCorrect']->id])
        ->and($saved->sequence_number)->toBe(1);

    // Running job a second time is a safe no-op (idempotent)
    (new AutoSubmitExpiredExamAttemptsJob)->handle(app(AttemptLifecycleMachine::class));
    expect($attempt->refresh()->status)->toBe(AttemptLifecycleStatus::AutoSubmitted);
    Bus::assertDispatchedTimes(AutoGradeExamAttemptJob::class, 1);

    Carbon::setTestNow();
});

test('ExamAccommodation multiplier and fixed minutes properly extend server deadline_at', function (): void {
    $ctx = setupOnlineExam13BContext();
    $start = Carbon::parse('2026-11-10 11:00:00');
    Carbon::setTestNow($start);

    $exam = createApprovedOnlineExam($ctx, [
        'duration_minutes' => 40,
        'window_start_at' => $start->copy()->subMinutes(5),
        'window_end_at' => $start->copy()->addHours(3),
    ]);

    // Student A has 1.5x multiplier (+20m on 40m) + 10 fixed minutes = +30 extra minutes -> 70m total
    ExamAccommodation::query()->create([
        'student_id' => $ctx['studentA']->id,
        'extra_time_multiplier' => '1.50',
        'extra_time_minutes' => 10,
        'reason' => 'Approved learning support accommodation',
        'granted_by' => $ctx['admin']->id,
        'is_active' => true,
    ]);

    $attemptId = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $attempt = ExamAttempt::query()->findOrFail($attemptId);

    expect($attempt->extra_time_minutes)->toBe(30)
        ->and($attempt->deadline_at?->toIso8601String())->toBe($start->copy()->addMinutes(70)->toIso8601String());

    Carbon::setTestNow();
});

test('seeded deterministic randomization reproduces exact question and option order for same random_seed', function (): void {
    $ctx = setupOnlineExam13BContext();
    $exam = createApprovedOnlineExam($ctx);

    $attemptA = ExamAttempt::query()->create([
        'exam_id' => $exam->id,
        'student_id' => $ctx['studentA']->id,
        'attempt_number' => 1,
        'status' => AttemptLifecycleStatus::InProgress,
        'started_at' => now(),
        'deadline_at' => now()->addMinutes(30),
        'random_seed' => 424242,
    ]);

    $attemptB = ExamAttempt::query()->create([
        'exam_id' => $exam->id,
        'student_id' => $ctx['studentB']->id,
        'attempt_number' => 1,
        'status' => AttemptLifecycleStatus::InProgress,
        'started_at' => now(),
        'deadline_at' => now()->addMinutes(30),
        'random_seed' => 424242,
    ]);

    /** @var OnlineExamEngineService $engine */
    $engine = app(OnlineExamEngineService::class);
    $paperA1 = $engine->buildShuffledPaperForAttempt($attemptA);
    $paperA2 = $engine->buildShuffledPaperForAttempt($attemptA);
    $paperB = $engine->buildShuffledPaperForAttempt($attemptB);

    expect($paperA1)->toBe($paperA2)
        ->and($paperA1)->toBe($paperB);
});

test('answer-key secrecy ensures take response never leaks is_correct, exact_match_answer, or explanation', function (): void {
    $ctx = setupOnlineExam13BContext();
    $exam = createApprovedOnlineExam($ctx);

    $attemptId = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $attempt = ExamAttempt::query()->findOrFail($attemptId);

    $response = $this->actingAs($ctx['studentUserA'])
        ->get(route('examinations.online.take', $attempt))
        ->assertOk();

    $rawBody = (string) $response->getContent();

    expect($rawBody)
        ->not->toContain('is_correct')
        ->not->toContain('exact_match_answer')
        ->not->toContain('explanation')
        ->not->toContain('SECRET_EXACT_CAIRO')
        ->not->toContain('SECRET_EXPLANATION_MCQ_56')
        ->not->toContain('SECRET_EXPLANATION_TF_PRIME')
        ->not->toContain('SECRET_EXPLANATION_FILL')
        ->not->toContain('SECRET_EXPLANATION_NUM');
});

test('attempt limits, double-submit prevention, and AutoGradeExamAttemptJob apply scoring rules idempotently', function (ExamScoringRule $rule, float $expectedRaw): void {
    $ctx = setupOnlineExam13BContext();
    $exam = createApprovedOnlineExam($ctx, [
        'attempts_allowed' => 2,
        'scoring_rule' => $rule,
    ]);

    // Attempt 1: 1 correct (5/20)
    $a1Id = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $a1 = ExamAttempt::query()->findOrFail($a1Id);

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $a1), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptCorrect']->id],
            'sequence_number' => 1,
        ])
        ->assertOk();

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.submit', $a1))
        ->assertOk();

    // Double-submit on Attempt 1 is idempotent (no error, no duplicate score corruption)
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.submit', $a1))
        ->assertOk();

    // Attempt 2: 3 correct (15/20)
    $a2Id = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $a2 = ExamAttempt::query()->findOrFail($a2Id);
    expect($a2->attempt_number)->toBe(2);

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $a2), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptCorrect']->id],
            'sequence_number' => 1,
        ])
        ->assertOk();
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $a2), [
            'question_id' => $ctx['qTf']->id,
            'answer_payload' => ['selected_option_id' => $ctx['tfOptTrue']->id],
            'sequence_number' => 2,
        ])
        ->assertOk();
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.autosave', $a2), [
            'question_id' => $ctx['qNum']->id,
            'answer_payload' => ['value' => '25'],
            'sequence_number' => 3,
        ])
        ->assertOk();

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.submit', $a2))
        ->assertOk();

    // Attempt 3 must be blocked because attempts_allowed = 2
    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertStatus(422);

    // Verify ExamScore & ExamQuestionScore populated
    $score = ExamScore::query()
        ->where('exam_id', $exam->id)
        ->where('student_id', $ctx['studentA']->id)
        ->firstOrFail();

    expect((float) $score->raw_score)->toBe($expectedRaw)
        ->and((float) $score->normalized_score)->toBe($expectedRaw)
        ->and($score->exam_attempt_id)->not->toBeNull()
        ->and(ExamQuestionScore::query()->where('exam_score_id', $score->id)->count())->toBe(4);

    // Re-running AutoGradeExamAttemptJob is strictly idempotent
    (new AutoGradeExamAttemptJob($a2->id))->handle(app(ExamGradingService::class));
    expect((float) $score->refresh()->raw_score)->toBe($expectedRaw);
})->with([
    'best' => [ExamScoringRule::Best, 15.0],
    'latest' => [ExamScoringRule::Latest, 15.0],
    'first' => [ExamScoringRule::First, 5.0],
    'average' => [ExamScoringRule::Average, 10.0],
]);

test('live monitor actions extend, invalidate, and reopen require mandatory reason and write audit events', function (): void {
    $ctx = setupOnlineExam13BContext();
    $exam = createApprovedOnlineExam($ctx);

    $attemptId = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $attempt = ExamAttempt::query()->findOrFail($attemptId);
    $originalDeadline = $attempt->deadline_at->copy();

    // Extend without reason -> 422
    $this->actingAs($ctx['teacher'])
        ->postJson(route('examinations.attempts.extend', $attempt), ['minutes' => 10])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['reason']);

    // Extend with valid reason -> 200 + event logged
    $this->actingAs($ctx['teacher'])
        ->postJson(route('examinations.attempts.extend', $attempt), [
            'minutes' => 10,
            'reason' => 'School internet outage for 10 minutes',
        ])
        ->assertOk()
        ->assertJson(['extra_time_minutes' => 10]);

    expect($attempt->refresh()->deadline_at?->toIso8601String())
        ->toBe($originalDeadline->copy()->addMinutes(10)->toIso8601String());

    expect(ExamAttemptEvent::query()
        ->where('exam_attempt_id', $attempt->id)
        ->where('event_type', ExamAttemptEvent::EVENT_EXTENDED)
        ->exists())->toBeTrue();

    // Invalidate without reason -> 422
    $this->actingAs($ctx['teacher'])
        ->postJson(route('examinations.attempts.invalidate', $attempt), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['reason']);

    // Invalidate with reason -> 200 + event logged
    $this->actingAs($ctx['teacher'])
        ->postJson(route('examinations.attempts.invalidate', $attempt), [
            'reason' => 'Confirmed device malfunction during exam',
        ])
        ->assertOk()
        ->assertJson(['status' => AttemptLifecycleStatus::Invalidated->value]);

    expect(ExamAttemptEvent::query()
        ->where('exam_attempt_id', $attempt->id)
        ->where('event_type', ExamAttemptEvent::EVENT_INVALIDATED)
        ->exists())->toBeTrue();

    // Reopen without reason -> 422
    $this->actingAs($ctx['teacher'])
        ->postJson(route('examinations.attempts.reopen', $attempt), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['reason']);

    // Reopen with reason -> 201 new attempt + event logged
    $reopenResp = $this->actingAs($ctx['teacher'])
        ->postJson(route('examinations.attempts.reopen', $attempt), [
            'reason' => 'Approved retake after device replacement',
        ])
        ->assertStatus(201);

    $newAttemptId = (int) $reopenResp->json('attempt_id');
    expect($newAttemptId)->not->toBe($attempt->id)
        ->and((int) $reopenResp->json('attempt_number'))->toBe(2);

    expect(ExamAttemptEvent::query()
        ->where('exam_attempt_id', $newAttemptId)
        ->where('event_type', ExamAttemptEvent::EVENT_REOPENED)
        ->exists())->toBeTrue();
});

test('strict IDOR and permission checks block cross-student tampering and student access to monitor/accommodations', function (): void {
    $ctx = setupOnlineExam13BContext();
    $exam = createApprovedOnlineExam($ctx);

    $attemptId = (int) $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.online.start', $exam))
        ->assertOk()
        ->json('attempt_id');
    $attemptA = ExamAttempt::query()->findOrFail($attemptId);

    // Student B gets 403 on all of Student A's attempt endpoints
    $this->actingAs($ctx['studentUserB'])
        ->get(route('examinations.online.take', $attemptA))
        ->assertForbidden();

    $this->actingAs($ctx['studentUserB'])
        ->postJson(route('examinations.online.autosave', $attemptA), [
            'question_id' => $ctx['qMcq']->id,
            'answer_payload' => ['selected_option_id' => $ctx['mcqOptWrong1']->id],
            'sequence_number' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($ctx['studentUserB'])
        ->postJson(route('examinations.online.event', $attemptA), [
            'event_type' => 'disconnected',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['studentUserB'])
        ->postJson(route('examinations.online.submit', $attemptA))
        ->assertForbidden();

    // Student gets 403 on live monitor & accommodations endpoints
    $this->actingAs($ctx['studentUserA'])
        ->get(route('examinations.live-monitor.show', $exam))
        ->assertForbidden();

    $this->actingAs($ctx['studentUserA'])
        ->getJson(route('examinations.live-monitor.poll', $exam))
        ->assertForbidden();

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.attempts.extend', $attemptA), [
            'minutes' => 30,
            'reason' => 'Self extend attempt',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['studentUserA'])
        ->getJson(route('examinations.accommodations.index'))
        ->assertForbidden();

    $this->actingAs($ctx['studentUserA'])
        ->postJson(route('examinations.accommodations.store'), [
            'student_id' => $ctx['studentA']->id,
            'extra_time_minutes' => 60,
            'reason' => 'Self accommodation',
        ])
        ->assertForbidden();
});
