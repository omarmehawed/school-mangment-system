<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Models\Role;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Services\HomeworkGradingService;
use App\Modules\Learning\Services\HomeworkService;
use App\Modules\Learning\Services\LearningSpaceSyncService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function setupSecurityLearningFixture(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create(['name_en' => 'Sec School', 'name_ar' => 'مدرسة الأمن', 'code' => 'SEC']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'M1', 'status' => 'active', 'is_default' => true]);
    $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '2026-2027', 'code' => 'AY26', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'P1', 'display_order' => 1, 'status' => 'active']);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 5', 'name_ar' => 'الصف الخامس', 'code' => 'G5', 'display_order' => 1, 'status' => 'active']);
    $subject = Subject::query()->create(['name_en' => 'Science', 'name_ar' => 'العلوم', 'code' => 'SCI', 'status' => 'active']);

    $classA = SchoolClass::query()->create(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '5A', 'name_ar' => '5أ', 'section_name' => 'A', 'code' => '5A', 'capacity' => 30, 'status' => 'active']);
    $classB = SchoolClass::query()->create(['branch_id' => $branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name_en' => '5B', 'name_ar' => '5ب', 'section_name' => 'B', 'code' => '5B', 'capacity' => 30, 'status' => 'active']);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $teacherUser = User::factory()->create();
    $teacherUser->assignRole('Teacher');
    $staff = StaffProfile::query()->create(['user_id' => $teacherUser->id, 'branch_id' => $branch->id, 'employee_number' => 'EMP-SEC-1', 'staff_type' => 'teacher', 'hire_date' => '2026-09-01', 'first_name_en' => 'Mona', 'last_name_en' => 'Saeed', 'first_name_ar' => 'منى', 'last_name_ar' => 'سعيد', 'status' => 'active']);
    $teacher = TeacherProfile::query()->create(['staff_profile_id' => $staff->id]);

    TeachingAssignment::query()->create(['teacher_profile_id' => $teacher->id, 'subject_id' => $subject->id, 'school_class_id' => $classA->id, 'academic_year_id' => $year->id, 'is_active' => true, 'status' => 'active', 'effective_from' => '2026-09-01']);
    TeachingAssignment::query()->create(['teacher_profile_id' => $teacher->id, 'subject_id' => $subject->id, 'school_class_id' => $classB->id, 'academic_year_id' => $year->id, 'is_active' => true, 'status' => 'active', 'effective_from' => '2026-09-01']);

    app(LearningSpaceSyncService::class)->syncFromTeachingAssignments($year->id, $admin);
    $spaceA = LearningSpace::query()->where('school_class_id', $classA->id)->firstOrFail();
    $spaceB = LearningSpace::query()->where('school_class_id', $classB->id)->firstOrFail();

    $studentUserA = User::factory()->create();
    $studentUserA->assignRole('Student');
    $studentA = Student::query()->create(['user_id' => $studentUserA->id, 'student_number' => 'STU-SEC-A', 'first_name' => 'Kareem', 'father_full_name' => 'Nabil', 'gender' => 'male', 'status' => 'active']);
    StudentEnrollment::query()->create(['enrollment_number' => 'ENR-SEC-A', 'student_id' => $studentA->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'school_class_id' => $classA->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active']);

    $studentUserB = User::factory()->create();
    $studentUserB->assignRole('Student');
    $studentB = Student::query()->create(['user_id' => $studentUserB->id, 'student_number' => 'STU-SEC-B', 'first_name' => 'Hana', 'father_full_name' => 'Wael', 'gender' => 'female', 'status' => 'active']);
    StudentEnrollment::query()->create(['enrollment_number' => 'ENR-SEC-B', 'student_id' => $studentB->id, 'academic_year_id' => $year->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade->id, 'school_class_id' => $classB->id, 'start_date' => '2026-09-01', 'enrollment_date' => '2026-09-01', 'enrollment_status' => 'active']);

    $guardianUserA = User::factory()->create();
    $guardianUserA->assignRole('Parent');
    $guardianA = Guardian::query()->create(['user_id' => $guardianUserA->id, 'first_name_en' => 'Nabil', 'last_name_en' => 'Hassan', 'primary_phone' => '01011111111']);
    StudentGuardian::query()->create(['student_id' => $studentA->id, 'guardian_id' => $guardianA->id, 'relationship_type' => 'father', 'is_primary_contact' => true, 'can_receive_school_communications' => true]);

    return compact('year', 'subject', 'classA', 'classB', 'spaceA', 'spaceB', 'admin', 'teacherUser', 'studentUserA', 'studentA', 'studentUserB', 'studentB', 'guardianUserA');
}

test('correct answers and explanations never leak in student HTTP responses before grade release', function (): void {
    $ctx = setupSecurityLearningFixture();

    $q = Question::query()->create([
        'subject_id' => $ctx['subject']->id,
        'type' => QuestionType::TrueFalse,
        'text' => 'Water boils at 100C at sea level.',
        'default_points' => 4,
        'explanation' => 'SECRET_EXPLANATION_TEXT',
        'created_by' => $ctx['teacherUser']->id,
    ]);
    $optTrue = QuestionOption::query()->create(['question_id' => $q->id, 'text' => 'True', 'is_correct' => true, 'display_order' => 1]);
    QuestionOption::query()->create(['question_id' => $q->id, 'text' => 'False', 'is_correct' => false, 'display_order' => 2]);

    $hw = app(HomeworkService::class)->createForSpaces(
        [$ctx['spaceA']->id],
        [
            'title' => 'Science TF Quiz',
            'submission_type' => HomeworkSubmissionType::Objective->value,
            'max_score' => 4,
            'status' => HomeworkStatus::Published->value,
        ],
        $ctx['teacherUser'],
        [['question_id' => $q->id, 'points' => 4]],
    )['homework'][0];

    // Before release: student Inertia payload must NOT contain explanation or is_correct=true
    $resp = $this->actingAs($ctx['studentUserA'])->get('/student/learning')->assertOk();
    $body = $resp->getContent();
    expect($body)->not->toContain('SECRET_EXPLANATION_TEXT');

    // Submit True -> auto-graded to 4.00
    $grading = app(HomeworkGradingService::class);
    $sub = $grading->submitByStudent($hw, $ctx['studentA'], [
        'answers' => [['question_id' => $q->id, 'selected_option_id' => $optTrue->id]],
    ]);
    expect((float) $sub->auto_score)->toBe(4.0);

    // Score exceeding max_score is rejected
    expect(fn () => $grading->gradeSubmission($sub, $ctx['teacherUser'], 5.0, 'Too high', SubmissionStatus::Graded, false))
        ->toThrow(ValidationException::class);

    // After release: explanation is now allowed to appear
    $grading->gradeSubmission($sub, $ctx['teacherUser'], 4.0, 'Great', SubmissionStatus::Graded, true);
    $after = $this->actingAs($ctx['studentUserA'])->get('/student/learning')->assertOk();
    expect($after->getContent())->toContain('SECRET_EXPLANATION_TEXT');
});

test('students cannot access other students submissions, homework, or unpublished lessons by ID tampering', function (): void {
    $ctx = setupSecurityLearningFixture();

    $draftLesson = Lesson::query()->create([
        'learning_content_set_id' => $ctx['spaceA']->learning_content_set_id,
        'title' => 'SECRET_DRAFT_LESSON',
        'display_order' => 1,
    ]);
    LessonPublication::query()->create([
        'learning_space_id' => $ctx['spaceA']->id,
        'lesson_id' => $draftLesson->id,
        'status' => PublicationStatus::Draft,
    ]);

    // Unpublished lesson blocked by direct URL
    $this->actingAs($ctx['studentUserA'])->get("/student/learning/lessons/{$draftLesson->id}")->assertForbidden();

    // Draft homework blocked from submission
    $draftHw = Homework::query()->create([
        'learning_space_id' => $ctx['spaceA']->id,
        'school_class_id' => $ctx['classA']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'title' => 'SECRET_DRAFT_HW',
        'submission_type' => HomeworkSubmissionType::Text,
        'status' => HomeworkStatus::Draft,
    ]);
    $this->actingAs($ctx['studentUserA'])->post("/student/learning/homework/{$draftHw->id}/submit", ['text_answer' => 'test'])->assertSessionHasErrors('homework');

    // Published homework in Class A cannot be submitted by Student B (IDOR)
    $pubHw = Homework::query()->create([
        'learning_space_id' => $ctx['spaceA']->id,
        'school_class_id' => $ctx['classA']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'title' => 'Class A HW',
        'submission_type' => HomeworkSubmissionType::Mixed,
        'max_attempts' => 1,
        'status' => HomeworkStatus::Published,
    ]);
    $this->actingAs($ctx['studentUserB'])->post("/student/learning/homework/{$pubHw->id}/submit", ['text_answer' => 'hack'])->assertForbidden();

    // Student B cannot download Student A's submission file
    Storage::fake('local');
    $subA = app(HomeworkGradingService::class)->submitByStudent($pubHw, $ctx['studentA'], ['text_answer' => 'mine'], [UploadedFile::fake()->image('ans.jpg')]);
    $fileA = $subA->files()->firstOrFail();
    $this->actingAs($ctx['studentUserB'])->get("/learning/submission-files/{$fileA->id}/download")->assertForbidden();
});

test('guardian pages are read-only, hide unpublished content, and cannot access unlinked children', function (): void {
    $ctx = setupSecurityLearningFixture();

    $draftHw = Homework::query()->create([
        'learning_space_id' => $ctx['spaceA']->id,
        'school_class_id' => $ctx['classA']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'title' => 'UNPUBLISHED_GUARDIAN_HW',
        'submission_type' => HomeworkSubmissionType::Text,
        'status' => HomeworkStatus::Draft,
    ]);

    // Guardian requesting Student B's ID still only sees their own child (Student A) and no draft HW
    $resp = $this->actingAs($ctx['guardianUserA'])->get('/guardian/learning?student_id='.$ctx['studentB']->id)->assertOk();
    expect($resp->getContent())
        ->not->toContain('STU-SEC-B')
        ->not->toContain('UNPUBLISHED_GUARDIAN_HW');

    // Guardian cannot submit homework on behalf of student
    $this->actingAs($ctx['guardianUserA'])->post("/student/learning/homework/{$draftHw->id}/submit", ['text_answer' => 'parent'])->assertForbidden();
});

test('private learning resource files require authentication and download permission', function (): void {
    $ctx = setupSecurityLearningFixture();
    Storage::fake('local');
    Storage::disk('local')->put('private/learning/resources/secret.pdf', 'PDFDATA');

    $resource = LearningResource::query()->create([
        'owner_id' => $ctx['teacherUser']->id,
        'subject_id' => $ctx['subject']->id,
        'title' => 'Private Notes',
        'type' => 'file',
        'disk' => 'local',
        'disk_path' => 'private/learning/resources/secret.pdf',
        'original_name' => 'secret.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 7,
        'status' => 'active',
    ]);

    // Unauthenticated -> redirected to login
    $this->get("/learning/resources/{$resource->id}/download")->assertRedirect('/login');

    // User without learning_resources.download -> 403
    $noPermUser = User::factory()->create();
    $this->actingAs($noPermUser)->get("/learning/resources/{$resource->id}/download")->assertForbidden();

    // Authorized student -> 200 download
    $this->actingAs($ctx['studentUserA'])->get("/learning/resources/{$resource->id}/download")->assertOk();
});
