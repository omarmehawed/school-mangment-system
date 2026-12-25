<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\PaymentAttemptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $attempt_reference
 * @property int $payment_transaction_id
 * @property int $attempt_number
 * @property string $gateway_code
 * @property string|null $provider_reference
 * @property string $idempotency_key
 * @property string|null $checkout_url
 * @property PaymentAttemptStatus $status
 * @property string|null $failure_reason
 * @property array<string, mixed>|null $safe_metadata
 * @property Carbon $initiated_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PaymentAttempt extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'attempt_reference',
        'payment_transaction_id',
        'attempt_number',
        'gateway_code',
        'provider_reference',
        'idempotency_key',
        'checkout_url',
        'status',
        'failure_reason',
        'safe_metadata',
        'initiated_at',
        'completed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'status' => PaymentAttemptStatus::class,
            'safe_metadata' => 'array',
            'initiated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PaymentTransaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }
}
