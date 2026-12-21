<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum SchoolClassification: string
{
    case Private = 'private';
    case Public = 'public';
    case International = 'international';
    case Language = 'language';
    case National = 'national';
    case Other = 'other';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Private => $locale === 'ar' ? 'مدرسة خاصة' : 'Private School',
            self::Public => $locale === 'ar' ? 'مدرسة حكومية' : 'Public School',
            self::International => $locale === 'ar' ? 'مدرسة دولية' : 'International School',
            self::Language => $locale === 'ar' ? 'مدرسة لغات' : 'Language School',
            self::National => $locale === 'ar' ? 'مدرسة قومية / وطنية' : 'National School',
            self::Other => $locale === 'ar' ? 'أخرى' : 'Other',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
