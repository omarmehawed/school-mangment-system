<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\ExcuseStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages absence & late excuses.
 * Approving an excuse updates EFFECTIVE status only — recorded_status is NEVER mutated.
 */
final class ExcuseService
{
    public function __construct(
        private readonly AttendancePolicyResolver $policyResolver,
        private readonly AttendanceSummaryService $summaryService,
        private readonly AttendanceNotificationService $notificationService,
    ) {}

    public function submit(
        AttendanceRecord $record,
        User $submitter,
        string $reason,
        ?UploadedFile $attachment = null,
        bool $isGuardianSubmission = false,
    ): AttendanceExcuse {
        if (! in_array($record->recorded_status, [RecordedStatus::Absent, RecordedStatus::Late], true)) {
            throw ValidationException::withMessages([
                'attendance_record_id' => 'Excuses can only be submitted for absent or late records.',
            ]);
        }

        if ($isGuardianSubmission) {
            $session = $record->session;
            $policy = $this->policyResolver->resolvePolicy($session?->branch_id, $session?->session_date);
            if (! $policy->parent_excuse_allowed) {
                throw ValidationException::withMessages([
                    'reason' => 'Guardian excuse submission is disabled by school attendance policy.',
                ]);
            }
        }

        $path = null;
        $mime = null;
        if ($attachment !== null) {
            $path = $attachment->store('attendance/excuses', 'local');
            $mime = $attachment->getClientMimeType();
        }

        return AttendanceExcuse::query()->create([
            'attendance_record_id' => $record->id,
            'student_id' => $record->student_id,
            'submitted_by' => $submitter->id,
            'reason' => $reason,
            'attachment_path' => $path,
            'attachment_mime' => $mime,
            'status' => ExcuseStatus::Submitted,
        ]);
    }

    public function review(AttendanceExcuse $excuse, User $reviewer, ExcuseStatus $decision, ?string $reviewNote = null): AttendanceExcuse
    {
        if (! in_array($decision, [ExcuseStatus::Approved, ExcuseStatus::Rejected], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid review decision.']);
        }

        if ($decision === ExcuseStatus::Rejected && ! filled(trim((string) $reviewNote))) {
            throw ValidationException::withMessages(['review_note' => 'A review note is required when rejecting an excuse.']);
        }

        $updated = DB::transaction(function () use ($excuse, $reviewer, $decision, $reviewNote): AttendanceExcuse {
            $excuse->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $reviewNote,
            ]);

            if ($excuse->record !== null) {
                $this->summaryService->refreshFromRecord($excuse->record);
            }

            return $excuse->fresh(['record.session', 'student']);
        });

        $this->notificationService->notifyExcuseReviewed($updated);

        return $updated;
    }
}
