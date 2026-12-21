<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Timetable\Enums\TeachingAssignmentRole;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Single source of truth for Teacher-to-Subject-to-Class teaching assignments (Phase 07 + Phase 10).
 *
 * @property int $id
 * @property int $teacher_profile_id
 * @property int $subject_id
 * @property int $school_class_id
 * @property int $academic_year_id
 * @property int|null $academic_term_id
 * @property int|null $class_subject_requirement_id
 * @property int|null $weekly_periods
 * @property bool $is_co_teacher
 * @property TeachingAssignmentRole $assignment_role
 * @property bool $is_active
 * @property string $status
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property int|null $assigned_by
 * @property string|null $notes
 */
class TeachingAssignment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_profile_id',
        'subject_id',
        'school_class_id',
        'academic_year_id',
        'academic_term_id',
        'class_subject_requirement_id',
        'weekly_periods',
        'is_co_teacher',
        'assignment_role',
        'is_active',
        'status',
        'effective_from',
        'effective_to',
        'assigned_by',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weekly_periods' => 'integer',
            'is_co_teacher' => 'boolean',
            'assignment_role' => TeachingAssignmentRole::class,
            'is_active' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    /** @return BelongsTo<ClassSubjectRequirement, $this> */
    public function classSubjectRequirement(): BelongsTo
    {
        return $this->belongsTo(ClassSubjectRequirement::class);
    }

    /** @return BelongsTo<TeacherProfile, $this> */
    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<AcademicTerm, $this> */
    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
