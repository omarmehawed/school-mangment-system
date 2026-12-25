<?php

declare(strict_types=1);

use App\Models\BatchPdfJob;
use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Models\Role;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Enums\GradingLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamGradingLog;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Results\Enums\AcademicDocumentType;
use App\Modules\Results\Enums\AssessmentScoreSource;
use App\Modules\Results\Enums\AssessmentScoreStatus;
use App\Modules\Results\Enums\GradeAppealStatus;
use App\Modules\Results\Enums\IssuedDocumentStatus;
use App\Modules\Results\Enums\PromotionDecision;
use App\Modules\Results\Enums\PromotionRunStatus;
use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Jobs\ExecutePromotionRunJob;
use App\Modules\Results\Jobs\GenerateBatchReportCardsPdfJob;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\PromotionRunItem;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\Results\Models\StudentAssessmentScore;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Notifications\AcademicDocumentReadyNotification;
use App\Modules\Results\Notifications\GradeAppealDecidedNotification;
use App\Modules\Results\Notifications\ResultsPublishedNotification;
use App\Modules\Results\Services\AcademicYearPromotionService;
use App\Modules\Results\Services\AssessmentScoreCollectionService;
use App\Modules\Results\Services\GradeAppealService;
use App\Modules\Results\Services\GradingPolicyVersioningService;
use App\Modules\Results\Services\ReportCardPdfService;
use App\Modules\Results\Services\ResultCalculationEngine;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\GradingComponent;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use App\Modules\SchoolSetup\Models\GradingScale;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/**
 * Helper to seed a clean Stage 14 test graph.
 *
 * @return array<string, mixed>
 */
function seedResultsGraph(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Results Academy',
        'name_ar' => 'أكاديمية النتائج',
        'code' => 'RES-ACAD',
    ]);

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'RES-MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $year1 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'RES-AY26',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $year2 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2027-2028',
        'name_ar' => '2027-2028',
        'code' => 'RES-AY27',
        'start_date' => '2027-09-01',
        'end_date' => '2028-06-30',
        'is_current' => false,
    ]);

    $term1 = AcademicTerm::query()->create([
        'academic_year_id' => $year1->id,
        'name_en' => 'Term 1',
        'name_ar' => 'الفصل الأول',
        'code' => 'RES-T1',
        'term_number' => 1,
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-15',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'name_en' => 'Primary',
        'name_ar' => 'الابتدائية',
        'code' => 'RES-PRIM',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade4 = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 4',
        'name_ar' => 'الصف الرابع',
        'code' => 'RES-G4',
        'display_order' => 1,
        'status' => 'active',
    ]);

    $grade5 = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'name_en' => 'Grade 5',
        'name_ar' => 'الصف الخامس',
        'code' => 'RES-G5',
        'display_order' => 2,
        'status' => 'active',
    ]);

    $dept = AcademicDepartment::query()->create([
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'RES-MATHD',
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'academic_department_id' => $dept->id,
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'RES-MATH',
        'status' => 'active',
    ]);

    $class4A = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year1->id,
        'grade_level_id' => $grade4->id,
        'name_en' => 'Class 4A',
        'name_ar' => 'فصل 4أ',
        'section_name' => 'A',
        'code' => 'RES-4A',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');

    $studentUser = User::factory()->create();
    $studentUser->assignRole('Student');

    $student = Student::query()->create([
        'user_id' => $studentUser->id,
        'student_number' => 'RES-STU-1',
        'first_name' => 'Adam',
        'father_full_name' => 'Sami Hassan',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $enrollment = StudentEnrollment::query()->create([
        'enrollment_number' => 'RES-ENR-1',
        'student_id' => $student->id,
        'academic_year_id' => $year1->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade4->id,
        'school_class_id' => $class4A->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active->value,
    ]);

    $policy = GradingPolicy::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Standard Policy v1',
        'name_ar' => 'سياسة التقييم 1',
        'max_score' => 100,
        'passing_score' => 50,
        'decimal_precision' => 2,
        'rounding_rule' => 'half_up',
        'version' => 1,
        'annual_aggregation_rule' => 'average',
        'class_rank_enabled' => true,
        'is_locked' => false,
    ]);

    GradingScale::query()->create([
        'grading_policy_id' => $policy->id,
        'label' => 'A',
        'min_score' => 85,
        'max_score' => 100,
        'gpa_value' => 4.0,
        'sort_order' => 1,
    ]);
    GradingScale::query()->create([
        'grading_policy_id' => $policy->id,
        'label' => 'B',
        'min_score' => 70,
        'max_score' => 84.99,
        'gpa_value' => 3.0,
        'sort_order' => 2,
    ]);
    GradingScale::query()->create([
        'grading_policy_id' => $policy->id,
        'label' => 'F',
        'min_score' => 0,
        'max_score' => 49.99,
        'gpa_value' => 0.0,
        'sort_order' => 3,
    ]);

    $hwComp = GradingComponent::query()->create([
        'grading_policy_id' => $policy->id,
        'name_en' => 'Homework',
        'name_ar' => 'الواجبات',
        'weight' => 40,
        'min_score_threshold' => null,
        'is_required' => false,
        'sort_order' => 1,
    ]);

    $examComp = GradingComponent::query()->create([
        'grading_policy_id' => $policy->id,
        'name_en' => 'Final Exam',
        'name_ar' => 'الاختبار النهائي',
        'weight' => 60,
        'min_score_threshold' => 40,
        'is_required' => true,
        'sort_order' => 2,
    ]);

    return compact(
        'school', 'branch', 'year1', 'year2', 'term1',
        'stage', 'grade4', 'grade5', 'dept', 'subject', 'class4A',
        'admin', 'teacher', 'studentUser', 'student', 'enrollment',
        'policy', 'hwComp', 'examComp'
    );
}

