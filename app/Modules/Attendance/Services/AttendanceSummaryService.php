<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Attendance\Enums\EarlyDepartureStatus;
use App\Modules\Attendance\Enums\RecordedStatus;
use App\Modules\Attendance\Enums\SessionType;
use App\Modules\Attendance\Models\AttendanceDailySummary;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\EarlyDepartureRequest;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Maintains materialized `attendance_daily_summaries` (Addendum v2 §1.6)
 * and handles Branch Day Closing (§1.3).
 */
final class AttendanceSummaryService
{
    public function refreshForClassDate(int $schoolClassId, \DateTimeInterface|string $date): AttendanceDailySummary
    {
        $dayStr = Carbon::parse($date)->toDateString();
        $class = SchoolClass::query()->findOrFail($schoolClassId);

        $expected = StudentEnrollment::query()
            ->where('school_class_id', $schoolClassId)
            ->where('academic_year_id', $class->academic_year_id)
            ->where('enrollment_status', 'active')
            ->count();

        $dailySession = AttendanceSession::query()
            ->with(['records.approvedExcuse'])
            ->where('school_class_id', $schoolClassId)
            ->whereDate('session_date', $dayStr)
            ->where('session_type', SessionType::Daily->value)
            ->first();

        $present = 0;
        $absent = 0;
        $late = 0;
        $excused = 0;
        $recordedStudentIds = [];

        if ($dailySession !== null) {
            foreach ($dailySession->records as $rec) {
                $recordedStudentIds[] = $rec->student_id;
                $effective = $rec->effective_status;
                if ($effective === 'excused') {
                    $excused++;
                } elseif ($rec->recorded_status === RecordedStatus::Present) {
                    $present++;
                } elseif ($rec->recorded_status === RecordedStatus::Late) {
                    $late++;
                } elseif ($rec->recorded_status === RecordedStatus::Absent) {
                    $absent++;
                }
            }
        }

        $recordedCount = count(array_unique($recordedStudentIds));
        $notRecorded = max(0, $expected - $recordedCount);

        $leftEarly = EarlyDepartureRequest::query()
            ->where('school_class_id', $schoolClassId)
            ->whereDate('request_date', $dayStr)
            ->where('status', EarlyDepartureStatus::Completed->value)
            ->count();

        $payload = [
            'branch_id' => $class->branch_id,
            'expected' => $expected,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'excused' => $excused,
            'not_recorded' => $notRecorded,
            'left_early' => $leftEarly,
        ];

        $existing = AttendanceDailySummary::query()
            ->where('school_class_id', $schoolClassId)
            ->whereDate('summary_date', $dayStr)
            ->first();

        if ($existing !== null) {
            $existing->update($payload);

            return $existing->fresh();
        }

        return AttendanceDailySummary::query()->create(array_merge($payload, [
            'school_class_id' => $schoolClassId,
            'summary_date' => $dayStr,
        ]));
    }

    /**
     * Close the day for a branch (Addendum v2 §1.3).
     * Flags missing registers; NEVER auto-converts missing students to absent.
     *
     * @return array{closed_classes: int, missing_registers: list<array{school_class_id: int, class_name_en: string, class_name_ar: string}>}
     */
    public function closeDayForBranch(int $branchId, \DateTimeInterface|string $date, User $actor): array
    {
        $dayStr = Carbon::parse($date)->toDateString();

        return DB::transaction(function () use ($branchId, $dayStr, $actor): array {
            $classes = SchoolClass::query()
                ->where('branch_id', $branchId)
                ->where('status', 'active')
                ->get();

            $missingRegisters = [];
            $closedCount = 0;

            foreach ($classes as $class) {
                $summary = $this->refreshForClassDate($class->id, $dayStr);

                $hasSubmittedSession = AttendanceSession::query()
                    ->where('school_class_id', $class->id)
                    ->whereDate('session_date', $dayStr)
                    ->where('session_type', SessionType::Daily->value)
                    ->whereIn('status', ['submitted', 'approved', 'locked'])
                    ->exists();

                if (! $hasSubmittedSession) {
                    $missingRegisters[] = [
                        'school_class_id' => $class->id,
                        'class_name_en' => $class->name_en,
                        'class_name_ar' => $class->name_ar,
                    ];
                }

                $summary->update([
                    'is_day_closed' => true,
                    'closed_by' => $actor->id,
                    'closed_at' => now(),
                ]);
                $closedCount++;
            }

            return [
                'closed_classes' => $closedCount,
                'missing_registers' => $missingRegisters,
            ];
        });
    }

    /**
     * Helper to refresh summary from any AttendanceRecord.
     */
    public function refreshFromRecord(AttendanceRecord $record): void
    {
        $session = $record->session;
        if ($session !== null) {
            $this->refreshForClassDate($session->school_class_id, $session->session_date);
        }
    }
}
