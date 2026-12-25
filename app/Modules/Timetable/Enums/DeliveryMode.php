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
}
