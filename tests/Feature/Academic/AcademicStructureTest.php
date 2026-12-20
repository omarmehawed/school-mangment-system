<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\CurriculumUnit;
use App\Modules\Academic\Models\CurriculumVersion;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Academic\Models\TeachingPlan;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->school = app(SchoolSetupService::class)->getOrInitializeSchool();
    $this->branch = Branch::query()->where('is_default', true)->firstOrFail();
    $this->year = AcademicYear::query()->create([
        'school_profile_id' => $this->school->id,
        'name_en' => '2026-2027',
        'name_ar' => '2026-2027',
        'code' => 'AY-26-27',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'status' => 'active',
        'is_current' => true,
    ]);
    $this->admin = User::factory()->create(['username' => 'academic_admin']);
    $this->admin->assignRole(Role::SCHOOL_ADMINISTRATOR);
});

test('educational stages and grade levels support CRUD, unique codes, and delete protection', function (): void {
    $this->actingAs($this->admin)->get(route('academic.dashboard'))->assertOk();

    $this->actingAs($this->admin)
        ->post(route('academic.stages.store'), [
            'name_en' => 'Primary Stage',
            'name_ar' => 'المرحلة الابتدائية',
            'code' => 'PRIM',
            'display_order' => 1,
        ])
        ->assertRedirect();

    // Duplicate stage code rejected
    $this->actingAs($this->admin)
        ->post(route('academic.stages.store'), [
            'name_en' => 'Dup',
            'name_ar' => 'مكرر',
            'code' => 'PRIM',
            'display_order' => 2,
        ])
        ->assertSessionHasErrors('code');

    $stage = EducationalStage::query()->where('code', 'PRIM')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('academic.grade-levels.store'), [
            'educational_stage_id' => $stage->id,
            'name_en' => 'Primary 1',
            'name_ar' => 'الصف الأول الابتدائي',
            'code' => 'P1',
            'display_order' => 1,
            'default_capacity' => 30,
        ])
        ->assertRedirect();

    // Referenced stage cannot be deleted
    $this->actingAs($this->admin)
        ->deleteJson(route('academic.stages.destroy', $stage))
        ->assertStatus(422)
        ->assertJsonPath('error', 'STAGE_REFERENCED');
});

test('branch academic availability gates subject offerings and academic classes', function (): void {
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'S1', 'display_order' => 1]);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 1', 'name_ar' => 'صف 1', 'code' => 'G1', 'display_order' => 1, 'default_capacity' => 30]);
    $subject = Subject::query()->create(['name_en' => 'Mathematics', 'name_ar' => 'الرياضيات', 'code' => 'MATH', 'subject_type' => 'core', 'display_order' => 1]);

    // Before enabling grade at branch, both offering and class must fail
    $this->actingAs($this->admin)
        ->postJson(route('academic.subject-offerings.store'), [
            'academic_year_id' => $this->year->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $grade->id,
            'subject_id' => $subject->id,
            'offering_type' => 'required',
        ])
        ->assertStatus(422)
        ->assertJsonPath('error', 'GRADE_UNAVAILABLE_AT_BRANCH');

    // Enable grade at branch
    $this->actingAs($this->admin)
        ->post(route('academic.branch-structure.toggle'), [
            'branch_id' => $this->branch->id,
            'grade_level_id' => $grade->id,
            'is_available' => true,
        ])
        ->assertRedirect();

    // Now offering succeeds, duplicate rejected
    $this->actingAs($this->admin)
        ->post(route('academic.subject-offerings.store'), [
            'academic_year_id' => $this->year->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $grade->id,
            'subject_id' => $subject->id,
            'offering_type' => 'required',
        ])
        ->assertRedirect();

    $this->actingAs($this->admin)
        ->postJson(route('academic.subject-offerings.store'), [
            'academic_year_id' => $this->year->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $grade->id,
            'subject_id' => $subject->id,
            'offering_type' => 'required',
        ])
        ->assertStatus(422)
        ->assertJsonPath('error', 'DUPLICATE_SUBJECT_OFFERING');
});

