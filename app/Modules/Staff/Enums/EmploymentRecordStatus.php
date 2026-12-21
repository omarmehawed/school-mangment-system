<?php

declare(strict_types=1);

namespace App\Modules\Staff\Enums;

enum EmploymentRecordStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case OnLeave = 'on_leave';
    case Suspended = 'suspended';
    case Completed = 'completed';
    case Resigned = 'resigned';
    case Terminated = 'terminated';
    case Retired = 'retired';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Pending => $locale === 'ar' ? 'قيد الانتظار' : 'Pending',
            self::Active => $locale === 'ar' ? 'نشط' : 'Active',
            self::OnLeave => $locale === 'ar' ? 'في إجازة' : 'On Leave',
            self::Suspended => $locale === 'ar' ? 'موقوف' : 'Suspended',
            self::Completed => $locale === 'ar' ? 'مكتمل' : 'Completed',
            self::Resigned => $locale === 'ar' ? 'مستقيل' : 'Resigned',
            self::Terminated => $locale === 'ar' ? 'منتهي الخدمة' : 'Terminated',
            self::Retired => $locale === 'ar' ? 'متقاعد' : 'Retired',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Resigned, self::Terminated, self::Retired], true);
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return match ($this) {
            self::Pending => in_array($target, [self::Active, self::Terminated], true),
            self::Active => in_array($target, [self::OnLeave, self::Suspended, self::Completed, self::Resigned, self::Terminated, self::Retired], true),
            self::OnLeave => in_array($target, [self::Active, self::Suspended, self::Resigned, self::Terminated, self::Retired], true),
            self::Suspended => in_array($target, [self::Active, self::Resigned, self::Terminated], true),
            self::Completed, self::Resigned, self::Terminated, self::Retired => false,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
