<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\StudentAffairs\Enums\NoteVisibility;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int|null $student_enrollment_id
 * @property int|null $related_case_id
 * @property string $record_type
 * @property string $title
 * @property string $description
 * @property Carbon $record_date
 * @property NoteVisibility $visibility_level
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $archived_at
 */
class StudentAffairsNote extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'related_case_id',
        'record_type',
        'title',
        'description',
        'record_date',
        'visibility_level',
        'created_by',
        'updated_by',
        'archived_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'visibility_level' => NoteVisibility::class,
            'archived_at' => 'datetime',
        ];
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
