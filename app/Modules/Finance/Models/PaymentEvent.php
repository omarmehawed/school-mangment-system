<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only payment event log (D8, D9).
 *
 * @property int $id
 * @property int $payment_transaction_id
 * @property int|null $payment_attempt_id
 * @property string|null $gateway_code
 * @property string $event_type
 * @property string|null $from_status
 * @property string|null $to_status
 * @property string $source
 * @property string|null $external_event_id
 * @property bool $signature_verified
 * @property int|null $actor_user_id
 * @property string|null $reason
 * @property array<string, mixed>|null $payload_snapshot
 * @property Carbon $occurred_at
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 */
class PaymentEvent extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'payment_transaction_id',
        'payment_attempt_id',
        'gateway_code',
        'event_type',
        'from_status',
        'to_status',
        'source',
        'external_event_id',
        'signature_verified',
        'actor_user_id',
        'reason',
        'payload_snapshot',
        'occurred_at',
        'processed_at',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'signature_verified' => 'boolean',
            'payload_snapshot' => 'array',
            'occurred_at' => 'datetime',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PaymentTransaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
