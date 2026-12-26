<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('students receive 403 on internal admin and finance routes', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $student = User::factory()->create();
    $student->assignRole('Student');

    foreach ([
        '/students',
        '/student-affairs/behavior-hub',
        '/staff',
        '/results/promotion-wizard',
        '/finance',
    ] as $uri) {
        $this->actingAs($student)
            ->get($uri)
            ->assertForbidden();
    }
});

test('ordinary teachers receive 403 on promotion wizard', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $teacher = User::factory()->create();
    $teacher->assignRole('Teacher');

    $this->actingAs($teacher)
        ->get('/results/promotion-wizard')
        ->assertForbidden();

    $this->actingAs($teacher)
        ->get('/results')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('results/index')
            ->where('can_manage_promotion', false)
        );
});

test('school administrator receives can_manage_promotion true on results hub', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole(Role::SCHOOL_ADMINISTRATOR);

    $this->actingAs($admin)
        ->get('/results')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('results/index')
            ->where('can_manage_promotion', true)
        );
});

test('parents receive 403 on internal admin routes', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $parent = User::factory()->create();
    $parent->assignRole('Parent');

    foreach ([
        '/students',
        '/staff',
        '/results/promotion-wizard',
    ] as $uri) {
        $this->actingAs($parent)
            ->get($uri)
            ->assertForbidden();
    }
});
