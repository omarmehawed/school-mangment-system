<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Academic\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $owner_id
 * @property int|null $subject_id
 * @property string $title
 * @property string|null $description
 * @property string $category
 * @property string $type
 * @property string|null $external_url
 * @property string $disk
 * @property string|null $disk_path
 * @property string|null $original_name
 * @property string|null $mime_type
 * @property int|null $size_bytes
 * @property string $status
 */
class LearningResource extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'owner_id',
        'subject_id',
        'title',
        'description',
        'category',
        'type',
        'external_url',
        'disk',
        'disk_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsToMany<Lesson, $this> */
    public function lessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_resources')->withTimestamps();
    }
}
