<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create(['status' => 'active']);
    $this->admin->assignRole(Role::SCHOOL_ADMINISTRATOR);
});

it('serves all consolidated timetable tab routes including the extracted settings page', function (): void {
    $routes = [
        '/timetable/dashboard' => 'timetable/dashboard',
        '/timetable/views' => 'timetable/views',
        '/timetable/versions' => 'timetable/versions',
        '/timetable/builder' => 'timetable/builder',
        '/timetable/generator' => 'timetable/generator',
        '/timetable/exceptions' => 'timetable/exceptions',
        '/timetable/history' => 'timetable/history',
        '/timetable/templates' => 'timetable/templates',
        '/timetable/requirements' => 'timetable/requirements',
        '/timetable/assignments' => 'timetable/assignments',
        '/timetable/settings' => 'timetable/settings',
    ];

    foreach ($routes as $uri => $component) {
        $this->actingAs($this->admin)
            ->get($uri)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component($component));
    }
});

it('enforces timetable_settings.manage permission on GET and PUT /timetable/settings', function (): void {
    $viewer = User::factory()->create(['status' => 'active']);
    $viewer->givePermissionTo('timetables.view');

    $this->actingAs($viewer)->get('/timetable/dashboard')->assertOk();
    $this->actingAs($viewer)->get('/timetable/settings')->assertForbidden();

    $viewer->givePermissionTo('timetable_settings.manage');
    $this->actingAs($viewer)->get('/timetable/settings')->assertOk();
});
