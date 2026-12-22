<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $academic_year_id
 * @property int|null $branch_id
 * @property string $title_en
 * @property string $title_ar
 * @property Carbon $event_date
 * @property string $start_time
 * @property string $end_time
 * @property int $slot_duration_minutes
 * @property string|null $location
 * @property string|null $description
 * @property string $status
 * @property Carbon|null $notified_at
 * @property int|null $created_by
 */
class ParentDay extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'academic_year_id',
        'branch_id',
        'title_en',
        'title_ar',
        'event_date',
        'start_time',
        'end_time',
        'slot_duration_minutes',
        'location',
        'description',
        'status',
        'notified_at',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'slot_duration_minutes' => 'integer',
            'notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<ParentDaySlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(ParentDaySlot::class)->orderBy('start_time');
    }
}
