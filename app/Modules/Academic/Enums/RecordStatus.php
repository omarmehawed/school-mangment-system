<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum RecordStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Archived = 'archived';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Active => $locale === 'ar' ? 'نشط' : 'Active',
            self::Inactive => $locale === 'ar' ? 'غير نشط' : 'Inactive',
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
