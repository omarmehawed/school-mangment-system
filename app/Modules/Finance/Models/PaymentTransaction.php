<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;


use App\Concerns\TracksActorAttribution;
use App\Models\User;
use App\Modules\Finance\Enums\PaymentStatus;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Models\Guardian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $reference
 * @property string|null $idempotency_key
 * @property int $branch_id
 * @property int|null $student_financial_account_id
 * @property int|null $guardian_id
 * @property int $payment_method_id
 * @property int|null $cash_drawer_session_id
 * @property string $gateway_code
 * @property string|null $provider_reference
 * @property string $amount
 * @property string $allocated_amount
 * @property string $refunded_amount
 * @property string $currency_code
 * @property PaymentStatus $status
 * @property string $verification_source
 * @property string|null $external_bank_reference
 * @property string|null $under_review_reason
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $expires_at
 * @property int|null $recorded_by
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PaymentTransaction extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'reference',
        'idempotency_key',
        'branch_id',
        'student_financial_account_id',
        'guardian_id',
        'payment_method_id',
        'cash_drawer_session_id',
        'gateway_code',
        'payment_channel',
        'provider_reference',
        'amount',
        'allocated_amount',
        'refunded_amount',
        'currency_code',
        'status',
        'verification_source',
        'external_bank_reference',
        'pos_receipt_path',
        'pos_reference_number',
        'under_review_reason',
        'confirmed_at',
        'expires_at',
        'recorded_by',
        'verified_by',
        'verified_at',
        'metadata',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'allocated_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'confirmed_at' => 'datetime',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<StudentFinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(StudentFinancialAccount::class, 'student_financial_account_id');
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /** @return BelongsTo<CashDrawerSession, $this> */
    public function cashDrawerSession(): BelongsTo
    {
        return $this->belongsTo(CashDrawerSession::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return HasMany<PaymentAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class, 'payment_transaction_id');
    }

    /** @return HasMany<PaymentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class, 'payment_transaction_id');
    }

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'payment_transaction_id');
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'payment_transaction_id');
    }
}
