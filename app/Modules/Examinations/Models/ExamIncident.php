<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Models\User;
use App\Modules\Examinations\Enums\ExamIncidentStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int|null $exam_committee_id
 * @property int|null $student_id
 * @property string $incident_type
 * @property string $description
 * @property string|null $evidence_path
 * @property ExamIncidentStatus $status
 * @property string|null $resolution_note
 * @property int|null $escalated_behavior_incident_id
 * @property int|null $reported_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamIncident extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'exam_committee_id',
        'student_id',
        'incident_type',
        'description',
        'evidence_path',
        'status',
        'resolution_note',
        'escalated_behavior_incident_id',
        'reported_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ExamIncidentStatus::class,
        ];
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<ExamCommittee, $this> */
    public function committee(): BelongsTo
    {
        return $this->belongsTo(ExamCommittee::class, 'exam_committee_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<BehavioralIncident, $this> */
    public function escalatedBehaviorIncident(): BelongsTo
    {
        return $this->belongsTo(BehavioralIncident::class, 'escalated_behavior_incident_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
