<?php

declare(strict_types=1);

namespace App\Modules\Academic\Enums;

enum ClassroomType: string
{
    case Standard = 'standard';
    case ComputerLab = 'computer_lab';
    case ScienceLab = 'science_lab';
    case Laboratory = 'laboratory';
    case ArtRoom = 'art_room';
    case SportsHall = 'sports_hall';
    case Auditorium = 'auditorium';
    case Other = 'other';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Standard => $locale === 'ar' ? 'قاعة دراسية عادية' : 'Standard Classroom',
            self::ComputerLab => $locale === 'ar' ? 'معمل حاسب آلي' : 'Computer Lab',
            self::ScienceLab => $locale === 'ar' ? 'معمل علوم' : 'Science Lab',
            self::Laboratory => $locale === 'ar' ? 'معمل' : 'Laboratory',
            self::ArtRoom => $locale === 'ar' ? 'قاعة فنون' : 'Art Room',
            self::SportsHall => $locale === 'ar' ? 'صالة رياضية' : 'Sports Hall',
            self::Auditorium => $locale === 'ar' ? 'مسرح / قاعة محاضرات' : 'Auditorium',
            self::Other => $locale === 'ar' ? 'أخرى' : 'Other',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
