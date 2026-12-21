<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum DeliveryMode: string
{
    case InPerson = 'in_person';
    case Hybrid = 'hybrid';
    case OnlineSync = 'online_sync';
    case Lab = 'lab';
    case Activity = 'activity';

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::InPerson => $isAr ? 'حضوري' : 'In-Person',
            self::Hybrid => $isAr ? 'مدمج' : 'Hybrid',
            self::OnlineSync => $isAr ? 'عن بُعد متزامن' : 'Live Online',
            self::Lab => $isAr ? 'عملي / معمل' : 'Laboratory',
            self::Activity => $isAr ? 'نشاط' : 'Activity',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
