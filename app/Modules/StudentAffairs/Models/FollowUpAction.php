<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $related_type
 * @property int|null $related_id
 * @property int $student_id
 * @property string $title
 * @property string|null $description
 * @property int|null $assigned_to_user_id
 * @property Carbon|null $due_date
 * @property string $priority
 * @property string $status
 * @property Carbon|null $completed_at
 * @property string|null $completion_note
 * @property int|null $created_by
 */
class FollowUpAction extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'related_type',
        'related_id',
        'student_id',
        'title',
        'description',
        'assigned_to_user_id',
        'due_date',
        'priority',
        'status',
        'completed_at',
        'completion_note',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && in_array($this->status, ['open', 'in_progress'], true)
            && $this->due_date->isPast();
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
