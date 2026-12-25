<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\Finance\Enums\CashDrawerStatus;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $cashier_user_id
 * @property int|null $verified_by_user_id
 * @property string $session_number
 * @property string $currency_code
 * @property string $opening_float
 * @property string $expected_cash_total
 * @property string|null $counted_cash_total
 * @property string|null $variance_amount
 * @property CashDrawerStatus $status
 * @property string|null $close_notes
 * @property Carbon $opened_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CashDrawerSession extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'cashier_user_id',
        'verified_by_user_id',
        'session_number',
        'currency_code',
        'opening_float',
        'expected_cash_total',
        'counted_cash_total',
        'variance_amount',
        'status',
        'close_notes',
        'opened_at',
        'closed_at',
        'verified_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'opening_float' => 'decimal:2',
            'expected_cash_total' => 'decimal:2',
            'counted_cash_total' => 'decimal:2',
            'variance_amount' => 'decimal:2',
            'status' => CashDrawerStatus::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    /** @return HasMany<PaymentTransaction, $this> */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class, 'cash_drawer_session_id');
    }
}
