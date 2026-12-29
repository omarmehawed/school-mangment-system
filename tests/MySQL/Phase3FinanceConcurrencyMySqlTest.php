<?php

declare(strict_types=1);

namespace Tests\MySQL;

use App\Modules\Finance\Core\DocumentNumberService;
use App\Modules\Finance\Models\InstallmentPlan;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Phase 3 [MySQL]: Verifies concurrency-safe DocumentNumberService (F-7) and
 * single-active-plan-per-invoice MySQL generated-column unique constraint (F-2).
 */
final class Phase3FinanceConcurrencyMySqlTest extends MySqlTestCase
{
    public function test_document_number_service_generates_unique_monotonic_numbers_under_lock(): void
    {
        $key = 'TST'.random_int(100, 999);
        $svc = app(DocumentNumberService::class);

        try {
            $generated = [];
            for ($i = 0; $i < 20; $i++) {
                $generated[] = $svc->next($key, 5);
            }

            $this->assertCount(20, array_unique($generated));
            $this->assertStringEndsWith('-00001', $generated[0]);
            $this->assertStringEndsWith('-00020', $generated[19]);
        } finally {
            DB::table('document_sequences')->where('sequence_key', $key)->delete();
        }
    }

    public function test_mysql_unique_constraint_forbids_two_active_installment_plans_on_same_invoice(): void
    {
        $suffix = (string) random_int(10000, 99999);
        $school = SchoolProfile::query()->create(['name_en' => 'P3M '.$suffix, 'name_ar' => 'مدرسة', 'code' => 'P3M-'.$suffix]);
        $branch = Branch::query()->create(['school_profile_id' => $school->id, 'name_en' => 'Main', 'name_ar' => 'رئيسي', 'code' => 'P3MB-'.$suffix, 'is_default' => true]);
        $year = AcademicYear::query()->create(['school_profile_id' => $school->id, 'name_en' => '2026', 'name_ar' => '٢٠٢٦', 'code' => 'P3MY-'.$suffix, 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => false]);
        $student = Student::query()->create(['student_number' => 'P3M-S-'.$suffix, 'first_name' => 'A', 'last_name' => 'B', 'first_name_en' => 'A', 'last_name_en' => 'B', 'first_name_ar' => 'أ', 'last_name_ar' => 'ب']);
        $account = StudentFinancialAccount::query()->create(['student_id' => $student->id, 'branch_id' => $branch->id, 'account_number' => 'P3M-ACC-'.$suffix, 'currency_code' => 'EGP']);
        $invoice = Invoice::query()->create([
            'invoice_number' => 'P3M-INV-'.$suffix, 'branch_id' => $branch->id, 'student_financial_account_id' => $account->id,
            'student_id' => $student->id, 'academic_year_id' => $year->id, 'issue_date' => '2026-09-01',
            'subtotal' => '1000.00', 'total_amount' => '1000.00', 'paid_amount' => '0.00', 'outstanding_amount' => '1000.00',
            'currency_code' => 'EGP', 'status' => 'issued',
        ]);

        try {
            InstallmentPlan::query()->create([
                'student_financial_account_id' => $account->id, 'invoice_id' => $invoice->id, 'academic_year_id' => $year->id,
                'plan_number' => 'P3M-PLN1-'.$suffix, 'name_en' => 'Plan 1', 'name_ar' => 'خطة ١',
                'installment_count' => 1, 'total_planned_amount' => '1000.00', 'status' => 'active',
            ]);

            $this->assertUniqueConstraintViolation(static function () use ($account, $invoice, $year, $suffix): void {
                InstallmentPlan::query()->create([
                    'student_financial_account_id' => $account->id, 'invoice_id' => $invoice->id, 'academic_year_id' => $year->id,
                    'plan_number' => 'P3M-PLN2-'.$suffix, 'name_en' => 'Plan 2', 'name_ar' => 'خطة ٢',
                    'installment_count' => 1, 'total_planned_amount' => '1000.00', 'status' => 'active',
                ]);
            });
        } finally {
            DB::table('installment_plans')->where('invoice_id', $invoice->id)->delete();
            DB::table('invoices')->where('id', $invoice->id)->delete();
            DB::table('student_financial_accounts')->where('id', $account->id)->delete();
            DB::table('students')->where('id', $student->id)->delete();
            DB::table('academic_years')->where('id', $year->id)->delete();
            DB::table('branches')->where('id', $branch->id)->delete();
            DB::table('school_profiles')->where('id', $school->id)->delete();
        }
    }
}
