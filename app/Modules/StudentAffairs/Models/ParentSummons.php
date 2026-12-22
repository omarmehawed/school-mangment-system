<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Parent Summons (استدعاء ولي الأمر) — administrative record respecting Phase 08 guardian permissions.
 *
 * @property int $id
 * @property string $summons_number
 * @property int $student_id
 * @property int|null $student_enrollment_id
 * @property int|null $related_case_id
 * @property int|null $behavioral_incident_id
 * @property string $summons_reason
 * @property string $priority
 * @property string|null $description
 * @property Carbon $scheduled_date
 * @property string $scheduled_time
 * @property string $location
 * @property string|null $instructions_to_guardian
 * @property string|null $internal_notes
 * @property int|null $issued_by
 * @property int|null $requested_by
 * @property int|null $approved_by
 * @property string $contact_method
 * @property string $delivery_status
 * @property Carbon|null $sent_at
 * @property Carbon|null $acknowledged_at
 * @property int $no_show_count
 * @property SummonsStatus $summons_status
 * @property string|null $notes
 * @property string|null $closure_note
 */
class ParentSummons extends Model
{
    protected $table = 'parent_summons';

    /** @var list<string> */
    protected $fillable = [
        'summons_number',
        'student_id',
        'student_enrollment_id',
        'related_case_id',
        'behavioral_incident_id',
        'summons_reason',
        'priority',
        'description',
        'scheduled_date',
        'scheduled_time',
        'location',
        'instructions_to_guardian',
        'internal_notes',
        'issued_by',
        'requested_by',
        'approved_by',
        'contact_method',
        'delivery_status',
        'sent_at',
        'acknowledged_at',
        'no_show_count',
        'summons_status',
        'notes',
        'closure_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'sent_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'no_show_count' => 'integer',
            'summons_status' => SummonsStatus::class,
        ];
    }

    public function isOverdue(): bool
    {
        return in_array($this->summons_status, [SummonsStatus::Sent, SummonsStatus::Acknowledged, SummonsStatus::Scheduled], true)
            && $this->scheduled_date->isPast();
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

    /** @return BelongsToMany<Guardian, $this> */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'parent_summons_guardians', 'parent_summons_id', 'guardian_id')
            ->withPivot(['delivery_method', 'delivery_status', 'acknowledged_at', 'attendance_status', 'notes'])
            ->withTimestamps();
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return BelongsTo<BehavioralIncident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(BehavioralIncident::class, 'behavioral_incident_id');
    }

    /** @return HasMany<ParentMeeting, $this> */
    public function meetings(): HasMany
    {
        return $this->hasMany(ParentMeeting::class, 'related_summons_id');
    }

    /** @return HasMany<SummonsStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(SummonsStatusHistory::class, 'parent_summons_id')->orderByDesc('changed_at');
    }
}
