<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property string $channel_type
 * @property string $gateway_driver
 * @property bool $requires_verification
 * @property bool $requires_cash_drawer
 * @property bool $is_active
 * @property string|null $external_account_code
 * @property array<string, mixed>|null $config_json
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PaymentMethod extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'channel_type',
        'gateway_driver',
        'requires_verification',
        'requires_cash_drawer',
        'is_active',
        'external_account_code',
        'config_json',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'requires_verification' => 'boolean',
            'requires_cash_drawer' => 'boolean',
            'is_active' => 'boolean',
            'config_json' => 'array',
        ];
    }

    /** @return HasMany<PaymentTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class, 'payment_method_id');
    }
}
