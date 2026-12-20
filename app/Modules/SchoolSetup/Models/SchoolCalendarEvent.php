<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use App\Modules\SchoolSetup\Enums\CalendarEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property int|null $branch_id
 * @property int|null $academic_year_id
 * @property string $name_en
 * @property string $name_ar
 * @property CalendarEventType $event_type
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property string|null $start_time
 * @property string|null $end_time
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property string $status
 */
class SchoolCalendarEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'branch_id',
        'academic_year_id',
        'name_en',
        'name_ar',
        'event_type',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'description_en',
        'description_ar',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => CalendarEventType::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
