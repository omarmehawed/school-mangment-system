<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int|null $exam_period_id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property string $type
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamCommittee extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'exam_period_id',
        'code',
        'name_en',
        'name_ar',
        'type',
        'status',
    ];

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<ExamPeriod, $this> */
    public function examPeriod(): BelongsTo
    {
        return $this->belongsTo(ExamPeriod::class);
    }

    /** @return HasMany<ExamCommitteeRoom, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(ExamCommitteeRoom::class);
    }

    /** @return HasMany<ExamSeatAllocation, $this> */
    public function seatAllocations(): HasMany
    {
        return $this->hasMany(ExamSeatAllocation::class);
    }

    /** @return HasMany<ExamInvigilatorAssignment, $this> */
    public function invigilatorAssignments(): HasMany
    {
        return $this->hasMany(ExamInvigilatorAssignment::class);
    }

    /** @return HasMany<ExamIncident, $this> */
    public function incidents(): HasMany
    {
        return $this->hasMany(ExamIncident::class);
    }
}
