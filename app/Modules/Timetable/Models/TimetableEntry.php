<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Timetable\Enums\DeliveryMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $timetable_version_id
 * @property int $school_class_id
 * @property int $class_subject_requirement_id
 * @property int $timetable_template_period_id
 * @property int $day_of_week
 * @property int|null $classroom_id
 * @property string|null $session_group_id
 * @property DeliveryMode $delivery_mode
 * @property string|null $notes
 */
class TimetableEntry extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'timetable_version_id', 'school_class_id', 'class_subject_requirement_id',
        'timetable_template_period_id', 'day_of_week', 'classroom_id',
        'session_group_id', 'delivery_mode', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'delivery_mode' => DeliveryMode::class,
        ];
    }

    /** @return BelongsTo<TimetableVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(TimetableVersion::class, 'timetable_version_id');
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<ClassSubjectRequirement, $this> */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(ClassSubjectRequirement::class, 'class_subject_requirement_id');
    }

    /** @return BelongsTo<TimetableTemplatePeriod, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(TimetableTemplatePeriod::class, 'timetable_template_period_id');
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /** @return HasMany<TimetableEntryTeacher, $this> */
    public function entryTeachers(): HasMany
    {
        return $this->hasMany(TimetableEntryTeacher::class);
    }
}
