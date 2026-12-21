<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum AcademicYearStatus: string
{
    case Draft = 'draft';
    case Planned = 'planned';
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::Planned => $locale === 'ar' ? 'مخططة' : 'Planned',
            self::Active => $locale === 'ar' ? 'نشطة' : 'Active',
            self::Closed => $locale === 'ar' ? 'مغلقة' : 'Closed',
            self::Archived => $locale === 'ar' ? 'مؤرشفة' : 'Archived',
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
