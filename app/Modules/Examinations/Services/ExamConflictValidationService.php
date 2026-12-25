<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Examinations\Enums\ExamLifecycleStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\Staff\Models\StaffProfile;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Validates scheduling conflicts across:
 * - Phase 05 SchoolCalendarEvent holidays / closures
 * - Student / target class overlapping exam windows
 * - Phase 06 Classrooms double-booking
 * - Invigilator overlaps + Phase 07 StaffProfile::scopeOnApprovedLeaveOnDate()
 */
final class ExamConflictValidationService
{
    /**
     * @param  list<int>|null  $targetClassIds
     * @param  list<int>|null  $classroomIds
     * @param  list<int>|null  $invigilatorStaffIds
     * @return array{
     *     has_conflicts: bool,
     *     conflicts: list<array{type: string, severity: string, message_en: string, message_ar: string, meta: array<string, mixed>}>
     * }
     */
    public function validate(
        Exam $exam,
        ?CarbonInterface $windowStart = null,
        ?CarbonInterface $windowEnd = null,
        ?array $targetClassIds = null,
        ?array $classroomIds = null,
        ?array $invigilatorStaffIds = null,
    ): array {
        $start = $windowStart ?? $exam->window_start_at;
        $end = $windowEnd ?? $exam->window_end_at;
        if ($start === null) {
            return ['has_conflicts' => false, 'conflicts' => []];
        }
        if ($end === null) {
            $end = $start->copy()->addMinutes(max(1, $exam->duration_minutes));
        }

        $conflicts = [];

        // 1. Holiday / non-working day check (Phase 05 SchoolCalendarEvent)
        $conflicts = array_merge($conflicts, $this->checkCalendarHolidays($exam->branch_id, $start, $end));

        // Find overlapping active exams
        $overlappingExamIds = array_values(Exam::query()
            ->where('id', '!=', $exam->id)
            ->whereNotIn('status', [ExamLifecycleStatus::Cancelled->value, ExamLifecycleStatus::Archived->value])
            ->whereNotNull('window_start_at')
            ->where('window_start_at', '<', $end)
            ->where(static function ($q) use ($start): void {
                $q->where('window_end_at', '>', $start)
                    ->orWhereNull('window_end_at');
            })
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all());

        // 2. Student & Target Class schedule overlap
        $classIds = $targetClassIds ?? array_values($exam->targetClasses()->pluck('school_classes.id')->map(static fn ($id): int => (int) $id)->all());
        if ($overlappingExamIds !== [] && $classIds !== []) {
            $conflicts = array_merge($conflicts, $this->checkStudentClassOverlaps($overlappingExamIds, $classIds));
        }

        // 3. Classroom double-booking (Phase 06 classrooms)
        $roomsToCheck = $classroomIds ?? array_values($exam->seatAllocations()->distinct()->pluck('classroom_id')->map(static fn ($id): int => (int) $id)->all());
        if ($overlappingExamIds !== [] && $roomsToCheck !== []) {
            $conflicts = array_merge($conflicts, $this->checkClassroomDoubleBooking($overlappingExamIds, $roomsToCheck));
        }

        // 4. Invigilator overlap & Phase 07 approved leave check
        $staffIds = $invigilatorStaffIds ?? array_values($exam->invigilatorAssignments()
            ->get()
            ->map(static fn (ExamInvigilatorAssignment $a): int => $a->replaced_by_staff_id ?? $a->staff_profile_id)
            ->unique()
            ->all());

        if ($staffIds !== []) {
            $conflicts = array_merge($conflicts, $this->checkInvigilatorConflicts($overlappingExamIds, $staffIds, $start));
        }

        return [
            'has_conflicts' => $conflicts !== [],
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Quick check for a single invigilator assignment on a specific exam.
     *
     * @return list<array{type: string, severity: string, message_en: string, message_ar: string, meta: array<string, mixed>}>
     */
    public function checkSingleInvigilator(Exam $exam, int $staffProfileId): array
    {
        if ($exam->window_start_at === null) {
            return [];
        }

        $start = $exam->window_start_at;
        $end = $exam->window_end_at ?? $start->copy()->addMinutes(max(1, $exam->duration_minutes));

        $overlappingExamIds = array_values(Exam::query()
            ->where('id', '!=', $exam->id)
            ->whereNotIn('status', [ExamLifecycleStatus::Cancelled->value, ExamLifecycleStatus::Archived->value])
            ->whereNotNull('window_start_at')
            ->where('window_start_at', '<', $end)
            ->where(static function ($q) use ($start): void {
                $q->where('window_end_at', '>', $start)
                    ->orWhereNull('window_end_at');
            })
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all());

        return $this->checkInvigilatorConflicts($overlappingExamIds, [$staffProfileId], $start);
    }

    /**
     * @return list<array{type: string, severity: string, message_en: string, message_ar: string, meta: array<string, mixed>}>
     */
    private function checkCalendarHolidays(int $branchId, CarbonInterface $start, CarbonInterface $end): array
    {
        $holidayTypes = [
            CalendarEventType::OfficialHoliday->value,
            CalendarEventType::SchoolHoliday->value,
            CalendarEventType::PublicHoliday->value,
            CalendarEventType::SchoolClosure->value,
        ];

        $events = SchoolCalendarEvent::query()
            ->whereIn('event_type', $holidayTypes)
            ->where('status', '!=', 'cancelled')
            ->where(static function ($q) use ($branchId): void {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            })
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get();

        $out = [];
        foreach ($events as $event) {
            $out[] = [
                'type' => 'holiday_non_working_day',
                'severity' => 'error',
                'message_en' => "Exam window falls on a holiday/closure: {$event->name_en} ({$event->start_date->toDateString()}).",
                'message_ar' => "يتعارض موعد الامتحان مع إجازة/إغلاق مدرسي: {$event->name_ar} ({$event->start_date->toDateString()}).",
                'meta' => [
                    'calendar_event_id' => $event->id,
                    'event_type' => $event->event_type->value,
                    'start_date' => $event->start_date->toDateString(),
                    'end_date' => $event->end_date->toDateString(),
                ],
            ];
        }

        return $out;
    }

    /**
     * @param  list<int>  $overlappingExamIds
     * @param  list<int>  $classIds
     * @return list<array{type: string, severity: string, message_en: string, message_ar: string, meta: array<string, mixed>}>
     */
    private function checkStudentClassOverlaps(array $overlappingExamIds, array $classIds): array
    {
        $clashingRows = DB::table('exam_target_classes')
            ->join('exams', 'exams.id', '=', 'exam_target_classes.exam_id')
            ->join('school_classes', 'school_classes.id', '=', 'exam_target_classes.school_class_id')
            ->whereIn('exam_target_classes.exam_id', $overlappingExamIds)
            ->whereIn('exam_target_classes.school_class_id', $classIds)
            ->select([
                'exams.id as exam_id',
                'exams.code as exam_code',
                'exams.title as exam_title',
                'school_classes.id as class_id',
                'school_classes.name_en as class_name_en',
                'school_classes.name_ar as class_name_ar',
            ])
            ->get();

        $out = [];
        foreach ($clashingRows as $row) {
            $out[] = [
                'type' => 'student_schedule_overlap',
                'severity' => 'error',
                'message_en' => "Class {$row->class_name_en} already has overlapping exam {$row->exam_title} ({$row->exam_code}).",
                'message_ar' => "الفصل {$row->class_name_ar} لديه امتحان متداخل بالفعل: {$row->exam_title} ({$row->exam_code}).",
                'meta' => [
                    'conflicting_exam_id' => (int) $row->exam_id,
                    'school_class_id' => (int) $row->class_id,
                ],
            ];
        }

        return $out;
    }

    /**
     * @param  list<int>  $overlappingExamIds
     * @param  list<int>  $classroomIds
     * @return list<array{type: string, severity: string, message_en: string, message_ar: string, meta: array<string, mixed>}>
     */
    private function checkClassroomDoubleBooking(array $overlappingExamIds, array $classroomIds): array
    {
        $booked = ExamSeatAllocation::query()
            ->with(['exam', 'classroom'])
            ->whereIn('exam_id', $overlappingExamIds)
            ->whereIn('classroom_id', $classroomIds)
            ->get()
            ->unique(static fn (ExamSeatAllocation $a): string => $a->exam_id.':'.$a->classroom_id);

        $out = [];
        foreach ($booked as $alloc) {
            /** @var Classroom|null $room */
            $room = $alloc->classroom;
            $roomName = $room !== null ? $room->name : '#'.$alloc->classroom_id;
            $examTitle = $alloc->exam !== null ? $alloc->exam->title : '#'.$alloc->exam_id;
            $out[] = [
                'type' => 'classroom_double_booking',
                'severity' => 'error',
                'message_en' => "Classroom {$roomName} is already booked for overlapping exam {$examTitle}.",
                'message_ar' => "القاعة {$roomName} محجوزة بالفعل لامتحان متداخل: {$examTitle}.",
                'meta' => [
                    'conflicting_exam_id' => $alloc->exam_id,
                    'classroom_id' => $alloc->classroom_id,
                ],
            ];
        }

        return $out;
    }

    /**
     * @param  list<int>  $overlappingExamIds
     * @param  list<int>  $staffIds
     * @return list<array{type: string, severity: string, message_en: string, message_ar: string, meta: array<string, mixed>}>
     */
    private function checkInvigilatorConflicts(array $overlappingExamIds, array $staffIds, CarbonInterface $examDate): array
    {
        $out = [];

        // Phase 07 StaffProfile::scopeOnApprovedLeaveOnDate()
        $onLeaveStaff = StaffProfile::query()
            ->whereIn('id', $staffIds)
            ->onApprovedLeaveOnDate($examDate->toDateString())
            ->get();

        foreach ($onLeaveStaff as $staff) {
            $out[] = [
                'type' => 'invigilator_on_approved_leave',
                'severity' => 'error',
                'message_en' => "Invigilator {$staff->fullName('en')} is on approved leave on {$examDate->toDateString()}.",
                'message_ar' => "المراقب {$staff->fullName('ar')} في إجازة معتمدة بتاريخ {$examDate->toDateString()}.",
                'meta' => [
                    'staff_profile_id' => $staff->id,
                    'date' => $examDate->toDateString(),
                ],
            ];
        }

        if ($overlappingExamIds === []) {
            return $out;
        }

        $overlappingAssignments = ExamInvigilatorAssignment::query()
            ->with(['exam', 'staffProfile', 'replacedByStaff'])
            ->whereIn('exam_id', $overlappingExamIds)
            ->where(static function ($q) use ($staffIds): void {
                $q->whereIn('staff_profile_id', $staffIds)
                    ->orWhereIn('replaced_by_staff_id', $staffIds);
            })
            ->get();

        foreach ($overlappingAssignments as $assignment) {
            $activeStaffId = $assignment->replaced_by_staff_id ?? $assignment->staff_profile_id;
            if (! in_array($activeStaffId, $staffIds, true)) {
                continue;
            }
            $staff = $assignment->replaced_by_staff_id !== null ? $assignment->replacedByStaff : $assignment->staffProfile;
            $nameEn = $staff !== null ? $staff->fullName('en') : '#'.$activeStaffId;
            $nameAr = $staff !== null ? $staff->fullName('ar') : '#'.$activeStaffId;
            $examTitle = $assignment->exam !== null ? $assignment->exam->title : '#'.$assignment->exam_id;

            $out[] = [
                'type' => 'invigilator_overlap',
                'severity' => 'error',
                'message_en' => "Invigilator {$nameEn} is already assigned to overlapping exam {$examTitle}.",
                'message_ar' => "المراقب {$nameAr} مُكلّف بالفعل بمراقبة امتحان متداخل: {$examTitle}.",
                'meta' => [
                    'staff_profile_id' => $activeStaffId,
                    'conflicting_exam_id' => $assignment->exam_id,
                ],
            ];
        }

        return $out;
    }
}
