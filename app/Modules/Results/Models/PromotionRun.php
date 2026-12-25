<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Models\User;
use App\Modules\Results\Enums\PromotionRunStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $from_academic_year_id
 * @property int $to_academic_year_id
 * @property PromotionRunStatus $status
 * @property array<string, mixed>|null $checklist_snapshot
 * @property array<string, mixed>|null $summary_snapshot
 * @property int|null $approved_by
 * @property int|null $executed_by
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PromotionRun extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'from_academic_year_id',
        'to_academic_year_id',
        'status',
        'checklist_snapshot',
        'summary_snapshot',
        'approved_by',
        'executed_by',
        'completed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PromotionRunStatus::class,
            'checklist_snapshot' => 'array',
            'summary_snapshot' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function fromAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'from_academic_year_id');
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function toAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'to_academic_year_id');
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function executedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    /** @return HasMany<PromotionRunItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PromotionRunItem::class);
    }
}
