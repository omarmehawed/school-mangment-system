<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Single-language teacher-authored unit belonging to a LearningContentSet.
 *
 * @property int $id
 * @property int $learning_content_set_id
 * @property string $title
 * @property string|null $description
 * @property string|null $objectives
 * @property int $display_order
 * @property string $status
 * @property CarbonInterface|null $available_from
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class LearningUnit extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'learning_content_set_id',
        'title',
        'description',
        'objectives',
        'display_order',
        'status',
        'available_from',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'available_from' => 'datetime',
        ];
    }

    /** @return BelongsTo<LearningContentSet, $this> */
    public function contentSet(): BelongsTo
    {
        return $this->belongsTo(LearningContentSet::class, 'learning_content_set_id');
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('display_order');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
