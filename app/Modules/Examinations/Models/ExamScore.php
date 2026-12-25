<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Examinations\Enums\ExamScoreStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int $student_id
 * @property int|null $exam_attempt_id
 * @property string|null $raw_score
 * @property string|null $normalized_score
 * @property int|null $grader_id
 * @property string|null $anonymous_code
 * @property ExamScoreStatus $status
 * @property Carbon|null $graded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamScore extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'student_id',
        'exam_attempt_id',
        'raw_score',
        'normalized_score',
        'grader_id',
        'anonymous_code',
        'status',
        'graded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'raw_score' => 'decimal:2',
            'normalized_score' => 'decimal:2',
            'status' => ExamScoreStatus::class,
            'graded_at' => 'datetime',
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

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** @return BelongsTo<User, $this> */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grader_id');
    }

    /** @return HasMany<ExamQuestionScore, $this> */
    public function questionScores(): HasMany
    {
        return $this->hasMany(ExamQuestionScore::class);
    }

    /** @return HasMany<ExamGradingLog, $this> */
    public function gradingLogs(): HasMany
    {
        return $this->hasMany(ExamGradingLog::class);
    }
}
