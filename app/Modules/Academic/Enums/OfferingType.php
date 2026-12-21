<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum OfferingType: string
{
    case Required = 'required';
    case Elective = 'elective';
    case Optional = 'optional';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Required => $locale === 'ar' ? 'إجبارية' : 'Required',
            self::Elective => $locale === 'ar' ? 'اختيارية' : 'Elective',
            self::Optional => $locale === 'ar' ? 'إضافية' : 'Optional',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
