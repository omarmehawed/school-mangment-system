<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only financial adjustment / credit note / debit note (D11).
 *
 * @property int $id
 * @property string $adjustment_number
 * @property int $student_financial_account_id
 * @property int|null $charge_id
 * @property int $branch_id
 * @property string $adjustment_type
 * @property string $currency_code
 * @property string $amount
 * @property string $direction
 * @property string $status
 * @property string $reason
 * @property int $requested_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 */
class FinancialAdjustment extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'adjustment_number',
        'student_financial_account_id',
        'charge_id',
        'branch_id',
        'adjustment_type',
        'currency_code',
        'amount',
        'direction',
        'status',
        'reason',
        'requested_by',
        'approved_by',
        'approved_at',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudentFinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(StudentFinancialAccount::class, 'student_financial_account_id');
    }

    /** @return BelongsTo<Charge, $this> */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
