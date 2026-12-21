<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\StudentAffairs\Enums\CaseStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $case_number
 * @property int $student_id
 * @property int|null $student_enrollment_id
 * @property int $case_type_id
 * @property string $title
 * @property string $description
 * @property string $priority
 * @property int|null $assigned_to_staff_id
 * @property int|null $opened_by
 * @property Carbon $opened_at
 * @property Carbon|null $due_date
 * @property CaseStatus $status
 * @property string|null $resolution
 * @property int|null $closed_by
 * @property Carbon|null $closed_at
 */
class StudentAffairsCase extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'case_number',
        'student_id',
        'student_enrollment_id',
        'case_type_id',
        'title',
        'description',
        'priority',
        'assigned_to_staff_id',
        'opened_by',
        'opened_at',
        'due_date',
        'status',
        'resolution',
        'closed_by',
        'closed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'due_date' => 'date',
            'closed_at' => 'datetime',
            'status' => CaseStatus::class,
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

    /** @return BelongsTo<StudentAffairsCaseType, $this> */
    public function caseType(): BelongsTo
    {
        return $this->belongsTo(StudentAffairsCaseType::class, 'case_type_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'assigned_to_staff_id');
    }

    /** @return BelongsTo<User, $this> */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /** @return HasMany<StudentAffairsCaseUpdate, $this> */
    public function updates(): HasMany
    {
        return $this->hasMany(StudentAffairsCaseUpdate::class)->orderByDesc('created_at');
    }
}
