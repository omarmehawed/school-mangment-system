<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Examinations\Models\ExamTimetableEntry;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Phase 6 (X-2, X-3): Server-side referential & scheduling conflict validator
 * for ExamTimetableEntry create/update operations.
 */
final class ExamTimetableValidationService
{
    /**
     * @param  array{
     *   academic_year_id: int,
     *   academic_term_id?: int|null,
     *   branch_id: int,
     *   grade_level_id: int,
     *   subject_id: int,
     *   exam_date: string,
     *   start_time: string,
     *   end_time: string,
     *   room_ids?: list<int>
     * }  $data
     *
     * @throws ValidationException
     */
    public function validateOrFail(array $data, ?int $ignoreEntryId = null): void
    {
        $errors = [];

        $academicYearId = (int) $data['academic_year_id'];
        $academicTermId = isset($data['academic_term_id'])
            ? (int) $data['academic_term_id']
            : null;
        $branchId = (int) $data['branch_id'];
        $gradeLevelId = (int) $data['grade_level_id'];
        $subjectId = (int) $data['subject_id'];
        $examDate = (string) $data['exam_date'];
        $startTime = strlen((string) $data['start_time']) === 5 ? $data['start_time'].':00' : (string) $data['start_time'];
        $endTime = strlen((string) $data['end_time']) === 5 ? $data['end_time'].':00' : (string) $data['end_time'];
        $roomIds = array_values(array_unique(array_filter(array_map('intval', $data['room_ids'] ?? []), static fn (int $id): bool => $id > 0)));

        // 1. Term must belong to the specified Academic Year
        if ($academicTermId !== null) {
            $termBelongs = AcademicTerm::query()
                ->where('id', $academicTermId)
                ->where('academic_year_id', $academicYearId)
                ->exists();

            if (! $termBelongs) {
                $errors['academic_term_id'] = __('The selected academic term does not belong to the specified academic year.');
            }
        }

        // 2. Subject-grade mapping check (when curriculum mappings exist for this grade)
        if (Schema::hasTable('grade_subjects')) {
            $gradeHasMappings = DB::table('grade_subjects')
                ->where('grade_level_id', $gradeLevelId)
                ->exists();

            if ($gradeHasMappings) {
                $subjectAssigned = DB::table('grade_subjects')
                    ->where('grade_level_id', $gradeLevelId)
                    ->where('subject_id', $subjectId)
                    ->exists();

                if (! $subjectAssigned) {
                    $errors['subject_id'] = __('The selected subject is not assigned to this grade level.');
                }
            }
        }

        // 3. X-3: Every selected classroom must belong to the same branch as the exam
        if ($roomIds !== []) {
            $matchingCount = Classroom::query()
                ->whereIn('id', $roomIds)
                ->where('branch_id', $branchId)
                ->count();

            if ($matchingCount !== count($roomIds)) {
                $errors['room_ids'] = __('One or more selected classrooms do not belong to the specified branch.');
            }
        }

        // 4. Holiday / school closure check on exam_date
        if (Schema::hasTable('school_calendar_events')) {
            $holiday = SchoolCalendarEvent::query()
                ->whereIn('event_type', [
                    CalendarEventType::OfficialHoliday->value,
                    CalendarEventType::SchoolHoliday->value,
                    CalendarEventType::PublicHoliday->value,
                    CalendarEventType::SchoolClosure->value,
                ])
                ->where('status', '!=', 'cancelled')
                ->where(static fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId))
                ->whereDate('start_date', '<=', $examDate)
                ->whereDate('end_date', '>=', $examDate)
                ->first(['title_en', 'title_ar']);

            if ($holiday !== null) {
                $errors['exam_date'] = __('The selected exam date falls on a scheduled school holiday or closure.');
            }
        }

        // 5. Same-grade overlapping exam conflict (branch + year + grade + date + time overlap)
        $gradeConflict = ExamTimetableEntry::query()
            ->where('branch_id', $branchId)
            ->where('academic_year_id', $academicYearId)
            ->where('grade_level_id', $gradeLevelId)
            ->whereDate('exam_date', $examDate)
            ->whereNotIn('status', [ExamTimetableEntry::STATUS_CANCELLED])
            ->when($ignoreEntryId !== null, static fn ($q) => $q->where('id', '!=', $ignoreEntryId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();

        if ($gradeConflict) {
            $errors['start_time'] = __('Another exam is already scheduled for this grade level during the selected time window.');
        }

        // 6. Room double-booking conflict via relational pivot exam_timetable_entry_rooms
        if ($roomIds !== [] && Schema::hasTable('exam_timetable_entry_rooms')) {
            $roomConflict = ExamTimetableEntry::query()
                ->whereDate('exam_date', $examDate)
                ->whereNotIn('status', [ExamTimetableEntry::STATUS_CANCELLED])
                ->when($ignoreEntryId !== null, static fn ($q) => $q->where('id', '!=', $ignoreEntryId))
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->whereHas('rooms', static fn ($q) => $q->whereIn('classrooms.id', $roomIds))
                ->exists();

            if ($roomConflict) {
                $errors['room_ids'] = __('One or more selected classrooms are already booked for another exam during this time window.');
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
