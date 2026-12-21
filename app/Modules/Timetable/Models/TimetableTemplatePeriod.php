<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Modules\Timetable\Enums\PeriodType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $timetable_template_id
 * @property string $period_name_en
 * @property string $period_name_ar
 * @property int $period_number
 * @property int|null $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property PeriodType $period_type
 * @property int $display_order
 * @property string $status
 */
class TimetableTemplatePeriod extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'timetable_template_id', 'period_name_en', 'period_name_ar',
        'period_number', 'day_of_week', 'start_time', 'end_time',
        'period_type', 'display_order', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'day_of_week' => 'integer',
            'period_type' => PeriodType::class,
            'display_order' => 'integer',
        ];
    }

    /** @return BelongsTo<TimetableTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(TimetableTemplate::class, 'timetable_template_id');
    }

    public function durationMinutes(): int
    {
        $start = strtotime('1970-01-01 '.$this->start_time);
        $end = strtotime('1970-01-01 '.$this->end_time);

        if ($start === false || $end === false || $end <= $start) {
            return 0;
        }

        return (int) round(($end - $start) / 60);
    }
}
