<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Enums;

enum NoteVisibility: string
{
    case GeneralInternal = 'general_internal';
    case Restricted = 'restricted';
    case HighlyRestricted = 'highly_restricted';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::GeneralInternal => $locale === 'ar' ? 'داخلي عام' : 'General Internal',
            self::Restricted => $locale === 'ar' ? 'مقيّد' : 'Restricted',
            self::HighlyRestricted => $locale === 'ar' ? 'سري للغاية' : 'Highly Restricted',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
