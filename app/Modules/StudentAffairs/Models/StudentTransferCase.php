<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentEnrollmentMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Administrative transfer case — delegates execution strictly to Phase 08 EnrollmentService.
 *
 * @property int $id
 * @property string $case_number
 * @property int $student_id
 * @property int $student_enrollment_id
 * @property int|null $phase08_movement_id
 * @property string $transfer_type
 * @property int|null $requested_by
 * @property Carbon $requested_at
 * @property string $reason
 * @property int|null $destination_branch_id
 * @property int|null $destination_school_class_id
 * @property int|null $assigned_to_staff_id
 * @property string $administrative_status
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $completed_at
 * @property string|null $notes
 */
class StudentTransferCase extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'case_number',
        'student_id',
        'student_enrollment_id',
        'phase08_movement_id',
        'transfer_type',
        'requested_by',
        'requested_at',
        'reason',
        'destination_branch_id',
        'destination_school_class_id',
        'assigned_to_staff_id',
        'administrative_status',
        'approved_by',
        'approved_at',
        'completed_at',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /** @return BelongsTo<StudentEnrollmentMovement, $this> */
    public function phase08Movement(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollmentMovement::class, 'phase08_movement_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function destinationBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'destination_branch_id');
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function destinationClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'destination_school_class_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'assigned_to_staff_id');
    }
}
