<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum TimetableVersionStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case Published = 'published';
    case Superseded = 'superseded';
    case Archived = 'archived';

    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Validated;
    }

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::Draft => $isAr ? 'مسودة' : 'Draft',
            self::Validated => $isAr ? 'تم التحقق' : 'Validated',
            self::Published => $isAr ? 'منشور' : 'Published',
            self::Superseded => $isAr ? 'مُستبدل' : 'Superseded',
            self::Archived => $isAr ? 'مؤرشف' : 'Archived',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
