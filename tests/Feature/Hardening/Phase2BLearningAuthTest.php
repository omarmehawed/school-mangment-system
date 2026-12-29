<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Services\TeachingScopeResolver;
use App\Modules\Examinations\Enums\QuestionDifficulty;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\LearningResource;
use App\Modules\Learning\Models\Question;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;

/**
 * Phase 2B (LR-1, LR-2): Teacher -> TeachingAssignment -> Subject -> Class -> AcademicYear -> Branch
 * authorization for Learning Resources and Question Bank.
 */
it('blocks a teacher from managing resources or questions for subjects they do not teach, and reflects new assignments immediately', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');

    $school = SchoolProfile::query()->create(['name_en' => 'LR School', 'name_ar' => 'مدرسة', 'code' => 'LR-SCH']);
    $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'LR-BR', 'is_default' => true]);
    $pastYear = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2025-2026', 'name_ar' => '٢٠٢٥', 'code' => 'LR-Y1', 'start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'is_current' => false]);
    $currentYear = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'LR-Y2', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);

    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'LR-STG']);
    $grade4 = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 4', 'name_ar' => 'رابع', 'code' => 'LR-G4']);
    $classPast = SchoolClass::query()->create(['academic_year_id' => $pastYear->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade4->id, 'name_en' => '4A Past', 'name_ar' => '٤أ', 'code' => 'LR-4AP', 'section_name' => 'A']);
    $classCurrent = SchoolClass::query()->create(['academic_year_id' => $currentYear->id, 'branch_id' => $branch->id, 'grade_level_id' => $grade4->id, 'name_en' => '4A Now', 'name_ar' => '٤أ', 'code' => 'LR-4AC', 'section_name' => 'A']);

    $english = Subject::query()->create(['name_en' => 'English', 'name_ar' => 'إنجليزي', 'code' => 'LR-ENG']);
    $math = Subject::query()->create(['name_en' => 'Math', 'name_ar' => 'رياضيات', 'code' => 'LR-MTH']);

    $teacherUser = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $teacherUser->assignRole('Teacher');

    $supervisorUser = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $supervisorUser->assignRole('Academic Supervisor');

    $staff = StaffProfile::query()->create([
        'employee_number' => 'EMP-LR-1', 'user_id' => $teacherUser->id, 'branch_id' => $branch->id,
        'first_name' => 'Mohamed', 'last_name' => 'Teacher', 'first_name_en' => 'Mohamed', 'last_name_en' => 'Teacher',
        'first_name_ar' => 'محمد', 'last_name_ar' => 'معلم', 'staff_type' => StaffType::cases()[0], 'hire_date' => '2024-09-01', 'status' => 'active',
    ]);
    $teacherProfile = TeacherProfile::query()->create([
        'staff_profile_id' => $staff->id, 'teacher_code' => 'TCH-LR-1', 'profile_status' => 'active',
    ]);

    // Assigned to English in CURRENT year, and Math ONLY in PAST year.
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id, 'subject_id' => $english->id,
        'school_class_id' => $classCurrent->id, 'academic_year_id' => $currentYear->id,
        'effective_from' => '2026-09-01', 'is_active' => true, 'status' => 'active',
    ]);
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id, 'subject_id' => $math->id,
        'school_class_id' => $classPast->id, 'academic_year_id' => $pastYear->id,
        'effective_from' => '2025-09-01', 'is_active' => true, 'status' => 'active',
    ]);

    $resolver = app(TeachingScopeResolver::class);
    expect($resolver->canTeach($teacherUser, $english->id))->toBeTrue();
    expect($resolver->canTeach($teacherUser, $math->id))->toBeFalse(); // Past year does NOT grant access!

    // Teacher CANNOT create a Math resource or Question Bank item -> 403.
    $this->actingAs($teacherUser)
        ->post(route('learning.resources.store'), [
            'title' => 'Unauthorized Math Link',
            'subject_id' => $math->id,
            'type' => 'external_link',
            'external_url' => 'https://example.com/math',
        ])
        ->assertForbidden();

    $this->actingAs($teacherUser)
        ->post(route('examinations.question-bank.store'), [
            'subject_id' => $math->id,
            'type' => QuestionType::ShortAnswer->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'text' => 'What is 2+2?',
            'default_points' => 5,
        ])
        ->assertForbidden();

    // Another teacher's Math resource & question cannot be archived, downloaded, or previewed -> 403.
    Storage::disk('local')->put('private/learning/resources/math.pdf', 'pdf-bytes');
    $mathResource = LearningResource::query()->create([
        'owner_id' => $supervisorUser->id, 'subject_id' => $math->id, 'title' => 'Math Sheet',
        'type' => 'file', 'disk' => 'local', 'disk_path' => 'private/learning/resources/math.pdf',
        'original_name' => 'math.pdf', 'status' => 'active',
    ]);
    $mathQuestion = Question::query()->create([
        'subject_id' => $math->id, 'type' => QuestionType::ShortAnswer, 'difficulty' => QuestionDifficulty::Easy,
        'text' => '2+2', 'default_points' => 2, 'status' => 'active', 'created_by' => $supervisorUser->id,
    ]);

    $this->actingAs($teacherUser)->post(route('learning.resources.archive', $mathResource))->assertForbidden();
    $this->actingAs($teacherUser)->get(route('learning.resources.download', $mathResource))->assertForbidden();
    $this->actingAs($teacherUser)->get(route('examinations.question-bank.preview', $mathQuestion))->assertForbidden();
    $this->actingAs($teacherUser)->post(route('examinations.question-bank.archive', $mathQuestion))->assertForbidden();

    // Academic Supervisor (has learning_content.author_all) CAN preview & archive Math question.
    $this->actingAs($supervisorUser)->get(route('examinations.question-bank.preview', $mathQuestion))->assertOk();

    // Adding a current-year Math assignment grants access IMMEDIATELY (not cached).
    TeachingAssignment::query()->create([
        'teacher_profile_id' => $teacherProfile->id, 'subject_id' => $math->id,
        'school_class_id' => $classCurrent->id, 'academic_year_id' => $currentYear->id,
        'effective_from' => '2026-09-01', 'is_active' => true, 'status' => 'active',
    ]);

    expect($resolver->canTeach($teacherUser, $math->id))->toBeTrue();
    $this->actingAs($teacherUser)->get(route('examinations.question-bank.preview', $mathQuestion))->assertOk();
});
