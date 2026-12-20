<?php

declare(strict_types=1);

namespace App\Modules\Auth\Enums;

enum AccountStatus: string
{
    case PendingActivation = 'pending_activation';
    case Active = 'active';
    case Suspended = 'suspended';
    case Disabled = 'disabled';
    case Archived = 'archived';

    public function canAuthenticate(): bool
    {
        return $this === self::Active;
    }

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::PendingActivation => $locale === 'ar' ? 'بانتظار التفعيل' : 'Pending Activation',
            self::Active => $locale === 'ar' ? 'نشط' : 'Active',
            self::Suspended => $locale === 'ar' ? 'موقوف مؤقتاً' : 'Suspended',
            self::Disabled => $locale === 'ar' ? 'معطّل' : 'Disabled',
            self::Archived => $locale === 'ar' ? 'مؤرشف' : 'Archived',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
