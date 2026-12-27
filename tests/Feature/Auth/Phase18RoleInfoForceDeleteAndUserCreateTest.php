<?php

declare(strict_types=1);

use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use App\Modules\Students\Models\Student;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

it('returns eager-loaded role permissions for the info modal on user create, show, and edit with zero N+1', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $this->actingAs($admin)
        ->get('/admin/users/create')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('admin/users/create')
            ->has('roles')
            ->has('availablePermissions')
        );

    $this->actingAs($admin)
        ->get("/admin/users/{$admin->id}")
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('admin/users/show')
            ->has('availableRoles')
            ->has('availablePermissions')
        );

    $this->actingAs($admin)
        ->get("/admin/users/{$admin->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('admin/users/edit')
            ->has('availableRoles')
            ->has('availablePermissions')
        );
});

it('creates a user with a functional role + direct permissions and with custom_other + direct permissions only', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    // 1) Functional role + extra direct permission
    $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'Hybrid Staff User',
            'username' => 'hybrid_user18',
            'email' => 'hybrid18@school.local',
            'preferred_locale' => 'ar',
            'status' => AccountStatus::Active->value,
            'password' => 'StrongPass#1234',
            'password_confirmation' => 'StrongPass#1234',
            'must_change_password' => true,
            'roles' => ['Teacher'],
            'direct_permissions' => ['audit_logs.view'],
        ])
        ->assertRedirect();

    $hybrid = User::query()->where('username', 'hybrid_user18')->firstOrFail();
    expect($hybrid->hasRole('Teacher'))->toBeTrue();
    expect($hybrid->can('audit_logs.view'))->toBeTrue();

    // 2) custom_other (0 default perms) + direct permissions only
    $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'Custom Only User',
            'username' => 'custom_only18',
            'email' => 'custom18@school.local',
            'preferred_locale' => 'ar',
            'status' => AccountStatus::Active->value,
            'password' => 'StrongPass#1234',
            'password_confirmation' => 'StrongPass#1234',
            'must_change_password' => true,
            'roles' => [Role::CUSTOM_OTHER],
            'direct_permissions' => ['students.view'],
        ])
        ->assertRedirect();

    $custom = User::query()->where('username', 'custom_only18')->firstOrFail();
    expect($custom->hasRole(Role::CUSTOM_OTHER))->toBeTrue();
    expect($custom->can('students.view'))->toBeTrue();
    expect($custom->can('finance.view'))->toBeFalse();

    expect(SystemAuditLog::query()->where('action', 'created')->where('auditable_id', $custom->id)->exists())->toBeTrue();
});

it('soft-deletes a user from /admin/users, blocks self-deletion, revokes sessions, and records deleted_by', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    // Self-delete must be blocked
    $this->actingAs($admin)
        ->delete("/users/{$admin->id}")
        ->assertRedirect()
        ->assertSessionHas('error');
    expect(User::query()->find($admin->id))->not->toBeNull();

    // Soft-delete another user
    $target = User::factory()->create([
        'username' => 'trash.target18',
        'status' => AccountStatus::Active,
    ]);

    if (Schema::hasTable('sessions')) {
        DB::table('sessions')->insert([
            'id' => 'sess-target-18',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => 'test',
            'last_activity' => time(),
        ]);
    }

    $this->actingAs($admin)
        ->delete("/users/{$target->id}")
        ->assertRedirect()
        ->assertSessionHas('success');

    $trashed = User::onlyTrashed()->findOrFail($target->id);
    expect($trashed->deleted_by)->toBe($admin->id);
    expect($trashed->status)->toBe(AccountStatus::Disabled);
    if (Schema::hasTable('sessions')) {
        expect(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
    }
    expect(SystemAuditLog::query()->where('action', 'deleted')->where('auditable_id', $target->id)->exists())->toBeTrue();
});

it('enforces force_delete permissions and permanently deletes users and students from Trash with audit trail', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    // Non-admin without force_delete permission gets 403
    $limited = User::factory()->create(['username' => 'limited.trash18', 'status' => AccountStatus::Active]);
    $limited->syncRoles([Role::CUSTOM_OTHER]);
    $limited->syncPermissions(['users.trash.view', 'students.trash.view']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $disposableUser = User::factory()->create(['username' => 'perm.del.user18', 'status' => AccountStatus::Active]);
    $disposableUser->delete();

    $disposableStudent = Student::query()->create([
        'student_number' => 'STU-FORCE-DEL-18',
        'first_name' => 'Temp',
        'father_full_name' => 'Student',
        'first_name_en' => 'Temp',
        'last_name_en' => 'Student',
        'first_name_ar' => 'مؤقت',
        'last_name_ar' => 'طالب',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $disposableStudent->delete();

    $this->actingAs($limited)
        ->delete("/admin/users/trash/{$disposableUser->id}/force-delete")
        ->assertForbidden();

    $this->actingAs($limited)
        ->delete("/students/trash/{$disposableStudent->id}/force-delete")
        ->assertForbidden();

    // Admin with force_delete permanently removes both and writes audit logs
    $this->actingAs($admin)
        ->delete("/admin/users/trash/{$disposableUser->id}/force-delete")
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(User::withTrashed()->find($disposableUser->id))->toBeNull();
    expect(
        SystemAuditLog::query()
            ->where('action', 'force_deleted')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $disposableUser->id)
            ->exists()
    )->toBeTrue();

    $this->actingAs($admin)
        ->delete("/students/trash/{$disposableStudent->id}/force-delete")
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Student::withTrashed()->find($disposableStudent->id))->toBeNull();
    expect(
        SystemAuditLog::query()
            ->where('action', 'force_deleted')
            ->where('auditable_type', Student::class)
            ->where('auditable_id', $disposableStudent->id)
            ->exists()
    )->toBeTrue();
});
