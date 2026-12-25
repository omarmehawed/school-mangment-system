<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Attendance\Services\SidebarBadgeService;
use App\Modules\Auth\Models\Role;
use App\Modules\Learning\Enums\CompletionMarkState;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\HomeworkSubmissionType;
use App\Modules\Learning\Enums\LearningSpaceStatus;
use App\Modules\Learning\Enums\PublicationStatus;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Jobs\CloseExpiredHomeworkJob;
use App\Modules\Learning\Jobs\PublishScheduledLearningContentJob;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkGradingLog;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\LearningSetting;
use App\Modules\Learning\Models\LearningSpace;
use App\Modules\Learning\Models\LearningUnit;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonPublication;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Services\HomeworkGradingService;
use App\Modules\Learning\Services\HomeworkScoreSummaryService;
use App\Modules\Learning\Services\HomeworkService;
use App\Modules\Learning\Services\HtmlSanitizerService;
use App\Modules\Learning\Services\LearningNotificationService;
use App\Modules\Learning\Services\LearningProgressService;
use App\Modules\Learning\Services\LearningReportService;
use App\Modules\Learning\Services\LearningScopeService;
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
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function setupLearningContext(): array
{
    (new RolesAndPermissionsSeeder)->run();

    $school = SchoolProfile::query()->create([
        'name_en' => 'Al-Noor Academy',
        'name_ar' => 'أكاديمية النور',
        'code' => 'ALNOOR',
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

    $nextYear = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => '2027-2028',
        'name_ar' => '2027-2028',
        'code' => 'AY2728',
        'start_date' => '2027-09-01',
        'end_date' => '2028-06-30',
        'is_current' => false,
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

    $classA = SchoolClass::query()->create([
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

    $classB = SchoolClass::query()->create([
        'branch_id' => $branch->id,
        'academic_year_id' => $year->id,
        'grade_level_id' => $grade->id,
        'name_en' => 'Class 4B',
        'name_ar' => 'فصل 4ب',
        'section_name' => 'B',
        'code' => '4B',
        'capacity' => 30,
        'status' => 'active',
    ]);

    $subject = Subject::query()->create([
        'name_en' => 'Mathematics',
        'name_ar' => 'الرياضيات',
        'code' => 'MATH',
        'status' => 'active',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $teacherUser = User::factory()->create();
    $teacherUser->assignRole('Teacher');
    $staff = StaffProfile::query()->create([
        'user_id' => $teacherUser->id,
        'branch_id' => $branch->id,
        'employee_number' => 'EMP-100',
        'staff_type' => 'teacher',
        'hire_date' => '2026-09-01',
        'first_name_en' => 'Ahmed',
        'last_name_en' => 'Hassan',
        'first_name_ar' => 'أحمد',
        'last_name_ar' => 'حسن',
        'status' => 'active',
    ]);
    $teacher = TeacherProfile::query()->create([
        'staff_profile_id' => $staff->id,
    ]);

    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacher->id,
        'subject_id' => $subject->id,
        'school_class_id' => $classA->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacher->id,
        'subject_id' => $subject->id,
        'school_class_id' => $classB->id,
        'academic_year_id' => $year->id,
        'is_active' => true,
        'status' => 'active',
        'effective_from' => '2026-09-01',
    ]);

    $studentUserA = User::factory()->create();
    $studentUserA->assignRole('Student');
    $studentA = Student::query()->create([
        'user_id' => $studentUserA->id,
        'student_number' => 'STU-1001',
        'first_name' => 'Youssef',
        'father_full_name' => 'Ali Mansour',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $enrollmentA = StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-1001',
        'student_id' => $studentA->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classA->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $studentUserB = User::factory()->create();
    $studentUserB->assignRole('Student');
    $studentB = Student::query()->create([
        'user_id' => $studentUserB->id,
        'student_number' => 'STU-1002',
        'first_name' => 'Salma',
        'father_full_name' => 'Omar Zaki',
        'gender' => 'female',
        'status' => 'active',
    ]);
    StudentEnrollment::query()->create([
        'enrollment_number' => 'ENR-1002',
        'student_id' => $studentB->id,
        'academic_year_id' => $year->id,
        'branch_id' => $branch->id,
        'grade_level_id' => $grade->id,
        'school_class_id' => $classB->id,
        'start_date' => '2026-09-01',
        'enrollment_date' => '2026-09-01',
        'enrollment_status' => 'active',
    ]);

    $guardianUser = User::factory()->create();
    $guardianUser->assignRole('Parent');
    $guardian = Guardian::query()->create([
        'user_id' => $guardianUser->id,
        'first_name_en' => 'Ali',
        'last_name_en' => 'Mansour',
        'primary_phone' => '01000000001',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $studentA->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_receive_school_communications' => true,
    ]);

    return compact(
        'school', 'branch', 'year', 'nextYear', 'grade', 'classA', 'classB', 'subject',
        'admin', 'teacherUser', 'teacher', 'studentUserA', 'studentA', 'enrollmentA',
        'studentUserB', 'studentB', 'guardianUser', 'guardian'
    );
}

test('space sync derives unique spaces from teaching_assignments and enforces authoring vs delivery split', function (): void {
    $ctx = setupLearningContext();
    $sync = app(LearningSpaceSyncService::class);
    $scope = app(LearningScopeService::class);

    $created = $sync->syncFromTeachingAssignments($ctx['year']->id, $ctx['admin']);
    expect($created)->toBe(2);

    // Idempotent second run creates 0
    expect($sync->syncFromTeachingAssignments($ctx['year']->id, $ctx['admin']))->toBe(0);

    $spaceA = LearningSpace::query()->where('school_class_id', $ctx['classA']->id)->firstOrFail();
    $spaceB = LearningSpace::query()->where('school_class_id', $ctx['classB']->id)->firstOrFail();

    // Both classes share ONE authoring content set (subject + grade + year)
    expect($spaceA->learning_content_set_id)->toBe($spaceB->learning_content_set_id);

    // Assigned teacher can author content set; unassigned teacher cannot
    $unassignedTeacher = User::factory()->create();
    $unassignedTeacher->assignRole('Teacher');
    expect($scope->canAuthorContentSet($ctx['teacherUser'], $spaceA->contentSet))->toBeTrue();
    expect($scope->canAuthorContentSet($unassignedTeacher, $spaceA->contentSet))->toBeFalse();

    // Create ONE lesson in the shared content set; publish ONLY to Class A
    $lesson = Lesson::query()->create([
        'learning_content_set_id' => $spaceA->learning_content_set_id,
        'title' => 'Fractions Basics',
        'body' => '<p>Intro to fractions</p>',
        'display_order' => 1,
        'created_by' => $ctx['teacherUser']->id,
    ]);

    LessonPublication::query()->create([
        'learning_space_id' => $spaceA->id,
        'lesson_id' => $lesson->id,
        'status' => PublicationStatus::Published,
        'published_by' => $ctx['teacherUser']->id,
        'published_at' => now(),
    ]);

    // Student A can view lesson; Student B gets 403 even by direct URL
    $this->actingAs($ctx['studentUserA'])
        ->get("/student/learning/lessons/{$lesson->id}")
        ->assertOk();

    $this->actingAs($ctx['studentUserB'])
        ->get("/student/learning/lessons/{$lesson->id}")
        ->assertForbidden();

    // Student B cannot access Space A directly (IDOR guard)
    $this->actingAs($ctx['studentUserB'])
        ->get("/student/learning/spaces/{$spaceA->id}")
        ->assertForbidden();
});

test('html sanitizer strips XSS payloads and disallowed iframes while keeping safe formatting and YouTube embeds', function (): void {
    $sanitizer = app(HtmlSanitizerService::class);
    $dirty = '<p>Hello <strong>World</strong></p><script>alert(1)</script><img src="javascript:alert(2)" onerror="alert(3)" /><iframe src="https://evil.example/x"></iframe><iframe src="https://www.youtube.com/embed/abc123"></iframe>';

    $clean = $sanitizer->sanitize($dirty);
    expect($clean)->toContain('<strong>World</strong>')
        ->not->toContain('<script>')
        ->not->toContain('onerror')
        ->not->toContain('javascript:')
        ->not->toContain('evil.example')
        ->toContain('youtube.com/embed/abc123');
});

test('multi-class homework grouping, crowding warning, max_score lock, auto-grading, answer secrecy, and score summary', function (): void {
    $ctx = setupLearningContext();
    $sync = app(LearningSpaceSyncService::class);
    $sync->syncFromTeachingAssignments($ctx['year']->id, $ctx['admin']);

    $spaceA = LearningSpace::query()->where('school_class_id', $ctx['classA']->id)->firstOrFail();
    $spaceB = LearningSpace::query()->where('school_class_id', $ctx['classB']->id)->firstOrFail();

    $hwService = app(HomeworkService::class);
    $gradingService = app(HomeworkGradingService::class);
    $summaryService = app(HomeworkScoreSummaryService::class);

    // Create shared MCQ question
    $q = Question::query()->create([
        'subject_id' => $ctx['subject']->id,
        'type' => QuestionType::Mcq,
        'text' => 'What is 2 + 2?',
        'default_points' => 5,
        'explanation' => '2 plus 2 equals 4',
        'created_by' => $ctx['teacherUser']->id,
    ]);
    $optRight = QuestionOption::query()->create(['question_id' => $q->id, 'text' => '4', 'is_correct' => true, 'display_order' => 1]);
    QuestionOption::query()->create(['question_id' => $q->id, 'text' => '5', 'is_correct' => false, 'display_order' => 2]);

    // Multi-class homework creation shares homework_group_id
    $res = $hwService->createForSpaces(
        [$spaceA->id, $spaceB->id],
        [
            'title' => 'Quiz 1',
            'submission_type' => HomeworkSubmissionType::Objective->value,
            'max_score' => 5,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'status' => HomeworkStatus::Published->value,
        ],
        $ctx['teacherUser'],
        [['question_id' => $q->id, 'points' => 5]],
    );

    expect($res['homework'])->toHaveCount(2);
    $hwA = $res['homework'][0];
    $hwB = $res['homework'][1];
    expect($hwA->homework_group_id)->not->toBeNull()
        ->and($hwA->homework_group_id)->toBe($hwB->homework_group_id);

    // Before release, answers MUST NOT be revealed
    expect($gradingService->shouldRevealAnswers($hwA, null))->toBeFalse();

    // Student A submits objective answer -> auto-graded to 5.00
    Storage::fake('local');
    $sub = $gradingService->submitByStudent($hwA, $ctx['studentA'], [
        'answers' => [['question_id' => $q->id, 'selected_option_id' => $optRight->id]],
    ], [
        UploadedFile::fake()->image('page1.jpg'),
        UploadedFile::fake()->image('page2.jpg'),
    ]);

    expect($sub->attempt_number)->toBe(1)
        ->and((float) $sub->auto_score)->toBe(5.0)
        ->and($sub->files()->count())->toBe(2)
        ->and($sub->files()->pluck('display_order')->all())->toBe([1, 2]);

    // max_score change is blocked after submission exists
    expect(fn () => $hwService->updateHomework($hwA, ['max_score' => 10], $ctx['teacherUser']))
        ->toThrow(ValidationException::class);

    // Bulk group edit is blocked after submission exists
    expect(fn () => $hwService->bulkUpdateGroup((string) $hwA->homework_group_id, 'New Title', null))
        ->toThrow(ValidationException::class);

    // Manual grade + release creates append-only log and dispatches URGENT notification
    $gradingService->gradeSubmission($sub, $ctx['teacherUser'], 5.0, 'Excellent!', SubmissionStatus::Graded, true);
    expect(HomeworkGradingLog::query()->where('homework_submission_id', $sub->id)->count())->toBe(1);
    expect($gradingService->shouldRevealAnswers($hwA->fresh(), $sub->fresh()))->toBeTrue();

    // Urgent notification bypasses daily digest
    $urgentNotifs = DatabaseNotification::query()
        ->where('notifiable_id', $ctx['studentUserA']->id)
        ->get()
        ->filter(static fn (DatabaseNotification $n): bool => ($n->data['event_type'] ?? '') === 'grade_released' && ($n->data['is_urgent'] ?? false) === true);
    expect($urgentNotifs->count())->toBeGreaterThanOrEqual(1);

    // Book homework (no_submission) with null max_score -> excluded from score summary, counted in completion
    $bookRes = $hwService->createForSpaces([$spaceA->id], [
        'title' => 'Solve page 45',
        'submission_type' => HomeworkSubmissionType::NoSubmission->value,
        'max_score' => null,
        'due_at' => now()->addDays(2)->toDateTimeString(),
        'status' => HomeworkStatus::Published->value,
    ], $ctx['teacherUser']);
    $bookHw = $bookRes['homework'][0];
    $hwService->markCompletion($bookHw, $ctx['studentA'], CompletionMarkState::Done, $ctx['teacherUser']);

    // Crowding threshold check (threshold=2)
    LearningSetting::current()->update(['due_date_crowding_threshold' => 2]);
    $warnings = $hwService->checkDueDateCrowding([$spaceA->id], now()->addDays(2)->toDateTimeString());
    expect($warnings)->toHaveCount(1);

    // HomeworkScoreSummary contract check
    $summary = $summaryService->forStudentSubject($ctx['studentA']->id, $ctx['subject']->id, $ctx['classA']->id, $ctx['year']->id);
    expect($summary['earned_points'])->toBe(5.0)
        ->and($summary['max_points'])->toBe(5.0)
        ->and($summary['normalized_percentage'])->toBe(100.0)
        ->and($summary['assigned_count'])->toBe(2)
        ->and($summary['submitted_count'])->toBe(2)
        ->and($summary['completion_rate'])->toBe(100.0);
});

test('scheduled publishing, year-close archive, copy to new year without file duplication, digest notifications, and reports', function (): void {
    $ctx = setupLearningContext();
    $sync = app(LearningSpaceSyncService::class);
    $sync->syncFromTeachingAssignments($ctx['year']->id, $ctx['admin']);
    $spaceA = LearningSpace::query()->where('school_class_id', $ctx['classA']->id)->firstOrFail();

    $unit = LearningUnit::query()->create([
        'learning_content_set_id' => $spaceA->learning_content_set_id,
        'title' => 'Unit 1',
        'display_order' => 1,
    ]);
    $lesson = Lesson::query()->create([
        'learning_content_set_id' => $spaceA->learning_content_set_id,
        'learning_unit_id' => $unit->id,
        'title' => 'Scheduled Lesson',
        'display_order' => 1,
    ]);
    $resource = LearningResource::query()->create([
        'owner_id' => $ctx['teacherUser']->id,
        'subject_id' => $ctx['subject']->id,
        'title' => 'Worksheet PDF',
        'type' => 'external_link',
        'external_url' => 'https://example.com/sheet.pdf',
        'status' => 'active',
    ]);
    $lesson->resources()->sync([$resource->id => ['display_order' => 1]]);

    // Scheduled publication in the past -> job publishes idempotently
    LessonPublication::query()->create([
        'learning_space_id' => $spaceA->id,
        'lesson_id' => $lesson->id,
        'status' => PublicationStatus::Scheduled,
        'publish_at' => now()->subMinutes(5),
    ]);

    app(PublishScheduledLearningContentJob::class)->handle(app(HomeworkService::class), app(LearningNotificationService::class));
    expect(LessonPublication::query()->where('lesson_id', $lesson->id)->value('status'))->toBe(PublicationStatus::Published);

    // Daily digest groups multiple routine notifications into ONE unread digest per user per day
    $notifier = app(LearningNotificationService::class);
    $notifier->notifyUser($ctx['guardianUser'], 'lesson_published', 'L1', 'د1', 'B1', 'ب1', false);
    $notifier->notifyUser($ctx['guardianUser'], 'homework_published', 'H1', 'و1', 'B2', 'ب2', false);

    $digestCount = DatabaseNotification::query()
        ->where('notifiable_id', $ctx['guardianUser']->id)
        ->get()
        ->filter(static fn (DatabaseNotification $n): bool => (bool) ($n->data['is_digest'] ?? false))
        ->count();
    expect($digestCount)->toBe(1);

    // Progress tracking distinguishes viewed vs completed
    $progService = app(LearningProgressService::class);
    $progService->recordLessonView($ctx['studentA'], $lesson);
    $p1 = $progService->spaceProgressForStudent($spaceA, $ctx['studentA']);
    expect($p1['viewed_lessons'])->toBe(1)->and($p1['completed_lessons'])->toBe(0);

    $progService->markLessonCompleted($ctx['studentA'], $lesson, 'student');
    $p2 = $progService->spaceProgressForStudent($spaceA, $ctx['studentA']);
    expect($p2['completed_lessons'])->toBe(1);

    // Copy content set to next academic year without duplicating resources
    $beforeResources = LearningResource::query()->count();
    $copiedSet = $sync->copyContentSetToYear($spaceA->contentSet, $ctx['nextYear']->id, $ctx['admin']);
    expect($copiedSet->lessons()->count())->toBe(1)
        ->and(LearningResource::query()->count())->toBe($beforeResources)
        ->and($copiedSet->lessons()->first()->resources()->count())->toBe(1);

    // Year close archives old year spaces
    $sync->archiveForClosedYear($ctx['year']->id);
    expect($spaceA->fresh()->status)->toBe(LearningSpaceStatus::Archived);

    // CloseExpiredHomeworkJob closes expired homework when allow_late=false
    $expiredHw = Homework::query()->create([
        'learning_space_id' => $spaceA->id,
        'school_class_id' => $ctx['classA']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'title' => 'Expired HW',
        'due_at' => now()->subHour(),
        'allow_late' => false,
        'submission_type' => HomeworkSubmissionType::Text,
        'status' => HomeworkStatus::Published,
    ]);
    app(CloseExpiredHomeworkJob::class)->handle();
    expect($expiredHw->fresh()->status)->toBe(HomeworkStatus::Closed);

    // Guardian minimal read-only page works for linked child
    $this->actingAs($ctx['guardianUser'])
        ->get('/guardian/learning')
        ->assertOk();

    // All 6 reports paginate and export CSV cleanly
    $reports = app(LearningReportService::class);
    foreach (['homework_completion', 'pending_grading', 'late_submissions', 'lesson_completion', 'space_progress', 'teacher_publishing'] as $rt) {
        $exp = $reports->exportRows($rt, null);
        expect($exp)->toHaveKeys(['headers', 'rows']);
    }

    // Sidebar badges respect user permissions (guardian has no grading badge)
    $badgeService = app(SidebarBadgeService::class);
    expect($badgeService->forUser($ctx['guardianUser']))->not->toHaveKey('learning');
});
