<?php

declare(strict_types=1);

namespace App\Modules\Auth\Enums;

enum AuthorizationScope: string
{
    case SchoolWide = 'school_wide';
    case BranchScoped = 'branch_scoped';
    case ClassScoped = 'class_scoped';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::SchoolWide => $locale === 'ar' ? 'على مستوى المدرسة' : 'School-Wide',
            self::BranchScoped => $locale === 'ar' ? 'على مستوى الفرع' : 'Branch-Scoped',
            self::ClassScoped => $locale === 'ar' ? 'على مستوى الفصل' : 'Class-Scoped',
        };
    }
}
