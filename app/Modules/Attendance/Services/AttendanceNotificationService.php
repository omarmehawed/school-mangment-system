<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceExcuse;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Attendance\Notifications\AttendanceEventNotification;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Support\Collection;

/**
 * Dispatches in-app attendance notifications respecting:
 * - School/branch AttendancePolicy `guardian_notification_enabled` & `guardian_daily_digest_enabled`
 * - `StudentGuardian.can_receive_school_communications = true`
 */
final class AttendanceNotificationService
{
    public function __construct(
        private readonly AttendancePolicyResolver $policyResolver,
    ) {}

    public function notifyAbsenceOrLate(AttendanceRecord $record): void
    {
        $session = $record->session;
        if ($session === null) {
            return;
        }

        $policy = $this->policyResolver->resolvePolicy($session->branch_id, $session->session_date);
        if (! $policy->guardian_notification_enabled) {
            return;
        }

        $recipients = $this->notifiableGuardianUsers($record->student_id);
        $status = $record->recorded_status->value;
        $date = $session->session_date->toDateString();

        $notification = new AttendanceEventNotification(
            eventType: 'attendance.'.$status,
            titleEn: $status === 'absent' ? 'Student Absence Recorded' : 'Student Late Arrival Recorded',
            titleAr: $status === 'absent' ? 'تسجيل غياب طالب' : 'تسجيل تأخر طالب',
            bodyEn: "Attendance status '{$status}' was recorded on {$date}.",
            bodyAr: $status === 'absent' ? "تم تسجيل حالة غياب بتاريخ {$date}." : "تم تسجيل تأخر صباحي بتاريخ {$date}.",
            meta: [
                'student_id' => $record->student_id,
                'attendance_record_id' => $record->id,
                'session_date' => $date,
                'digest_eligible' => (bool) $policy->guardian_daily_digest_enabled,
            ],
            isUrgent: false,
        );

        foreach ($recipients as $user) {
            $user->notify($notification);
        }
    }

    public function notifyExcuseReviewed(AttendanceExcuse $excuse): void
    {
        $recipients = $this->notifiableGuardianUsers($excuse->student_id);
        $approved = $excuse->status->value === 'approved';

        $notification = new AttendanceEventNotification(
            eventType: 'attendance.excuse.'.$excuse->status->value,
            titleEn: $approved ? 'Attendance Excuse Approved' : 'Attendance Excuse Rejected',
            titleAr: $approved ? 'تمت الموافقة على عذر الغياب' : 'تم رفض عذر الغياب',
            bodyEn: $excuse->review_note ?: ($approved ? 'Your attendance excuse has been approved.' : 'Your attendance excuse was rejected.'),
            bodyAr: $excuse->review_note ?: ($approved ? 'تم اعتماد عذر الغياب المقدم.' : 'تم رفض عذر الغياب المقدم.'),
            meta: ['excuse_id' => $excuse->id, 'student_id' => $excuse->student_id],
            isUrgent: true,
        );

        foreach ($recipients as $user) {
            $user->notify($notification);
        }
    }

    public function notifyEarlyDeparture(EarlyDepartureRequest $request, string $stage): void
    {
        $recipients = $this->notifiableGuardianUsers($request->student_id);
        $date = $request->request_date->toDateString();

        $notification = new AttendanceEventNotification(
            eventType: 'attendance.early_departure.'.$stage,
            titleEn: "Early Departure: {$stage}",
            titleAr: match ($stage) {
                'approved' => 'تمت الموافقة على الاستئذان المبكر',
                'completed' => 'تم خروج الطالب (استئذان مبكر)',
                'rejected' => 'تم رفض طلب الاستئذان المبكر',
                default => 'تم تسجيل طلب استئذان مبكر',
            },
            bodyEn: "Early departure request for {$date} is now {$stage}.",
            bodyAr: "حالة طلب الاستئذان المبكر بتاريخ {$date}: {$stage}.",
            meta: ['early_departure_request_id' => $request->id, 'student_id' => $request->student_id],
            isUrgent: true,
        );

        foreach ($recipients as $user) {
            $user->notify($notification);
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function notifiableGuardianUsers(int $studentId): Collection
    {
        $guardianUserIds = StudentGuardian::query()
            ->with('guardian:id,user_id')
            ->where('student_id', $studentId)
            ->where('can_receive_school_communications', true)
            ->get()
            ->pluck('guardian.user_id')
            ->filter()
            ->unique()
            ->values();

        if ($guardianUserIds->isEmpty()) {
            return collect();
        }

        return User::query()->whereIn('id', $guardianUserIds)->get();
    }
}
