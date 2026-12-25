<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Models;

use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Student;
use App\Modules\TeacherPortal\Enums\TeacherNoteCategory;
use App\Modules\TeacherPortal\Enums\TeacherNoteVisibility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Teacher observation or follow-up note for a student.
 *
 * @property int $id
 * @property int $staff_profile_id
 * @property int $student_id
 * @property int|null $subject_id
 * @property int|null $school_class_id
 * @property TeacherNoteCategory $category
 * @property string $content
 * @property TeacherNoteVisibility $visibility
 * @property Carbon $note_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TeacherNote extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'staff_profile_id',
        'student_id',
        'subject_id',
        'school_class_id',
        'category',
        'content',
        'visibility',
        'note_date',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => TeacherNoteCategory::class,
            'visibility' => TeacherNoteVisibility::class,
            'note_date' => 'date',
        ];
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
