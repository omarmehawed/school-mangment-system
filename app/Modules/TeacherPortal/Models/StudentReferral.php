<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal\Models;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Student;
use App\Modules\TeacherPortal\Enums\RequestPriority;
use App\Modules\TeacherPortal\Enums\StudentReferralStatus;
use App\Modules\TeacherPortal\Enums\StudentReferralTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Teacher-initiated student referral to an academic or student-affairs unit.
 *
 * @property int $id
 * @property string $referral_number
 * @property int $staff_profile_id
 * @property int $student_id
 * @property int|null $subject_id
 * @property int|null $school_class_id
 * @property StudentReferralTarget $target_department
 * @property string $reason
 * @property RequestPriority $priority
 * @property StudentReferralStatus $status
 * @property int|null $assigned_to_user_id
 * @property string|null $decision_note
 * @property Carbon|null $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class StudentReferral extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'referral_number',
        'staff_profile_id',
        'student_id',
        'subject_id',
        'school_class_id',
        'target_department',
        'reason',
        'priority',
        'status',
        'assigned_to_user_id',
        'decision_note',
        'resolved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target_department' => StudentReferralTarget::class,
            'priority' => RequestPriority::class,
            'status' => StudentReferralStatus::class,
            'resolved_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }
}
