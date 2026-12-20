<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Models\AuthenticationLog;
use App\Modules\Auth\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

test('users can authenticate with username even without an email address', function (): void {
    $user = User::factory()->withoutEmail()->create([
        'username' => 'student_ahmed',
        'password' => 'SecretPass123!',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'student_ahmed',
        'password' => 'SecretPass123!',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));

    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and(AuthenticationLog::query()->where('user_id', $user->id)->where('event_type', AuthEventType::LoginSucceeded)->exists())->toBeTrue();
});

test('suspended, disabled, archived, and pending activation accounts cannot authenticate', function (string $state): void {
    $user = User::factory()->{$state}()->create([
        'username' => "user_{$state}",
        'password' => 'SecretPass123!',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => "user_{$state}",
        'password' => 'SecretPass123!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');

    expect(AuthenticationLog::query()->where('user_id', $user->id)->where('event_type', AuthEventType::LoginBlockedStatus)->exists())->toBeTrue();
})->with(['suspended', 'disabled', 'archived', 'pendingActivation']);

test('public self-registration is disabled by default', function (): void {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Unauthorized',
        'email' => 'unauth@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();
});

test('user with must_change_password is redirected to force change password page and can update password', function (): void {
    $user = User::factory()->mustChangePassword()->create([
        'password' => 'TempPass123!',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('password.force-change'));

    $this->actingAs($user)
        ->put(route('password.force-change.update'), [
            'current_password' => 'TempPass123!',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])
        ->assertRedirect(route('dashboard'));

    $fresh = $user->fresh();
    expect($fresh->must_change_password)->toBeFalse()
        ->and(Hash::check('NewSecurePass456!', $fresh->password))->toBeTrue();
});

test('locale switcher updates session and authenticated user preferred locale', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('locale.update'), ['locale' => 'ar'])
        ->assertRedirect();

    expect($user->fresh()->preferred_locale->value)->toBe('ar');
});

test('school:admin:create creates initial school administrator and guards against accidental duplicates', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->artisan('school:admin:create', [
        '--name' => 'School Admin',
        '--username' => 'school_admin',
        '--email' => 'admin@school.test',
        '--locale' => 'ar',
    ])
        ->expectsQuestion('Password', 'StrongAdminPass123!')
        ->expectsQuestion('Confirm password', 'StrongAdminPass123!')
        ->assertSuccessful();

    $admin = User::query()->where('username', 'school_admin')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->hasRole(Role::SCHOOL_ADMINISTRATOR))->toBeTrue()
        ->and($admin->preferred_locale->value)->toBe('ar');

    // Second invocation without --force-additional must fail safely
    $this->artisan('school:admin:create', [
        '--name' => 'Second Admin',
        '--username' => 'second_admin',
    ])->assertFailed();
});
