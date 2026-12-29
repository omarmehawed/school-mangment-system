<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Models\SchoolExpense;
use App\Modules\Finance\Models\SchoolExpensePayment;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * P0-1: Regression & security suite for mutation permissions and expense void policy (D9).
 */
it('forbids any non-GET mutation route from accepting a *.view permission', function (): void {
    // Only read-only session context switchers (no DB mutation) may appear here.
    $sessionContextSwitchers = [
        'school-setup.academic-years.view',
    ];

    $violations = [];

    /** @var Route $route */
    foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
        $name = (string) ($route->getName() ?? '');
        if ($name === '' || in_array($name, $sessionContextSwitchers, true)) {
            continue;
        }

        $nonGetMethods = array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']);
        if ($nonGetMethods === []) {
            continue;
        }

        foreach ($route->gatherMiddleware() as $mw) {
            if (! is_string($mw) || ! str_starts_with($mw, 'permission:')) {
                continue;
            }
            $perms = explode('|', substr($mw, strlen('permission:')));
            foreach ($perms as $perm) {
                if (str_ends_with($perm, '.view')) {
                    $violations[] = implode('|', $nonGetMethods)." {$name} ({$mw})";
                    break;
                }
            }
        }
    }

    expect($violations)->toBe(
        [],
        'Non-GET mutation routes must never accept a *.view permission: '.implode('; ', $violations)
    );
});

it('denies a finance.view-only user with 403 on all expense mutation routes', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'P01 School',
        'name_ar' => 'مدرسة P01',
        'code' => 'P01-SCH',
    ]);
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );
    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main',
        'name_ar' => 'الرئيسي',
        'code' => 'P01-BR',
        'is_default' => true,
    ]);

    $expense = SchoolExpense::query()->create([
        'branch_id' => $branch->id,
        'title' => 'Electricity Bill',
        'category' => 'Utilities',
        'frequency' => SchoolExpense::FREQ_MONTHLY,
        'default_amount' => '1500.00',
        'is_active' => true,
    ]);

    $payment = SchoolExpensePayment::query()->create([
        'school_expense_id' => $expense->id,
        'branch_id' => $branch->id,
        'period_year' => 2026,
        'period_month' => 12,
        'amount_paid' => '1500.00',
        'payment_method' => 'cash',
        'paid_at' => now(),
    ]);

    $viewer = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $viewer->givePermissionTo(['finance.view', 'finance.expenses.view']);

    $this->actingAs($viewer)->post(route('finance.expenses.one-time.store'), [])->assertForbidden();
    $this->actingAs($viewer)->post(route('finance.expenses.recurring.store'), [])->assertForbidden();
    $this->actingAs($viewer)->patch(route('finance.expenses.update', $expense), [])->assertForbidden();
    $this->actingAs($viewer)->delete(route('finance.expenses.destroy', $expense))->assertForbidden();
    $this->actingAs($viewer)->post(route('finance.expenses.mark-paid', $expense), [])->assertForbidden();
    $this->actingAs($viewer)->delete(route('finance.expense-payments.destroy', $payment))->assertForbidden();
    $this->actingAs($viewer)->post(route('finance.expense-payments.void', $payment), ['void_reason' => 'mistake'])->assertForbidden();
});

it('prevents Accountant from voiding expense payments or deleting paid expenses, while allowing Finance Manager to void with audit trail', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'P01 Void School',
        'name_ar' => 'مدرسة إلغاء المصروفات',
        'code' => 'P01-VOID',
    ]);
    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );
    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Main',
        'name_ar' => 'الرئيسي',
        'code' => 'P01-VBR',
        'is_default' => true,
    ]);

    $accountant = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $accountant->assignRole('Accountant');
    DB::table('user_branch_assignments')->insert([
        'user_id' => $accountant->id,
        'branch_id' => $branch->id,
        'is_primary' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $financeManager = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $financeManager->assignRole('Finance Manager');

    $paidExpense = SchoolExpense::query()->create([
        'branch_id' => $branch->id,
        'title' => 'Water Bill',
        'category' => 'Utilities',
        'frequency' => SchoolExpense::FREQ_ONE_TIME,
        'default_amount' => '800.00',
        'is_active' => true,
    ]);

    $payment = SchoolExpensePayment::query()->create([
        'school_expense_id' => $paidExpense->id,
        'branch_id' => $branch->id,
        'period_year' => 2026,
        'period_month' => 12,
        'amount_paid' => '800.00',
        'payment_method' => 'cash',
        'paid_at' => now(),
        'paid_by' => $accountant->id,
    ]);

    $unpaidDraft = SchoolExpense::query()->create([
        'branch_id' => $branch->id,
        'title' => 'Draft Internet Template',
        'category' => 'Utilities',
        'frequency' => SchoolExpense::FREQ_MONTHLY,
        'default_amount' => '500.00',
        'is_active' => true,
    ]);

    // Accountant CANNOT void a payment (does not have finance.expenses.void).
    $this->actingAs($accountant)
        ->post(route('finance.expense-payments.void', $payment), ['void_reason' => 'Duplicate'])
        ->assertForbidden();

    $this->actingAs($accountant)
        ->delete(route('finance.expense-payments.destroy', $payment), ['void_reason' => 'Duplicate'])
        ->assertForbidden();

    // Accountant CANNOT delete an expense that already has a non-voided payment.
    $this->actingAs($accountant)
        ->deleteJson(route('finance.expenses.destroy', $paidExpense))
        ->assertStatus(422);

    expect(SchoolExpense::query()->find($paidExpense->id))->not->toBeNull();

    // Accountant CAN delete an unpaid draft template.
    $this->actingAs($accountant)
        ->delete(route('finance.expenses.destroy', $unpaidDraft))
        ->assertRedirect();
    expect(SchoolExpense::query()->find($unpaidDraft->id))->toBeNull();

    // Finance Manager CAN void the payment with a mandatory reason; row stays in DB (not hard-deleted) and is excluded from active totals.
    $this->actingAs($financeManager)
        ->postJson(route('finance.expense-payments.void', $payment), ['void_reason' => ''])
        ->assertStatus(422);

    $this->actingAs($financeManager)
        ->post(route('finance.expense-payments.void', $payment), ['void_reason' => 'Entered against wrong month'])
        ->assertRedirect();

    $payment->refresh();
    expect($payment->deleted_at)->toBeNull();
    expect($payment->voided_at)->not->toBeNull();
    expect($payment->voided_by)->toBe($financeManager->id);
    expect($payment->void_reason)->toBe('Entered against wrong month');

    // Voided payment is excluded from active totals on the expenses page.
    $indexResponse = $this->actingAs($financeManager)
        ->get(route('finance.expenses.index', ['year' => 2026, 'month' => 12]));
    $indexResponse->assertOk();
    $props = $indexResponse->viewData('page')['props'] ?? [];
    expect($props['summary']['total_month_paid'] ?? null)->toBe('0.00');
    expect($props['summary']['total_year_paid'] ?? null)->toBe('0.00');
});
