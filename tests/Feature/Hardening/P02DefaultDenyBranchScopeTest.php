<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * P0-2: Default-deny FinanceBranchScope (Decision D1) + branch transfer rules (Decision D8).
 */
it('denies unassigned non-school-wide users by default and only grants school-wide access to Admin, Finance Manager, or finance.scope.all_branches', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'P02 Scope School',
        'name_ar' => 'مدرسة نطاق الفروع',
        'code' => 'P02-SCH',
    ]);
    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Branch A',
        'name_ar' => 'فرع أ',
        'code' => 'P02-BRA',
        'is_default' => true,
    ]);
    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Branch B',
        'name_ar' => 'فرع ب',
        'code' => 'P02-BRB',
        'is_default' => false,
    ]);

    $unassignedAccountant = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $unassignedAccountant->assignRole('Accountant');

    $unassignedCashier = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $unassignedCashier->assignRole('Cashier');

    $headAccountant = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $headAccountant->assignRole('Accountant');
    $headAccountant->givePermissionTo('finance.scope.all_branches');

    $financeManager = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $financeManager->assignRole('Finance Manager');

    $admin = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $admin->assignRole('School Administrator');

    // Default deny for unassigned branch-scoped roles.
    expect(FinanceBranchScope::allowedBranchIds($unassignedAccountant))->toBe([]);
    expect(FinanceBranchScope::allowedBranchIds($unassignedCashier))->toBe([]);

    // Explicit school-wide access only.
    expect(FinanceBranchScope::allowedBranchIds($admin))->toBeNull();
    expect(FinanceBranchScope::allowedBranchIds($financeManager))->toBeNull();
    expect(FinanceBranchScope::allowedBranchIds($headAccountant))->toBeNull();

    // Unassigned accountant cannot access Branch A or null (school-level) resources.
    expect(static fn () => FinanceBranchScope::assertBranchAccess($unassignedAccountant, $branchA->id))
        ->toThrow(HttpException::class);
    expect(static fn () => FinanceBranchScope::assertBranchAccess($unassignedAccountant, null))
        ->toThrow(HttpException::class);

    // Branch-assigned accountant can only access their assigned branch, never another branch or null.
    $branchAAccountant = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $branchAAccountant->assignRole('Accountant');
    DB::table('user_branch_assignments')->insert([
        'user_id' => $branchAAccountant->id,
        'branch_id' => $branchA->id,
        'is_primary' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(FinanceBranchScope::allowedBranchIds($branchAAccountant))->toBe([$branchA->id]);
    FinanceBranchScope::assertBranchAccess($branchAAccountant, $branchA->id);

    expect(static fn () => FinanceBranchScope::assertBranchAccess($branchAAccountant, $branchB->id))
        ->toThrow(HttpException::class);
    expect(static fn () => FinanceBranchScope::assertBranchAccess($branchAAccountant, null))
        ->toThrow(HttpException::class);
});

it('blocks unassigned Accountant from mutating any branch via HTTP', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'P02 HTTP School',
        'name_ar' => 'مدرسة P02',
        'code' => 'P02-HTTP',
    ]);
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );
    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main',
        'name_ar' => 'الرئيسي',
        'code' => 'P02-MAIN',
        'is_default' => true,
    ]);

    $unassignedAccountant = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $unassignedAccountant->assignRole('Accountant');

    // Requesting a specific branch returns 403.
    $this->actingAs($unassignedAccountant)
        ->get(route('finance.expenses.index', ['branch_id' => $branch->id]))
        ->assertForbidden();

    // Mutating in any branch returns 403.
    $this->actingAs($unassignedAccountant)
        ->post(route('finance.expenses.recurring.store'), [
            'branch_id' => $branch->id,
            'title' => 'Unauthorized Expense',
            'category' => 'Utilities',
            'frequency' => 'monthly',
            'default_amount' => 100,
        ])
        ->assertForbidden();
});

it('enforces Decision D8 branch transfer collection and viewing rules', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'P02 Transfer School',
        'name_ar' => 'مدرسة تحويل الفروع',
        'code' => 'P02-TRN',
    ]);
    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Old Branch A',
        'name_ar' => 'الفرع القديم أ',
        'code' => 'P02-OLD',
        'is_default' => true,
    ]);
    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'New Branch B',
        'name_ar' => 'الفرع الجديد ب',
        'code' => 'P02-NEW',
        'is_default' => false,
    ]);

    $staffA = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $staffA->assignRole('Accountant');
    DB::table('user_branch_assignments')->insert(['user_id' => $staffA->id, 'branch_id' => $branchA->id, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

    $staffB = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $staffB->assignRole('Cashier');
    DB::table('user_branch_assignments')->insert(['user_id' => $staffB->id, 'branch_id' => $branchB->id, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

    // Student moved from Branch A to Branch B (account current branch = B; historical charge branch = A).
    // Current branch B staff CAN collect the historical Branch A charge on the unified account.
    FinanceBranchScope::assertCanCollectForAccount($staffB, $branchB->id, $branchA->id);

    // Old branch A staff keeps read access to its own historical charge (branch A).
    FinanceBranchScope::assertCanViewCharge($staffA, $branchA->id, $branchB->id);

    // Old branch A staff CANNOT view the student's new charges created in Branch B.
    expect(static fn () => FinanceBranchScope::assertCanViewCharge($staffA, $branchB->id, $branchB->id))
        ->toThrow(HttpException::class);
});
