<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examinations\Enums\ExamDeliveryMode;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Examinations\Models\ExamType;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Models\LearningContentSet;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('verifies SP-1..SP-7 Student Portal DTOs: deferred resources, published-only quiz results, and teacher cards without private email', function (): void {
    $school = SchoolProfile::query()->create(['code' => 'SCH-P10', 'name_en' => 'Phase 10 School', 'name_ar' => 'مدرسة 10']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'code' => 'BR-P10-'.uniqid(), 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'is_active' => true]);
    $year = AcademicYear::query()->create([
        'school_profile_id' => $school->id, 'code' => 'AY-P10-'.uniqid(),
        'name_en' => '2026/2027', 'name_ar' => '2026/2027',
        'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true,
    ]);
    $stage = EducationalStage::query()->create(['code' => 'STG-P10-'.uniqid(), 'name_en' => 'Primary', 'name_ar' => 'ابتدائي']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'code' => 'G4-P10-'.uniqid(), 'name_en' => 'Grade 4', 'name_ar' => 'رابع', 'sort_order' => 4]);
    $classA = SchoolClass::query()->create(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'code' => '4A-P10', 'name_en' => '4A', 'name_ar' => '4أ', 'section_name' => 'A']);

    $english = Subject::query()->create(['code' => 'ENG-P10-'.uniqid(), 'name_en' => 'English', 'name_ar' => 'إنجليزي']);
    $otherSubj = Subject::query()->create(['code' => 'ART-P10-'.uniqid(), 'name_en' => 'Art', 'name_ar' => 'رسم']);

    $studentUser = User::factory()->create();
    $studentUser->assignRole('Student');
    $student = Student::query()->create([
        'user_id' => $studentUser->id, 'student_number' => 'STU-P10-1',
        'first_name' => 'Omar', 'last_name' => 'Student',
        'first_name_en' => 'Omar', 'last_name_en' => 'Student',
        'first_name_ar' => 'عمر', 'last_name_ar' => 'طالب',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-P10-1', 'student_id' => $student->id,
        'academic_year_id' => $year->id, 'branch_id' => $branch->id,
        'grade_level_id' => $grade->id, 'school_class_id' => $classA->id,
        'enrollment_status' => EnrollmentStatus::Active,
        'enrollment_date' => '2026-09-01', 'start_date' => '2026-09-01',
    ]);

    // Teacher assigned to classA English with a private personal_email (MUST NOT leak!)
    $teacherUser = User::factory()->create();
    $teacherUser->assignRole('Teacher');
    $staff = StaffProfile::query()->create([
        'employee_number' => 'EMP-P10-1', 'user_id' => $teacherUser->id, 'branch_id' => $branch->id,
        'first_name' => 'Nadia', 'last_name' => 'Hassan',
        'first_name_en' => 'Nadia', 'last_name_en' => 'Hassan',
        'first_name_ar' => 'نادية', 'last_name_ar' => 'حسن',
        'personal_email' => 'private.nadia@example.com',
        'staff_type' => StaffType::cases()[0], 'hire_date' => '2024-09-01', 'status' => 'active',
    ]);
    $tp = TeacherProfile::query()->create(['staff_profile_id' => $staff->id, 'teacher_code' => 'TCH-P10-1', 'profile_status' => 'active']);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $tp->id, 'subject_id' => $english->id,
        'school_class_id' => $classA->id, 'academic_year_id' => $year->id,
        'effective_from' => '2026-09-01', 'is_active' => true, 'status' => 'active',
    ]);

    // Published lesson + resource vs Draft lesson + resource (SP-2)
    $set = LearningContentSet::query()->create([
        'subject_id' => $english->id, 'grade_level_id' => $grade->id, 'academic_year_id' => $year->id,
        'title' => 'G4 English', 'status' => LearningSpaceStatus::Active,
    ]);
    $space = LearningSpace::query()->create([
        'learning_content_set_id' => $set->id, 'branch_id' => $branch->id,
        'school_class_id' => $classA->id, 'subject_id' => $english->id, 'academic_year_id' => $year->id,
        'title' => '4A English', 'status' => 'active',
    ]);
    $pubLesson = Lesson::query()->create([
        'learning_content_set_id' => $set->id, 'learning_space_id' => $space->id,
        'subject_id' => $english->id, 'title' => 'Lesson 1 Published',
    ]);
    $draftLesson = Lesson::query()->create([
        'learning_content_set_id' => $set->id, 'learning_space_id' => $space->id,
        'subject_id' => $english->id, 'title' => 'Lesson 2 Draft',
    ]);
    LessonPublication::query()->create([
        'lesson_id' => $pubLesson->id, 'learning_space_id' => $space->id,
        'status' => PublicationStatus::Published, 'published_at' => now(),
    ]);
    LessonPublication::query()->create([
        'lesson_id' => $draftLesson->id, 'learning_space_id' => $space->id,
        'status' => PublicationStatus::Draft,
    ]);
    $pubRes = LearningResource::query()->create([
        'owner_id' => $teacherUser->id, 'subject_id' => $english->id,
        'title' => 'Grammar Guide Link', 'type' => 'external_link',
        'external_url' => 'https://example.com/grammar', 'status' => 'active',
    ]);
    $pubLesson->resources()->attach($pubRes->id);

    $draftRes = LearningResource::query()->create([
        'owner_id' => $teacherUser->id, 'subject_id' => $english->id,
        'title' => 'SECRET DRAFT RESOURCE', 'type' => 'external_link',
        'external_url' => 'https://example.com/secret', 'status' => 'active',
    ]);
    $draftLesson->resources()->attach($draftRes->id);

    // Quiz results: 1 published (SHOULD show) + 1 unpublished (MUST NOT show) (SP-6)
    $quizType = ExamType::query()->create(['code' => 'QUIZ-P10', 'name_en' => 'Quiz', 'name_ar' => 'اختبار قصير']);
    $pubQuiz = Exam::query()->create([
        'code' => 'QZ-PUB-1', 'title' => 'Published Quiz 1', 'academic_year_id' => $year->id,
        'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'subject_id' => $english->id,
        'exam_type_id' => $quizType->id, 'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::Completed, 'max_score' => 20, 'pass_score' => 10,
        'duration_minutes' => 20, 'published_at' => now(),
    ]);
    $unpubQuiz = Exam::query()->create([
        'code' => 'QZ-UNPUB-1', 'title' => 'Unpublished Quiz 2', 'academic_year_id' => $year->id,
        'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'subject_id' => $english->id,
        'exam_type_id' => $quizType->id, 'delivery_mode' => ExamDeliveryMode::Online,
        'status' => ExamLifecycleStatus::Completed, 'max_score' => 20, 'pass_score' => 10,
        'duration_minutes' => 20, 'published_at' => null,
    ]);
    ExamScore::query()->create(['exam_id' => $pubQuiz->id, 'student_id' => $student->id, 'raw_score' => 18, 'normalized_score' => 18, 'status' => ExamScoreStatus::Approved, 'graded_at' => now()]);
    ExamScore::query()->create(['exam_id' => $unpubQuiz->id, 'student_id' => $student->id, 'raw_score' => 15, 'normalized_score' => 15, 'status' => ExamScoreStatus::Approved, 'graded_at' => now()]);

    // 1. SP-1 & SP-2: Home page loads deferred recent_resources (published only!) and exam_timetable
    $this->actingAs($studentUser)
        ->get('/portal/student')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/home')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('recent_resources', 1)
                ->where('recent_resources.0.title', 'Grammar Guide Link')
                ->has('exam_timetable')
            )
        );

    // 2. SP-3 & SP-4: Enrolled subject accessible; non-enrolled subject returns 403
    $this->actingAs($studentUser)
        ->get('/portal/student/subjects/'.$english->id)
        ->assertOk();
    $this->actingAs($studentUser)
        ->get('/portal/student/subjects/'.$otherSubj->id)
        ->assertForbidden();

    // 3. SP-6: Results page returns ONLY published quiz results
    $this->actingAs($studentUser)
        ->get('/portal/student/results')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/results')
            ->has('quiz_results', 1)
            ->where('quiz_results.0.exam_title', 'Published Quiz 1')
        );

    // 4. SP-7: My Teachers never exposes private email or phone
    $this->actingAs($studentUser)
        ->get('/portal/student/teachers')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/student/teachers')
            ->has('teachers', 1)
            ->where('teachers.0.name_en', 'Nadia Hassan')
            ->missing('teachers.0.email')
            ->missing('teachers.0.phone')
        );
});
