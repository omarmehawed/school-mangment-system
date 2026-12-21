<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum LeaveRequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::Submitted => $locale === 'ar' ? 'مقدّم للمراجعة' : 'Submitted',
            self::Approved => $locale === 'ar' ? 'معتمد' : 'Approved',
            self::Rejected => $locale === 'ar' ? 'مرفوض' : 'Rejected',
            self::Cancelled => $locale === 'ar' ? 'ملغى' : 'Cancelled',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