test('Addendum #9: GradingPolicyVersioningService performs copy-on-write when policy is locked or referenced by approved results', function (): void {
    $g = seedResultsGraph();
    $svc = app(GradingPolicyVersioningService::class);
    /** @var GradingPolicy $policy */
    $policy = $g['policy'];

    // Unlocked & unreferenced -> edits in place
    $inPlace = $svc->updatePolicy($policy, ['name_en' => 'Updated In Place']);
    expect($inPlace->id)->toBe($policy->id)
        ->and($inPlace->version)->toBe(1)
        ->and($inPlace->name_en)->toBe('Updated In Place');

    // Reference policy with an approved SubjectResult -> triggers copy-on-write
    SubjectResult::query()->create([
        'student_id' => $g['student']->id,
        'student_enrollment_id' => $g['enrollment']->id,
        'subject_id' => $g['subject']->id,
        'school_class_id' => $g['class4A']->id,
        'academic_year_id' => $g['year1']->id,
        'academic_term_id' => $g['term1']->id,
        'grading_policy_id' => $policy->id,
        'policy_version' => 1,
        'version' => 1,
        'is_current' => true,
        'is_dirty' => false,
        'inputs_snapshot' => [],
        'outputs_snapshot' => [],
        'final_score' => '80.00',
        'max_score' => '100.00',
        'percentage' => '80.00',
        'grade_label' => 'B',
        'passed' => true,
        'status' => ResultStatus::Approved->value,
        'calculated_by' => $g['admin']->id,
    ]);

    expect($svc->requiresCopyOnWrite($policy))->toBeTrue();

    $v2 = $svc->updatePolicy($policy, ['name_en' => 'Standard Policy v2', 'passing_score' => 60]);

    expect($v2->id)->not->toBe($policy->id)
        ->and($v2->version)->toBe(2)
        ->and($v2->parent_policy_id)->toBe($policy->id)
        ->and($v2->is_locked)->toBeFalse()
        ->and($v2->scales()->count())->toBe(3)
        ->and($v2->components()->count())->toBe(2);

    // Historical policy must remain untouched and locked
    $policy->refresh();
    expect($policy->name_en)->toBe('Updated In Place')
        ->and((float) $policy->passing_score)->toBe(50.0)
        ->and($policy->is_locked)->toBeTrue();
});