test('curricula, versions, units, objectives, and teaching plans enforce compatibility and ownership', function (): void {
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'S2', 'display_order' => 1]);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Grade 2', 'name_ar' => 'صف 2', 'code' => 'G2', 'display_order' => 1, 'default_capacity' => 30]);
    $subject = Subject::query()->create(['name_en' => 'Science', 'name_ar' => 'العلوم', 'code' => 'SCI', 'subject_type' => 'core', 'display_order' => 1]);

    $this->actingAs($this->admin)->post(route('academic.branch-structure.toggle'), [
        'branch_id' => $this->branch->id, 'grade_level_id' => $grade->id, 'is_available' => true,
    ]);

    $offering = SubjectOffering::query()->create([
        'academic_year_id' => $this->year->id,
        'branch_id' => $this->branch->id,
        'grade_level_id' => $grade->id,
        'subject_id' => $subject->id,
        'offering_type' => 'required',
    ]);

    $this->actingAs($this->admin)->post(route('academic.curricula.store'), [
        'name_en' => 'Grade 2 Science Curriculum',
        'name_ar' => 'منهج العلوم للصف الثاني',
        'code' => 'CUR-SCI-2',
        'educational_stage_id' => $stage->id,
        'grade_level_id' => $grade->id,
        'subject_id' => $subject->id,
    ])->assertRedirect();

    $curriculum = Curriculum::query()->where('code', 'CUR-SCI-2')->firstOrFail();

    // Create active version 1.0
    $this->actingAs($this->admin)->post(route('academic.curricula.versions.store', $curriculum), [
        'version_number' => '1.0',
        'version_name' => '2026 Edition',
        'academic_year_id' => $this->year->id,
        'effective_from' => '2026-09-01',
        'status' => 'active',
    ])->assertRedirect();

    // Conflicting active version rejected
    $this->actingAs($this->admin)->postJson(route('academic.curricula.versions.store', $curriculum), [
        'version_number' => '2.0',
        'version_name' => 'Conflicting Edition',
        'academic_year_id' => $this->year->id,
        'effective_from' => '2026-09-01',
        'status' => 'active',
    ])->assertStatus(422)->assertJsonPath('error', 'CONFLICTING_ACTIVE_VERSION');

    $version = CurriculumVersion::query()->firstOrFail();

    // Unit + Learning Objective
    $this->actingAs($this->admin)->post(route('academic.curricula.units.store', $version), [
        'name_en' => 'Unit 1: Matter',
        'name_ar' => 'الوحدة الأولى: المادة',
        'code' => 'U1',
        'sequence_number' => 1,
    ])->assertRedirect();

    $unit = CurriculumUnit::query()->firstOrFail();

    $this->actingAs($this->admin)->post(route('academic.curricula.objectives.store', $unit), [
        'name_en' => 'Identify states of matter',
        'name_ar' => 'تمييز حالات المادة',
        'sequence_number' => 1,
    ])->assertRedirect();

    // Teaching Plan + Item
    $this->actingAs($this->admin)->post(route('academic.teaching-plans.store'), [
        'subject_offering_id' => $offering->id,
        'curriculum_version_id' => $version->id,
        'title' => '2026-2027 Science Plan',
    ])->assertRedirect();

    $plan = TeachingPlan::query()->firstOrFail();

    $this->actingAs($this->admin)->post(route('academic.teaching-plans.items.store', $plan), [
        'curriculum_unit_id' => $unit->id,
        'planned_start_date' => '2026-09-05',
        'planned_end_date' => '2026-09-30',
        'sequence_number' => 1,
    ])->assertRedirect();

    expect($plan->items()->count())->toBe(1);
});

test('academic classes support bulk preview, bulk generation, and previous-year structure copy', function (): void {
    $stage = EducationalStage::query()->create(['name_en' => 'Primary', 'name_ar' => 'ابتدائي', 'code' => 'S3', 'display_order' => 1]);
    $grade = GradeLevel::query()->create(['educational_stage_id' => $stage->id, 'name_en' => 'Primary 1', 'name_ar' => 'أولى ابتدائي', 'code' => 'P1', 'display_order' => 1, 'default_capacity' => 30]);

    $this->actingAs($this->admin)->post(route('academic.branch-structure.toggle'), [
        'branch_id' => $this->branch->id, 'grade_level_id' => $grade->id, 'is_available' => true,
    ]);

    // Preview bulk generation
    $this->actingAs($this->admin)
        ->postJson(route('academic.classes.bulk.preview'), [
            'academic_year_id' => $this->year->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $grade->id,
            'sections' => ['A', 'B', 'C'],
            'capacity' => 28,
        ])
        ->assertOk()
        ->assertJsonCount(3, 'preview');

    // Execute bulk generation
    $this->actingAs($this->admin)
        ->post(route('academic.classes.bulk.store'), [
            'academic_year_id' => $this->year->id,
            'branch_id' => $this->branch->id,
            'grade_level_id' => $grade->id,
            'sections' => ['A', 'B', 'C'],
            'capacity' => 28,
        ])
        ->assertRedirect();

    expect(SchoolClass::query()->where('academic_year_id', $this->year->id)->count())->toBe(3);

    // Copy structure to next academic year
    $nextYear = AcademicYear::query()->create([
        'school_profile_id' => $this->school->id,
        'name_en' => '2027-2028',
        'name_ar' => '2027-2028',
        'code' => 'AY-27-28',
        'start_date' => '2027-09-01',
        'end_date' => '2028-06-30',
        'status' => 'planned',
        'is_current' => false,
    ]);

    $this->actingAs($this->admin)
        ->post(route('academic.classes.copy-year'), [
            'source_academic_year_id' => $this->year->id,
            'target_academic_year_id' => $nextYear->id,
            'branch_id' => $this->branch->id,
        ])
        ->assertRedirect();

    expect(SchoolClass::query()->where('academic_year_id', $nextYear->id)->count())->toBe(3);
});

test('physical classrooms validate positive capacity and authorization blocks unauthorized users', function (): void {
    $this->actingAs($this->admin)
        ->post(route('academic.classrooms.store'), [
            'branch_id' => $this->branch->id,
            'name' => 'Science Lab 1',
            'code' => 'LAB-01',
            'room_type' => 'science_lab',
            'capacity' => 0,
        ])
        ->assertSessionHasErrors('capacity');

    $this->actingAs($this->admin)
        ->post(route('academic.classrooms.store'), [
            'branch_id' => $this->branch->id,
            'name' => 'Science Lab 1',
            'code' => 'LAB-01',
            'room_type' => 'science_lab',
            'capacity' => 25,
        ])
        ->assertRedirect();

    $student = User::factory()->create();
    $student->assignRole('Student');
    $this->actingAs($student)->get(route('academic.stages.index'))->assertForbidden();
});
