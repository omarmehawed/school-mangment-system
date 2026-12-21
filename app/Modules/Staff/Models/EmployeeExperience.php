<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Previous external employment experience (separate from current school employment_records).
 *
 * @property int $id
 * @property int $staff_profile_id
 * @property string $organization_name
 * @property string $job_title
 * @property string|null $employment_type
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property bool $is_current
 * @property string|null $description
 * @property string|null $responsibilities
 * @property string|null $notes
 */
class EmployeeExperience extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'organization_name',
        'job_title',
        'employment_type',
        'start_date',
        'end_date',
        'is_current',
        'description',
        'responsibilities',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }
}
