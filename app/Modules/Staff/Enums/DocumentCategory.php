<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum DocumentCategory: string
{
    case Qualification = 'qualification';
    case Contract = 'contract';
    case Id = 'id';
    case Cv = 'cv';
    case Certificate = 'certificate';
    case Other = 'other';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Qualification => $locale === 'ar' ? 'مؤهل دراسي' : 'Qualification',
            self::Contract => $locale === 'ar' ? 'عقد عمل' : 'Contract',
            self::Id => $locale === 'ar' ? 'إثبات هوية' : 'National ID / Passport',
            self::Cv => $locale === 'ar' ? 'السيرة الذاتية' : 'CV / Resume',
            self::Certificate => $locale === 'ar' ? 'شهادة تدريب' : 'Certificate',
            self::Other => $locale === 'ar' ? 'أخرى' : 'Other',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
