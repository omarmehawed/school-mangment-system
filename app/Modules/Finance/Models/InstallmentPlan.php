<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_financial_account_id
 * @property int|null $invoice_id
 * @property int $academic_year_id
 * @property string $plan_number
 * @property string $name_en
 * @property string $name_ar
 * @property string $schedule_type
 * @property string $allocation_policy
 * @property int $installment_count
 * @property int $grace_period_days
 * @property bool $late_fee_enabled
 * @property string|null $late_fee_amount
 * @property string $total_planned_amount
 * @property string $status
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class InstallmentPlan extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_financial_account_id',
        'invoice_id',
        'academic_year_id',
        'plan_number',
        'name_en',
        'name_ar',
        'schedule_type',
        'allocation_policy',
        'installment_count',
        'grace_period_days',
        'late_fee_enabled',
        'late_fee_amount',
        'total_planned_amount',
        'status',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'installment_count' => 'integer',
            'grace_period_days' => 'integer',
            'late_fee_enabled' => 'boolean',
            'late_fee_amount' => 'decimal:2',
            'total_planned_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<StudentFinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(StudentFinancialAccount::class, 'student_financial_account_id');
    }

    /** @return BelongsTo<StudentFinancialAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->financialAccount();
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Installment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class, 'installment_plan_id');
    }
}
