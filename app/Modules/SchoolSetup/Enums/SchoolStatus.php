<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum SchoolStatus: string
{
    case SetupIncomplete = 'setup_incomplete';
    case Active = 'active';
    case TemporarilyClosed = 'temporarily_closed';
    case Archived = 'archived';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::SetupIncomplete => $locale === 'ar' ? 'الإعداد غير مكتمل' : 'Setup Incomplete',
            self::Active => $locale === 'ar' ? 'نشطة' : 'Active',
            self::TemporarilyClosed => $locale === 'ar' ? 'مغلقة مؤقتاً' : 'Temporarily Closed',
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
