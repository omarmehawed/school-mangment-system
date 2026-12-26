<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Learning\Enums\QuizAttemptStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $lms_quiz_id
 * @property int $student_id
 * @property int $attempt_number
 * @property QuizAttemptStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $deadline_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $local_finalized_at
 * @property Carbon|null $pending_sync_at
 * @property int $last_sequence_number
 * @property int $random_seed
 * @property string|null $auto_score
 * @property string|null $earned_score
 * @property int $warning_count
 * @property bool $flagged_for_review
 * @property string|null $teacher_feedback
 * @property int|null $graded_by
 * @property Carbon|null $graded_at
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LmsQuizAttempt extends Model
{
    protected $table = 'lms_quiz_attempts';

    /** @var list<string> */
    protected $fillable = [
        'lms_quiz_id',
        'student_id',
        'attempt_number',
        'status',
        'started_at',
        'deadline_at',
        'submitted_at',
        'local_finalized_at',
        'pending_sync_at',
        'last_sequence_number',
        'random_seed',
        'auto_score',
        'earned_score',
        'warning_count',
        'flagged_for_review',
        'teacher_feedback',
        'graded_by',
        'graded_at',
        'published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'status' => QuizAttemptStatus::class,
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'local_finalized_at' => 'datetime',
            'pending_sync_at' => 'datetime',
            'last_sequence_number' => 'integer',
            'random_seed' => 'integer',
            'auto_score' => 'decimal:2',
            'earned_score' => 'decimal:2',
            'warning_count' => 'integer',
            'flagged_for_review' => 'boolean',
            'graded_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<LmsQuiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(LmsQuiz::class, 'lms_quiz_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /** @return HasMany<LmsQuizAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(LmsQuizAnswer::class, 'lms_quiz_attempt_id');
    }
}
