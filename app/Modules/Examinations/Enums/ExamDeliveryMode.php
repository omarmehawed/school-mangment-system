<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Enums;

enum ExamDeliveryMode: string
{
    case Paper = 'paper';
    case Online = 'online';
}
