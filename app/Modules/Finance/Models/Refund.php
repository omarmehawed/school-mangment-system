<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\Finance\Enums\RefundStatus;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only refund record (D11).
 *
 * @property int $id
 * @property string $refund_number
 * @property string|null $idempotency_key
 * @property int $payment_transaction_id
 * @property int|null $student_financial_account_id
 * @property int $branch_id
 * @property string $refund_type
 * @property string $refund_method
 * @property string $currency_code
 * @property string $amount
 * @property string $reason
 * @property RefundStatus $status
 * @property string|null $gateway_refund_reference
 * @property int $requested_by
 * @property int|null $approved_by
 * @property int|null $processed_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 */
class Refund extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'refund_number',
        'idempotency_key',
        'payment_transaction_id',
        'student_financial_account_id',
        'branch_id',
        'refund_type',
        'refund_method',
        'currency_code',
        'amount',
        'reason',
        'reason_code',
        'refund_date',
        'status',
        'gateway_refund_reference',
        'external_reference',
        'evidence_file_id',
        'requested_by',
        'approved_by',
        'confirmed_by',
        'processed_by',
        'approved_at',
        'completed_at',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => RefundStatus::class,
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PaymentTransaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    /** @return BelongsTo<StudentFinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(StudentFinancialAccount::class, 'student_financial_account_id');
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

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