test('ResultCalculationEngine computes weighted vs direct sum, min_score_threshold, rounding, versioned snapshots, and is_dirty tracking', function (): void {
    $g = seedResultsGraph();
    $engine = app(ResultCalculationEngine::class);
    $scoreSvc = app(AssessmentScoreCollectionService::class);
    /** @var GradingPolicy $policy */
    $policy = $g['policy'];

    // Pure rounding checks
    expect($engine->applyRounding(85.555, 2, 'half_up'))->toBe(85.56)
        ->and($engine->applyRounding(85.551, 2, 'ceil'))->toBe(85.56)
        ->and($engine->applyRounding(85.559, 2, 'floor'))->toBe(85.55);

    // Enter approved scores: HW = 100% (weight 40), Final Exam = 30% (weight 60, min_score_threshold = 40!)
    // Weighted score = 40 + 18 = 58 (>= 50 passing_score), BUT Final Exam < 40% threshold -> must FAIL!
    $scoreSvc->recordManualScore(
        studentId: $g['student']->id,
        enrollmentId: $g['enrollment']->id,
        subjectId: $g['subject']->id,
        academicYearId: $g['year1']->id,
        academicTermId: $g['term1']->id,
        gradingComponentId: $g['hwComp']->id,
        sourceRef: 'hw_manual_1',
        score: 40.0,
        maxScore: 40.0,
        actorId: $g['admin']->id,
        status: AssessmentScoreStatus::Approved,
    );

    $scoreSvc->recordManualScore(
        studentId: $g['student']->id,
        enrollmentId: $g['enrollment']->id,
        subjectId: $g['subject']->id,
        academicYearId: $g['year1']->id,
        academicTermId: $g['term1']->id,
        gradingComponentId: $g['examComp']->id,
        sourceRef: 'exam_manual_1',
        score: 18.0,
        maxScore: 60.0,
        actorId: $g['admin']->id,
        status: AssessmentScoreStatus::Approved,
    );

    $v1Rows = $engine->calculateClassSubjectResults(
        $g['class4A']->id,
        $g['subject']->id,
        $g['year1']->id,
        $g['term1']->id,
        $policy,
        $g['admin']->id,
        commit: true,
    );

    expect($v1Rows)->toHaveCount(1)
        ->and((float) $v1Rows[0]['final_score'])->toBe(58.0)
        ->and($v1Rows[0]['passed'])->toBeFalse()
        ->and($v1Rows[0]['version'])->toBe(1)
        ->and($v1Rows[0]['is_current'])->toBeTrue();

    // Update exam score to 54/60 (90%) -> marks v1 dirty
    $scoreSvc->recordManualScore(
        studentId: $g['student']->id,
        enrollmentId: $g['enrollment']->id,
        subjectId: $g['subject']->id,
        academicYearId: $g['year1']->id,
        academicTermId: $g['term1']->id,
        gradingComponentId: $g['examComp']->id,
        sourceRef: 'exam_manual_1',
        score: 54.0,
        maxScore: 60.0,
        actorId: $g['admin']->id,
        status: AssessmentScoreStatus::Approved,
    );

    $v1 = SubjectResult::query()->findOrFail($v1Rows[0]['id']);
    expect($v1->is_dirty)->toBeTrue();

    // Recalculate -> creates immutable v2, sets v1 is_current = false
    $v2Rows = $engine->calculateClassSubjectResults(
        $g['class4A']->id,
        $g['subject']->id,
        $g['year1']->id,
        $g['term1']->id,
        $policy,
        $g['admin']->id,
        commit: true,
    );

    $v1->refresh();
    expect($v1->is_current)->toBeFalse()
        ->and((float) $v1->final_score)->toBe(58.0)
        ->and($v2Rows[0]['version'])->toBe(2)
        ->and($v2Rows[0]['is_current'])->toBeTrue()
        ->and($v2Rows[0]['is_dirty'])->toBeFalse()
        ->and((float) $v2Rows[0]['final_score'])->toBe(94.0)
        ->and($v2Rows[0]['grade_label'])->toBe('A')
        ->and($v2Rows[0]['passed'])->toBeTrue();

    // Direct sum fallback when policy has no components
    $directPolicy = GradingPolicy::query()->create([
        'school_profile_id' => $g['school']->id,
        'name_en' => 'Direct Sum Policy',
        'name_ar' => 'سياسة الجمع المباشر',
        'max_score' => 100,
        'passing_score' => 50,
        'decimal_precision' => 2,
        'rounding_rule' => 'half_up',
        'version' => 1,
        'annual_aggregation_rule' => 'sum',
    ]);
    $approvedScores = StudentAssessmentScore::query()->where('student_id', $g['student']->id)->get();
    $directCalc = $engine->computeSubjectScore($directPolicy, $approvedScores);
    expect($directCalc['final_score'])->toBe(94.0)
        ->and($directCalc['passed'])->toBeTrue();
});

