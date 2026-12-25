<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $homework_id
 * @property int $student_id
 * @property int $student_enrollment_id
 * @property int $attempt_number
 * @property SubmissionStatus $status
 * @property string|null $text_answer
 * @property CarbonInterface|null $submitted_at
 * @property bool $is_late
 * @property string|null $earned_score
 * @property string|null $auto_score
 * @property string|null $feedback
 * @property string|null $feedback_attachment_path
 * @property int|null $graded_by
 * @property CarbonInterface|null $graded_at
 * @property CarbonInterface|null $released_at
 */
class HomeworkSubmission extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'homework_id',
        'student_id',
        'student_enrollment_id',
        'attempt_number',
        'status',
        'text_answer',
        'submitted_at',
        'is_late',
        'earned_score',
        'auto_score',
        'feedback',
        'feedback_attachment_path',
        'graded_by',
        'graded_at',
        'released_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'status' => SubmissionStatus::class,
            'submitted_at' => 'datetime',
            'is_late' => 'boolean',
            'earned_score' => 'decimal:2',
            'auto_score' => 'decimal:2',
            'graded_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Homework, $this> */
    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<StudentEnrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /** @return HasMany<HomeworkSubmissionFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(HomeworkSubmissionFile::class)->orderBy('display_order');
    }

    /** @return HasMany<HomeworkAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(HomeworkAnswer::class);
    }

    /** @return HasMany<HomeworkGradingLog, $this> */
    public function gradingLogs(): HasMany
    {
        return $this->hasMany(HomeworkGradingLog::class)->orderByDesc('id');
    }
}
