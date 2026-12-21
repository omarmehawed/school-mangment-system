<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $withdrawal_case_id
 * @property string $clearance_type
 * @property int|null $assigned_department_id
 * @property int|null $responsible_staff_id
 * @property string $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $notes
 */
class StudentWithdrawalClearanceItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'withdrawal_case_id',
        'clearance_type',
        'assigned_department_id',
        'responsible_staff_id',
        'status',
        'reviewed_by',
        'reviewed_at',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<StudentWithdrawalCase, $this> */
    public function withdrawalCase(): BelongsTo
    {
        return $this->belongsTo(StudentWithdrawalCase::class, 'withdrawal_case_id');
    }

    /** @return BelongsTo<SchoolDepartment, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(SchoolDepartment::class, 'assigned_department_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function responsibleStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'responsible_staff_id');
    }
}
