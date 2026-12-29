<?php

declare(strict_types=1);

namespace Tests\MySQL;

use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\PaymentMethod;
use App\Modules\Finance\Models\PaymentTransaction;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\PaymentLedgerService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * P0-3 [MySQL]: Verifies InnoDB SELECT ... FOR UPDATE prevents concurrent over-allocation
 * of the same payment transaction across two independent MySQL connections.
 */
final class P03PaymentAllocationConcurrencyTest extends MySqlTestCase
{
    public function test_concurrent_allocation_is_serialized_by_innodb_lock_and_cannot_over_allocate(): void
    {
        $suffix = (string) random_int(10000, 99999);
        $school = SchoolProfile::query()->create(['name_en' => 'Lock School '.$suffix, 'name_ar' => 'مدرسة', 'code' => 'LK-'.$suffix]);
        $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'الرئيسي', 'code' => 'LKBR-'.$suffix, 'is_default' => true]);
        $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026-2027', 'name_ar' => '٢٠٢٦', 'code' => 'LKAY-'.$suffix, 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => false]);
        $cat = BillableCategory::query()->create(['code' => 'LKCAT-'.$suffix, 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
        $item = BillableItem::query()->create(['billable_category_id' => $cat->id, 'code' => 'LKITM-'.$suffix, 'name_en' => 'Tuition', 'name_ar' => 'مصروفات']);
        $method = PaymentMethod::query()->create(['code' => 'LKCASH-'.$suffix, 'name_en' => 'Cash', 'name_ar' => 'نقدي']);
        $student = Student::query()->create(['student_number' => 'LK-STU-'.$suffix, 'first_name' => 'Lock', 'last_name' => 'Test', 'first_name_en' => 'Lock', 'last_name_en' => 'Test', 'first_name_ar' => 'قفل', 'last_name_ar' => 'اختبار']);

        $account = StudentFinancialAccount::query()->create([
            'student_id' => $student->id, 'branch_id' => $branch->id, 'account_number' => 'LK-ACC-'.$suffix,
            'currency_code' => 'EGP', 'balance' => '2000.00', 'total_charged' => '2000.00', 'total_paid' => '0.00',
        ]);
        $charge = Charge::query()->create([
            'student_financial_account_id' => $account->id, 'student_id' => $student->id, 'academic_year_id' => $year->id,
            'branch_id' => $branch->id, 'billable_item_id' => $item->id, 'charge_number' => 'LK-CHG-'.$suffix,
            'source_type' => 'lock_test', 'source_id' => (int) $suffix, 'description_en_snapshot' => 'Tuition', 'description_ar_snapshot' => 'مصروفات',
            'quantity' => 1, 'unit_amount' => '2000.00', 'original_amount' => '2000.00', 'final_amount' => '2000.00',
            'paid_amount' => '0.00', 'remaining_amount' => '2000.00', 'currency_code' => 'EGP', 'status' => ChargeStatus::Open,
        ]);
        $payment = PaymentTransaction::query()->create([
            'reference' => 'LK-PAY-'.$suffix, 'branch_id' => $branch->id, 'student_financial_account_id' => $account->id,
            'payment_method_id' => $method->id, 'gateway_code' => 'cash_desk', 'amount' => '1000.00',
            'allocated_amount' => '0.00', 'refunded_amount' => '0.00', 'currency_code' => 'EGP',
            'status' => PaymentStatus::Succeeded, 'confirmed_at' => now(),
        ]);

        try {
            // Connection 1 locks the payment row as allocatePayment() does.
            DB::beginTransaction();
            DB::table('payment_transactions')->where('id', $payment->id)->lockForUpdate()->first();

            // Connection 2 attempting to lock the same payment row MUST block (MySQL error 1205).
            $this->assertRowLockedForUpdate('payment_transactions', 'id', $payment->id, lockWaitTimeoutSeconds: 1);
            DB::commit();

            // Now allocate 700.00, then verify a second allocation of 500.00 cannot over-allocate 1000.00.
            $ledger = app(PaymentLedgerService::class);
            $ledger->allocatePayment($payment, [['charge_id' => $charge->id, 'amount' => '700.00']]);

            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('exceeds available confirmed payment balance');
            $ledger->allocatePayment($payment, [['charge_id' => $charge->id, 'amount' => '500.00']]);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            DB::table('payment_allocations')->where('payment_transaction_id', $payment->id)->delete();
            DB::table('payment_transactions')->where('id', $payment->id)->delete();
            DB::table('charges')->where('id', $charge->id)->delete();
            DB::table('student_financial_accounts')->where('id', $account->id)->delete();
            DB::table('students')->where('id', $student->id)->delete();
            DB::table('payment_methods')->where('id', $method->id)->delete();
            DB::table('billable_items')->where('id', $item->id)->delete();
            DB::table('billable_categories')->where('id', $cat->id)->delete();
            DB::table('academic_years')->where('id', $year->id)->delete();
            DB::table('branches')->where('id', $branch->id)->delete();
            DB::table('school_profiles')->where('id', $school->id)->delete();
        }
    }
}
