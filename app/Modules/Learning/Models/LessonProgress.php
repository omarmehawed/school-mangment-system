<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Modules\Students\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $student_id
 * @property int $lesson_id
 * @property CarbonInterface|null $first_viewed_at
 * @property CarbonInterface|null $last_viewed_at
 * @property CarbonInterface|null $completed_at
 * @property string|null $completion_source
 */
class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'lesson_id',
        'first_viewed_at',
        'last_viewed_at',
        'completed_at',
        'completion_source',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'first_viewed_at' => 'datetime',
            'last_viewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
