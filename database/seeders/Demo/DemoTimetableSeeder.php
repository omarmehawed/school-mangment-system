<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Database\Seeder;

final class DemoTimetableSeeder extends Seeder
{
    public function run(): void
    {
        TimetableSetting::current();

        $branch = Branch::query()->orderByDesc('is_default')->first();
        $year = AcademicYear::query()->orderByDesc('is_current')->first();
        if (! $branch || ! $year) {
            return;
        }

        $term = AcademicTerm::query()->where('academic_year_id', $year->id)->orderBy('start_date')->first();

        $template = TimetableTemplate::query()->firstOrCreate(
            ['branch_id' => $branch->id, 'code' => 'MAIN-MORNING'],
            [
                'name_en' => 'Main Morning Schedule',
                'name_ar' => 'الجدول الصباحي الأساسي',
                'shift_name' => 'Morning',
                'status' => 'active',
            ],
        );

        $slots = [
            ['order' => 1, 'num' => 0, 'en' => 'Morning Assembly', 'ar' => 'طابور الصباح', 'start' => '07:30', 'end' => '07:45', 'type' => PeriodType::Assembly],
            ['order' => 2, 'num' => 1, 'en' => 'First Period', 'ar' => 'الحصة الأولى', 'start' => '07:45', 'end' => '08:30', 'type' => PeriodType::Teaching],
            ['order' => 3, 'num' => 2, 'en' => 'Second Period', 'ar' => 'الحصة الثانية', 'start' => '08:30', 'end' => '09:15', 'type' => PeriodType::Teaching],
            ['order' => 4, 'num' => 0, 'en' => 'Break', 'ar' => 'الفسحة', 'start' => '09:15', 'end' => '09:30', 'type' => PeriodType::Break],
            ['order' => 5, 'num' => 3, 'en' => 'Third Period', 'ar' => 'الحصة الثالثة', 'start' => '09:30', 'end' => '10:15', 'type' => PeriodType::Teaching],
            ['order' => 6, 'num' => 4, 'en' => 'Fourth Period', 'ar' => 'الحصة الرابعة', 'start' => '10:15', 'end' => '11:00', 'type' => PeriodType::Teaching],
            ['order' => 7, 'num' => 5, 'en' => 'Fifth Period', 'ar' => 'الحصة الخامسة', 'start' => '11:00', 'end' => '11:45', 'type' => PeriodType::Teaching],
            ['order' => 8, 'num' => 6, 'en' => 'Sixth Period', 'ar' => 'الحصة السادسة', 'start' => '11:45', 'end' => '12:30', 'type' => PeriodType::Teaching],
        ];

        foreach ($slots as $slot) {
            TimetableTemplatePeriod::query()->firstOrCreate(
                [
                    'timetable_template_id' => $template->id,
                    'display_order' => $slot['order'],
                ],
                [
                    'period_name_en' => $slot['en'],
                    'period_name_ar' => $slot['ar'],
                    'period_number' => $slot['num'],
                    'day_of_week' => null,
                    'start_time' => $slot['start'],
                    'end_time' => $slot['end'],
                    'period_type' => $slot['type'],
                    'status' => 'active',
                ],
            );
        }

        TimetableVersion::query()->firstOrCreate(
            [
                'branch_id' => $branch->id,
                'academic_year_id' => $year->id,
                'version_number' => 1,
            ],
            [
                'academic_term_id' => $term?->id,
                'timetable_template_id' => $template->id,
                'name_en' => 'Term 1 Master Timetable',
                'name_ar' => 'الجدول الرئيسي للفصل الأول',
                'status' => TimetableVersionStatus::Draft,
            ],
        );
    }
}
