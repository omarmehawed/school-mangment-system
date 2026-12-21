<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum ContractStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Expiring = 'expiring';
    case Expired = 'expired';
    case Renewed = 'renewed';
    case Terminated = 'terminated';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::PendingApproval => $locale === 'ar' ? 'بانتظار الاعتماد' : 'Pending Approval',
            self::Active => $locale === 'ar' ? 'ساري' : 'Active',
            self::Expiring => $locale === 'ar' ? 'قارب على الانتهاء' : 'Expiring',
            self::Expired => $locale === 'ar' ? 'منتهي' : 'Expired',
            self::Renewed => $locale === 'ar' ? 'مجدّد' : 'Renewed',
            self::Terminated => $locale === 'ar' ? 'ملغى / منهي' : 'Terminated',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
