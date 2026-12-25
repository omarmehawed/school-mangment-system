<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Models;

use App\Modules\SchoolSetup\Enums\AttendanceMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_profile_id
 * @property int|null $branch_id
 * @property string $name_en
 * @property string $name_ar
 * @property AttendanceMode $mode
 * @property string $register_default_mode
 * @property int $grace_period_minutes
 * @property int $late_threshold_minutes
 * @property int $repeated_late_alert_count
 * @property bool $excuse_required
 * @property bool $parent_excuse_allowed
 * @property bool $parent_early_departure_allowed
 * @property bool $approval_required
 * @property int $auto_lock_after_minutes
 * @property int $missing_attendance_alert_minutes
 * @property bool $auto_mark_missing_as_absent
 * @property int $repeated_absence_threshold
 * @property int $repeated_absence_window_days
 * @property int $consecutive_absence_followup_threshold
 * @property bool $guardian_notification_enabled
 * @property bool $guardian_daily_digest_enabled
 * @property string|null $day_close_cutoff_time
 * @property bool $floor_supervisor_handover_required
 * @property Carbon $effective_from
 * @property Carbon|null $effective_to
 * @property string $status
 */
class AttendancePolicy extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'school_profile_id',
        'branch_id',
        'name_en',
        'name_ar',
        'mode',
        'register_default_mode',
        'grace_period_minutes',
        'late_threshold_minutes',
        'repeated_late_alert_count',
        'excuse_required',
        'parent_excuse_allowed',
        'parent_early_departure_allowed',
        'approval_required',
        'auto_lock_after_minutes',
        'missing_attendance_alert_minutes',
        'auto_mark_missing_as_absent',
        'repeated_absence_threshold',
        'repeated_absence_window_days',
        'consecutive_absence_followup_threshold',
        'guardian_notification_enabled',
        'guardian_daily_digest_enabled',
        'day_close_cutoff_time',
        'floor_supervisor_handover_required',
        'effective_from',
        'effective_to',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => AttendanceMode::class,
            'grace_period_minutes' => 'integer',
            'late_threshold_minutes' => 'integer',
            'repeated_late_alert_count' => 'integer',
            'excuse_required' => 'boolean',
            'parent_excuse_allowed' => 'boolean',
            'parent_early_departure_allowed' => 'boolean',
            'approval_required' => 'boolean',
            'auto_lock_after_minutes' => 'integer',
            'missing_attendance_alert_minutes' => 'integer',
            'auto_mark_missing_as_absent' => 'boolean',
            'repeated_absence_threshold' => 'integer',
            'repeated_absence_window_days' => 'integer',
            'consecutive_absence_followup_threshold' => 'integer',
            'guardian_notification_enabled' => 'boolean',
            'guardian_daily_digest_enabled' => 'boolean',
            'floor_supervisor_handover_required' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
