<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Enums;

enum DisciplinaryStatus: string
{
    case Proposed = 'proposed';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Appealed = 'appealed';
    case Overturned = 'overturned';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Proposed => $locale === 'ar' ? 'مقترح' : 'Proposed',
            self::PendingApproval => $locale === 'ar' ? 'بانتظار الاعتماد' : 'Pending Approval',
            self::Approved => $locale === 'ar' ? 'معتمد' : 'Approved',
            self::Active => $locale === 'ar' ? 'ساري التنفيذ' : 'Active',
            self::Completed => $locale === 'ar' ? 'مكتمل' : 'Completed',
            self::Cancelled => $locale === 'ar' ? 'ملغى' : 'Cancelled',
            self::Appealed => $locale === 'ar' ? 'تم التظلم عليه' : 'Appealed',
            self::Overturned => $locale === 'ar' ? 'ملغى بالاستئناف' : 'Overturned',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
