<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $run_number
 * @property string $gateway_code
 * @property string $trigger_type
 * @property Carbon $window_from
 * @property Carbon $window_to
 * @property int $checked_count
 * @property int $resolved_count
 * @property int $discrepancy_count
 * @property string $status
 * @property int|null $initiated_by
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ReconciliationRun extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'run_number',
        'gateway_code',
        'trigger_type',
        'window_from',
        'window_to',
        'checked_count',
        'resolved_count',
        'discrepancy_count',
        'status',
        'initiated_by',
        'started_at',
        'finished_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'window_from' => 'datetime',
            'window_to' => 'datetime',
            'checked_count' => 'integer',
            'resolved_count' => 'integer',
            'discrepancy_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    /** @return HasMany<ReconciliationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ReconciliationItem::class, 'reconciliation_run_id');
    }
}
