<?php

declare(strict_types=1);

namespace App\Modules\Students\Enums;

enum StudentStatus: string
{
    case Prospective = 'prospective';
    case Active = 'active';
    case Inactive = 'inactive';
    case Withdrawn = 'withdrawn';
    case Graduated = 'graduated';
    case Archived = 'archived';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Prospective => $locale === 'ar' ? 'متقدم محتمل' : 'Prospective',
            self::Active => $locale === 'ar' ? 'نشط' : 'Active',
            self::Inactive => $locale === 'ar' ? 'غير نشط' : 'Inactive',
            self::Withdrawn => $locale === 'ar' ? 'منسحب' : 'Withdrawn',
            self::Graduated => $locale === 'ar' ? 'متخرج' : 'Graduated',
            self::Archived => $locale === 'ar' ? 'مؤرشف' : 'Archived',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Prospective => [self::Active, self::Archived],
            self::Active => [self::Inactive, self::Withdrawn, self::Graduated, self::Archived],
            self::Inactive => [self::Active, self::Withdrawn, self::Archived],
            self::Withdrawn => [self::Active, self::Archived],
            self::Graduated => [self::Archived],
            self::Archived => [self::Inactive],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return $this === $target || in_array($target, $this->allowedTransitions(), true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
