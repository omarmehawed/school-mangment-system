<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Models\User;
use App\Modules\StudentAffairs\Enums\IncidentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Neutral factual behavioral incident report — never auto-creates disciplinary actions.
 *
 * @property int $id
 * @property string $incident_number
 * @property int $incident_category_id
 * @property Carbon $incident_date
 * @property string|null $incident_time
 * @property string $location
 * @property string $description
 * @property int|null $reported_by
 * @property Carbon $reported_at
 * @property string $severity
 * @property string|null $initial_action_taken
 * @property IncidentStatus $status
 * @property bool $is_restricted
 * @property int|null $related_case_id
 */
class BehavioralIncident extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'incident_number',
        'incident_category_id',
        'incident_type_text',
        'incident_date',
        'incident_time',
        'location',
        'description',
        'reported_by',
        'reported_at',
        'severity',
        'initial_action_taken',
        'status',
        'is_restricted',
        'related_case_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'reported_at' => 'datetime',
            'status' => IncidentStatus::class,
            'is_restricted' => 'boolean',
        ];
    }

    /** @return BelongsTo<BehavioralIncidentCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BehavioralIncidentCategory::class, 'incident_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /** @return BelongsToMany<Student, $this> */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'behavioral_incident_students')
            ->withPivot(['student_enrollment_id', 'involvement_type', 'student_specific_notes', 'review_status'])
            ->withTimestamps();
    }

    /** @return HasMany<DisciplinaryAction, $this> */
    public function disciplinaryActions(): HasMany
    {
        return $this->hasMany(DisciplinaryAction::class);
    }

    /** @return HasMany<ParentSummons, $this> */
    public function summons(): HasMany
    {
        return $this->hasMany(ParentSummons::class, 'behavioral_incident_id');
    }
}
