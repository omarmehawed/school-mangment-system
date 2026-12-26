<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function setupPhase7Student(): array
{
    $profile = SchoolProfile::query()->create(['name_en' => 'Al-Noor Academy', 'name_ar' => 'أكاديمية النور', 'code' => 'NOOR']);
    $branch = Branch::query()->create([
        'school_profile_id' => $profile->id,
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'code' => 'MAIN',
        'status' => 'active',
        'is_default' => true,
    ]);

    $admin = User::factory()->create(['name' => 'Omar Al-Admin']);
    $adminRole = Role::findOrCreate('School Administrator', 'web');
    $adminRole->forceFill(['scope' => 'school_wide'])->save();
    foreach (['students.view', 'students.update', 'students.profile.view', 'students.profile.edit'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $adminRole->givePermissionTo($perm);
    }
    $admin->assignRole($adminRole);

    $student = Student::query()->create([
        'student_number' => 'STU-2026-002',
        'first_name' => 'Mariam',
        'father_full_name' => 'Tarek Mansour',
        'date_of_birth' => now()->subYears(16)->toDateString(), // 16 yrs old -> legal ID age
        'gender' => 'female',
        'status' => StudentStatus::Active,
        'created_by' => $admin->id,
        'updated_by' => $admin->id,
    ]);

    $guardian = Guardian::query()->create([
        'first_name_en' => 'Tarek',
        'last_name_en' => 'Mansour',
        'primary_phone' => '01055555555',
    ]);
    StudentGuardian::query()->create([
        'student_id' => $student->id,
        'guardian_id' => $guardian->id,
        'relationship_type' => 'father',
        'is_primary_contact' => true,
    ]);

    StudentFinancialAccount::query()->create([
        'student_id' => $student->id,
        'branch_id' => $branch->id,
        'account_number' => 'FIN-ACC-999',
        'currency_code' => 'EGP',
        'balance' => '5000.00',
        'total_charged' => '5000.00',
        'total_discounted' => '0.00',
        'total_paid' => '0.00',
        'total_refunded' => '0.00',
        'unallocated_credit' => '0.00',
        'status' => 'active',
    ]);

    return compact('admin', 'branch', 'student');
}

test('Student Profile renders full display name, legal-age ID flag, and audit attribution after edits', function () {
    $ctx = setupPhase7Student();

    $page = $this->actingAs($ctx['admin'])
        ->get("/students/{$ctx['student']->id}")
        ->assertOk()
        ->viewData('page');

    $studentProp = $page['props']['student'];
    expect($studentProp['display_name_en'])->toBe('Mariam Tarek Mansour');
    expect($studentProp['is_legal_id_age'])->toBeTrue();
    expect($studentProp['audit_attribution']['created_by']['name'])->toBe('Omar Al-Admin');
    expect($page['props']['financeData'])->not->toBeNull();
    expect($page['props']['financeData']['account']['balance'])->toBe('5000.00');

    // Edit student info and confirm updated_by attribution updates cleanly
    $editor = User::factory()->create(['name' => 'Nadia Registrar']);
    $editorRole = Role::findOrCreate('School Administrator', 'web');
    $editor->assignRole($editorRole);

    $this->actingAs($editor)
        ->put("/students/{$ctx['student']->id}", [
            'first_name_en' => 'Mariam',
            'last_name_en' => 'Mansour',
            'primary_phone' => '01099998888',
        ])
        ->assertRedirect();

    $afterPage = $this->actingAs($editor)
        ->get("/students/{$ctx['student']->id}")
        ->assertOk()
        ->viewData('page');

    expect($afterPage['props']['student']['audit_attribution']['updated_by']['name'])->toBe('Nadia Registrar');
});

test('Academic-only user receives ZERO Finance, Guardians, or Documents payload and gets 403 on edit', function () {
    $ctx = setupPhase7Student();

    $academicUser = User::factory()->create(['name' => 'Academic Only']);
    $academicRole = Role::findOrCreate('Academic Viewer Test', 'web');
    foreach (['students.view', 'students.profile.view', 'students.academic.view'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $academicRole->givePermissionTo($perm);
    }
    $academicUser->assignRole($academicRole);
    $academicRole->forceFill(['scope' => 'school_wide'])->save();

    $page = $this->actingAs($academicUser)
        ->get("/students/{$ctx['student']->id}")
        ->assertOk()
        ->viewData('page');

    // Strict No Data Leakage assertions
    expect($page['props']['can']['academic_view'])->toBeTrue();
    expect($page['props']['can']['finance_view'])->toBeFalse();
    expect($page['props']['can']['documents_view'])->toBeFalse();
    expect($page['props']['can']['guardians_view'])->toBeFalse();
    expect($page['props']['financeData'])->toBeNull();
    expect($page['props']['student']['guardian_links'])->toBe([]);
    expect($page['props']['student']['documents'])->toBe([]);
    expect($page['props']['kpis']['fee_balance'])->toBeNull();

    // Unauthorized edit attempt is rejected with 403
    $this->actingAs($academicUser)
        ->put("/students/{$ctx['student']->id}", [
            'first_name_en' => 'Hacked',
        ])
        ->assertForbidden();
});
