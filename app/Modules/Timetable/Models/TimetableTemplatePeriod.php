<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Modules\Timetable\Enums\PeriodType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'timetable_template_id',
        'period_name_en',
        'period_name_ar',
        'period_number',
        'day_of_week',
        'start_time',
        'end_time',
        'period_type',
        'display_order',
        'status',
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

    /** @return HasMany<TimetableEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class, 'timetable_template_period_id');
    }

    public function durationMinutes(): int
    {
        [$sh, $sm] = array_map('intval', explode(':', substr($this->start_time, 0, 5)));
        [$eh, $em] = array_map('intval', explode(':', substr($this->end_time, 0, 5)));

        return max(0, ($eh * 60 + $em) - ($sh * 60 + $sm));
    }
}
