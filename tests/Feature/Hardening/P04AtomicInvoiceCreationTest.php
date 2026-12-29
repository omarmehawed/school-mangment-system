<?php

declare(strict_types=1);

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Illuminate\Validation\ValidationException;

/**
 * @return array<string, mixed>
 */
function buildInvoiceFixture(): array
{
    $school = SchoolProfile::query()->create(['name_en' => 'Inv School', 'name_ar' => 'مدرسة الفواتير', 'code' => 'INV-SCH']);
    $branchA = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch A', 'name_ar' => 'أ', 'code' => 'INV-BRA', 'is_default' => true]);
    $branchB = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Branch B', 'name_ar' => 'ب', 'code' => 'INV-BRB', 'is_default' => false]);
    $year1 = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2025-2026', 'name_ar' => '٢٠٢٥', 'code' => 'INV-Y1', 'start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'is_current' => false]);
    $year2 = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'INV-Y2', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    $cat = BillableCategory::query()->create(['code' => 'INV-TUI', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
    $item = BillableItem::query()->create(['billable_category_id' => $cat->id, 'code' => 'INV-TUI-1', 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);

    $s1 = Student::query()->create(['student_number' => 'INV-S1', 'first_name' => 'Ali', 'last_name' => 'One', 'first_name_en' => 'Ali', 'last_name_en' => 'One', 'first_name_ar' => 'علي', 'last_name_ar' => '١']);
    $s2 = Student::query()->create(['student_number' => 'INV-S2', 'first_name' => 'Omar', 'last_name' => 'Two', 'first_name_en' => 'Omar', 'last_name_en' => 'Two', 'first_name_ar' => 'عمر', 'last_name_ar' => '٢']);

    $acc1 = StudentFinancialAccount::query()->create(['student_id' => $s1->id, 'branch_id' => $branchA->id, 'account_number' => 'INV-ACC-1', 'currency_code' => 'EGP']);
    $acc2 = StudentFinancialAccount::query()->create(['student_id' => $s2->id, 'branch_id' => $branchA->id, 'account_number' => 'INV-ACC-2', 'currency_code' => 'EGP']);

    $makeCharge = static function (array $overrides) use ($acc1, $s1, $year2, $branchA, $item): Charge {
        static $seq = 1;
        $n = $seq++;

        return Charge::query()->create(array_merge([
            'student_financial_account_id' => $acc1->id,
            'student_id' => $s1->id,
            'academic_year_id' => $year2->id,
            'branch_id' => $branchA->id,
            'billable_item_id' => $item->id,
            'charge_number' => 'INV-CHG-'.$n,
            'source_type' => 'inv_test',
            'source_id' => $n,
            'description_en_snapshot' => 'Fee '.$n,
            'description_ar_snapshot' => 'رسم '.$n,
            'quantity' => 1,
            'unit_amount' => '1000.00',
            'original_amount' => '1000.00',
            'final_amount' => '1000.00',
            'paid_amount' => '0.00',
            'remaining_amount' => '1000.00',
            'currency_code' => 'EGP',
            'status' => ChargeStatus::Open,
        ], $overrides));
    };

    return compact('branchA', 'branchB', 'year1', 'year2', 's1', 's2', 'acc1', 'acc2', 'makeCharge');
}

it('fails atomically when any charge ID is missing or cancelled (no silent drop)', function (): void {
    $fx = buildInvoiceFixture();
    $billing = app(FinanceBillingService::class);
    $valid = ($fx['makeCharge'])([]);
    $cancelled = ($fx['makeCharge'])(['status' => ChargeStatus::Cancelled]);

    expect(static fn () => $billing->createInvoice([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year2']->id,
        'student_id' => $fx['s1']->id,
        'charge_ids' => [$valid->id, 999999],
    ]))->toThrow(ValidationException::class);

    expect(static fn () => $billing->createInvoice([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year2']->id,
        'student_id' => $fx['s1']->id,
        'charge_ids' => [$valid->id, $cancelled->id],
    ]))->toThrow(ValidationException::class);

    expect(Invoice::query()->count())->toBe(0);
});

it('rejects mixing charges across students, branches, academic years, or currencies', function (): void {
    $fx = buildInvoiceFixture();
    $billing = app(FinanceBillingService::class);

    $base = ($fx['makeCharge'])([]);
    $otherStudent = ($fx['makeCharge'])(['student_id' => $fx['s2']->id, 'student_financial_account_id' => $fx['acc2']->id]);
    $otherBranch = ($fx['makeCharge'])(['branch_id' => $fx['branchB']->id]);
    $otherYear = ($fx['makeCharge'])(['academic_year_id' => $fx['year1']->id]);
    $otherCurrency = ($fx['makeCharge'])(['currency_code' => 'USD']);

    foreach ([$otherStudent, $otherBranch, $otherYear, $otherCurrency] as $incompatible) {
        expect(static fn () => $billing->createInvoice([
            'branch_id' => $fx['branchA']->id,
            'academic_year_id' => $fx['year2']->id,
            'student_id' => $fx['s1']->id,
            'charge_ids' => [$base->id, $incompatible->id],
        ]))->toThrow(ValidationException::class);
    }

    expect(Invoice::query()->count())->toBe(0);
});

it('rejects invoicing a charge that is already attached to an active invoice', function (): void {
    $fx = buildInvoiceFixture();
    $billing = app(FinanceBillingService::class);
    $c1 = ($fx['makeCharge'])([]);
    $c2 = ($fx['makeCharge'])([]);

    $invoice = $billing->createInvoice([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year2']->id,
        'student_id' => $fx['s1']->id,
        'charge_ids' => [$c1->id],
    ]);
    expect($invoice->items)->toHaveCount(1);

    expect(static fn () => $billing->createInvoice([
        'branch_id' => $fx['branchA']->id,
        'academic_year_id' => $fx['year2']->id,
        'student_id' => $fx['s1']->id,
        'charge_ids' => [$c1->id, $c2->id],
    ]))->toThrow(ValidationException::class);

    expect(Invoice::query()->count())->toBe(1);
});
