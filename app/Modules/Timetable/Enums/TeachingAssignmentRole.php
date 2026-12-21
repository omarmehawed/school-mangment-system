<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum TeachingAssignmentRole: string
{
    case Primary = 'primary';
    case CoTeacher = 'co_teacher';
    case Assistant = 'assistant';

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::Primary => $isAr ? 'معلم أساسي' : 'Primary Teacher',
            self::CoTeacher => $isAr ? 'معلم مشارك' : 'Co-Teacher',
            self::Assistant => $isAr ? 'معلم مساعد' : 'Assistant Teacher',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
