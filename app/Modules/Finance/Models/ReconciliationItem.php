<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $reconciliation_run_id
 * @property int $payment_transaction_id
 * @property string $local_status
 * @property string|null $gateway_status
 * @property string $local_amount
 * @property string|null $gateway_amount
 * @property string|null $gateway_currency
 * @property string $resolution_action
 * @property string|null $discrepancy_notes
 * @property array<string, mixed>|null $raw_query_response
 * @property Carbon $checked_at
 */
class ReconciliationItem extends Model
{
    public const null CREATED_AT = null;

    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'reconciliation_run_id',
        'payment_transaction_id',
        'local_status',
        'gateway_status',
        'local_amount',
        'gateway_amount',
        'gateway_currency',
        'resolution_action',
        'discrepancy_notes',
        'raw_query_response',
        'checked_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'local_amount' => 'decimal:2',
            'gateway_amount' => 'decimal:2',
            'raw_query_response' => 'array',
            'checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ReconciliationRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ReconciliationRun::class, 'reconciliation_run_id');
    }

    /** @return BelongsTo<PaymentTransaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }
}
