<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Models\User;
use App\Modules\Learning\Enums\CompletionMarkState;
use App\Modules\Students\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Completion tracking for no_submission (book) homework.
 *
 * @property int $id
 * @property int $homework_id
 * @property int $student_id
 * @property CompletionMarkState $state
 * @property string|null $note
 * @property string|null $points
 * @property int|null $marked_by
 * @property CarbonInterface|null $marked_at
 */
class HomeworkCompletionMark extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'homework_id',
        'student_id',
        'state',
        'note',
        'points',
        'marked_by',
        'marked_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'state' => CompletionMarkState::class,
            'points' => 'decimal:2',
            'marked_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
