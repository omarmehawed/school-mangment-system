<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum Locale: string
{
    case En = 'en';
    case Ar = 'ar';

    public function direction(): string
    {
        return match ($this) {
            self::Ar => 'rtl',
            self::En => 'ltr',
        };
    }

    public function isRtl(): bool
    {
        return $this === self::Ar;
    }

    public function label(): string
    {
        return match ($this) {
            self::En => 'English',
            self::Ar => 'العربية',
        };
    }
}
