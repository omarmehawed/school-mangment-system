<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use App\Modules\SchoolSetup\Enums\GradingSystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property int|null $academic_year_id
 * @property string $name_en
 * @property string $name_ar
 * @property GradingSystem $grading_system
 * @property string|null $stage_scope
 * @property string $min_score
 * @property string $max_score
 * @property string $passing_score
 * @property int $decimal_precision
 * @property string $rounding_rule
 * @property string $status
 * @property int $version
 * @property int|null $parent_policy_id
 * @property string $annual_aggregation_rule
 * @property bool $class_rank_enabled
 * @property bool $is_locked
 * @property Carbon|null $effective_from
 * @property Carbon|null $effective_to
 */
class GradingPolicy extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'academic_year_id',
        'name_en',
        'name_ar',
        'grading_system',
        'stage_scope',
        'min_score',
        'max_score',
        'passing_score',
        'decimal_precision',
        'rounding_rule',
        'status',
        'version',
        'parent_policy_id',
        'annual_aggregation_rule',
        'class_rank_enabled',
        'is_locked',
        'effective_from',
        'effective_to',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grading_system' => GradingSystem::class,
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'passing_score' => 'decimal:2',
            'decimal_precision' => 'integer',
            'version' => 'integer',
            'class_rank_enabled' => 'boolean',
            'is_locked' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<GradingPolicy, $this>
     */
    public function parentPolicy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_policy_id');
    }

    /**
     * @return HasMany<GradingScale, $this>
     */
    public function scales(): HasMany
    {
        return $this->hasMany(GradingScale::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<GradingComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(GradingComponent::class)->orderBy('sort_order');
    }
}
