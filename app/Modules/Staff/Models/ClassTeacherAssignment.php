<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_class_id
 * @property int $teacher_profile_id
 * @property int $academic_year_id
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property bool $is_active
 * @property int|null $assigned_by
 * @property string|null $notes
 */
class ClassTeacherAssignment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'school_class_id',
        'teacher_profile_id',
        'academic_year_id',
        'effective_from',
        'effective_to',
        'is_active',
        'assigned_by',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
