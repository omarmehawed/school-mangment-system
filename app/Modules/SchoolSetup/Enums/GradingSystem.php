<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Enums;

enum GradingSystem: string
{
    case Percentage = 'percentage';
    case Numerical = 'numerical';
    case Letter = 'letter';
    case Descriptive = 'descriptive';
    case PassFail = 'pass_fail';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Percentage => $locale === 'ar' ? 'نسبة مئوية' : 'Percentage',
            self::Numerical => $locale === 'ar' ? 'درجات رقمية' : 'Numerical',
            self::Letter => $locale === 'ar' ? 'تقدير حرفي' : 'Letter Grade',
            self::Descriptive => $locale === 'ar' ? 'تقييم وصفي' : 'Descriptive',
            self::PassFail => $locale === 'ar' ? 'ناجح / راسب' : 'Pass / Fail',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $g): string => $g->value, self::cases());
    }
}
