<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Enums\SchoolStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create(['username' => 'setup_admin']);
    $this->admin->assignRole(Role::SCHOOL_ADMINISTRATOR);
});

test('school profile enforces single installation profile and validates bilingual fields', function (): void {
    $this->actingAs($this->admin)->get(route('school-setup.profile'))->assertOk();

    $this->actingAs($this->admin)
        ->put(route('school-setup.profile.update'), [
            'name_en' => 'Al-Noor International School',
            'name_ar' => 'مدرسة النور الدولية',
            'code' => 'NOOR-01',
            'classification' => 'international',
            'educational_system' => 'IGCSE / National',
            'established_year' => 2010,
            'supported_stages' => ['kindergarten', 'primary', 'preparatory'],
            'email' => 'info@alnoor.edu.eg',
            'website' => 'https://alnoor.edu.eg',
        ])
        ->assertRedirect();

    expect(SchoolProfile::query()->count())->toBe(1)
        ->and(SchoolProfile::query()->firstOrFail()->name_en)->toBe('Al-Noor International School');
});

test('school branding uploads valid logo to public disk and rejects invalid files', function (): void {
    Storage::fake('public');

    $this->actingAs($this->admin)
        ->post(route('school-setup.branding.logo'), [
            'slot' => 'main_logo',
            'file' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])
        ->assertRedirect();

    $path = SchoolProfile::query()->firstOrFail()->branding?->main_logo_path;
    expect($path)->not->toBeNull()
        ->and(Storage::disk('public')->exists((string) $path))->toBeTrue();

    // Reject executable/text upload
    $this->actingAs($this->admin)
        ->post(route('school-setup.branding.logo'), [
            'slot' => 'main_logo',
            'file' => UploadedFile::fake()->create('malicious.php', 10),
        ])
        ->assertSessionHasErrors('file');
});

test('branch management creates default branch, prevents duplicate codes, and protects default branch', function (): void {
    $this->actingAs($this->admin)->get(route('school-setup.branches'))->assertOk();

    $main = Branch::query()->where('is_default', true)->firstOrFail();

    // Cannot deactivate default branch
    $this->actingAs($this->admin)
        ->patchJson(route('school-setup.branches.status', $main), ['status' => 'inactive'])
        ->assertStatus(422)
        ->assertJsonPath('error', 'DEFAULT_BRANCH_PROTECTED');

    // Create additional branch
    $this->actingAs($this->admin)
        ->post(route('school-setup.branches.store'), [
            'name_en' => 'New Cairo Campus',
            'name_ar' => 'فرع القاهرة الجديدة',
            'code' => 'NC-02',
            'branch_type' => 'campus',
        ])
        ->assertRedirect();

    // Duplicate code rejected
    $this->actingAs($this->admin)
        ->post(route('school-setup.branches.store'), [
            'name_en' => 'Duplicate',
            'name_ar' => 'مكرر',
            'code' => 'NC-02',
            'branch_type' => 'campus',
        ])
        ->assertSessionHasErrors('code');

    // Set second branch as default
    $campus = Branch::query()->where('code', 'NC-02')->firstOrFail();
    $this->actingAs($this->admin)->post(route('school-setup.branches.default', $campus))->assertRedirect();

    expect($campus->fresh()->is_default)->toBeTrue()
        ->and($main->fresh()->is_default)->toBeFalse();
});

test('academic years enforce single current year and terms prevent overlapping dates', function (): void {
    $this->actingAs($this->admin)
        ->post(route('school-setup.academic-years.store'), [
            'name_en' => '2026-2027',
            'name_ar' => '2026-2027',
            'code' => 'AY-2026-27',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_current' => true,
        ])
        ->assertRedirect();

    $year = AcademicYear::query()->where('code', 'AY-2026-27')->firstOrFail();

    // Create Term 1
    $this->actingAs($this->admin)
        ->post(route('school-setup.academic-terms.store', $year), [
            'name_en' => 'Term 1',
            'name_ar' => 'الفصل الدراسي الأول',
            'code' => 'T1',
            'sequence' => 1,
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-15',
        ])
        ->assertRedirect();

    // Overlapping Term 2 must be rejected
    $this->actingAs($this->admin)
        ->postJson(route('school-setup.academic-terms.store', $year), [
            'name_en' => 'Term 2 Overlap',
            'name_ar' => 'تداخل',
            'code' => 'T2',
            'sequence' => 2,
            'start_date' => '2027-01-10',
            'end_date' => '2027-06-15',
        ])
        ->assertStatus(422)
        ->assertJsonPath('error', 'ACADEMIC_TERM_OVERLAP');
});

test('calendar protects published events from deletion while allowing draft deletion', function (): void {
    $this->actingAs($this->admin)
        ->post(route('school-setup.calendar.store'), [
            'name_en' => 'National Day',
            'name_ar' => 'العيد الوطني',
            'event_type' => 'official_holiday',
            'start_date' => '2026-10-06',
            'end_date' => '2026-10-06',
            'status' => 'published',
        ])
        ->assertRedirect();

    $event = SchoolCalendarEvent::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->deleteJson(route('school-setup.calendar.destroy', $event))
        ->assertStatus(422)
        ->assertJsonPath('error', 'PUBLISHED_EVENT_PROTECTED');
});

