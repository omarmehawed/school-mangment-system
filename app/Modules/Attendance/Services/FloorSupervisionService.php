<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\HandoverStatus;
use App\Modules\Attendance\Enums\SessionStatus;
use App\Modules\Attendance\Enums\SupervisionReason;
use App\Modules\Attendance\Enums\SupervisionStatus;
use App\Modules\Attendance\Models\AttendanceHandover;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\ClassSupervisionSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles Floor Supervision live sessions & Attendance Register Handovers.
 */
final class FloorSupervisionService
{
    public function startSupervision(
        SchoolClass $class,
        User $supervisor,
        \DateTimeInterface|string $date,
        SupervisionReason $reason,
        ?int $timetableEntryId = null,
        ?string $reasonNote = null,
    ): ClassSupervisionSession {
        return ClassSupervisionSession::query()->create([
            'branch_id' => $class->branch_id,
            'school_class_id' => $class->id,
            'session_date' => Carbon::parse($date)->toDateString(),
            'timetable_entry_id' => $timetableEntryId,
            'supervisor_user_id' => $supervisor->id,
            'reason' => $reason,
            'reason_note' => $reasonNote,
            'started_at' => now(),
            'status' => SupervisionStatus::Active,
        ]);
    }

    public function handOverSupervision(
        ClassSupervisionSession $session,
        ?int $handedOverToUserId,
        ?string $note = null,
    ): ClassSupervisionSession {
        $session->update([
            'status' => $handedOverToUserId ? SupervisionStatus::HandedOver : SupervisionStatus::Ended,
            'handed_over_to_user_id' => $handedOverToUserId,
            'handover_note' => $note,
            'ended_at' => now(),
        ]);

        return $session->fresh();
    }

    public function handOverRegister(AttendanceSession $session, User $supervisor, string $targetRole = 'Student Affairs Officer'): AttendanceHandover
    {
        if ($session->status === SessionStatus::Open) {
            throw ValidationException::withMessages([
                'session' => 'Submit the attendance register before handing it over.',
            ]);
        }

        return AttendanceHandover::query()->create([
            'attendance_session_id' => $session->id,
            'handed_over_by' => $supervisor->id,
            'target_role' => $targetRole,
            'handed_over_at' => now(),
            'status' => HandoverStatus::Pending,
        ]);
    }

    public function receiveHandover(AttendanceHandover $handover, User $receiver): AttendanceHandover
    {
        $handover->update([
            'received_by' => $receiver->id,
            'received_at' => now(),
            'status' => HandoverStatus::Received,
        ]);

        return $handover->fresh();
    }

    public function returnHandover(AttendanceHandover $handover, User $receiver, string $returnNote): AttendanceHandover
    {
        if (! filled(trim($returnNote))) {
            throw ValidationException::withMessages(['return_note' => 'A return note is required when returning a handover.']);
        }

        return DB::transaction(function () use ($handover, $receiver, $returnNote): AttendanceHandover {
            $handover->update([
                'received_by' => $receiver->id,
                'received_at' => now(),
                'status' => HandoverStatus::Returned,
                'return_note' => $returnNote,
            ]);

            // Reopen the session if not locked so supervisor/recorder can fix it
            $session = $handover->session;
            if ($session !== null && ! $session->isLocked()) {
                $session->update(['status' => SessionStatus::Open]);
            }

            return $handover->fresh();
        });
    }
}
