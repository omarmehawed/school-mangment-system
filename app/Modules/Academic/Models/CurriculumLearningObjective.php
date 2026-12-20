<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $curriculum_unit_id
 * @property string $name_ar
 * @property string $name_en
 * @property string|null $description
 * @property int $sequence_number
 * @property string|null $assessment_indicator
 * @property RecordStatus $status
 */
class CurriculumLearningObjective extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'curriculum_unit_id', 'name_ar', 'name_en', 'description',
        'sequence_number', 'assessment_indicator', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /** @return BelongsTo<CurriculumUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }
}
