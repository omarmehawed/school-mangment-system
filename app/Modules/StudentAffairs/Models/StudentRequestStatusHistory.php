<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_request_id
 * @property string|null $old_status
 * @property string $new_status
 * @property int|null $changed_by
 * @property string|null $reason
 * @property Carbon $changed_at
 */
class StudentRequestStatusHistory extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['student_request_id', 'old_status', 'new_status', 'changed_by', 'reason', 'changed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    /** @return BelongsTo<StudentRequest, $this> */
    public function studentRequest(): BelongsTo
    {
        return $this->belongsTo(StudentRequest::class);
    }
}
