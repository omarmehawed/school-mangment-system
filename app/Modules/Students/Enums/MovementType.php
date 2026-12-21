<?php

declare(strict_types=1);

namespace App\Modules\Students\Enums;

enum MovementType: string
{
    case ClassTransfer = 'class_transfer';
    case BranchTransfer = 'branch_transfer';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::ClassTransfer => $locale === 'ar' ? 'نقل بين الفصول' : 'Class Transfer',
            self::BranchTransfer => $locale === 'ar' ? 'نقل بين الفروع' : 'Branch Transfer',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
