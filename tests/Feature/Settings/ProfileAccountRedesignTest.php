<?php

use App\Models\User;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Models\AuthenticationLog;
use App\Modules\Auth\Models\Role;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('authenticated user receives dynamic account summary and active sessions on profile page', function () {
    $role = Role::firstOrCreate(['name' => Role::SCHOOL_ADMINISTRATOR, 'guard_name' => 'web']);
    $user = User::factory()->create([
        'name' => 'Admin Test User',
        'email' => 'admin.profile.test@school.local',
        'password' => 'CurrentPass123!',
    ]);
    $user->assignRole($role);

    for ($i = 0; $i < 9; $i++) {
        AuthenticationLog::create([
            'user_id' => $user->id,
            'attempted_identifier' => $user->email,
            'event_type' => AuthEventType::LoginSucceeded,
            'result' => 'success',
            'ip_address' => '127.0.0.'.($i + 1),
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0.0.0',
            'created_at' => now()->subMinutes($i * 10),
        ]);
    }

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile')
            ->where('auth.account.full_name', 'Admin Test User')
            ->where('auth.account.email', 'admin.profile.test@school.local')
            ->where('auth.account.role_type', 'administrator')
            ->where('account.full_name', 'Admin Test User')
            ->has('sessions', 10)
        );
});

test('user can update password from profile security section', function () {
    $user = User::factory()->create([
        'password' => 'OldPassword123!',
    ]);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'OldPassword123!',
            'password' => 'NewSecurePass123!',
            'password_confirmation' => 'NewSecurePass123!',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    expect(Hash::check('NewSecurePass123!', $user->fresh()->password))->toBeTrue();
});
