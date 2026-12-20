<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $grading_policy_id
 * @property string $label
 * @property string $min_score
 * @property string $max_score
 * @property string|null $gpa_value
 * @property string|null $description
 * @property int $sort_order
 */
class GradingScale extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'grading_policy_id',
        'label',
        'min_score',
        'max_score',
        'gpa_value',
        'description',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'gpa_value' => 'decimal:2',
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
