<?php

declare(strict_types=1);

namespace App\Modules\Portals\Models;

use App\Models\User;
use App\Modules\StudentAffairs\Models\StudentRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_request_id
 * @property int $user_id
 * @property string $body
 * @property Carbon|null $created_at
 */
class StudentRequestReply extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'student_request_id',
        'user_id',
        'body',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudentRequest, $this> */
    public function studentRequest(): BelongsTo
    {
        return $this->belongsTo(StudentRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
