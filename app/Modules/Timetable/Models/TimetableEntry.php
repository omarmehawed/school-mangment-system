<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Models;

use App\Models\User;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Timetable\Enums\DeliveryMode;
use App\Modules\Timetable\Enums\EntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Single source of truth for a scheduled period slot.
 * All Class, Teacher, Classroom, Daily, and Branch views are derived from this table.
 *
 * @property int $id
 * @property int $timetable_version_id
 * @property int $school_class_id
 * @property int $day_of_week
 * @property int $timetable_template_period_id
 * @property int|null $subject_id
 * @property int|null $academic_department_id
 * @property int|null $classroom_id
 * @property EntryType $entry_type
 * @property DeliveryMode $delivery_mode
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property string|null $notes
 */
class TimetableEntry extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'timetable_version_id',
        'school_class_id',
        'day_of_week',
        'timetable_template_period_id',
        'subject_id',
        'academic_department_id',
        'classroom_id',
        'entry_type',
        'delivery_mode',
        'created_by',
        'updated_by',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'entry_type' => EntryType::class,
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

    /** @return BelongsTo<TimetableTemplatePeriod, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(TimetableTemplatePeriod::class, 'timetable_template_period_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<AcademicDepartment, $this> */
    public function academicDepartment(): BelongsTo
    {
        return $this->belongsTo(AcademicDepartment::class);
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

    /** @return HasMany<TimetableChangeRequest, $this> */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(TimetableChangeRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
