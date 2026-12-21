<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Modules\Staff\Enums\AvailabilityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Teacher recurring availability foundation for future Phase 10 Timetable Management.
 *
 * @property int $id
 * @property int $teacher_profile_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property AvailabilityType $availability_type
 * @property Carbon|null $effective_from
 * @property Carbon|null $effective_to
 * @property string|null $notes
 */
class TeacherAvailabilityRule extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_profile_id',
        'day_of_week',
        'start_time',
        'end_time',
        'availability_type',
        'effective_from',
        'effective_to',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'availability_type' => AvailabilityType::class,
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }
}
