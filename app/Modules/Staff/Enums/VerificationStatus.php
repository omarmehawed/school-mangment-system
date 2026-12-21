<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum VerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case RequiresReview = 'requires_review';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Pending => $locale === 'ar' ? 'قيد الانتظار' : 'Pending',
            self::Verified => $locale === 'ar' ? 'موثّق' : 'Verified',
            self::Rejected => $locale === 'ar' ? 'مرفوض' : 'Rejected',
            self::RequiresReview => $locale === 'ar' ? 'يتطلب مراجعة' : 'Requires Review',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
