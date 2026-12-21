<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Employee work-location branch assignment (strictly separate from user_branch_assignments permissions).
 *
 * @property int $id
 * @property int $staff_profile_id
 * @property int|null $employment_record_id
 * @property int $branch_id
 * @property bool $is_primary
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property string $status
 * @property string|null $notes
 */
class EmployeeBranchAssignment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'employment_record_id',
        'branch_id',
        'is_primary',
        'effective_from',
        'effective_to',
        'status',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<EmploymentRecord, $this> */
    public function employmentRecord(): BelongsTo
    {
        return $this->belongsTo(EmploymentRecord::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
