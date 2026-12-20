<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $teaching_plan_id
 * @property int $curriculum_unit_id
 * @property Carbon $planned_start_date
 * @property Carbon $planned_end_date
 * @property int $sequence_number
 * @property string|null $notes
 * @property string $status
 */
class TeachingPlanItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teaching_plan_id', 'curriculum_unit_id',
        'planned_start_date', 'planned_end_date',
        'sequence_number', 'notes', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
            'sequence_number' => 'integer',
        ];
    }

    /** @return BelongsTo<TeachingPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(TeachingPlan::class, 'teaching_plan_id');
    }

    /** @return BelongsTo<CurriculumUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }
}
