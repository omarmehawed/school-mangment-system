<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Models;

use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int $exam_committee_id
 * @property int $staff_profile_id
 * @property string $role
 * @property int|null $replaced_by_staff_id
 * @property string|null $replacement_reason
 * @property string|null $end_report_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExamInvigilatorAssignment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'exam_id',
        'exam_committee_id',
        'staff_profile_id',
        'role',
        'replaced_by_staff_id',
        'replacement_reason',
        'end_report_note',
    ];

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

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function replacedByStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'replaced_by_staff_id');
    }
}
