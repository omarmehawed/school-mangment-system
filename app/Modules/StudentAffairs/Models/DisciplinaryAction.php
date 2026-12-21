<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\StudentAffairs\Enums\DisciplinaryStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int|null $student_enrollment_id
 * @property int|null $behavioral_incident_id
 * @property int $action_type_id
 * @property Carbon $action_date
 * @property string $description
 * @property string $reason
 * @property Carbon|null $effective_from
 * @property Carbon|null $effective_to
 * @property int|null $approved_by
 * @property int|null $recorded_by
 * @property Carbon|null $review_date
 * @property DisciplinaryStatus $status
 */
class DisciplinaryAction extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'behavioral_incident_id',
        'action_type_id',
        'action_date',
        'description',
        'reason',
        'effective_from',
        'effective_to',
        'approved_by',
        'recorded_by',
        'review_date',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'action_date' => 'date',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'review_date' => 'date',
            'status' => DisciplinaryStatus::class,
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

    /** @return BelongsTo<BehavioralIncident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(BehavioralIncident::class, 'behavioral_incident_id');
    }

    /** @return BelongsTo<DisciplinaryActionType, $this> */
    public function actionType(): BelongsTo
    {
        return $this->belongsTo(DisciplinaryActionType::class, 'action_type_id');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<DisciplinaryActionReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(DisciplinaryActionReview::class)->orderByDesc('request_date');
    }
}
