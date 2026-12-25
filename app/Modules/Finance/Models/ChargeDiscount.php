<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Models\User;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $charge_id
 * @property int|null $discount_id
 * @property string $discount_name_en_snapshot
 * @property string $discount_name_ar_snapshot
 * @property DiscountType $discount_type_snapshot
 * @property string $value_snapshot
 * @property string $calculated_amount
 * @property DiscountStatus $status
 * @property string|null $reason
 * @property int $requested_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 */
class ChargeDiscount extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'charge_id',
        'discount_id',
        'discount_name_en_snapshot',
        'discount_name_ar_snapshot',
        'discount_type_snapshot',
        'value_snapshot',
        'calculated_amount',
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
            'discount_type_snapshot' => DiscountType::class,
            'value_snapshot' => 'decimal:2',
            'calculated_amount' => 'decimal:2',
            'status' => DiscountStatus::class,
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Charge, $this> */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /** @return BelongsTo<Discount, $this> */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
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
