<?php

declare(strict_types=1);

namespace App\Modules\Students\Enums;

enum EnrollmentStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Withdrawn = 'withdrawn';
    case Transferred = 'transferred';
    case Cancelled = 'cancelled';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Pending => $locale === 'ar' ? 'قيد الانتظار' : 'Pending',
            self::Active => $locale === 'ar' ? 'نشط' : 'Active',
            self::Completed => $locale === 'ar' ? 'مكتمل' : 'Completed',
            self::Withdrawn => $locale === 'ar' ? 'منسحب' : 'Withdrawn',
            self::Transferred => $locale === 'ar' ? 'محوّل' : 'Transferred',
            self::Cancelled => $locale === 'ar' ? 'ملغى' : 'Cancelled',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
