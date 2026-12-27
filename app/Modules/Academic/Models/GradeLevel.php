<?php

declare(strict_types=1);

namespace App\Modules\Academic\Models;


use App\Concerns\TracksActorAttribution;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\SchoolSetup\Models\EducationalSystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $educational_stage_id
 * @property string $name_ar
 * @property string $name_en
 * @property string $code
 * @property string|null $description
 * @property int $display_order
 * @property int|null $min_age
 * @property int|null $max_age
 * @property int $default_capacity
 * @property RecordStatus $status
 */
class GradeLevel extends Model
{
    use TracksActorAttribution;

    /** @var list<string> */
    protected $fillable = [
        'educational_stage_id', 'educational_system_id', 'name_ar', 'name_en', 'code', 'description',
        'display_order', 'min_age', 'max_age', 'default_capacity', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'min_age' => 'integer',
            'max_age' => 'integer',
            'default_capacity' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /** @return BelongsTo<EducationalStage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class, 'educational_stage_id');
    }

    /** @return BelongsTo<EducationalSystem, $this> */
    public function educationalSystem(): BelongsTo
    {
        return $this->belongsTo(EducationalSystem::class);
    }

    /** @return HasMany<BranchGradeLevel, $this> */
    public function branchAvailabilities(): HasMany
    {
        return $this->hasMany(BranchGradeLevel::class);
    }

    /** @return HasMany<SchoolClass, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    /** @return HasMany<SubjectOffering, $this> */
    public function subjectOfferings(): HasMany
    {
        return $this->hasMany(SubjectOffering::class);
    }
}
