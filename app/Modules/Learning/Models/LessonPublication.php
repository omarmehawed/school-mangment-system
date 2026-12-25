<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Learning\Enums\PublicationStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-class delivery state for a shared Lesson in a LearningSpace.
 *
 * @property int $id
 * @property int $learning_space_id
 * @property int $lesson_id
 * @property PublicationStatus $status
 * @property CarbonInterface|null $publish_at
 * @property int|null $published_by
 * @property CarbonInterface|null $published_at
 */
class LessonPublication extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'learning_space_id',
        'lesson_id',
        'status',
        'publish_at',
        'published_by',
        'published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<LearningSpace, $this> */
    public function learningSpace(): BelongsTo
    {
        return $this->belongsTo(LearningSpace::class);
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
