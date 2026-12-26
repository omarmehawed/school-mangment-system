<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    protected $table = 'payroll_items';

    /** @var list<string> */
    protected $fillable = [
        'payroll_run_id',
        'staff_profile_id',
        'role_type',
        'base_salary',
        'allowances_total',
        'bonuses',
        'deductions_total',
        'absence_deduction',
        'net_salary',
        'payment_status',
        'payment_method',
        'paid_at',
        'paid_by',
        'payment_reference',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'allowances_total' => 'decimal:2',
            'bonuses' => 'decimal:2',
            'deductions_total' => 'decimal:2',
            'absence_deduction' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PayrollRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    /** @return BelongsTo<User, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
