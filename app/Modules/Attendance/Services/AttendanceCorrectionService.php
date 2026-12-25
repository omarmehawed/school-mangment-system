<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Append-only correction request & approval workflow for locked attendance sessions.
 */
final class AttendanceCorrectionService
{
    public function __construct(
        private readonly AttendanceSummaryService $summaryService,
    ) {}

    /**
     * @param  array{recorded_status: string, arrival_time?: string|null, note?: string|null}  $requestedValue
     */
    public function requestCorrection(
        AttendanceSession $session,
        int $studentId,
        array $requestedValue,
        string $reason,
        User $requester,
    ): AttendanceCorrection {
        if (! filled(trim($reason))) {
            throw ValidationException::withMessages(['reason' => 'A reason is required for attendance corrections.']);
        }

        $record = AttendanceRecord::query()
            ->where('attendance_session_id', $session->id)
            ->where('student_id', $studentId)
            ->first();

        $original = $record ? [
            'recorded_status' => $record->recorded_status->value,
            'arrival_time' => $record->arrival_time,
            'note' => $record->note,
        ] : null;

        return AttendanceCorrection::query()->create([
            'attendance_session_id' => $session->id,
            'attendance_record_id' => $record?->id,
            'student_id' => $studentId,
            'original_value' => $original,
            'requested_value' => $requestedValue,
            'reason' => $reason,
            'requested_by' => $requester->id,
            'status' => CorrectionStatus::Pending,
        ]);
    }

    public function reviewCorrection(
        AttendanceCorrection $correction,
        User $reviewer,
        CorrectionStatus $decision,
        ?string $reviewNote = null,
    ): AttendanceCorrection {
        if ($correction->status !== CorrectionStatus::Pending) {
            throw ValidationException::withMessages(['status' => 'This correction has already been reviewed.']);
        }

        return DB::transaction(function () use ($correction, $reviewer, $decision, $reviewNote): AttendanceCorrection {
            $correction->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $reviewNote,
            ]);

            if ($decision === CorrectionStatus::Approved) {
                $session = $correction->session;
                $req = $correction->requested_value;
                $status = RecordedStatus::from((string) ($req['recorded_status'] ?? 'present'));

                if ($correction->record !== null) {
                    $correction->record->update([
                        'recorded_status' => $status,
                        'arrival_time' => $status === RecordedStatus::Late ? ($req['arrival_time'] ?? null) : null,
                        'note' => $req['note'] ?? $correction->record->note,
                    ]);
                } elseif ($session !== null) {
                    $enrollment = StudentEnrollment::query()
                        ->where('student_id', $correction->student_id)
                        ->where('school_class_id', $session->school_class_id)
                        ->where('academic_year_id', $session->academic_year_id)
                        ->where('enrollment_status', 'active')
                        ->first();

                    if ($enrollment !== null) {
                        $newRec = AttendanceRecord::query()->create([
                            'attendance_session_id' => $session->id,
                            'student_id' => $correction->student_id,
                            'student_enrollment_id' => $enrollment->id,
                            'recorded_status' => $status,
                            'arrival_time' => $status === RecordedStatus::Late ? ($req['arrival_time'] ?? null) : null,
                            'note' => $req['note'] ?? null,
                            'recorded_by' => $reviewer->id,
                            'recorded_at' => now(),
                        ]);
                        $correction->update(['attendance_record_id' => $newRec->id]);
                    }
                }

                if ($session !== null) {
                    $this->summaryService->refreshForClassDate($session->school_class_id, $session->session_date);
                }
            }

            return $correction->fresh(['record', 'session']);
        });
    }
}
