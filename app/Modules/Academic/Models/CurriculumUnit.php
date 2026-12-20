<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $curriculum_version_id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property int $sequence_number
 * @property string|null $estimated_duration
 * @property RecordStatus $status
 */
class CurriculumUnit extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'curriculum_version_id', 'name_ar', 'name_en', 'code',
        'description', 'sequence_number', 'estimated_duration', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /** @return BelongsTo<CurriculumVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class, 'curriculum_version_id');
    }

    /** @return HasMany<CurriculumLearningObjective, $this> */
    public function objectives(): HasMany
    {
        return $this->hasMany(CurriculumLearningObjective::class)->orderBy('sequence_number');
    }
}
