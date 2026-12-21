<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Models;

use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $meeting_number
 * @property int $student_id
 * @property int $guardian_id
 * @property int|null $related_summons_id
 * @property int|null $related_case_id
 * @property Carbon $meeting_date
 * @property string $meeting_time
 * @property string $meeting_location
 * @property int|null $organizer_staff_id
 * @property string|null $attendees
 * @property string $meeting_purpose
 * @property string|null $discussion_summary
 * @property string|null $agreed_actions
 * @property Carbon|null $follow_up_date
 * @property string $status
 * @property int|null $created_by
 */
class ParentMeeting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'meeting_number',
        'student_id',
        'guardian_id',
        'related_summons_id',
        'related_case_id',
        'meeting_date',
        'meeting_time',
        'meeting_location',
        'organizer_staff_id',
        'attendees',
        'meeting_purpose',
        'discussion_summary',
        'agreed_actions',
        'follow_up_date',
        'status',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'follow_up_date' => 'date',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<ParentSummons, $this> */
    public function summons(): BelongsTo
    {
        return $this->belongsTo(ParentSummons::class, 'related_summons_id');
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'organizer_staff_id');
    }
}
