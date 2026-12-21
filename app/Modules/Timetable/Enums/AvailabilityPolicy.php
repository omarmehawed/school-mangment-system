<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Enums;

enum AvailabilityPolicy: string
{
    case BranchHoursAvailable = 'branch_hours_available';
    case RequireExplicitRules = 'require_explicit_rules';

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::BranchHoursAvailable => $isAr ? 'ساعات عمل الفرع متاحة افتراضياً' : 'Branch operating hours available by default',
            self::RequireExplicitRules => $isAr ? 'يتطلب قواعد توافر صريحة' : 'Require explicit availability rules',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
