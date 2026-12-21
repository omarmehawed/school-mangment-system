<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum SubjectType: string
{
    case Core = 'core';
    case Elective = 'elective';
    case Optional = 'optional';
    case CoCurricular = 'co_curricular';
    case Practical = 'practical';
    case Theoretical = 'theoretical';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Core => $locale === 'ar' ? 'أساسية' : 'Core',
            self::Elective => $locale === 'ar' ? 'اختيارية' : 'Elective',
            self::Optional => $locale === 'ar' ? 'إضافية' : 'Optional',
            self::CoCurricular => $locale === 'ar' ? 'مصاحبة للمنهج' : 'Co-Curricular',
            self::Practical => $locale === 'ar' ? 'عملية' : 'Practical',
            self::Theoretical => $locale === 'ar' ? 'نظرية' : 'Theoretical',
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
