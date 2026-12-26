<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $billable_category_id
 * @property int $payment_gateway_id
 * @property string $allowed_online_methods
 */
class PaymentGatewayCategoryRoute extends Model
{
    public const POLICY_CARD_ONLY = 'card_only';

    public const POLICY_WALLET_ONLY = 'wallet_only';

    public const POLICY_BOTH = 'both';

    /** @var list<string> */
    protected $fillable = [
        'billable_category_id',
        'payment_gateway_id',
        'allowed_online_methods',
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