test('Score collection ingests Homework & Exam summaries without double-counting and excludes unapproved scores', function (): void {
    $g = seedResultsGraph();
    $scoreSvc = app(AssessmentScoreCollectionService::class);
    $engine = app(ResultCalculationEngine::class);

    // Seed LearningSpace + Homework + graded submission
    $contentSet = LearningContentSet::query()->create([
        'branch_id' => $g['branch']->id,
        'academic_year_id' => $g['year1']->id,
        'grade_level_id' => $g['grade4']->id,
        'subject_id' => $g['subject']->id,
        'title' => 'Math Content Set',
        'status' => 'active',
        'created_by' => $g['teacher']->id,
    ]);
    $space = LearningSpace::query()->create([
        'branch_id' => $g['branch']->id,
        'school_class_id' => $g['class4A']->id,
        'subject_id' => $g['subject']->id,
        'academic_year_id' => $g['year1']->id,
        'learning_content_set_id' => $contentSet->id,
        'status' => LearningSpaceStatus::Active->value,
    ]);
    $hw = Homework::query()->create([
        'learning_space_id' => $space->id,
        'school_class_id' => $g['class4A']->id,
        'subject_id' => $g['subject']->id,
        'academic_year_id' => $g['year1']->id,
        'academic_term_id' => $g['term1']->id,
        'title' => 'HW 1',
        'submission_type' => HomeworkSubmissionType::Text,
        'max_score' => 20,
        'status' => HomeworkStatus::Published,
        'created_by' => $g['teacher']->id,
    ]);
    HomeworkSubmission::query()->create([
        'homework_id' => $hw->id,
        'student_id' => $g['student']->id,
        'student_enrollment_id' => $g['enrollment']->id,
        'status' => SubmissionStatus::Graded->value,
        'earned_score' => 18,
        'graded_by' => $g['teacher']->id,
        'graded_at' => now(),
    ]);

    // Sync homework twice -> sas_unique_source prevents double-counting
    $res1 = $scoreSvc->syncHomeworkForClassSubject(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['hwComp']->id, $g['admin']->id, autoApprove: true
    );
    $res2 = $scoreSvc->syncHomeworkForClassSubject(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['hwComp']->id, $g['admin']->id, autoApprove: true
    );
    expect($res1['synced'])->toBe(1)
        ->and($res2['synced'])->toBe(1)
        ->and(StudentAssessmentScore::query()->where('source_type', AssessmentScoreSource::HomeworkSummary->value)->count())->toBe(1);

    // Seed Exam with ONE unapproved score and ONE approved score
    $examType = ExamType::query()->create([
        'code' => 'RES-FIN',
        'name_en' => 'Final',
        'name_ar' => 'نهائي',
        'grading_component_id' => $g['examComp']->id,
        'allows_online' => true,
        'allows_paper' => true,
        'needs_committees' => false,
        'needs_invigilators' => false,
        'retake_allowed' => false,
        'auto_grading_allowed' => true,
        'is_active' => true,
    ]);
    $exam = Exam::query()->create([
        'code' => 'RES-EXM-1',
        'exam_type_id' => $examType->id,
        'branch_id' => $g['branch']->id,
        'academic_year_id' => $g['year1']->id,
        'academic_term_id' => $g['term1']->id,
        'subject_id' => $g['subject']->id,
        'grade_level_id' => $g['grade4']->id,
        'title' => 'Final Math',
        'max_score' => 60,
        'pass_mark' => 30,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'grading_status' => GradingLifecycleStatus::Approved->value,
        'created_by' => $g['admin']->id,
    ]);
    $examScore = ExamScore::query()->create([
        'exam_id' => $exam->id,
        'student_id' => $g['student']->id,
        'raw_score' => 50,
        'normalized_score' => 50,
        'status' => ExamScoreStatus::Draft->value,
    ]);

    // Unapproved exam score must be skipped
    $examSync1 = $scoreSvc->syncExamsForClassSubject(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['examComp']->id, $g['admin']->id, autoApprove: true
    );
    expect($examSync1['synced'])->toBe(0)->and($examSync1['skipped'])->toBe(1);

    // Approve exam score and sync twice -> still only 1 row
    $examScore->update(['status' => ExamScoreStatus::Approved->value]);
    $scoreSvc->syncExamsForClassSubject(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['examComp']->id, $g['admin']->id, autoApprove: true
    );
    $scoreSvc->syncExamsForClassSubject(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['examComp']->id, $g['admin']->id, autoApprove: true
    );
    expect(StudentAssessmentScore::query()->where('source_type', AssessmentScoreSource::ExamSummary->value)->count())->toBe(1);

    // Unapproved manual score must NOT enter official calculation
    $scoreSvc->recordManualScore(
        studentId: $g['student']->id,
        enrollmentId: $g['enrollment']->id,
        subjectId: $g['subject']->id,
        academicYearId: $g['year1']->id,
        academicTermId: $g['term1']->id,
        gradingComponentId: $g['hwComp']->id,
        sourceRef: 'draft_bonus',
        score: 100.0,
        maxScore: 100.0,
        actorId: $g['teacher']->id,
        status: AssessmentScoreStatus::Draft,
    );

    $calc = $engine->calculateClassSubjectResults(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['policy'], $g['admin']->id, commit: false
    );
    // HW = 18/20 (90% * 40 = 36), Exam = 50/60 (83.33% * 60 = 50) -> 86.00 (draft_bonus ignored)
    expect((float) $calc[0]['final_score'])->toBe(86.0);
});

