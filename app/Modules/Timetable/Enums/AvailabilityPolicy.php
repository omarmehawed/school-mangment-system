<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum AvailabilityPolicy: string
{
    case BranchHoursAvailable = 'branch_hours_available';
    case RequireExplicitRules = 'require_explicit_rules';
}
