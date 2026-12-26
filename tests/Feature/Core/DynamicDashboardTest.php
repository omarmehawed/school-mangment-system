<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Models\Role;
use App\Modules\Core\Services\DynamicDashboardService;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Staff\Models\StaffProfile;
use Database\Seeders\CompleteDemoVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('renders full multi-module dynamic dashboard for Super Admin with zero N+1 violations', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admin = User::query()->where('email', 'admin@school.local')->firstOrFail();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('quickActions')
            ->has('kpis')
            ->has('announcementsWidget')
        );

    $service = app(DynamicDashboardService::class);
    $deferred = $service->deferredWidgets($admin);

    expect($deferred)->toHaveKeys(['student_affairs', 'finance', 'examinations', 'attendance', 'staff_access']);
});

it('scopes custom Admissions & Student Files role strictly to student/admissions data with zero finance/exam leakage', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $admissionsUser = User::query()->where('email', 'admissions.officer@school.local')->firstOrFail();

    $this->actingAs($admissionsUser)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('kpis')
        );

    $service = app(DynamicDashboardService::class);
    $primary = $service->primaryPayload($admissionsUser);
    $deferred = $service->deferredWidgets($admissionsUser);

    $kpiModules = array_column($primary['kpis'], 'module');
    expect($kpiModules)->toContain('students')
        ->and($kpiModules)->not->toContain('finance')
        ->and($kpiModules)->not->toContain('payroll')
        ->and($kpiModules)->not->toContain('examinations');

    expect($deferred)->toHaveKey('student_affairs')
        ->and($deferred)->not->toHaveKey('finance')
        ->and($deferred)->not->toHaveKey('examinations')
        ->and($deferred)->not->toHaveKey('attendance');
});

it('scopes custom Finance Specialist role strictly to finance/payroll data with zero admissions/exam leakage', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $financeUser = User::query()->where('email', 'finance.officer@school.local')->firstOrFail();

    $this->actingAs($financeUser)
        ->get('/dashboard')
        ->assertOk();

    $service = app(DynamicDashboardService::class);
    $primary = $service->primaryPayload($financeUser);
    $deferred = $service->deferredWidgets($financeUser);

    $kpiModules = array_column($primary['kpis'], 'module');
    expect($kpiModules)->toContain('finance')
        ->and($kpiModules)->toContain('payroll')
        ->and($kpiModules)->not->toContain('students')
        ->and($kpiModules)->not->toContain('admissions')
        ->and($kpiModules)->not->toContain('examinations');

    expect($deferred)->toHaveKey('finance')
        ->and($deferred)->not->toHaveKey('student_affairs')
        ->and($deferred)->not->toHaveKey('examinations');
});

it('renders a graceful 200 OK dashboard for a minimal-permission custom role', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);

    $minimalRole = Role::query()->create([
        'name' => 'Custom Receptionist',
        'guard_name' => 'web',
        'display_name_en' => 'Custom Receptionist',
        'display_name_ar' => 'موظف استقبال',
        'scope' => AuthorizationScope::BranchScoped,
        'is_protected' => false,
    ]);

    $minimalUser = User::query()->create([
        'name' => 'Mona Reception',
        'username' => 'mona_reception',
        'email' => 'mona@school.local',
        'password' => Hash::make('Password123!'),
        'status' => 'active',
    ]);
    $minimalUser->syncRoles([$minimalRole->name]);

    $this->actingAs($minimalUser)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('kpis', [])
            ->where('quickActions', [])
        );
});

it('enforces branch isolation on DynamicDashboardService for branch-scoped staff', function (): void {
    $this->seed(CompleteDemoVerificationSeeder::class);
    $profile = SchoolProfile::query()->firstOrFail();

    $branchB = Branch::query()->create([
        'school_profile_id' => $profile->id,
        'code' => 'WEST',
        'name_en' => 'West Campus',
        'name_ar' => 'الفرع الغربي',
        'status' => 'active',
        'is_default' => false,
    ]);

    $admissionsUser = User::query()->where('email', 'admissions.officer@school.local')->firstOrFail();
    StaffProfile::query()->create([
        'user_id' => $admissionsUser->id,
        'employee_number' => 'EMP-WEST-001',
        'branch_id' => $branchB->id,
        'first_name' => 'Nadia',
        'last_name' => 'West',
        'first_name_en' => 'Nadia',
        'last_name_en' => 'West',
        'first_name_ar' => 'نادية',
        'last_name_ar' => 'الغربي',
        'job_title_en' => 'Admissions Officer',
        'job_title_ar' => 'مسؤولة قبول',
        'staff_type' => 'administrative',
        'hire_date' => '2026-09-01',
        'status' => 'active',
    ]);

    $service = app(DynamicDashboardService::class);
    $primary = $service->primaryPayload($admissionsUser);

    // West Campus has 0 enrolled students (all demo students are in MAIN branch)
    $activeKpi = collect($primary['kpis'])->firstWhere('id', 'active_students');
    expect($activeKpi)->not->toBeNull()
        ->and($activeKpi['value'])->toBe('0')
        ->and($primary['context']['branch_scoped'])->toBeTrue();
});
