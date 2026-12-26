<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

/**
 * @property int $id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property string $provider_type
 * @property bool $is_active
 * @property bool $is_default
 * @property string $allowed_methods
 * @property array<string, string>|null $credentials
 * @property array<string, mixed>|null $config
 */
class PaymentGateway extends Model
{
    public const METHOD_CARD_ONLY = 'card_only';

    public const METHOD_WALLET_ONLY = 'wallet_only';

    public const METHOD_CARD_AND_WALLET = 'card_and_wallet';

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'provider_type',
        'is_active',
        'is_default',
        'allowed_methods',
        'credentials',
        'config',
    ];

    /** @var list<string> */
    protected $hidden = [
        'credentials',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'credentials' => 'encrypted:array',
            'config' => 'array',
        ];
    }

    /** @return HasMany<PaymentGatewayCategoryRoute, $this> */
    public function categoryRoutes(): HasMany
    {
        return $this->hasMany(PaymentGatewayCategoryRoute::class);
    }

    /**
     * Never expose raw secrets to Inertia/frontend; return masked strings like `••••1234`.
     *
     * @return array<string, string>
     */
    public function maskedCredentials(): array
    {
        $raw = is_array($this->credentials) ? $this->credentials : [];
        $masked = [];

        foreach (['api_key', 'secret_key', 'hmac_secret', 'merchant_code'] as $field) {
            $val = isset($raw[$field]) ? trim((string) $raw[$field]) : '';
            if ($val === '') {
                $masked[$field] = '';
            } elseif (strlen($val) <= 4) {
                $masked[$field] = '••••';
            } else {
                $masked[$field] = '••••'.substr($val, -4);
            }
        }

        return $masked;
    }

    public function hasLiveCredentials(): bool
    {
        if ($this->provider_type === 'offline') {
            return true;
        }

        $raw = is_array($this->credentials) ? $this->credentials : [];
        $apiKey = trim((string) ($raw['api_key'] ?? ''));
        $secretKey = trim((string) ($raw['secret_key'] ?? ''));

        return $apiKey !== '' && $secretKey !== '';
    }

    public function webhookSecret(): string
    {
        $raw = is_array($this->credentials) ? $this->credentials : [];

        return trim((string) ($raw['hmac_secret'] ?? $raw['secret_key'] ?? ''));
    }

    public function supportsMethod(string $method): bool
    {
        return match ($this->allowed_methods) {
            self::METHOD_CARD_ONLY => $method === 'card',
            self::METHOD_WALLET_ONLY => $method === 'wallet',
            default => in_array($method, ['card', 'wallet'], true),
        };
    }

    /**
     * Ensure standard Egyptian & school offline payment gateways exist in the table.
     */
    public static function ensureDefaultsExist(): void
    {
        if (! Schema::hasTable('payment_gateways')) {
            return;
        }

        $defaults = [
            ['code' => 'paymob', 'name_en' => 'Paymob', 'name_ar' => 'باي موب (Paymob)', 'provider_type' => 'online', 'is_active' => false, 'is_default' => false, 'allowed_methods' => self::METHOD_CARD_AND_WALLET],
            ['code' => 'fawry', 'name_en' => 'Fawry', 'name_ar' => 'فوري (Fawry)', 'provider_type' => 'online', 'is_active' => false, 'is_default' => false, 'allowed_methods' => self::METHOD_CARD_AND_WALLET],
            ['code' => 'kashier', 'name_en' => 'Kashier', 'name_ar' => 'كاشير (Kashier)', 'provider_type' => 'online', 'is_active' => false, 'is_default' => false, 'allowed_methods' => self::METHOD_CARD_AND_WALLET],
            ['code' => 'school_cash', 'name_en' => 'Cash at School', 'name_ar' => 'نقدي في المدرسة', 'provider_type' => 'offline', 'is_active' => true, 'is_default' => false, 'allowed_methods' => self::METHOD_CARD_AND_WALLET],
            ['code' => 'school_pos_visa', 'name_en' => 'POS Visa at School', 'name_ar' => 'فيزا ماكينة POS بالمدرسة', 'provider_type' => 'offline', 'is_active' => true, 'is_default' => false, 'allowed_methods' => self::METHOD_CARD_ONLY],
        ];

        foreach ($defaults as $row) {
            self::query()->firstOrCreate(['code' => $row['code']], $row);
        }
    }
}
