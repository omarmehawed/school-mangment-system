<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\Staff\Enums\LeaveRequestStatus;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $employee_number
 * @property int|null $user_id
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string|null $first_name_en
 * @property string|null $last_name_en
 * @property string|null $first_name_ar
 * @property string|null $last_name_ar
 * @property string|null $gender
 * @property Carbon|null $date_of_birth
 * @property string|null $nationality
 * @property string|null $marital_status
 * @property string|null $national_id
 * @property string|null $phone
 * @property string|null $alternative_phone
 * @property string|null $personal_email
 * @property string|null $address
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_phone
 * @property string|null $emergency_contact_relation
 * @property string|null $photo_path
 * @property int $branch_id
 * @property int|null $school_department_id
 * @property int|null $staff_category_id
 * @property string|null $job_title_en
 * @property string|null $job_title_ar
 * @property StaffType $staff_type
 * @property Carbon $hire_date
 * @property StaffStatus $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class StaffProfile extends Model
{
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'employee_number',
        'user_id',
        'first_name',
        'last_name',
        'first_name_en',
        'last_name_en',
        'first_name_ar',
        'last_name_ar',
        'gender',
        'date_of_birth',
        'nationality',
        'marital_status',
        'national_id',
        'phone',
        'alternative_phone',
        'personal_email',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'photo_path',
        'branch_id',
        'school_department_id',
        'staff_category_id',
        'job_title_en',
        'job_title_ar',
        'staff_type',
        'hire_date',
        'status',
        'notes',
    ];

    /** @var list<string> */
    protected $hidden = [
        'national_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'hire_date' => 'date',
            'national_id' => 'encrypted',
            'staff_type' => StaffType::class,
            'status' => StaffStatus::class,
        ];
    }

    public function fullName(string $locale = 'en'): string
    {
        $single = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
        if ($single !== '') {
            return $single;
        }

        $en = trim(($this->first_name_en ?? '').' '.($this->last_name_en ?? ''));
        $ar = trim(($this->first_name_ar ?? '').' '.($this->last_name_ar ?? ''));

        if ($locale === 'ar') {
            return $ar !== '' ? $ar : $en;
        }

        return $en !== '' ? $en : $ar;
    }

    /**
     * Computed status: returns on_leave if currently inside an approved leave window.
     */
    public function effectiveStatus(?\DateTimeInterface $date = null): StaffStatus
    {
        if ($this->status === StaffStatus::Active && $this->isOnApprovedLeaveOn($date ?? now())) {
            return StaffStatus::OnLeave;
        }

        return $this->status;
    }

    public function isOnApprovedLeaveOn(\DateTimeInterface|string $date): bool
    {
        $day = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : Carbon::parse($date)->toDateString();

        return $this->leaveRequests()
            ->where('status', LeaveRequestStatus::Approved->value)
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->exists();
    }

    /**
     * Reusable query scope for Phase 10/11: staff on approved leave on a given date.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOnApprovedLeaveOnDate(Builder $query, Carbon|string $date): Builder
    {
        $day = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        return $query->whereHas('leaveRequests', static function (Builder $q) use ($day): void {
            $q->where('status', LeaveRequestStatus::Approved->value)
                ->whereDate('start_date', '<=', $day)
                ->whereDate('end_date', '>=', $day);
        });
    }

    /**
     * Branch & department scoped visibility enforcement.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSchoolAdministrator() || $user->hasAnyRole(['Principal', 'HR Manager'])) {
            return $query;
        }

        $branchIds = DB::table('user_branch_assignments')
            ->where('user_id', $user->id)
            ->pluck('branch_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($user->hasRole('Department Head')) {
            $deptIds = SchoolDepartment::query()
                ->where('head_user_id', $user->id)
                ->pluck('id')
                ->all();

            if ($deptIds !== []) {
                return $query->whereIn('school_department_id', $deptIds);
            }
        }

        if ($branchIds !== []) {
            return $query->whereIn('branch_id', $branchIds);
        }

        if ($user->can('staff.view')) {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<SchoolDepartment, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(SchoolDepartment::class, 'school_department_id');
    }

    /** @return BelongsTo<StaffCategory, $this> */
    public function staffCategory(): BelongsTo
    {
        return $this->belongsTo(StaffCategory::class, 'staff_category_id');
    }

    /** @return HasOne<TeacherProfile, $this> */
    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class);
    }

    /** @return HasMany<FloorSupervisorAssignment, $this> */
    public function floorSupervisorAssignments(): HasMany
    {
        return $this->hasMany(FloorSupervisorAssignment::class);
    }

    /** @return HasMany<StaffContract, $this> */
    public function contracts(): HasMany
    {
        return $this->hasMany(StaffContract::class);
    }

    /** @return HasMany<StaffDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(StaffDocument::class);
    }

    /** @return HasMany<LeaveBalance, $this> */
    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    /** @return HasMany<LeaveRequest, $this> */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** @return HasMany<StaffActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(StaffActivityLog::class);
    }

    /** @return HasMany<EmploymentRecord, $this> */
    public function employmentRecords(): HasMany
    {
        return $this->hasMany(EmploymentRecord::class)->orderByDesc('start_date');
    }

    /** @return HasMany<EmployeeBranchAssignment, $this> */
    public function branchAssignments(): HasMany
    {
        return $this->hasMany(EmployeeBranchAssignment::class)->orderByDesc('effective_from');
    }

    /** @return HasMany<EmployeeQualification, $this> */
    public function employeeQualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class)->orderByDesc('graduation_date');
    }

    /** @return HasMany<EmployeeExperience, $this> */
    public function employeeExperiences(): HasMany
    {
        return $this->hasMany(EmployeeExperience::class)->orderByDesc('start_date');
    }

    /** @return HasMany<EmployeeCertification, $this> */
    public function employeeCertifications(): HasMany
    {
        return $this->hasMany(EmployeeCertification::class)->orderByDesc('issue_date');
    }
}
