<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Contracts;

/**
 * Extension point for a future Teacher Attendance module (explicitly deferred from Phase 11).
 *
 * Floor Supervision uses this contract to optionally highlight slots where a scheduled teacher
 * is known to be absent (e.g. from approved leave or future teacher-attendance records).
 */
interface TeacherAbsenceQueryContract
{
    /**
     * Returns true if the given teacher_profile_id is known to be absent on the given date/slot.
     */
    public function isTeacherAbsentForSlot(int $teacherProfileId, \DateTimeInterface|string $date, ?int $timetableEntryId = null): bool;
}
