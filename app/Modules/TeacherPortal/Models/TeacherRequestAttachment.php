<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Private-disk file attachment associated with a teacher request.
 *
 * @property int $id
 * @property int $teacher_request_id
 * @property string $file_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $file_size
 * @property int $uploaded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TeacherRequestAttachment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'teacher_request_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    /** @return BelongsTo<TeacherRequest, $this> */
    public function teacherRequest(): BelongsTo
    {
        return $this->belongsTo(TeacherRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
