<?php

declare(strict_types=1);

namespace App\Modules\Students\Models;

use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\MovementType;
use App\Modules\Students\Enums\TransferApprovalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Controlled Class or Branch transfer movement within an existing annual enrollment.
 *
 * @property int $id
 * @property int $student_enrollment_id
 * @property MovementType $movement_type
 * @property int|null $from_branch_id
 * @property int|null $to_branch_id
 * @property int|null $from_grade_level_id
 * @property int|null $to_grade_level_id
 * @property int|null $from_school_class_id
 * @property int|null $to_school_class_id
 * @property Carbon $effective_date
 * @property string $reason
 * @property int|null $requested_by
 * @property int|null $approved_by
 * @property TransferApprovalStatus $approval_status
 * @property string|null $notes
 */
class StudentEnrollmentMovement extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_enrollment_id',
        'movement_type',
        'from_branch_id',
        'to_branch_id',
        'from_grade_level_id',
        'to_grade_level_id',
        'from_school_class_id',
        'to_school_class_id',
        'effective_date',
        'reason',
        'requested_by',
        'approved_by',
        'approval_status',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'movement_type' => MovementType::class,
            'effective_date' => 'date',
            'approval_status' => TransferApprovalStatus::class,
        ];
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function fromGradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'from_grade_level_id');
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function toGradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'to_grade_level_id');
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function fromSchoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'from_school_class_id');
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function toSchoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'to_school_class_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
