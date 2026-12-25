<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only review audit entry for a teacher request.
 *
 * @property int $id
 * @property int $teacher_request_id
 * @property int $reviewer_user_id
 * @property string $action
 * @property string|null $comment
 * @property Carbon|null $created_at
 */
class TeacherRequestReview extends Model
{
    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'teacher_request_id',
        'reviewer_user_id',
        'action',
        'comment',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TeacherRequest, $this> */
    public function teacherRequest(): BelongsTo
    {
        return $this->belongsTo(TeacherRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }
}
