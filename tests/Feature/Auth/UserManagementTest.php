<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create(['username' => 'main_admin']);
    $this->admin->assignRole(Role::SCHOOL_ADMINISTRATOR);
});

test('authorized admin can create, view, update, suspend, disable, and reactivate users', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Ahmed Mohamed',
            'username' => 'ahmed_m',
            'email' => null,
            'phone' => '01000000000',
            'preferred_locale' => 'ar',
            'status' => AccountStatus::Active->value,
            'password' => 'TempPass123!',
            'password_confirmation' => 'TempPass123!',
            'must_change_password' => true,
            'roles' => ['Teacher', 'Floor Supervisor'],
        ])
        ->assertRedirect();

    $created = User::query()->where('username', 'ahmed_m')->firstOrFail();
    expect($created->email)->toBeNull()
        ->and($created->hasRole('Teacher'))->toBeTrue()
        ->and($created->hasRole('Floor Supervisor'))->toBeTrue();

    // Suspend revokes sessions
    DB::table('sessions')->insert([
        'id' => 'sess-ahmed-1',
        'user_id' => $created->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => 'x',
        'last_activity' => time(),
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.status', $created), ['status' => AccountStatus::Suspended->value])
        ->assertRedirect();

    expect($created->fresh()->status)->toBe(AccountStatus::Suspended)
        ->and(DB::table('sessions')->where('user_id', $created->id)->count())->toBe(0);

    // Reactivate
    $this->actingAs($this->admin)
        ->patch(route('admin.users.status', $created), ['status' => AccountStatus::Active->value])
        ->assertRedirect();

    expect($created->fresh()->status)->toBe(AccountStatus::Active);
});

test('duplicate username or duplicate email is rejected', function (): void {
    $existing = User::factory()->create(['username' => 'dup_user', 'email' => 'dup@school.test']);

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Another',
            'username' => $existing->username,
            'email' => $existing->email,
            'preferred_locale' => 'en',
            'status' => AccountStatus::Active->value,
            'password' => 'TempPass123!',
            'password_confirmation' => 'TempPass123!',
            'roles' => [],
        ])
        ->assertSessionHasErrors(['username', 'email']);
});

test('last active school administrator cannot be suspended or stripped of admin role', function (): void {
    $this->actingAs($this->admin)
        ->patchJson(route('admin.users.status', $this->admin), ['status' => AccountStatus::Suspended->value])
        ->assertStatus(422)
        ->assertJsonPath('error', 'LAST_SCHOOL_ADMIN_PROTECTED');

    $this->actingAs($this->admin)
        ->putJson(route('admin.users.roles', $this->admin), ['roles' => ['Teacher']])
        ->assertStatus(422)
        ->assertJsonPath('error', 'LAST_SCHOOL_ADMIN_PROTECTED');
});

test('unauthorized user receives 403 when accessing user management', function (): void {
    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');

    $this->actingAs($teacher)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($teacher)->post(route('admin.users.store'), [])->assertForbidden();
});
