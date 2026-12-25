<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Contracts\TeacherAbsenceQueryContract;
use App\Modules\Staff\Models\LeaveRequest;
use App\Modules\Staff\Models\TeacherProfile;
use Illuminate\Support\Carbon;

/**
 * Default Phase 11 implementation of TeacherAbsenceQueryContract.
 * Reads Phase 07 approved LeaveRequest records as a read-only hint — NO teacher attendance module built here.
 */
final class ApprovedLeaveTeacherAbsenceQuery implements TeacherAbsenceQueryContract
{
    public function isTeacherAbsentForSlot(int $teacherProfileId, \DateTimeInterface|string $date, ?int $timetableEntryId = null): bool
    {
        $day = Carbon::parse($date)->toDateString();
        $staffId = TeacherProfile::query()->where('id', $teacherProfileId)->value('staff_profile_id');
        if (! $staffId) {
            return false;
        }

        return LeaveRequest::query()
            ->where('staff_profile_id', $staffId)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->exists();
    }
}
