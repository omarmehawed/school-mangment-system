<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Single-language teacher-authored lesson belonging to a LearningContentSet.
 *
 * @property int $id
 * @property int $learning_content_set_id
 * @property int|null $learning_unit_id
 * @property string $title
 * @property string|null $summary
 * @property string|null $body
 * @property string|null $objectives
 * @property int|null $estimated_minutes
 * @property int $display_order
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class Lesson extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'learning_content_set_id',
        'learning_unit_id',
        'title',
        'summary',
        'body',
        'objectives',
        'estimated_minutes',
        'display_order',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'estimated_minutes' => 'integer',
            'display_order' => 'integer',
        ];
    }

    /** @return BelongsTo<LearningContentSet, $this> */
    public function contentSet(): BelongsTo
    {
        return $this->belongsTo(LearningContentSet::class, 'learning_content_set_id');
    }

    /** @return BelongsTo<LearningUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(LearningUnit::class, 'learning_unit_id');
    }

    /** @return HasMany<LessonPublication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(LessonPublication::class);
    }

    /** @return BelongsToMany<LearningResource, $this> */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(LearningResource::class, 'lesson_resources')
            ->withPivot('display_order')
            ->withTimestamps()
            ->orderByPivot('display_order');
    }

    /** @return HasMany<LessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
