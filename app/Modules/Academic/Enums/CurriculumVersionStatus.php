<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum CurriculumVersionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Retired = 'retired';
    case Archived = 'archived';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::Active => $locale === 'ar' ? 'نشط' : 'Active',
            self::Retired => $locale === 'ar' ? 'متقاعد' : 'Retired',
            self::Archived => $locale === 'ar' ? 'مؤرشف' : 'Archived',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $s): string => $s->value, self::cases());
    }
}
