<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\TracksActorAttribution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title_en
 * @property string $title_ar
 * @property string $body_en
 * @property string $body_ar
 * @property string $priority
 * @property string $target_scope
 * @property int|null $target_branch_id
 * @property int|null $target_grade_level_id
 * @property int|null $target_school_class_id
 * @property string|null $attachment_path
 * @property int $recipients_count
 * @property int|null $published_by
 * @property Carbon|null $published_at
 */
class AdminAnnouncement extends Model
{
    use TracksActorAttribution;

    protected $table = 'admin_announcements';

    /** @var list<string> */
    protected $fillable = [
        'title_en',
        'title_ar',
        'body_en',
        'body_ar',
        'priority',
        'target_scope',
        'target_branch_id',
        'target_grade_level_id',
        'target_school_class_id',
        'attachment_path',
        'recipients_count',
        'published_by',
        'published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'recipients_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
