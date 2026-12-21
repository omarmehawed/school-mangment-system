<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum ContractType: string
{
    case Permanent = 'permanent';
    case FixedTerm = 'fixed_term';
    case PartTime = 'part_time';
    case Hourly = 'hourly';
    case Contractor = 'contractor';
    case Probation = 'probation';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Permanent => $locale === 'ar' ? 'دائم' : 'Permanent',
            self::FixedTerm => $locale === 'ar' ? 'محدد المدة' : 'Fixed Term',
            self::PartTime => $locale === 'ar' ? 'دوام جزئي' : 'Part Time',
            self::Hourly => $locale === 'ar' ? 'بالساعة' : 'Hourly',
            self::Contractor => $locale === 'ar' ? 'متعاقد خارجي' : 'Contractor',
            self::Probation => $locale === 'ar' ? 'فترة اختبار' : 'Probation',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
