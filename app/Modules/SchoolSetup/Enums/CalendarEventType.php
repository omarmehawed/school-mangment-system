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

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::OfficialHoliday => $locale === 'ar' ? 'إجازة رسمية' : 'Official Holiday',
            self::SchoolHoliday => $locale === 'ar' ? 'إجازة مدرسية' : 'School Holiday',
            self::PublicHoliday => $locale === 'ar' ? 'عطلة عامة' : 'Public Holiday',
            self::SchoolEvent => $locale === 'ar' ? 'فعالية مدرسية' : 'School Event',
            self::AcademicEvent => $locale === 'ar' ? 'حدث أكاديمي' : 'Academic Event',
            self::ImportantDate => $locale === 'ar' ? 'تاريخ مهم' : 'Important Date',
            self::SchoolClosure => $locale === 'ar' ? 'إغلاق المدرسة' : 'School Closure',
            self::Other => $locale === 'ar' ? 'أخرى' : 'Other',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
