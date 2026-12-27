<?php

declare(strict_types=1);

use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('grants School Administrator full access to /students/trash, /admin/users/trash, and /audit-logs with zero 403', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $this->actingAs($admin)->get('/students/trash')->assertOk()->assertInertia(fn ($p) => $p->component('students/trash'));
    $this->actingAs($admin)->get('/admin/users/trash')->assertOk()->assertInertia(fn ($p) => $p->component('admin/users/trash'));
    $this->actingAs($admin)->get('/audit-logs')->assertOk()->assertInertia(fn ($p) => $p->component('admin/audit-logs'));
    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('admin/users/index')
            ->where('can.view_trash', true)
        );
});

it('filters Staff Directory by has_account and activates a Staff system account with OTP, role & direct extra permissions', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $branch = Branch::query()->firstOrFail();

    // Seed an employee without a system account
    $unlinkedStaff = StaffProfile::query()->create([
        'employee_number' => 'EMP-NO-ACC-01',
        'branch_id' => $branch->id,
        'first_name' => 'Hossam',
        'last_name' => 'Kamal',
        'first_name_en' => 'Hossam',
        'last_name_en' => 'Kamal',
        'first_name_ar' => 'حسام',
        'last_name_ar' => 'كمال',
        'job_title_en' => 'Campus Security Lead',
        'job_title_ar' => 'مسؤول أمن المدرسة',
        'staff_type' => 'administrative',
        'hire_date' => '2026-09-01',
        'status' => 'active',
        'user_id' => null,
    ]);

    // 1. Staff Directory filters accurately by without_account vs with_account
    $this->actingAs($admin)
        ->get('/staff?has_account=without_account')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->where('staff.data', fn ($rows) => collect($rows)->contains('employee_number', 'EMP-NO-ACC-01')
                && collect($rows)->every(fn ($r) => $r['user_id'] === null))
        );

    $this->actingAs($admin)
        ->get('/staff?has_account=with_account')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->where('staff.data', fn ($rows) => ! collect($rows)->contains('employee_number', 'EMP-NO-ACC-01')
                && collect($rows)->every(fn ($r) => $r['user_id'] !== null))
        );

    // 2. Activate System Account with OTP (must_change_password = true) + custom_other role + direct extra permission
    $this->actingAs($admin)
        ->post("/staff/{$unlinkedStaff->id}/create-account", [
            'username' => 'hossam.security',
            'email' => 'hossam@school.local',
            'preferred_locale' => 'ar',
            'password' => 'TempPass#2026',
            'must_change_password' => true,
            'roles' => ['custom_other'],
            'direct_permissions' => ['students.view'],
        ])
        ->assertRedirect();

    $unlinkedStaff->refresh();
    expect($unlinkedStaff->user_id)->not->toBeNull();

    $createdUser = User::query()->findOrFail($unlinkedStaff->user_id);
    expect($createdUser->must_change_password)->toBeTrue()
        ->and($createdUser->hasRole('custom_other'))->toBeTrue()
        ->and($createdUser->can('students.view'))->toBeTrue()
        ->and($createdUser->can('finance.view'))->toBeFalse();
});

it('enforces standalone direct permissions with custom_other role and extra direct permissions on top of a functional role', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    // Verify seeded custom_other role exists with zero default permissions
    $otherRole = Role::query()->where('name', 'custom_other')->firstOrFail();
    expect($otherRole->permissions()->count())->toBe(0);

    // 1. Standalone custom_other user granted ONLY audit_logs.view
    $customUser = User::factory()->create(['status' => AccountStatus::Active, 'must_change_password' => false]);
    $this->actingAs($admin)
        ->put("/admin/users/{$customUser->id}/roles", [
            'roles' => ['custom_other'],
            'direct_permissions' => ['audit_logs.view'],
        ])
        ->assertRedirect();

    $customUser->refresh();
    $this->actingAs($customUser)->get('/audit-logs')->assertOk();
    $this->actingAs($customUser)->get('/students/trash')->assertForbidden();

    // 2. Functional role (Accountant) + extra direct permission (students.trash.view)
    $accountant = User::query()->where('email', 'accountant@school.local')->firstOrFail();
    $this->actingAs($admin)
        ->put("/admin/users/{$accountant->id}/roles", [
            'roles' => ['Accountant'],
            'direct_permissions' => ['students.trash.view'],
        ])
        ->assertRedirect();

    $accountant->refresh();
    $this->actingAs($accountant)->get('/students/trash')->assertOk();
    $this->actingAs($accountant)->get('/users/trash')->assertForbidden();
});

it('updates Staff status explicitly and records updated_by and system_audit_logs', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();
    $staff = StaffProfile::query()->where('employee_number', 'EMP-2026-001')->firstOrFail();

    $this->actingAs($admin)
        ->patch("/staff/{$staff->id}/status", [
            'status' => 'suspended',
            'reason' => 'Administrative review',
        ])
        ->assertRedirect();

    $staff->refresh();
    expect($staff->updated_by)->toBe($admin->id)
        ->and(SystemAuditLog::query()->where('auditable_id', $staff->id)->where('action', 'updated')->exists())->toBeTrue();
});
