<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Modules\Portals\Models\StudentRequestReply;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\StudentAffairs\Enums\RequestStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $request_number
 * @property int $student_id
 * @property int|null $student_enrollment_id
 * @property string $requester_type
 * @property string|null $requester_reference
 * @property int $request_type_id
 * @property Carbon $request_date
 * @property string $description
 * @property int|null $assigned_to_staff_id
 * @property string $priority
 * @property RequestStatus $status
 * @property string|null $resolution
 * @property Carbon|null $completed_at
 * @property int|null $created_by
 */
class StudentRequest extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'request_number',
        'student_id',
        'student_enrollment_id',
        'requester_type',
        'requester_reference',
        'request_type_id',
        'request_date',
        'description',
        'assigned_to_staff_id',
        'priority',
        'status',
        'resolution',
        'completed_at',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'completed_at' => 'datetime',
            'status' => RequestStatus::class,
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

    /** @return BelongsTo<StudentRequestType, $this> */
    public function requestType(): BelongsTo
    {
        return $this->belongsTo(StudentRequestType::class, 'request_type_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'assigned_to_staff_id');
    }

    /** @return HasMany<StudentRequestStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(StudentRequestStatusHistory::class)->orderByDesc('changed_at');
    }

    /** @return HasMany<StudentRequestReply, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(StudentRequestReply::class)->orderBy('created_at');
    }
}
