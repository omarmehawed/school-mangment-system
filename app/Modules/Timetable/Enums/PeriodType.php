<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum PeriodType: string
{
    case Teaching = 'teaching';
    case Break = 'break';
    case Lunch = 'lunch';
    case Assembly = 'assembly';
    case PrayerBreak = 'prayer_break';
    case Activity = 'activity';
    case Study = 'study';
    case Free = 'free';
    case Other = 'other';
}
