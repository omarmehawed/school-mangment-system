<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use App\Shared\Traits\TracksActorAttribution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Individual payment made toward a School Operating Expense.
 *
 * @property int $id
 * @property int $school_expense_id
 * @property int $branch_id
 * @property int $period_year
 * @property int|null $period_month
 * @property string $amount_paid
 * @property string $payment_method
 * @property Carbon $paid_at
 * @property int|null $paid_by
 * @property string|null $reference_number
 * @property string|null $receipt_path
 * @property string|null $notes
 * @property Carbon|null $voided_at
 * @property int|null $voided_by
 * @property string|null $void_reason
 */
class SchoolExpensePayment extends Model
{
    use SoftDeletes;
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'school_expense_id',
        'branch_id',
        'period_year',
        'period_month',
        'amount_paid',
        'payment_method',
        'paid_at',
        'paid_by',
        'reference_number',
        'receipt_path',
        'notes',
        'created_by',
        'updated_by',
        'deleted_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'amount_paid' => 'decimal:2',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SchoolExpense, $this> */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(SchoolExpense::class, 'school_expense_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
