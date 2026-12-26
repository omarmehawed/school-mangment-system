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
     * Resolve effective credentials: encrypted DB credentials take precedence,
     * falling back to `config("finance.gateways.{$this->code}")` (.env).
     *
     * @return array<string, string>
     */
    public function resolvedCredentials(): array
    {
        $db = is_array($this->credentials) ? $this->credentials : [];
        $env = config("finance.gateways.{$this->code}", []);
        if (! is_array($env)) {
            $env = [];
        }

        $fields = [
            'api_key',
            'secret_key',
            'public_key',
            'hmac_secret',
            'webhook_secret',
            'merchant_code',
            'merchant_id',
            'security_key',
            'card_integration_id',
            'wallet_integration_id',
            'iframe_id',
            'base_url',
            'driver',
            'mode',
        ];

        $resolved = [];
        foreach ($fields as $field) {
            $dbVal = isset($db[$field]) ? trim((string) $db[$field]) : '';
            $envVal = isset($env[$field]) ? trim((string) $env[$field]) : '';
            $resolved[$field] = $dbVal !== '' ? $dbVal : $envVal;
        }

        // Normalize provider-specific aliases
        if ($resolved['secret_key'] === '' && $resolved['security_key'] !== '') {
            $resolved['secret_key'] = $resolved['security_key'];
        }
        if ($resolved['hmac_secret'] === '' && $resolved['webhook_secret'] !== '') {
            $resolved['hmac_secret'] = $resolved['webhook_secret'];
        }
        if ($resolved['merchant_code'] === '' && $resolved['merchant_id'] !== '') {
            $resolved['merchant_code'] = $resolved['merchant_id'];
        }
        if ($resolved['api_key'] === '' && $resolved['merchant_code'] !== '') {
            $resolved['api_key'] = $resolved['merchant_code'];
        }

        return $resolved;
    }

    /**
     * Never expose raw secrets to Inertia/frontend; return masked strings like `••••1234`.
     *
     * @return array<string, string>
     */
    public function maskedCredentials(): array
    {
        $raw = $this->resolvedCredentials();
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

        $raw = $this->resolvedCredentials();
        $apiKey = trim((string) ($raw['api_key'] ?? ''));
        $secretKey = trim((string) ($raw['secret_key'] ?? ''));

        return $apiKey !== '' && $secretKey !== '';
    }

    public function webhookSecret(): string
    {
        $raw = $this->resolvedCredentials();

        return trim((string) ($raw['hmac_secret'] ?? '') !== '' ? (string) $raw['hmac_secret'] : (string) ($raw['secret_key'] ?? ''));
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
     * Sync all .env-defined dynamic online gateways + offline school desk channels.
     */
    public static function ensureDefaultsExist(): void
    {
        app(\App\Modules\Finance\Services\EnvPaymentGatewaySyncService::class)->syncFromConfig();
    }
}
