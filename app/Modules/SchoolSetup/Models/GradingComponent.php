<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $grading_policy_id
 * @property string $name_en
 * @property string $name_ar
 * @property string $weight
 * @property string|null $min_score_threshold
 * @property bool $is_required
 * @property int $sort_order
 */
class GradingComponent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'grading_policy_id',
        'name_en',
        'name_ar',
        'weight',
        'min_score_threshold',
        'is_required',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'min_score_threshold' => 'decimal:2',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GradingPolicy, $this>
     */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(GradingPolicy::class, 'grading_policy_id');
    }
}
