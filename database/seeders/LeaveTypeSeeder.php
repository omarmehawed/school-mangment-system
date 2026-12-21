<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $defaults = [
            ['code' => 'ANNUAL', 'name_en' => 'Annual Leave', 'name_ar' => 'إجازة سنوية', 'is_paid' => true, 'requires_approval' => true, 'requires_attachment' => false, 'allow_negative_balance' => false, 'max_days_per_request' => 21, 'annual_allowance_days' => 21.0, 'carry_over_days' => 5.0],
            ['code' => 'SICK', 'name_en' => 'Sick Leave', 'name_ar' => 'إجازة مرضية', 'is_paid' => true, 'requires_approval' => true, 'requires_attachment' => true, 'allow_negative_balance' => false, 'max_days_per_request' => 15, 'annual_allowance_days' => 15.0, 'carry_over_days' => 0.0],
            ['code' => 'EMERGENCY', 'name_en' => 'Emergency Leave', 'name_ar' => 'إجازة عارضة', 'is_paid' => true, 'requires_approval' => true, 'requires_attachment' => false, 'allow_negative_balance' => false, 'max_days_per_request' => 3, 'annual_allowance_days' => 6.0, 'carry_over_days' => 0.0],
            ['code' => 'UNPAID', 'name_en' => 'Unpaid Leave', 'name_ar' => 'إجازة بدون أجر', 'is_paid' => false, 'requires_approval' => true, 'requires_attachment' => false, 'allow_negative_balance' => true, 'max_days_per_request' => 30, 'annual_allowance_days' => 0.0, 'carry_over_days' => 0.0],
            ['code' => 'MATERNITY', 'name_en' => 'Maternity Leave', 'name_ar' => 'إجازة وضع', 'is_paid' => true, 'requires_approval' => true, 'requires_attachment' => true, 'allow_negative_balance' => false, 'max_days_per_request' => 90, 'annual_allowance_days' => 90.0, 'carry_over_days' => 0.0],
            ['code' => 'OTHER', 'name_en' => 'Other Leave', 'name_ar' => 'إجازة أخرى', 'is_paid' => false, 'requires_approval' => true, 'requires_attachment' => false, 'allow_negative_balance' => true, 'max_days_per_request' => 10, 'annual_allowance_days' => 0.0, 'carry_over_days' => 0.0],
        ];

        foreach ($defaults as $row) {
            DB::table('leave_types')->updateOrInsert(
                ['code' => $row['code']],
                [
                    ...$row,
                    'status' => 'active',
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }
}
