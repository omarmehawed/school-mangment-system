<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int|null $primary_payer_guardian_id
 * @property int $branch_id
 * @property string $account_number
 * @property string $currency_code
 * @property string $balance
 * @property string $total_charged
 * @property string $total_discounted
 * @property string $total_paid
 * @property string $total_refunded
 * @property string $unallocated_credit
 * @property string $status
 * @property bool $portal_access_blocked
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class StudentFinancialAccount extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'primary_payer_guardian_id',
        'branch_id',
        'account_number',
        'currency_code',
        'balance',
        'total_charged',
        'total_discounted',
        'total_paid',
        'total_refunded',
        'unallocated_credit',
        'status',
        'portal_access_blocked',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'total_charged' => 'decimal:2',
            'total_discounted' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'total_refunded' => 'decimal:2',
            'unallocated_credit' => 'decimal:2',
            'portal_access_blocked' => 'boolean',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function primaryPayerGuardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'primary_payer_guardian_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<Charge, $this> */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class, 'student_financial_account_id');
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'student_financial_account_id');
    }

    /** @return HasMany<InstallmentPlan, $this> */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class, 'student_financial_account_id');
    }

    /** @return HasMany<PaymentTransaction, $this> */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class, 'student_financial_account_id');
    }

    /** @return HasMany<FinancialAdjustment, $this> */
    public function adjustments(): HasMany
    {
        return $this->hasMany(FinancialAdjustment::class, 'student_financial_account_id');
    }
}