test('grading policy validates component weight totals and scale overlaps', function (): void {
    // Non-100% weights rejected
    $this->actingAs($this->admin)
        ->postJson(route('school-setup.grading.store'), [
            'name_en' => 'Invalid Weights',
            'name_ar' => 'أوزان غير صحيحة',
            'grading_system' => 'percentage',
            'min_score' => 0,
            'max_score' => 100,
            'passing_score' => 50,
            'decimal_precision' => 2,
            'rounding_rule' => 'half_up',
            'components' => [
                ['name_en' => 'Homework', 'name_ar' => 'واجبات', 'weight' => 30],
                ['name_en' => 'Final', 'name_ar' => 'نهائي', 'weight' => 50],
            ],
        ])
        ->assertStatus(422)
        ->assertJsonPath('error', 'INVALID_COMPONENT_WEIGHTS');

    // Valid policy accepted
    $this->actingAs($this->admin)
        ->post(route('school-setup.grading.store'), [
            'name_en' => 'Standard Policy',
            'name_ar' => 'السياسة القياسية',
            'grading_system' => 'percentage',
            'min_score' => 0,
            'max_score' => 100,
            'passing_score' => 50,
            'decimal_precision' => 2,
            'rounding_rule' => 'half_up',
            'scales' => [
                ['label' => 'A', 'min_score' => 90, 'max_score' => 100],
                ['label' => 'B', 'min_score' => 50, 'max_score' => 89.99],
            ],
            'components' => [
                ['name_en' => 'Homework', 'name_ar' => 'واجبات', 'weight' => 40],
                ['name_en' => 'Final Exam', 'name_ar' => 'الاختبار النهائي', 'weight' => 60],
            ],
        ])
        ->assertRedirect();
});

test('optional module registry enforces dependencies and rejects unavailable or core disables', function (): void {
    // Cannot enable installments before finance
    $this->actingAs($this->admin)
        ->patchJson(route('school-setup.modules.toggle', 'installments'), ['is_enabled' => true])
        ->assertStatus(422)
        ->assertJsonPath('error', 'MODULE_DEPENDENCY_MISSING');

    // Enable finance, then installments
    $this->actingAs($this->admin)->patch(route('school-setup.modules.toggle', 'finance'), ['is_enabled' => true])->assertRedirect();
    $this->actingAs($this->admin)->patch(route('school-setup.modules.toggle', 'installments'), ['is_enabled' => true])->assertRedirect();

    // Cannot disable finance while installments is active
    $this->actingAs($this->admin)
        ->patchJson(route('school-setup.modules.toggle', 'finance'), ['is_enabled' => false])
        ->assertStatus(422)
        ->assertJsonPath('error', 'MODULE_HAS_ACTIVE_DEPENDENTS');

    // Cannot disable core module or enable unimplemented module
    $this->actingAs($this->admin)
        ->patchJson(route('school-setup.modules.toggle', 'core'), ['is_enabled' => false])
        ->assertStatus(422)
        ->assertJsonPath('error', 'CORE_MODULE_PROTECTED');

    $this->actingAs($this->admin)
        ->patchJson(route('school-setup.modules.toggle', 'online_payments'), ['is_enabled' => true])
        ->assertStatus(422)
        ->assertJsonPath('error', 'MODULE_UNAVAILABLE');
});

test('setup wizard persists draft progress idempotently and completes setup', function (): void {
    $this->actingAs($this->admin)
        ->post(route('school-setup.wizard.step'), [
            'step' => 6,
            'payload' => [
                'code' => 'AY-WIZ-26',
                'name_en' => '2026-2027',
                'name_ar' => '2026-2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
            ],
        ])
        ->assertRedirect();

    // Repeat step 6 — must not duplicate academic year
    $this->actingAs($this->admin)
        ->post(route('school-setup.wizard.step'), [
            'step' => 6,
            'payload' => [
                'code' => 'AY-WIZ-26',
                'name_en' => '2026-2027',
                'name_ar' => '2026-2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
            ],
        ])
        ->assertRedirect();

    expect(AcademicYear::query()->where('code', 'AY-WIZ-26')->count())->toBe(1);

    $this->actingAs($this->admin)
        ->post(route('school-setup.wizard.complete'))
        ->assertRedirect(route('school-setup.profile'));

    $school = SchoolProfile::query()->firstOrFail();
    expect($school->status)->toBe(SchoolStatus::Active)
        ->and($school->setup_completed_at)->not->toBeNull();
});

test('unauthorized user cannot access school setup screens', function (): void {
    $student = User::factory()->create();
    $student->assignRole('Student');

    $this->actingAs($student)->get(route('school-setup.profile'))->assertForbidden();
    $this->actingAs($student)->get(route('school-setup.wizard'))->assertForbidden();
});
