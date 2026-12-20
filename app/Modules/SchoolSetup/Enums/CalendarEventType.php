<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum CalendarEventType: string
{
    case OfficialHoliday = 'official_holiday';
    case SchoolHoliday = 'school_holiday';
    case PublicHoliday = 'public_holiday';
    case SchoolEvent = 'school_event';
    case AcademicEvent = 'academic_event';
    case ImportantDate = 'important_date';
    case SchoolClosure = 'school_closure';
    case Other = 'other';

    public function isHoliday(): bool
    {
        return in_array($this, [self::OfficialHoliday, self::SchoolHoliday, self::PublicHoliday], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