test('ExecutePromotionRunJob is idempotent, creates enrollments only for promoted/repeating, and archives closed-year learning spaces', function (): void {
    $g = seedResultsGraph();
    $promoSvc = app(AcademicYearPromotionService::class);

    // Create 2 more students: one repeating, one graduated
    $stuRepeat = Student::query()->create([
        'student_number' => 'RES-STU-REP',
        'first_name' => 'Bilal',
        'father_full_name' => 'Omar',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $enrRepeat = StudentEnrollment::query()->create([
        'enrollment_number' => 'RES-ENR-REP',
        'student_id' => $stuRepeat->id,
        'academic_year_id' => $g['year1']->id,
        'branch_id' => $g['branch']->id,
        'grade_level_id' => $g['grade4']->id,
        'school_class_id' => $g['class4A']->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active->value,
    ]);

    $stuGrad = Student::query()->create([
        'student_number' => 'RES-STU-GRAD',
        'first_name' => 'Salma',
        'father_full_name' => 'Nabil',
        'gender' => 'female',
        'status' => 'active',
    ]);
    $enrGrad = StudentEnrollment::query()->create([
        'enrollment_number' => 'RES-ENR-GRAD',
        'student_id' => $stuGrad->id,
        'academic_year_id' => $g['year1']->id,
        'branch_id' => $g['branch']->id,
        'grade_level_id' => $g['grade5']->id,
        'school_class_id' => $g['class4A']->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => EnrollmentStatus::Active->value,
    ]);

    // Seed AnnualResults
    AnnualResult::query()->create([
        'student_id' => $g['student']->id,
        'student_enrollment_id' => $g['enrollment']->id,
        'school_class_id' => $g['class4A']->id,
        'academic_year_id' => $g['year1']->id,
        'grading_policy_id' => $g['policy']->id,
        'policy_version' => 1,
        'version' => 1,
        'is_current' => true,
        'is_dirty' => false,
        'inputs_snapshot' => [],
        'outputs_snapshot' => [],
        'total_score' => '90.00',
        'max_score' => '100.00',
        'percentage' => '90.00',
        'passed' => true,
        'academic_decision' => 'promoted',
        'status' => ResultStatus::Published->value,
        'calculated_by' => $g['admin']->id,
    ]);
    AnnualResult::query()->create([
        'student_id' => $stuRepeat->id,
        'student_enrollment_id' => $enrRepeat->id,
        'school_class_id' => $g['class4A']->id,
        'academic_year_id' => $g['year1']->id,
        'grading_policy_id' => $g['policy']->id,
        'policy_version' => 1,
        'version' => 1,
        'is_current' => true,
        'is_dirty' => false,
        'inputs_snapshot' => [],
        'outputs_snapshot' => [],
        'total_score' => '30.00',
        'max_score' => '100.00',
        'percentage' => '30.00',
        'passed' => false,
        'academic_decision' => 'repeating',
        'status' => ResultStatus::Published->value,
        'calculated_by' => $g['admin']->id,
    ]);
    AnnualResult::query()->create([
        'student_id' => $stuGrad->id,
        'student_enrollment_id' => $enrGrad->id,
        'school_class_id' => $g['class4A']->id,
        'academic_year_id' => $g['year1']->id,
        'grading_policy_id' => $g['policy']->id,
        'policy_version' => 1,
        'version' => 1,
        'is_current' => true,
        'is_dirty' => false,
        'inputs_snapshot' => [],
        'outputs_snapshot' => [],
        'total_score' => '95.00',
        'max_score' => '100.00',
        'percentage' => '95.00',
        'passed' => true,
        'academic_decision' => 'promoted',
        'status' => ResultStatus::Published->value,
        'calculated_by' => $g['admin']->id,
    ]);

    // Seed an active LearningSpace for year1
    $contentSet = LearningContentSet::query()->create([
        'branch_id' => $g['branch']->id,
        'academic_year_id' => $g['year1']->id,
        'grade_level_id' => $g['grade4']->id,
        'subject_id' => $g['subject']->id,
        'title' => 'Promo Math Set',
        'status' => 'active',
        'created_by' => $g['teacher']->id,
    ]);
    $space = LearningSpace::query()->create([
        'branch_id' => $g['branch']->id,
        'school_class_id' => $g['class4A']->id,
        'subject_id' => $g['subject']->id,
        'academic_year_id' => $g['year1']->id,
        'learning_content_set_id' => $contentSet->id,
        'status' => LearningSpaceStatus::Active->value,
    ]);

    $run = $promoSvc->createOrRefreshChecklist($g['branch']->id, $g['year1']->id, $g['year2']->id);
    $run = $promoSvc->simulate($run);
    $run = $promoSvc->approve($run, $g['admin']->id);

    // Execute job twice to prove idempotency
    (new ExecutePromotionRunJob($run->id, $g['admin']->id))->handle($promoSvc);
    (new ExecutePromotionRunJob($run->id, $g['admin']->id))->handle($promoSvc);

    $run->refresh();
    expect($run->status)->toBe(PromotionRunStatus::Completed);

    // Promoted student has 1 new enrollment in year2 at Grade 5
    $promotedEnrs = StudentEnrollment::query()
        ->where('student_id', $g['student']->id)
        ->where('academic_year_id', $g['year2']->id)
        ->get();
    expect($promotedEnrs)->toHaveCount(1)
        ->and($promotedEnrs->first()->grade_level_id)->toBe($g['grade5']->id);

    // Repeating student has 1 new enrollment in year2 at Grade 4
    $repeatingEnrs = StudentEnrollment::query()
        ->where('student_id', $stuRepeat->id)
        ->where('academic_year_id', $g['year2']->id)
        ->get();
    expect($repeatingEnrs)->toHaveCount(1)
        ->and($repeatingEnrs->first()->grade_level_id)->toBe($g['grade4']->id);

    // Graduated student has NO enrollment in year2
    expect(StudentEnrollment::query()->where('student_id', $stuGrad->id)->where('academic_year_id', $g['year2']->id)->count())->toBe(0);

    // Historical year1 enrollments untouched
    expect(StudentEnrollment::query()->where('academic_year_id', $g['year1']->id)->count())->toBe(3);

    // Closed-year learning space archived
    $space->refresh();
    expect($space->status)->toBe(LearningSpaceStatus::Archived);

    // Check PromotionRunItems recorded decisions
    expect(PromotionRunItem::query()->where('promotion_run_id', $run->id)->where('decision', PromotionDecision::Graduated->value)->count())->toBe(1);
});

test('Report Card PDF, Batch PDF job, public zero-PII verification, and revoke/reissue work end-to-end', function (): void {
    Storage::fake('local');
    Queue::fake();

    $g = seedResultsGraph();
    $pdfSvc = app(ReportCardPdfService::class);

    $template = ReportCardTemplate::query()->create([
        'branch_id' => $g['branch']->id,
        'name_en' => 'Term Report Card',
        'name_ar' => 'شهادة الفصل',
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'version' => 1,
        'layout_config' => ['blocks' => ['header', 'subjects_table', 'qr_verification']],
        'is_default' => true,
        'is_active' => true,
    ]);

    $doc = $pdfSvc->issueDocument(
        studentId: $g['student']->id,
        academicYearId: $g['year1']->id,
        academicTermId: $g['term1']->id,
        template: $template,
        issuerId: $g['admin']->id,
    );

    expect(strlen($doc->verification_token))->toBe(64)
        ->and($doc->status)->toBe(IssuedDocumentStatus::Issued);

    // Public verification endpoint returns 200 with zero PII leak
    $verifyResp = $this->getJson(route('results.documents.verify', ['token' => $doc->verification_token]));
    $verifyResp->assertOk()
        ->assertJson([
            'valid' => true,
            'status' => 'issued',
            'document_number' => $doc->document_number,
        ]);
    expect($verifyResp->getContent())->not->toContain('Adam')
        ->and($verifyResp->getContent())->not->toContain('Sami Hassan')
        ->and($verifyResp->getContent())->not->toContain('RES-STU-1');

    // Revoke & Reissue creates new record with reissued_from_id
    $reissued = $pdfSvc->reissueDocument($doc, $g['admin']->id, 'Corrected math score');
    $doc->refresh();

    expect($doc->status)->toBe(IssuedDocumentStatus::Revoked)
        ->and($doc->revoked_reason)->toBe('Corrected math score')
        ->and($reissued->reissued_from_id)->toBe($doc->id)
        ->and($reissued->status)->toBe(IssuedDocumentStatus::Issued)
        ->and($reissued->verification_token)->not->toBe($doc->verification_token);

    // Old token now reports invalid/revoked
    $this->getJson(route('results.documents.verify', ['token' => $doc->verification_token]))
        ->assertOk()
        ->assertJson(['valid' => false, 'status' => 'revoked']);

    // Queued Batch PDF job
    $batchJob = $pdfSvc->queueBatchClassReportCards(
        $g['class4A']->id,
        $g['year1']->id,
        $g['term1']->id,
        $template->id,
        $g['admin']->id,
    );
    expect($batchJob)->toBeInstanceOf(BatchPdfJob::class)
        ->and($batchJob->job_type)->toBe('report_cards')
        ->and($batchJob->status)->toBe('queued')
        ->and($pdfSvc->resolveBladeView(AcademicDocumentType::TermReportCard))->toBe('pdf.results.report-card')
        ->and($pdfSvc->resolveBladeView(AcademicDocumentType::Transcript))->toBe('pdf.results.transcript')
        ->and($pdfSvc->resolveBladeView(AcademicDocumentType::PromotionCertificate))->toBe('pdf.results.certificate');
    Queue::assertPushed(GenerateBatchReportCardsPdfJob::class);
});

test('Addendum #10: Approved Grade Appeal writes to Phase 13 exam_grading_logs, marks dirty, and recalculates new SubjectResult version', function (): void {
    $g = seedResultsGraph();
    $scoreSvc = app(AssessmentScoreCollectionService::class);
    $engine = app(ResultCalculationEngine::class);
    $appealSvc = app(GradeAppealService::class);

    $examType = ExamType::query()->create([
        'code' => 'RES-APP',
        'name_en' => 'Appeal Exam',
        'name_ar' => 'اختبار تظلم',
        'grading_component_id' => $g['examComp']->id,
        'allows_online' => true,
        'allows_paper' => true,
        'needs_committees' => false,
        'needs_invigilators' => false,
        'retake_allowed' => false,
        'auto_grading_allowed' => true,
        'is_active' => true,
    ]);
    $exam = Exam::query()->create([
        'code' => 'RES-EXM-APP',
        'exam_type_id' => $examType->id,
        'branch_id' => $g['branch']->id,
        'academic_year_id' => $g['year1']->id,
        'academic_term_id' => $g['term1']->id,
        'subject_id' => $g['subject']->id,
        'grade_level_id' => $g['grade4']->id,
        'title' => 'Appeal Math Exam',
        'max_score' => 60,
        'pass_mark' => 30,
        'duration_minutes' => 60,
        'delivery_mode' => ExamDeliveryMode::Paper,
        'status' => ExamLifecycleStatus::Scheduled,
        'grading_status' => GradingLifecycleStatus::Approved->value,
        'created_by' => $g['admin']->id,
    ]);
    $examScore = ExamScore::query()->create([
        'exam_id' => $exam->id,
        'student_id' => $g['student']->id,
        'raw_score' => 36,
        'normalized_score' => 36,
        'status' => ExamScoreStatus::Approved->value,
    ]);

    $scoreSvc->syncExamsForClassSubject(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['examComp']->id, $g['admin']->id, autoApprove: true
    );
    $scoreSvc->recordManualScore(
        studentId: $g['student']->id,
        enrollmentId: $g['enrollment']->id,
        subjectId: $g['subject']->id,
        academicYearId: $g['year1']->id,
        academicTermId: $g['term1']->id,
        gradingComponentId: $g['hwComp']->id,
        sourceRef: 'hw_app_1',
        score: 40.0,
        maxScore: 40.0,
        actorId: $g['admin']->id,
        status: AssessmentScoreStatus::Approved,
    );

    $v1Rows = $engine->calculateClassSubjectResults(
        $g['class4A']->id, $g['subject']->id, $g['year1']->id, $g['term1']->id, $g['policy'], $g['admin']->id, commit: true
    );
    $v1 = SubjectResult::query()->findOrFail($v1Rows[0]['id']);

    // Submit and approve appeal adjusting exam score from 36 -> 54
    $appeal = $appealSvc->submit(
        studentId: $g['student']->id,
        subjectResultId: $v1->id,
        requestedByUserId: $g['studentUser']->id,
        reason: 'Question 4 was graded incorrectly',
        examScoreId: $examScore->id,
    );

    $appealSvc->decide(
        appeal: $appeal,
        decision: GradeAppealStatus::Approved,
        deciderUserId: $g['admin']->id,
        decisionNote: 'Verified Q4 answer key',
        adjustedScore: 54.0,
    );

    // 1. Append-only entry written to Phase 13 exam_grading_logs
    $log = ExamGradingLog::query()->where('exam_score_id', $examScore->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->action)->toBe('grade_appeal_approved')
        ->and((float) $log->old_score)->toBe(36.0)
        ->and((float) $log->new_score)->toBe(54.0);

    // 2. Old SubjectResult marked non-current & new v2 created with updated score (40 + 54 = 94)
    $v1->refresh();
    $v2 = SubjectResult::query()
        ->where('student_id', $g['student']->id)
        ->where('subject_id', $g['subject']->id)
        ->where('is_current', true)
        ->firstOrFail();

    expect($v1->is_current)->toBeFalse()
        ->and($v2->version)->toBe(2)
        ->and((float) $v2->final_score)->toBe(94.0);
});

test('Notifications respect can_receive_school_communications for published results, appeals, and academic documents', function (): void {
    Notification::fake();

    $g = seedResultsGraph();
    $engine = app(ResultCalculationEngine::class);
    $appealSvc = app(GradeAppealService::class);
    $pdfSvc = app(ReportCardPdfService::class);

    // Guardian 1: allowed to receive communications
    $allowedGuardianUser = User::factory()->create();
    $allowedGuardianUser->assignRole('Parent');
    $allowedGuardian = Guardian::query()->create([
        'user_id' => $allowedGuardianUser->id,
        'first_name_en' => 'Allowed',
        'last_name_en' => 'Parent',
        'primary_phone' => '01011111111',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $g['student']->id,
        'guardian_id' => $allowedGuardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_receive_school_communications' => true,
    ]);

    // Guardian 2: opted out of communications
    $blockedGuardianUser = User::factory()->create();
    $blockedGuardianUser->assignRole('Parent');
    $blockedGuardian = Guardian::query()->create([
        'user_id' => $blockedGuardianUser->id,
        'first_name_en' => 'Blocked',
        'last_name_en' => 'Parent',
        'primary_phone' => '01022222222',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $g['student']->id,
        'guardian_id' => $blockedGuardian->id,
        'relationship_type' => 'mother',
        'is_primary_contact' => false,
        'can_receive_school_communications' => false,
    ]);

    // 1. Publish Result -> ResultsPublishedNotification
    $result = SubjectResult::query()->create([
        'student_id' => $g['student']->id,
        'student_enrollment_id' => $g['enrollment']->id,
        'subject_id' => $g['subject']->id,
        'school_class_id' => $g['class4A']->id,
        'academic_year_id' => $g['year1']->id,
        'academic_term_id' => $g['term1']->id,
        'grading_policy_id' => $g['policy']->id,
        'policy_version' => 1,
        'version' => 1,
        'is_current' => true,
        'is_dirty' => false,
        'inputs_snapshot' => [],
        'outputs_snapshot' => [],
        'final_score' => '88.00',
        'max_score' => '100.00',
        'percentage' => '88.00',
        'grade_label' => 'A',
        'passed' => true,
        'status' => ResultStatus::Approved->value,
        'calculated_by' => $g['admin']->id,
    ]);
    $engine->publish('subject', $result->id, $g['admin']->id);

    Notification::assertSentTo($g['studentUser'], ResultsPublishedNotification::class);
    Notification::assertSentTo($allowedGuardianUser, ResultsPublishedNotification::class);
    Notification::assertNotSentTo($blockedGuardianUser, ResultsPublishedNotification::class);

    // 2. Decide Appeal -> GradeAppealDecidedNotification
    $appeal = $appealSvc->submit($g['student']->id, $result->id, $g['studentUser']->id, 'Check score');
    $appealSvc->decide($appeal, GradeAppealStatus::Rejected, $g['admin']->id, 'Confirmed accurate');

    Notification::assertSentTo($g['studentUser'], GradeAppealDecidedNotification::class);
    Notification::assertSentTo($allowedGuardianUser, GradeAppealDecidedNotification::class);
    Notification::assertNotSentTo($blockedGuardianUser, GradeAppealDecidedNotification::class);

    // 3. Issue Academic Document -> AcademicDocumentReadyNotification
    $template = ReportCardTemplate::query()->create([
        'branch_id' => $g['branch']->id,
        'name_en' => 'Term Card',
        'name_ar' => 'شهادة',
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'version' => 1,
        'layout_config' => [],
        'is_default' => true,
        'is_active' => true,
    ]);
    $pdfSvc->issueDocument($g['student']->id, $g['year1']->id, $g['term1']->id, $template, $g['admin']->id);

    Notification::assertSentTo($g['studentUser'], AcademicDocumentReadyNotification::class);
    Notification::assertSentTo($allowedGuardianUser, AcademicDocumentReadyNotification::class);
    Notification::assertNotSentTo($blockedGuardianUser, AcademicDocumentReadyNotification::class);
});

test('Strict RBAC & IDOR checks enforce role boundaries on Results endpoints', function (): void {
    $g = seedResultsGraph();

    $floorSupervisor = User::factory()->create();
    $floorSupervisor->assignRole('Floor Supervisor');

    $template = ReportCardTemplate::query()->create([
        'branch_id' => $g['branch']->id,
        'name_en' => 'RBAC Template',
        'name_ar' => 'قالب',
        'document_type' => AcademicDocumentType::TermReportCard->value,
        'version' => 1,
        'layout_config' => [],
        'is_default' => true,
        'is_active' => true,
    ]);

    // Floor Supervisor has NO results.view -> 403
    $this->actingAs($floorSupervisor)->get('/results')->assertForbidden();
    $this->actingAs($floorSupervisor)->get('/results/promotion-wizard')->assertForbidden();

    // Teacher can view /results, but cannot access promotion wizard, template designer, or publish/calculate
    $this->actingAs($g['teacher'])->get('/results')->assertOk();
    $this->actingAs($g['teacher'])->get('/results/promotion-wizard')->assertForbidden();
    $this->actingAs($g['teacher'])->get("/results/templates/{$template->id}/designer")->assertForbidden();
    $this->actingAs($g['teacher'])->post('/results/calculate', [])->assertForbidden();

    // Student can view /results, but cannot enter scores, calculate, issue documents, or access promotion wizard
    $this->actingAs($g['studentUser'])->get('/results')->assertOk();
    $this->actingAs($g['studentUser'])->post('/results/scores/manual', [])->assertForbidden();
    $this->actingAs($g['studentUser'])->post('/results/documents/issue', [])->assertForbidden();
    $this->actingAs($g['studentUser'])->get('/results/promotion-wizard')->assertForbidden();

    // Admin has full access
    $this->actingAs($g['admin'])->get('/results')->assertOk();
    $this->actingAs($g['admin'])->get('/results/promotion-wizard')->assertOk();
    $this->actingAs($g['admin'])->get("/results/templates/{$template->id}/designer")->assertOk();
    $this->actingAs($g['admin'])->get("/results/students/{$g['student']->id}/academic-history")->assertOk();
});
