<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\Refund;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Portals\Services\ParentFinanceOverviewService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\AssertsQueryBudget;

uses(RefreshDatabase::class, AssertsQueryBudget::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $profile = SchoolProfile::query()->first() ?? SchoolProfile::query()->create([
        'code' => 'SCH-TEST',
        'name_en' => 'Test School',
        'name_ar' => 'مدرسة تجريبية',
    ]);

    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $profile->id, 'module_key' => 'finance'],
        ['is_enabled' => true],
    );
});

function createParentFixture(int $childCount = 2, array $currencies = ['EGP', 'USD']): array
{
    $school = SchoolProfile::query()->firstOrFail();

    $branch = Branch::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'BR-PF-'.uniqid(),
        'name_en' => 'Main Branch',
        'name_ar' => 'الفرع الرئيسي',
        'is_active' => true,
    ]);

    $year1 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'AY25-'.uniqid(),
        'name_en' => '2025/2026',
        'name_ar' => '2025/2026',
        'start_date' => '2025-09-01',
        'end_date' => '2026-06-30',
        'is_current' => false,
    ]);

    $year2 = AcademicYear::query()->create([
        'school_profile_id' => $school->id,
        'code' => 'AY26-'.uniqid(),
        'name_en' => '2026/2027',
        'name_ar' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    $cat = BillableCategory::query()->create([
        'code' => 'PF-CAT-'.uniqid(),
        'name_en' => 'Tuition',
        'name_ar' => 'مصروفات',
    ]);
    $item = BillableItem::query()->create([
        'billable_category_id' => $cat->id,
        'code' => 'PF-ITEM-'.uniqid(),
        'name_en' => 'Tuition',
        'name_ar' => 'مصروفات',
    ]);

    $parentUser = User::factory()->create();
    $parentUser->assignRole('Parent');

    $guardian = Guardian::query()->create([
        'user_id' => $parentUser->id,
        'first_name' => 'Parent',
        'last_name' => 'User',
        'first_name_en' => 'Parent',
        'last_name_en' => 'User',
        'first_name_ar' => 'ولي',
        'last_name_ar' => 'أمر',
        'email' => $parentUser->email,
        'primary_phone' => '01000000001',
    ]);

    $students = [];
    $accounts = [];

    for ($i = 0; $i < $childCount; $i++) {
        $currency = $currencies[$i] ?? 'EGP';
        $student = Student::query()->create([
            'student_number' => 'STU-PF-'.uniqid(),
            'first_name' => 'Child'.($i + 1),
            'last_name' => 'Test',
            'first_name_en' => 'Child'.($i + 1),
            'last_name_en' => 'Test',
            'first_name_ar' => 'طالب'.($i + 1),
            'last_name_ar' => 'تجريبي',
            'gender' => 'male',
            'date_of_birth' => '2015-05-01',
            'status' => 'active',
        ]);

        StudentGuardian::query()->create([
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship_type' => 'father',
            'is_primary_contact' => true,
            'can_view_academic' => true,
            'can_view_financial' => true,
            'portal_access_blocked' => false,
        ]);

        $account = StudentFinancialAccount::query()->create([
            'student_id' => $student->id,
            'branch_id' => $branch->id,
            'account_number' => 'ACC-PF-'.uniqid(),
            'currency_code' => $currency,
            'total_charged' => '0.00',
            'total_discounted' => '0.00',
            'total_paid' => '0.00',
            'total_refunded' => '0.00',
            'balance' => '0.00',
            'unallocated_credit' => '0.00',
            'status' => 'active',
        ]);

        $students[] = $student;
        $accounts[] = $account;
    }

    return compact('branch', 'year1', 'year2', 'item', 'parentUser', 'guardian', 'students', 'accounts');
}

it('blocks parent from tampering child_id to another family child on fees and payments', function (): void {
    $fx = createParentFixture(1, ['EGP']);

    $otherStudent = Student::query()->create([
        'student_number' => 'STU-OTHER-'.uniqid(),
        'first_name' => 'Other',
        'last_name' => 'Child',
        'first_name_en' => 'Other',
        'last_name_en' => 'Child',
        'first_name_ar' => 'طالب',
        'last_name_ar' => 'آخر',
        'gender' => 'female',
        'date_of_birth' => '2016-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/fees?child_id='.$otherStudent->id)
        ->assertForbidden();

    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/payments?child_id='.$otherStudent->id)
        ->assertForbidden();
});

it('keeps currencies separate and accounts unmerged in all-children overview, filters by academic year, and subtracts confirmed refunds', function (): void {
    $fx = createParentFixture(2, ['EGP', 'USD']);
    [$childEgp, $childUsd] = $fx['students'];
    [$accEgp, $accUsd] = $fx['accounts'];
    $year1 = $fx['year1'];
    $year2 = $fx['year2'];

    // Child 1 (EGP): Year 1 charge 3000, Year 2 charge 5000
    Charge::query()->create([
        'charge_number' => 'CHG-EGP-Y1-'.uniqid(),
        'student_financial_account_id' => $accEgp->id,
        'student_id' => $childEgp->id,
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $year1->id,
        'billable_item_id' => $fx['item']->id,
        'source_type' => 'pf_test',
        'source_id' => 1,
        'quantity' => 1,
        'unit_amount' => '3000.00',
        'description_en_snapshot' => 'Y1 Tuition',
        'description_ar_snapshot' => 'مصروفات السنة 1',
        'original_amount' => '3000.00',
        'discount_amount' => '0.00',
        'waived_amount' => '0.00',
        'tax_amount' => '0.00',
        'final_amount' => '3000.00',
        'paid_amount' => '3000.00',
        'remaining_amount' => '0.00',
        'currency_code' => 'EGP',
        'status' => ChargeStatus::Paid,
    ]);

    Charge::query()->create([
        'charge_number' => 'CHG-EGP-Y2-'.uniqid(),
        'student_financial_account_id' => $accEgp->id,
        'student_id' => $childEgp->id,
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $year2->id,
        'billable_item_id' => $fx['item']->id,
        'source_type' => 'pf_test',
        'source_id' => 2,
        'quantity' => 1,
        'unit_amount' => '5000.00',
        'description_en_snapshot' => 'Y2 Tuition',
        'description_ar_snapshot' => 'مصروفات السنة 2',
        'original_amount' => '5000.00',
        'discount_amount' => '500.00',
        'waived_amount' => '0.00',
        'tax_amount' => '0.00',
        'final_amount' => '4500.00',
        'paid_amount' => '0.00',
        'remaining_amount' => '4500.00',
        'currency_code' => 'EGP',
        'status' => ChargeStatus::Open,
    ]);

    // Child 1 (EGP): Payment 5000, Confirmed manual refund 2000 -> Net Paid 3000
    $method = PaymentMethod::query()->create([
        'code' => 'CASH-PF-'.uniqid(),
        'name_en' => 'Cash',
        'name_ar' => 'نقدي',
    ]);

    $txEgp = PaymentTransaction::query()->create([
        'reference' => 'PAY-EGP-'.uniqid(),
        'student_financial_account_id' => $accEgp->id,
        'branch_id' => $fx['branch']->id,
        'payment_method_id' => $method->id,
        'gateway_code' => 'cash',
        'amount' => '5000.00',
        'allocated_amount' => '3000.00',
        'refunded_amount' => '2000.00',
        'currency_code' => 'EGP',
        'status' => PaymentStatus::PartiallyRefunded,
        'confirmed_at' => now(),
    ]);

    Refund::query()->create([
        'refund_number' => 'RFD-EGP-'.uniqid(),
        'payment_transaction_id' => $txEgp->id,
        'student_financial_account_id' => $accEgp->id,
        'branch_id' => $fx['branch']->id,
        'amount' => '2000.00',
        'currency_code' => 'EGP',
        'refund_method' => 'instapay',
        'refund_date' => now()->toDateString(),
        'reason' => 'Overpayment returned',
        'status' => RefundStatus::Completed,
        'requested_by' => $fx['parentUser']->id,
    ]);

    // Child 2 (USD): Year 2 charge 1200 USD
    Charge::query()->create([
        'charge_number' => 'CHG-USD-Y2-'.uniqid(),
        'student_financial_account_id' => $accUsd->id,
        'student_id' => $childUsd->id,
        'branch_id' => $fx['branch']->id,
        'academic_year_id' => $year2->id,
        'billable_item_id' => $fx['item']->id,
        'source_type' => 'pf_test',
        'source_id' => 3,
        'quantity' => 1,
        'unit_amount' => '1200.00',
        'description_en_snapshot' => 'Y2 International Tuition',
        'description_ar_snapshot' => 'مصروفات دولية',
        'original_amount' => '1200.00',
        'discount_amount' => '0.00',
        'waived_amount' => '0.00',
        'tax_amount' => '0.00',
        'final_amount' => '1200.00',
        'paid_amount' => '0.00',
        'remaining_amount' => '1200.00',
        'currency_code' => 'USD',
        'status' => ChargeStatus::Open,
    ]);

    // 1. All-years view: 2 separate currencies, never merged, EGP net_paid = 3000.00 (5000 - 2000)
    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/fees?child_id=all')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/fees')
            ->where('is_all_children', true)
            ->has('all_children_overview.by_currency', 2)
            ->has('all_children_overview.children', 2)
            ->where('all_children_overview.by_currency.0.currency_code', 'EGP')
            ->where('all_children_overview.by_currency.0.total_fees', '8000.00')
            ->where('all_children_overview.by_currency.0.gross_paid', '5000.00')
            ->where('all_children_overview.by_currency.0.refunded', '2000.00')
            ->where('all_children_overview.by_currency.0.net_paid', '3000.00')
            ->where('all_children_overview.by_currency.1.currency_code', 'USD')
            ->where('all_children_overview.by_currency.1.total_fees', '1200.00')
        );

    // 2. Academic year filter (?academic_year_id=year2): EGP total_fees drops from 8000.00 to 5000.00
    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/fees?child_id=all&academic_year_id='.$year2->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected_academic_year_id', $year2->id)
            ->where('all_children_overview.by_currency.0.currency_code', 'EGP')
            ->where('all_children_overview.by_currency.0.total_fees', '5000.00')
            ->where('all_children_overview.by_currency.0.total_discounts', '500.00')
        );

    // 3. Payments page subtracts refunded amount (5000 - 2000 = 3000) and exposes manual_refunds
    $this->actingAs($fx['parentUser'])
        ->get('/portal/parent/payments?child_id='.$childEgp->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portals/parent/payments')
            ->where('summary.gross_paid', '5000.00')
            ->where('summary.total_refunded', '2000.00')
            ->where('summary.net_paid', '3000.00')
            ->where('summary.total_paid', 3000)
            ->has('manual_refunds', 1)
        );
});

it('stays within query budget for a parent with 3 children on all-children fees view', function (): void {
    $fx = createParentFixture(3, ['EGP', 'EGP', 'USD']);

    // 1. Overview service itself must execute in constant O(1) batched queries regardless of child count
    $this->assertQueryCountLessThan(15, function () use ($fx): void {
        app(ParentFinanceOverviewService::class)
            ->buildAllChildrenOverview($fx['parentUser']);
    }, 'ParentFinanceOverviewService::buildAllChildrenOverview (3 children)');

    // 2. Full Inertia page including middleware + child switcher stays within budget
    $this->assertQueryCountLessThan(85, function () use ($fx): void {
        $this->actingAs($fx['parentUser'])
            ->get('/portal/parent/fees?child_id=all')
            ->assertOk();
    }, 'Parent fees all-children (3 children)');
});
