<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $billable_category_id
 * @property int $payment_gateway_id
 */
class PaymentGatewayCategoryRoute extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'billable_category_id',
        'payment_gateway_id',
    ];

    /** @return BelongsTo<BillableCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BillableCategory::class, 'billable_category_id');
    }

    /** @return BelongsTo<PaymentGateway, $this> */
    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }
}
