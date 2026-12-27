<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;


use App\Concerns\TracksActorAttribution;
use App\Modules\Finance\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property DiscountType $discount_type
 * @property string $category
 * @property string $value
 * @property string|null $max_amount
 * @property bool $is_stackable
 * @property int $stack_priority
 * @property bool $requires_approval
 * @property int|null $min_siblings_required
 * @property Carbon|null $valid_from
 * @property Carbon|null $valid_to
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Discount extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'discount_type',
        'category',
        'value',
        'max_amount',
        'is_stackable',
        'stack_priority',
        'requires_approval',
        'min_siblings_required',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'value' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'is_stackable' => 'boolean',
            'stack_priority' => 'integer',
            'requires_approval' => 'boolean',
            'min_siblings_required' => 'integer',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<ChargeDiscount, $this> */
    public function chargeDiscounts(): HasMany
    {
        return $this->hasMany(ChargeDiscount::class, 'discount_id');
    }
}
