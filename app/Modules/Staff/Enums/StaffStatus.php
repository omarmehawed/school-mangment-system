<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum StaffStatus: string
{
    case Active = 'active';
    case OnLeave = 'on_leave';
    case Suspended = 'suspended';
    case Resigned = 'resigned';
    case Terminated = 'terminated';
    case Archived = 'archived';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Active => $locale === 'ar' ? 'نشط' : 'Active',
            self::OnLeave => $locale === 'ar' ? 'في إجازة' : 'On Leave',
            self::Suspended => $locale === 'ar' ? 'موقوف مؤقتاً' : 'Suspended',
            self::Resigned => $locale === 'ar' ? 'مستقيل' : 'Resigned',
            self::Terminated => $locale === 'ar' ? 'منتهي الخدمة' : 'Terminated',
            self::Archived => $locale === 'ar' ? 'مؤرشف' : 'Archived',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Active => [self::OnLeave, self::Suspended, self::Resigned, self::Terminated, self::Archived],
            self::OnLeave => [self::Active, self::Suspended, self::Resigned, self::Terminated],
            self::Suspended => [self::Active, self::Resigned, self::Terminated, self::Archived],
            self::Resigned => [self::Active, self::Archived],
            self::Terminated => [self::Archived],
            self::Archived => [self::Active],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
