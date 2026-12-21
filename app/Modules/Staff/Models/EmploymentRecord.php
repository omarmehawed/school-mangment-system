<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\Staff\Enums\EmploymentRecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Historical employment record for an employee (supports promotions, transfers, re-employment).
 *
 * @property int $id
 * @property int $staff_profile_id
 * @property int $job_position_id
 * @property int $employment_type_id
 * @property int|null $school_department_id
 * @property int|null $reporting_to_staff_id
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property Carbon|null $probation_start_date
 * @property Carbon|null $probation_end_date
 * @property EmploymentRecordStatus $employment_status
 * @property string|null $termination_reason
 * @property string|null $notes
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class EmploymentRecord extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'job_position_id',
        'employment_type_id',
        'school_department_id',
        'reporting_to_staff_id',
        'start_date',
        'end_date',
        'probation_start_date',
        'probation_end_date',
        'employment_status',
        'termination_reason',
        'notes',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'probation_start_date' => 'date',
            'probation_end_date' => 'date',
            'employment_status' => EmploymentRecordStatus::class,
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<JobPosition, $this> */
    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class);
    }

    /** @return BelongsTo<EmploymentType, $this> */
    public function employmentType(): BelongsTo
    {
        return $this->belongsTo(EmploymentType::class);
    }

    /** @return BelongsTo<SchoolDepartment, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(SchoolDepartment::class, 'school_department_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function reportingTo(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'reporting_to_staff_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<EmployeeBranchAssignment, $this> */
    public function branchAssignments(): HasMany
    {
        return $this->hasMany(EmployeeBranchAssignment::class);
    }

    /** @return HasMany<StaffContract, $this> */
    public function contracts(): HasMany
    {
        return $this->hasMany(StaffContract::class);
    }
}
