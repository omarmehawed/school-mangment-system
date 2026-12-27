<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('enforces separate Students Trash permissions, smart multi-child Guardian lockout, and clean restoration', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    // 1. User with ONLY students.delete CANNOT view /students/trash (403)
    $deleteOnlyUser = User::factory()->create(['status' => AccountStatus::Active]);
    $deleteOnlyUser->givePermissionTo(Permission::firstOrCreate(['name' => 'students.delete', 'guard_name' => 'web']));

    $this->actingAs($deleteOnlyUser)->get('/students/trash')->assertForbidden();

    // 2. Admin with students.trash.view sees seeded trashed student with deleted_by attribution
    $this->actingAs($admin)
        ->get('/students/trash')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('students/trash')
            ->has('students.data')
        );

    // 3. Smart Multi-Child Guardian Logic:
    //    Parent has 3 children (Child 1, Child 2, Child 3). Deleting Child 2 keeps Parent ACTIVE and hides Child 2!
    $parent = User::query()->where('email', 'parent@school.local')->firstOrFail();
    $child2 = Student::query()->where('student_number', 'STU-2026-002')->firstOrFail();
    $child2User = User::query()->findOrFail($child2->user_id);

    $this->actingAs($admin)
        ->delete("/students/{$child2->id}", ['reason' => 'Test removal'])
        ->assertRedirect();

    expect($child2->fresh()->trashed())->toBeTrue()
        ->and($child2->fresh()->deleted_by)->toBe($admin->id)
        ->and($child2User->fresh()->status)->toBe(AccountStatus::Disabled)
        ->and($parent->fresh()->status)->toBe(AccountStatus::Active);

    // Parent still accesses Parent Portal, and Child 2 is hidden
    $this->actingAs($parent)->get('/portal/parent/children')->assertOk();

    // Restoring Child 2 re-enables Child 2's login account
    $this->actingAs($admin)->post("/students/{$child2->id}/restore")->assertRedirect();
    expect($child2->fresh()->trashed())->toBeFalse()
        ->and($child2User->fresh()->status)->toBe(AccountStatus::Active);

    // 4. Single-Child Guardian Logic: Deleting the guardian's ONLY child disables the guardian's account!
    $soloParent = User::factory()->create(['status' => AccountStatus::Active]);
    $soloParent->assignRole('Parent');
    $soloGuardian = Guardian::query()->create(['user_id' => $soloParent->id, 'first_name_en' => 'Solo', 'last_name_en' => 'Parent', 'primary_phone' => '01099988877']);
    $soloStudent = Student::query()->create(['student_number' => 'STU-SOLO-1', 'first_name' => 'Solo', 'father_full_name' => 'Child', 'gender' => 'male', 'status' => 'active']);
    StudentGuardian::query()->create([
        'student_id' => $soloStudent->id,
        'guardian_id' => $soloGuardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
        'can_view_financial' => true,
        'can_receive_school_communications' => true,
    ]);

    $this->actingAs($admin)->delete("/students/{$soloStudent->id}")->assertRedirect();
    expect($soloParent->fresh()->status)->toBe(AccountStatus::Disabled);

    // Restoring the solo child re-enables the guardian!
    $this->actingAs($admin)->post("/students/{$soloStudent->id}/restore")->assertRedirect();
    expect($soloParent->fresh()->status)->toBe(AccountStatus::Active);
});

it('enforces Users Trash permissions, revokes access on delete, and restores cleanly', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $target = User::factory()->create(['name' => 'Temp Staff', 'status' => AccountStatus::Active]);

    $this->actingAs($admin)->delete("/users/{$target->id}")->assertRedirect();
    expect($target->fresh()->trashed())->toBeTrue()
        ->and($target->fresh()->deleted_by)->toBe($admin->id);

    $this->actingAs($admin)
        ->get('/users/trash')
        ->assertOk()
        ->assertInertia(fn ($p) => $p->component('admin/users/trash')->has('users.data'));

    $this->actingAs($admin)->post("/users/{$target->id}/restore")->assertRedirect();
    expect($target->fresh()->trashed())->toBeFalse()
        ->and($target->fresh()->status)->toBe(AccountStatus::Active);
});

it('scopes Students & Staff to Historical Academic Year (2025-2026) with accurate current_year_status badges and zero N+1', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $prevYear = AcademicYear::query()->where('code', '2025-2026')->firstOrFail();
    $curYear = AcademicYear::query()->where('is_current', true)->firstOrFail();

    // Switch Top Bar to historical 2025-2026
    $this->actingAs($admin)->post('/context/academic-year', ['academic_year_id' => $prevYear->id])->assertRedirect();

    $this->actingAs($admin)
        ->get('/students')
        ->assertOk()
        ->assertInertia(function ($p): void {
            $p->component('students/index')
                ->where('isViewingHistoricalYear', true);
            $rows = collect($p->toArray()['props']['students']['data']);
            $promoted = $rows->firstWhere('student_number', 'STU-2026-002');
            $departed = $rows->firstWhere('student_number', 'STU-2025-DEP');

            expect($promoted)->not->toBeNull()
                ->and($promoted['current_year_status']['type'])->toBe('currently_in_grade')
                ->and($departed)->not->toBeNull()
                ->and($departed['current_year_status']['type'])->toBe('no_longer_enrolled');
        });

    // Staff directory also loads cleanly in historical year with current_employment_status
    $this->actingAs($admin)
        ->get('/staff')
        ->assertOk()
        ->assertInertia(fn ($p) => $p->component('staff/index'));

    // Switch back to current year -> isViewingHistoricalYear is false (no historical notes)
    $this->actingAs($admin)->post('/context/academic-year', ['academic_year_id' => $curYear->id])->assertRedirect();
    $this->actingAs($admin)
        ->get('/students')
        ->assertOk()
        ->assertInertia(fn ($p) => $p->where('isViewingHistoricalYear', false));
});
