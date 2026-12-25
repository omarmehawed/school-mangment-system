<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Enums;

enum TeacherRequestCategory: string
{
    case Leave = 'leave';
    case EarlyDeparture = 'early_departure';
    case ScheduleChange = 'schedule_change';
    case Substitution = 'substitution';
    case AbsenceNotice = 'absence_notice';
    case RoomPrep = 'room_prep';
    case Materials = 'materials';
    case Maintenance = 'maintenance';
    case Printing = 'printing';
    case Meeting = 'meeting';
    case TechSupport = 'tech_support';
}
