<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\PayrollItem;
use App\Modules\Finance\Models\PayrollRun;
use App\Modules\Finance\Models\StaffSalaryProfile;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Support\Facades\DB;

final class PayrollService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertSalaryProfile(int $staffProfileId, array $data, int $actorId): StaffSalaryProfile
    {
        $existing = StaffSalaryProfile::query()->where('staff_profile_id', $staffProfileId)->first();

        $payload = [
            'base_salary' => MoneyMath::normalize((string) ($data['base_salary'] ?? '0')),
            'housing_allowance' => MoneyMath::normalize((string) ($data['housing_allowance'] ?? '0')),
            'transport_allowance' => MoneyMath::normalize((string) ($data['transport_allowance'] ?? '0')),
            'other_allowances' => MoneyMath::normalize((string) ($data['other_allowances'] ?? '0')),
            'social_insurance_deduction' => MoneyMath::normalize((string) ($data['social_insurance_deduction'] ?? '0')),
            'tax_deduction' => MoneyMath::normalize((string) ($data['tax_deduction'] ?? '0')),
            'default_payment_method' => (string) ($data['default_payment_method'] ?? 'cash'),
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account_number' => $data['bank_account_number'] ?? null,
            'effective_from' => $data['effective_from'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'updated_by' => $actorId,
        ];

        if ($existing === null) {
            return StaffSalaryProfile::query()->create([
                ...$payload,
                'staff_profile_id' => $staffProfileId,
                'created_by' => $actorId,
            ]);
        }

        $existing->update($payload);

        return $existing->fresh() ?? $existing;
    }

    public function generateMonthlyRun(int $branchId, int $year, int $month, int $actorId, ?string $title = null): PayrollRun
    {
        return DB::transaction(function () use ($branchId, $year, $month, $actorId, $title): PayrollRun {
            $run = PayrollRun::query()->firstOrCreate(
                ['branch_id' => $branchId, 'year' => $year, 'month' => $month],
                [
                    'title' => $title ?: sprintf('Payroll %04d-%02d', $year, $month),
                    'status' => 'draft',
                    'currency_code' => FinanceCurrency::defaultCode(),
                    'created_by' => $actorId,
                ],
            );

            if ($run->status !== 'draft') {
                throw new \RuntimeException(__('Cannot regenerate an approved or paid payroll run.'));
            }

            $profiles = StaffSalaryProfile::query()
                ->with('staffProfile')
                ->whereHas('staffProfile', static fn ($q) => $q->where('branch_id', $branchId)->where('status', 'active'))
                ->get();

            foreach ($profiles as $profile) {
                $staff = $profile->staffProfile;
                if ($staff === null) {
                    continue;
                }
                $rawType = is_object($staff->staff_type) && property_exists($staff->staff_type, 'value')
                    ? (string) $staff->staff_type->value
                    : (string) $staff->staff_type;
                $roleType = match ($rawType) {
                    'teacher' => 'teacher',
                    'administrative', 'admin' => 'admin',
                    default => 'staff',
                };

                $allowances = MoneyMath::add(
                    MoneyMath::add((string) $profile->housing_allowance, (string) $profile->transport_allowance),
                    (string) $profile->other_allowances,
                );
                $deductions = MoneyMath::add((string) $profile->social_insurance_deduction, (string) $profile->tax_deduction);

                $existingItem = PayrollItem::query()
                    ->where('payroll_run_id', $run->id)
                    ->where('staff_profile_id', $staff->id)
                    ->first();

                $bonuses = $existingItem ? (string) $existingItem->bonuses : '0.00';
                $absence = $existingItem ? (string) $existingItem->absence_deduction : '0.00';

                $grossPlusAllowances = MoneyMath::add(MoneyMath::add((string) $profile->base_salary, $allowances), $bonuses);
                $totalDeductions = MoneyMath::add($deductions, $absence);
                $net = MoneyMath::max('0.00', MoneyMath::sub($grossPlusAllowances, $totalDeductions));

                PayrollItem::query()->updateOrCreate(
                    ['payroll_run_id' => $run->id, 'staff_profile_id' => $staff->id],
                    [
                        'role_type' => $roleType,
                        'base_salary' => (string) $profile->base_salary,
                        'allowances_total' => $allowances,
                        'bonuses' => $bonuses,
                        'deductions_total' => $deductions,
                        'absence_deduction' => $absence,
                        'net_salary' => $net,
                        'payment_method' => $profile->default_payment_method ?: 'cash',
                    ],
                );
            }

            return $this->recalculateRunTotals($run);
        });
    }

    public function adjustItem(PayrollItem $item, string $bonuses, string $absenceDeduction, ?string $notes = null): PayrollItem
    {
        $run = $item->run;
        if ($run === null || $run->status !== 'draft') {
            throw new \RuntimeException(__('Adjustments are only allowed while the payroll run is in draft status.'));
        }

        $b = MoneyMath::normalize($bonuses);
        $a = MoneyMath::normalize($absenceDeduction);
        $grossPlus = MoneyMath::add(MoneyMath::add((string) $item->base_salary, (string) $item->allowances_total), $b);
        $totalDed = MoneyMath::add((string) $item->deductions_total, $a);
        $net = MoneyMath::max('0.00', MoneyMath::sub($grossPlus, $totalDed));

        $item->update([
            'bonuses' => $b,
            'absence_deduction' => $a,
            'net_salary' => $net,
            'notes' => $notes,
        ]);

        $this->recalculateRunTotals($run);

        return $item->fresh() ?? $item;
    }

    public function approveRun(PayrollRun $run, int $actorId): PayrollRun
    {
        if ($run->status !== 'draft') {
            throw new \RuntimeException(__('Only draft payroll runs can be approved.'));
        }

        $this->recalculateRunTotals($run);
        $run->update([
            'status' => 'approved',
            'approved_by' => $actorId,
            'approved_at' => now(),
        ]);

        return $run->fresh() ?? $run;
    }

    public function markItemPaid(PayrollItem $item, int $actorId, ?string $method = null, ?string $reference = null): PayrollItem
    {
        $run = $item->run;
        if ($run === null || $run->status === 'draft') {
            throw new \RuntimeException(__('Payroll run must be approved before paying items.'));
        }

        $item->update([
            'payment_status' => 'paid',
            'payment_method' => $method ?: $item->payment_method,
            'payment_reference' => $reference,
            'paid_at' => now(),
            'paid_by' => $actorId,
        ]);

        // If all items are now paid, mark the entire run as paid
        $unpaidExists = PayrollItem::query()
            ->where('payroll_run_id', $run->id)
            ->where('payment_status', '!=', 'paid')
            ->exists();

        if (! $unpaidExists) {
            $run->update([
                'status' => 'paid',
                'paid_by' => $actorId,
                'paid_at' => now(),
            ]);
        }

        return $item->fresh() ?? $item;
    }

    public function payAllItems(PayrollRun $run, int $actorId, ?string $reference = null): PayrollRun
    {
        if ($run->status === 'draft') {
            throw new \RuntimeException(__('Approve the payroll run before disbursing salaries.'));
        }

        DB::transaction(static function () use ($run, $actorId, $reference): void {
            PayrollItem::query()
                ->where('payroll_run_id', $run->id)
                ->where('payment_status', '!=', 'paid')
                ->update([
                    'payment_status' => 'paid',
                    'payment_reference' => $reference,
                    'paid_at' => now(),
                    'paid_by' => $actorId,
                ]);

            $run->update([
                'status' => 'paid',
                'paid_by' => $actorId,
                'paid_at' => now(),
            ]);
        });

        return $run->fresh() ?? $run;
    }

    public function recalculateRunTotals(PayrollRun $run): PayrollRun
    {
        $items = PayrollItem::query()->where('payroll_run_id', $run->id)->get();

        $gross = '0.00';
        $allowances = '0.00';
        $deductions = '0.00';
        $net = '0.00';

        foreach ($items as $item) {
            $gross = MoneyMath::add($gross, (string) $item->base_salary);
            $allowances = MoneyMath::add($allowances, MoneyMath::add((string) $item->allowances_total, (string) $item->bonuses));
            $deductions = MoneyMath::add($deductions, MoneyMath::add((string) $item->deductions_total, (string) $item->absence_deduction));
            $net = MoneyMath::add($net, (string) $item->net_salary);
        }

        $run->update([
            'total_gross' => $gross,
            'total_allowances' => $allowances,
            'total_deductions' => $deductions,
            'total_net' => $net,
        ]);

        return $run->fresh() ?? $run;
    }

    public static function netMonthlyFromProfile(StaffSalaryProfile $profile): string
    {
        $allow = MoneyMath::add(
            MoneyMath::add((string) $profile->housing_allowance, (string) $profile->transport_allowance),
            (string) $profile->other_allowances,
        );
        $ded = MoneyMath::add((string) $profile->social_insurance_deduction, (string) $profile->tax_deduction);

        return MoneyMath::max('0.00', MoneyMath::sub(MoneyMath::add((string) $profile->base_salary, $allow), $ded));
    }

    public static function staffDisplayName(?StaffProfile $staff, bool $isAr = false): string
    {
        if ($staff === null) {
            return '—';
        }
        $ar = trim(implode(' ', array_filter([$staff->first_name_ar, $staff->last_name_ar])));
        $en = trim(implode(' ', array_filter([$staff->first_name_en, $staff->last_name_en])));
        $raw = trim(implode(' ', array_filter([$staff->first_name, $staff->last_name])));

        return $isAr ? ($ar ?: $en ?: $raw ?: "#{$staff->id}") : ($en ?: $ar ?: $raw ?: "#{$staff->id}");
    }
}
