<?php

declare(strict_types=1);

namespace App\Modules\Results\Models;

use App\Models\User;
use App\Modules\Examinations\Models\ExamScore;
use App\Modules\Results\Enums\GradeAppealStatus;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Fee-free grade appeal (per Finance D13 — no fee or payment columns).
 *
 * @property int $id
 * @property int $student_id
 * @property int $subject_result_id
 * @property int|null $exam_score_id
 * @property int $requested_by
 * @property string $reason
 * @property string|null $attachment_path
 * @property int|null $assigned_to_staff_id
 * @property GradeAppealStatus $status
 * @property string|null $decision_note
 * @property string|null $adjusted_score
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class GradeAppeal extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'subject_result_id',
        'exam_score_id',
        'requested_by',
        'reason',
        'attachment_path',
        'assigned_to_staff_id',
        'status',
        'decision_note',
        'adjusted_score',
        'decided_by',
        'decided_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => GradeAppealStatus::class,
            'adjusted_score' => 'decimal:2',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SubjectResult, $this> */
    public function subjectResult(): BelongsTo
    {
        return $this->belongsTo(SubjectResult::class);
    }

    /** @return BelongsTo<ExamScore, $this> */
    public function examScore(): BelongsTo
    {
        return $this->belongsTo(ExamScore::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function assignedToStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'assigned_to_staff_id');
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
