<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum ConflictSeverity: string
{
    case Hard = 'hard';
    case Soft = 'soft';

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::Hard => $isAr ? 'تعارض صارم' : 'Hard Conflict',
            self::Soft => $isAr ? 'تحذير مرن' : 'Soft Warning',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
