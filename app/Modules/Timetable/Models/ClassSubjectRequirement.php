<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\DeliveryMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_class_id
 * @property int $subject_offering_id
 * @property int $weekly_periods_required
 * @property int|null $max_periods_per_day
 * @property list<int>|null $preferred_days
 * @property bool $consecutive_periods_preferred
 * @property int|null $minimum_separation_days
 * @property string|null $required_classroom_type
 * @property list<string>|null $required_facilities
 * @property bool $requires_physical_classroom
 * @property DeliveryMode $delivery_mode
 * @property string $status
 * @property string|null $notes
 */
class ClassSubjectRequirement extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'school_class_id',
        'subject_offering_id',
        'weekly_periods_required',
        'max_periods_per_day',
        'preferred_days',
        'consecutive_periods_preferred',
        'minimum_separation_days',
        'required_classroom_type',
        'required_facilities',
        'requires_physical_classroom',
        'delivery_mode',
        'status',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weekly_periods_required' => 'integer',
            'max_periods_per_day' => 'integer',
            'preferred_days' => 'array',
            'consecutive_periods_preferred' => 'boolean',
            'minimum_separation_days' => 'integer',
            'required_facilities' => 'array',
            'requires_physical_classroom' => 'boolean',
            'delivery_mode' => DeliveryMode::class,
        ];
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<SubjectOffering, $this> */
    public function subjectOffering(): BelongsTo
    {
        return $this->belongsTo(SubjectOffering::class);
    }

    /** @return HasMany<TeachingAssignment, $this> */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }
}
