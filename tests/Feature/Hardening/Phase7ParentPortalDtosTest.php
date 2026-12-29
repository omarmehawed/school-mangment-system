<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('returns strict summary-only DTOs for parent homework (PP-1) and online exams (PP-2), isolates branches, and blocks child_id tampering', function (): void {
    $school = SchoolProfile::query()->create([
        'code' => 'SCH-P7',
        'name_en' => 'Phase 7 School',
        'name_ar' => 'مدرسة المرحلة 7',
    ]);

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'BR-P7A-'.uniqid(),
        'name_en' => 'Branch A',
        'name_ar' => 'فرع أ',
        'is_active' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'BR-P7B-'.uniqid(),
        'name_en' => 'Branch B',
        'name_ar' => 'فرع ب',
        'is_active' => true,
    ]);

    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'AY-P7-'.uniqid(),
        'name_en' => '2026/2027',
        'name_ar' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $stage = EducationalStage::query()->create([
        'code' => 'STG-P7-'.uniqid(),
        'name_en' => 'Primary',
        'name_ar' => 'ابتدائي',
    ]);

    $grade = GradeLevel::query()->create([
        'educational_stage_id' => $stage->id,
        'code' => 'G4-P7-'.uniqid(),
        'name_en' => 'Grade 4',
        'name_ar' => 'الصف الرابع',
        'sort_order' => 4,
    ]);

    $classA = SchoolClass::query()->create([
        'branch_id' => $branchA->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'code' => 'C4A-P7-'.uniqid(),
        'name_en' => '4A',
        'name_ar' => '4أ',
        'section_name' => 'A',
    ]);

    $subject = Subject::query()->create([
        'code' => 'ENG-P7-'.uniqid(),
        'name_en' => 'English',
        'name_ar' => 'اللغة الإنجليزية',
    ]);

    $parentUser = User::factory()->create();
    $parentUser->assignRole('Parent');

    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id,
        'first_name' => 'Parent',
        'last_name' => 'P7',
        'first_name_en' => 'Parent',
        'last_name_en' => 'P7',
        'first_name_ar' => 'ولي',
        'last_name_ar' => 'أمر',
        'email' => $parentUser->email,
        'primary_phone' => '01000000007',
    ]);

    $child = Student::query()->create([
        'student_number' => 'STU-P7-'.uniqid(),
        'first_name' => 'Laila',
        'last_name' => 'P7',
        'first_name_en' => 'Laila',
        'last_name_en' => 'P7',
        'first_name_ar' => 'ليلى',
        'last_name_ar' => 'تجريبي',
        'status' => 'active',
    ]);

    $otherChild = Student::query()->create([
        'student_number' => 'STU-OTHER-P7-'.uniqid(),
        'first_name' => 'Other',
        'last_name' => 'Child',
        'first_name_en' => 'Other',
        'last_name_en' => 'Child',
        'first_name_ar' => 'طالب',
        'last_name_ar' => 'آخر',
        'status' => 'active',
    ]);

    StudentGuardian::query()->create([
        'student_id' => $child->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'mother',
        'is_primary_contact' => true,
        'can_view_academic' => true,
        'can_view_financial' => true,
        'portal_access_blocked' => false,
    ]);

    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P7-'.uniqid(),
        'student_id' => $child->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA->id,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01',
        'start_date' => '2026-09-01',
    ]);

    $contentSet = LearningContentSet::query()->create([
        'subject_id' => $subject->id,
        'grade_level_id' => $grade->id,
        'academic_year_id' => $year->id,
        'title' => 'Grade 4 English Set',
        'status' => LearningSpaceStatus::Active,
    ]);

    $space = LearningSpace::query()->create([
        'learning_content_set_id' => $contentSet->id,
        'branch_id' => $branchA->id,
        'school_class_id' => $classA->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $year->id,
        'title' => '4A English Space',
    ]);

    Homework::query()->create([
        'learning_space_id' => $space->id,
        'school_class_id' => $classA->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $year->id,
        'title' => 'Grammar Worksheet 1',
        'instructions' => 'SECRET STUDENT INSTRUCTIONS THAT MUST NOT BE EXPOSED TO PARENT',
        'due_at' => now()->addDays(2),
        'max_score' => '20.00',
        'submission_type' => HomeworkSubmissionType::Text,
        'allow_late' => true,
        'status' => HomeworkStatus::Published,
        'published_at' => now()->subDay(),
    ]);

    $examType = ExamType::query()->create([
        'code' => 'ONL-P7-'.uniqid(),
        'name_en' => 'Quiz',
        'name_ar' => 'اختبار قصير',
    ]);

    // Branch A online exam (SHOULD appear)
    Exam::query()->create([
        'code' => 'EXM-P7A-'.uniqid(),
        'title' => 'Branch A Online Quiz',
        'academic_year_id' => $year->id,
        'branch_id' => $branchA->id,
        'grade_level_id' => $grade->id,
        'subject_id' => $subject->id,
        'exam_type_id' => $examType->id,
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::Scheduled,
        'max_score' => 50,
        'pass_score' => 25,
        'duration_minutes' => 30,
        'window_start_at' => now()->addDay(),
        'window_end_at' => now()->addDay()->addHours(2),
    ]);

    // Branch B online exam (MUST NOT leak to Branch A child)
    Exam::query()->create([
        'code' => 'EXM-P7B-'.uniqid(),
        'title' => 'Branch B Secret Online Quiz',
        'academic_year_id' => $year->id,
        'branch_id' => $branchB->id,
        'grade_level_id' => $grade->id,
        'subject_id' => $subject->id,
        'exam_type_id' => $examType->id,
        'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::Scheduled,
        'max_score' => 50,
        'pass_score' => 25,
        'duration_minutes' => 30,
        'window_start_at' => now()->addDay(),
        'window_end_at' => now()->addDay()->addHours(2),
    ]);

    // 1. PP-1: Parent Homework payload contains ONLY summary fields, never instructions/scores/feedback
    $this->actingAs($parentUser)
        ->get('/portal/parent/homework?child_id='.$child->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/homework')
            ->has('homework', 1)
            ->where('homework.0.title', 'Grammar Worksheet 1')
            ->where('homework.0.is_submitted', false)
            ->where('homework.0.is_past_due', false)
            ->where('homework.0.summary_status', 'pending')
            ->missing('homework.0.instructions')
            ->missing('homework.0.max_score')
            ->missing('homework.0.allow_late')
            ->missing('homework.0.earned_score')
            ->missing('homework.0.feedback')
            ->missing('homework.0.submitted_at')
        );

    // 2. PP-2: Parent Online Exams payload contains ONLY Branch A exam and status-only fields
    $this->actingAs($parentUser)
        ->get('/portal/parent/online-exams?child_id='.$child->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/online-exams')
            ->has('online_exams', 1)
            ->where('online_exams.0.title', 'Branch A Online Quiz')
            ->where('online_exams.0.attempt_status', 'not_started')
            ->missing('online_exams.0.score')
            ->missing('online_exams.0.max_score')
            ->missing('online_exams.0.pass_mark')
            ->missing('online_exams.0.questions')
            ->missing('online_exams.0.answers')
            ->missing('online_exams.0.submitted_at')
        );

    // 3. P0-7: Tampering child_id returns 403 on both routes
    $this->actingAs($parentUser)
        ->get('/portal/parent/homework?child_id='.$otherChild->id)
        ->assertForbidden();

    $this->actingAs($parentUser)
        ->get('/portal/parent/online-exams?child_id='.$otherChild->id)
        ->assertForbidden();
});
