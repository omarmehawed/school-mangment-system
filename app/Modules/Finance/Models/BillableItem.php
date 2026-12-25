<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $billable_category_id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property string $billing_frequency
 * @property string|null $source_module
 * @property string|null $external_account_code
 * @property bool $is_mandatory
 * @property bool $allow_installments
 * @property bool $allow_discounts
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BillableItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'billable_category_id',
        'code',
        'name_en',
        'name_ar',
        'description_en',
        'description_ar',
        'billing_frequency',
        'source_module',
        'external_account_code',
        'is_mandatory',
        'allow_installments',
        'allow_discounts',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'allow_installments' => 'boolean',
            'allow_discounts' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<BillableCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BillableCategory::class, 'billable_category_id');
    }

    /** @return HasMany<PriceListItem, $this> */
    public function priceListItems(): HasMany
    {
        return $this->hasMany(PriceListItem::class, 'billable_item_id');
    }

    /** @return HasMany<Charge, $this> */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class, 'billable_item_id');
    }
}
