<?php

declare(strict_types=1);

namespace App\Modules\Students\Enums;

enum TransferApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Pending => $locale === 'ar' ? 'بانتظار الموافقة' : 'Pending',
            self::Approved => $locale === 'ar' ? 'معتمد' : 'Approved',
            self::Rejected => $locale === 'ar' ? 'مرفوض' : 'Rejected',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
