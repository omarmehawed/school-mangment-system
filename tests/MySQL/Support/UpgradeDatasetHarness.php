<?php

declare(strict_types=1);

namespace Tests\MySQL\Support;

use Illuminate\Database\Connection;

/**
 * Seeds a realistic multi-branch legacy dataset on the pre-remediation baseline schema
 * (2026_12_27_999001) and snapshots invariants that every future [Migration] task must preserve.
 */
final class UpgradeDatasetHarness
{
    public const BASELINE_MIGRATION = '2026_12_27_999001_add_phase20_tier_m_performance_composite_indexes';

    /**
     * @return array<string, mixed>
     */
    public static function seed(Connection $db): array
    {
        $now = '2026-12-27 12:00:00';

        $schoolId = $db->table('school_profiles')->insertGetId([
            'name_en' => 'Upgrade Test Academy',
            'name_ar' => 'أكاديمية اختبار الترقية',
            'code' => 'UPG-SCH-01',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $branchA = $db->table('branches')->insertGetId([
            'school_profile_id' => $schoolId,
            'name_en' => 'Cairo Branch',
            'name_ar' => 'فرع القاهرة',
            'code' => 'BR-CAI',
            'is_default' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $branchB = $db->table('branches')->insertGetId([
            'school_profile_id' => $schoolId,
            'name_en' => 'Alexandria Branch',
            'name_ar' => 'فرع الإسكندرية',
            'code' => 'BR-ALX',
            'is_default' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $year2025 = $db->table('academic_years')->insertGetId([
            'school_profile_id' => $schoolId,
            'name_en' => '2025-2026',
            'name_ar' => '٢٠٢٥-٢٠٢٦',
            'code' => 'AY-2025',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $year2026 = $db->table('academic_years')->insertGetId([
            'school_profile_id' => $schoolId,
            'name_en' => '2026-2027',
            'name_ar' => '٢٠٢٦-٢٠٢٧',
            'code' => 'AY-2026',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_current' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $stageId = $db->table('educational_stages')->insertGetId([
            'name_en' => 'Primary',
            'name_ar' => 'الابتدائية',
            'code' => 'STG-PRI',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $gradeId = $db->table('grade_levels')->insertGetId([
            'educational_stage_id' => $stageId,
            'name_en' => 'Grade 4',
            'name_ar' => 'الصف الرابع',
            'code' => 'GRD-4',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $subjectId = $db->table('subjects')->insertGetId([
            'name_en' => 'English',
            'name_ar' => 'اللغة الإنجليزية',
            'code' => 'SUB-ENG',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roomA1 = $db->table('classrooms')->insertGetId([
            'branch_id' => $branchA,
            'name' => 'Room A-101',
            'code' => 'RM-A101',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roomA2 = $db->table('classrooms')->insertGetId([
            'branch_id' => $branchA,
            'name' => 'Room A-102',
            'code' => 'RM-A102',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roomB1 = $db->table('classrooms')->insertGetId([
            'branch_id' => $branchB,
            'name' => 'Room B-201',
            'code' => 'RM-B201',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $student1 = $db->table('students')->insertGetId([
            'student_number' => 'STU-UPG-0001',
            'first_name' => 'Ahmed',
            'last_name' => 'Mohamed',
            'first_name_en' => 'Ahmed',
            'last_name_en' => 'Mohamed',
            'first_name_ar' => 'أحمد',
            'last_name_ar' => 'محمد',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $student2 = $db->table('students')->insertGetId([
            'student_number' => 'STU-UPG-0002',
            'first_name' => 'Mariam',
            'last_name' => 'Hassan',
            'first_name_en' => 'Mariam',
            'last_name_en' => 'Hassan',
            'first_name_ar' => 'مريم',
            'last_name_ar' => 'حسن',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $categoryId = $db->table('billable_categories')->insertGetId([
            'code' => 'TUITION',
            'name_en' => 'Tuition Fees',
            'name_ar' => 'المصروفات الدراسية',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $billableItemId = $db->table('billable_items')->insertGetId([
            'billable_category_id' => $categoryId,
            'code' => 'TUI-G4',
            'name_en' => 'Grade 4 Tuition',
            'name_ar' => 'مصروفات الصف الرابع',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $paymentMethodId = $db->table('payment_methods')->insertGetId([
            'code' => 'CASH',
            'name_en' => 'Cash',
            'name_ar' => 'نقدي',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $account1 = $db->table('student_financial_accounts')->insertGetId([
            'student_id' => $student1,
            'branch_id' => $branchA,
            'account_number' => 'ACC-2026-00001',
            'currency_code' => 'EGP',
            'balance' => '9000.00',
            'total_charged' => '11000.00',
            'total_discounted' => '0.00',
            'total_paid' => '2000.00',
            'total_refunded' => '0.00',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $account2 = $db->table('student_financial_accounts')->insertGetId([
            'student_id' => $student2,
            'branch_id' => $branchB,
            'account_number' => 'ACC-2026-00002',
            'currency_code' => 'USD',
            'balance' => '500.00',
            'total_charged' => '500.00',
            'total_discounted' => '0.00',
            'total_paid' => '0.00',
            'total_refunded' => '0.00',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $charge1 = $db->table('charges')->insertGetId([
            'student_financial_account_id' => $account1,
            'student_id' => $student1,
            'academic_year_id' => $year2026,
            'branch_id' => $branchA,
            'billable_item_id' => $billableItemId,
            'charge_number' => 'CHG-2026-00001',
            'source_type' => 'manual',
            'source_id' => 1,
            'description_en_snapshot' => 'Grade 4 Tuition',
            'description_ar_snapshot' => 'مصروفات الصف الرابع',
            'quantity' => 1,
            'unit_amount' => '11000.00',
            'original_amount' => '11000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'final_amount' => '11000.00',
            'paid_amount' => '2000.00',
            'remaining_amount' => '9000.00',
            'currency_code' => 'EGP',
            'status' => 'partially_paid',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $charge2 = $db->table('charges')->insertGetId([
            'student_financial_account_id' => $account2,
            'student_id' => $student2,
            'academic_year_id' => $year2025,
            'branch_id' => $branchB,
            'billable_item_id' => $billableItemId,
            'charge_number' => 'CHG-2025-00002',
            'source_type' => 'manual',
            'source_id' => 2,
            'description_en_snapshot' => 'Historical USD Tuition',
            'description_ar_snapshot' => 'مصروفات سابقة بالدولار',
            'quantity' => 1,
            'unit_amount' => '500.00',
            'original_amount' => '500.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'final_amount' => '500.00',
            'paid_amount' => '0.00',
            'remaining_amount' => '500.00',
            'currency_code' => 'USD',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $invoice1 = $db->table('invoices')->insertGetId([
            'invoice_number' => 'INV-2026-00001',
            'branch_id' => $branchA,
            'student_financial_account_id' => $account1,
            'student_id' => $student1,
            'academic_year_id' => $year2026,
            'issue_date' => '2026-09-01',
            'due_date' => '2026-09-30',
            'subtotal' => '11000.00',
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'total_amount' => '11000.00',
            'paid_amount' => '2000.00',
            'outstanding_amount' => '9000.00',
            'currency_code' => 'EGP',
            'status' => 'partially_paid',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $db->table('invoice_items')->insert([
            'invoice_id' => $invoice1,
            'charge_id' => $charge1,
            'student_id' => $student1,
            'description' => 'Grade 4 Tuition',
            'description_ar' => 'مصروفات الصف الرابع',
            'quantity' => 1,
            'unit_price' => '11000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'line_total' => '11000.00',
            'created_at' => $now,
        ]);

        $plan1 = $db->table('installment_plans')->insertGetId([
            'student_financial_account_id' => $account1,
            'invoice_id' => $invoice1,
            'academic_year_id' => $year2026,
            'plan_number' => 'PLN-2026-00001',
            'name_en' => 'Legacy Plan Without Charge Link',
            'name_ar' => 'خطة أقساط قديمة',
            'installment_count' => 3,
            'total_planned_amount' => '9000.00',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Legacy installments intentionally seeded with charge_id = null (as ThreePillarFinanceService produced).
        for ($seq = 1; $seq <= 3; $seq++) {
            $db->table('installments')->insert([
                'installment_plan_id' => $plan1,
                'charge_id' => null,
                'sequence_number' => $seq,
                'due_date' => sprintf('2027-0%d-01', $seq),
                'amount_due' => '3000.00',
                'paid_amount' => '0.00',
                'remaining_amount' => '3000.00',
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $payment1 = $db->table('payment_transactions')->insertGetId([
            'reference' => 'PAY-2026-00001',
            'branch_id' => $branchA,
            'student_financial_account_id' => $account1,
            'payment_method_id' => $paymentMethodId,
            'gateway_code' => 'cash_desk',
            'amount' => '2000.00',
            'allocated_amount' => '2000.00',
            'refunded_amount' => '0.00',
            'currency_code' => 'EGP',
            'status' => 'succeeded',
            'confirmed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $db->table('payment_allocations')->insert([
            'payment_transaction_id' => $payment1,
            'charge_id' => $charge1,
            'invoice_id' => $invoice1,
            'installment_id' => null,
            'student_id' => $student1,
            'entry_type' => 'allocation',
            'amount' => '2000.00',
            'created_at' => $now,
        ]);

        // Legacy exam timetable entries with JSON room_ids across two branches.
        $db->table('exam_timetable_entries')->insert([
            [
                'academic_year_id' => $year2026,
                'branch_id' => $branchA,
                'grade_level_id' => $gradeId,
                'subject_id' => $subjectId,
                'exam_date' => '2027-01-15',
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'room_or_committee' => 'Committee A',
                'room_ids' => json_encode([$roomA1, $roomA2]),
                'status' => 'published',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'academic_year_id' => $year2026,
                'branch_id' => $branchB,
                'grade_level_id' => $gradeId,
                'subject_id' => $subjectId,
                'exam_date' => '2027-01-16',
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'room_or_committee' => 'Committee B',
                'room_ids' => json_encode([$roomB1]),
                'status' => 'published',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        return compact(
            'branchA',
            'branchB',
            'year2025',
            'year2026',
            'roomA1',
            'roomA2',
            'roomB1',
            'student1',
            'student2',
            'account1',
            'account2',
            'charge1',
            'charge2',
            'invoice1',
            'plan1',
            'payment1'
        );
    }

    /**
     * Captures counts, decimal sums, document numbers, and branch relationships.
     *
     * @return array<string, mixed>
     */
    public static function snapshot(Connection $db): array
    {
        return [
            'counts' => [
                'branches' => $db->table('branches')->count(),
                'students' => $db->table('students')->count(),
                'accounts' => $db->table('student_financial_accounts')->count(),
                'charges' => $db->table('charges')->count(),
                'invoices' => $db->table('invoices')->count(),
                'invoice_items' => $db->table('invoice_items')->count(),
                'installment_plans' => $db->table('installment_plans')->count(),
                'installments' => $db->table('installments')->count(),
                'payments' => $db->table('payment_transactions')->count(),
                'allocations' => $db->table('payment_allocations')->count(),
                'exam_timetable_entries' => $db->table('exam_timetable_entries')->count(),
            ],
            'sums' => [
                'charges_final' => (string) $db->table('charges')->selectRaw('CAST(SUM(final_amount) AS CHAR) as s')->value('s'),
                'invoices_total' => (string) $db->table('invoices')->selectRaw('CAST(SUM(total_amount) AS CHAR) as s')->value('s'),
                'installments_due' => (string) $db->table('installments')->selectRaw('CAST(SUM(amount_due) AS CHAR) as s')->value('s'),
                'payments_amount' => (string) $db->table('payment_transactions')->selectRaw('CAST(SUM(amount) AS CHAR) as s')->value('s'),
                'allocations_amount' => (string) $db->table('payment_allocations')->selectRaw('CAST(SUM(amount) AS CHAR) as s')->value('s'),
            ],
            'numbers' => [
                'accounts' => $db->table('student_financial_accounts')->orderBy('id')->pluck('account_number')->all(),
                'charges' => $db->table('charges')->orderBy('id')->pluck('charge_number')->all(),
                'invoices' => $db->table('invoices')->orderBy('id')->pluck('invoice_number')->all(),
                'plans' => $db->table('installment_plans')->orderBy('id')->pluck('plan_number')->all(),
                'payments' => $db->table('payment_transactions')->orderBy('id')->pluck('reference')->all(),
            ],
            'currencies' => [
                'accounts' => $db->table('student_financial_accounts')->orderBy('id')->pluck('currency_code')->all(),
                'charges' => $db->table('charges')->orderBy('id')->pluck('currency_code')->all(),
            ],
            'branch_links' => [
                'accounts' => $db->table('student_financial_accounts')->orderBy('id')->pluck('branch_id')->all(),
                'charges' => $db->table('charges')->orderBy('id')->pluck('branch_id')->all(),
                'invoices' => $db->table('invoices')->orderBy('id')->pluck('branch_id')->all(),
                'payments' => $db->table('payment_transactions')->orderBy('id')->pluck('branch_id')->all(),
                'timetables' => $db->table('exam_timetable_entries')->orderBy('id')->pluck('branch_id')->all(),
            ],
        ];
    }
}
