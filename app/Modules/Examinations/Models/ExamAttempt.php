<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int $student_id
 * @property int $attempt_number
 * @property AttemptLifecycleStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $deadline_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $pending_sync_at
 * @property Carbon|null $local_finalized_at
 * @property int $extra_time_minutes
 * @property int $random_seed
 * @property int $last_sequence_number
 * @property int $warning_count
 * @property bool $flagged_for_review
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $invalidation_reason
 * @property string|null $reopen_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamAttempt extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'student_id',
        'attempt_number',
        'status',
        'started_at',
        'deadline_at',
        'submitted_at',
        'pending_sync_at',
        'local_finalized_at',
        'extra_time_minutes',
        'random_seed',
        'last_sequence_number',
        'warning_count',
        'flagged_for_review',
        'ip_address',
        'user_agent',
        'invalidation_reason',
        'reopen_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'status' => AttemptLifecycleStatus::class,
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'pending_sync_at' => 'datetime',
            'local_finalized_at' => 'datetime',
            'extra_time_minutes' => 'integer',
            'random_seed' => 'integer',
            'last_sequence_number' => 'integer',
            'warning_count' => 'integer',
            'flagged_for_review' => 'boolean',
        ];
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return HasMany<ExamAttemptAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(ExamAttemptAnswer::class);
    }

    /** @return HasMany<ExamAttemptEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ExamAttemptEvent::class);
    }

    /** @return HasOne<ExamScore, $this> */
    public function score(): HasOne
    {
        return $this->hasOne(ExamScore::class, 'exam_attempt_id');
    }
}
