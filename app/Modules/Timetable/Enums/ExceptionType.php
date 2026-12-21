<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum ExceptionType: string
{
    case Moved = 'moved';
    case Cancelled = 'cancelled';
    case RoomChanged = 'room_changed';
    case TimeAdjusted = 'time_adjusted';

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::Moved => $isAr ? 'نقل الحصة' : 'Session Moved',
            self::Cancelled => $isAr ? 'إلغاء الحصة' : 'Session Cancelled',
            self::RoomChanged => $isAr ? 'تغيير القاعة' : 'Classroom Changed',
            self::TimeAdjusted => $isAr ? 'تعديل الوقت' : 'Time Adjusted',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
