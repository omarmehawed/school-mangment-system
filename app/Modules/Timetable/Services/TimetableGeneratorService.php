<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Services;

use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableEntryTeacher;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deterministic MRV (Most Restricted Variable) constraint-aware Draft Timetable Generator.
 * Never violates hard constraints, never invents teachers or classrooms, never auto-publishes.
 */
final class TimetableGeneratorService
{
    public function __construct(
        private readonly TimetableConflictDetector $detector,
    ) {}

    /**
     * @param  list<int>|null  $schoolClassIds
     * @return array{
     *   required_periods: int,
     *   scheduled_periods: int,
     *   unscheduled_periods: int,
     *   unscheduled_details: list<array{
     *     requirement_id: int,
     *     class_name_en: string,
     *     class_name_ar: string,
     *     subject_name_en: string,
     *     subject_name_ar: string,
     *     missing_count: int,
     *     reasons: list<string>
     *   }>
     * }
     */
    public function generateDraft(TimetableVersion $version, User $actor, ?array $schoolClassIds = null, bool $clearExistingDraftEntries = true): array
    {
        if (! $version->status->isEditable()) {
            throw ValidationException::withMessages([
                'version' => __('Only Draft or Validated timetable versions can be populated by the generator.'),
            ]);
        }

        $schedule = SchoolSchedule::query()->where('branch_id', $version->branch_id)->first()
            ?? SchoolSchedule::query()->whereNull('branch_id')->first();
        $workingDays = $schedule !== null ? $schedule->working_days : [0, 1, 2, 3, 4];

        $teachingPeriods = TimetableTemplatePeriod::query()
            ->where('timetable_template_id', $version->timetable_template_id)
            ->where('status', 'active')
            ->where('period_type', PeriodType::Teaching)
            ->orderBy('display_order')
            ->orderBy('start_time')
            ->get();

        $requirements = ClassSubjectRequirement::query()
            ->where('status', 'active')
            ->whereHas('schoolClass', static function ($q) use ($version, $schoolClassIds): void {
                $q->where('branch_id', $version->branch_id)
                    ->where('academic_year_id', $version->academic_year_id);
                if ($schoolClassIds !== null && $schoolClassIds !== []) {
                    $q->whereIn('id', $schoolClassIds);
                }
            })
            ->with(['schoolClass', 'subjectOffering.subject'])
            ->get();

        // Deterministic MRV ordering: special room requirements first, then higher weekly periods, then id
        $sortedRequirements = $requirements->sort(static function (ClassSubjectRequirement $a, ClassSubjectRequirement $b): int {
            $aSpecial = ($a->required_classroom_type !== null && $a->required_classroom_type !== '') ? 1 : 0;
            $bSpecial = ($b->required_classroom_type !== null && $b->required_classroom_type !== '') ? 1 : 0;
            if ($aSpecial !== $bSpecial) {
                return $bSpecial <=> $aSpecial;
            }
            if ($a->weekly_periods_required !== $b->weekly_periods_required) {
                return $b->weekly_periods_required <=> $a->weekly_periods_required;
            }

            return $a->id <=> $b->id;
        })->values();

        $activeRooms = Classroom::query()
            ->where('branch_id', $version->branch_id)
            ->where('status', RecordStatus::Active)
            ->orderBy('capacity')
            ->orderBy('id')
            ->get();

        $totalRequired = 0;
        $totalScheduled = 0;
        $unscheduledDetails = [];

        DB::transaction(function () use (
            $version,
            $actor,
            $clearExistingDraftEntries,
            $workingDays,
            $teachingPeriods,
            $sortedRequirements,
            $activeRooms,
            &$totalRequired,
            &$totalScheduled,
            &$unscheduledDetails,
        ): void {
            if ($clearExistingDraftEntries) {
                $version->entries()->delete();
            }

            foreach ($sortedRequirements as $req) {
                $requiredCount = $req->weekly_periods_required;
                $totalRequired += $requiredCount;

                // Resolve active teaching assignments linked to this requirement (or matching legacy class+subject+year)
                $assignments = TeachingAssignment::query()
                    ->where('is_active', true)
                    ->where('status', 'active')
                    ->where(static function ($q) use ($req, $version): void {
                        $q->where('class_subject_requirement_id', $req->id)
                            ->orWhere(static function ($sub) use ($req, $version): void {
                                $sub->whereNull('class_subject_requirement_id')
                                    ->where('school_class_id', $req->school_class_id)
                                    ->where('academic_year_id', $version->academic_year_id);
                                if ($req->subjectOffering !== null) {
                                    $sub->where('subject_id', $req->subjectOffering->subject_id);
                                }
                            });
                    })
                    ->orderBy('id')
                    ->get();

                if ($assignments->isEmpty()) {
                    $unscheduledDetails[] = $this->unscheduledRow($req, $requiredCount, [__('No active teaching assignment configured for this class subject requirement.')]);

                    continue;
                }

                $assignmentIds = array_values($assignments->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all());

                // Candidate classrooms (null if physical room not required)
                $candidateRoomIds = $req->requires_physical_classroom
                    ? $activeRooms->filter(static function (Classroom $room) use ($req): bool {
                        if ($req->required_classroom_type !== null && $req->required_classroom_type !== '' && $room->room_type->value !== $req->required_classroom_type) {
                            return false;
                        }

                        return true;
                    })->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all()
                    : [null];

                if ($req->requires_physical_classroom && $candidateRoomIds === []) {
                    $unscheduledDetails[] = $this->unscheduledRow($req, $requiredCount, [__('No active suitable classroom available in this branch.')]);

                    continue;
                }

                $alreadyScheduled = TimetableEntry::query()
                    ->where('timetable_version_id', $version->id)
                    ->where('class_subject_requirement_id', $req->id)
                    ->count();

                $needed = max(0, $requiredCount - $alreadyScheduled);
                $placed = $alreadyScheduled;
                $dayCounts = [];
                $failureReasons = [];

                // Prioritize preferred days first
                $orderedDays = $workingDays;
                if (is_array($req->preferred_days) && $req->preferred_days !== []) {
                    usort($orderedDays, static function (int $d1, int $d2) use ($req): int {
                        $p1 = in_array($d1, $req->preferred_days ?? [], true) ? 0 : 1;
                        $p2 = in_array($d2, $req->preferred_days ?? [], true) ? 0 : 1;

                        return $p1 !== $p2 ? $p1 <=> $p2 : $d1 <=> $d2;
                    });
                }

                for ($attempt = 0; $attempt < $needed; $attempt++) {
                    $bestCandidate = null;
                    $bestSoftScore = PHP_INT_MAX;

                    foreach ($orderedDays as $day) {
                        $maxPerDay = $req->max_periods_per_day ?? 2;
                        if (($dayCounts[$day] ?? 0) >= $maxPerDay) {
                            continue;
                        }

                        foreach ($teachingPeriods as $period) {
                            if ($period->day_of_week !== null && $period->day_of_week !== $day) {
                                continue;
                            }

                            foreach ($candidateRoomIds as $roomId) {
                                $eval = $this->detector->evaluateEntry(
                                    $version,
                                    $req->school_class_id,
                                    $req->id,
                                    $period->id,
                                    $day,
                                    $roomId,
                                    $assignmentIds,
                                );

                                if ($eval['hard'] !== []) {
                                    $failureReasons[$eval['hard'][0]['code']] = $eval['hard'][0]['message'];

                                    continue;
                                }

                                // Soft score: fewer soft warnings + prefer spreading across days
                                $score = (count($eval['soft']) * 10) + (($dayCounts[$day] ?? 0) * 3);
                                if ($score < $bestSoftScore) {
                                    $bestSoftScore = $score;
                                    $bestCandidate = ['day' => $day, 'period_id' => $period->id, 'classroom_id' => $roomId];
                                    if ($score === 0) {
                                        break 3;
                                    }
                                }
                            }
                        }
                    }

                    if ($bestCandidate === null) {
                        break;
                    }

                    $entry = TimetableEntry::query()->create([
                        'timetable_version_id' => $version->id,
                        'school_class_id' => $req->school_class_id,
                        'class_subject_requirement_id' => $req->id,
                        'timetable_template_period_id' => $bestCandidate['period_id'],
                        'day_of_week' => $bestCandidate['day'],
                        'classroom_id' => $bestCandidate['classroom_id'],
                        'delivery_mode' => $req->delivery_mode,
                    ]);

                    foreach ($assignments as $ta) {
                        TimetableEntryTeacher::query()->create([
                            'timetable_entry_id' => $entry->id,
                            'teaching_assignment_id' => $ta->id,
                            'teacher_profile_id' => $ta->teacher_profile_id,
                            'assignment_role' => $ta->assignment_role,
                        ]);
                    }

                    $dayCounts[$bestCandidate['day']] = ($dayCounts[$bestCandidate['day']] ?? 0) + 1;
                    $placed++;
                }

                $totalScheduled += $placed;
                if ($placed < $requiredCount) {
                    $reasons = array_values($failureReasons);
                    if ($reasons === []) {
                        $reasons = [__('No conflict-free time slots remained within template periods and daily limits.')];
                    }
                    $unscheduledDetails[] = $this->unscheduledRow($req, $requiredCount - $placed, array_slice($reasons, 0, 3));
                }
            }

            TimetableChangeLog::query()->create([
                'timetable_version_id' => $version->id,
                'action' => 'generated',
                'actor_user_id' => $actor->id,
                'reason' => 'Assisted deterministic draft timetable generation',
                'diff_summary' => [
                    'required_periods' => $totalRequired,
                    'scheduled_periods' => $totalScheduled,
                    'unscheduled_periods' => max(0, $totalRequired - $totalScheduled),
                ],
            ]);
        });

        return [
            'required_periods' => $totalRequired,
            'scheduled_periods' => $totalScheduled,
            'unscheduled_periods' => max(0, $totalRequired - $totalScheduled),
            'unscheduled_details' => $unscheduledDetails,
        ];
    }

    /**
     * @param  list<string>  $reasons
     * @return array{requirement_id: int, class_name_en: string, class_name_ar: string, subject_name_en: string, subject_name_ar: string, missing_count: int, reasons: list<string>}
     */
    private function unscheduledRow(ClassSubjectRequirement $req, int $missingCount, array $reasons): array
    {
        return [
            'requirement_id' => $req->id,
            'class_name_en' => $req->schoolClass !== null ? $req->schoolClass->name_en : '',
            'class_name_ar' => $req->schoolClass !== null ? $req->schoolClass->name_ar : '',
            'subject_name_en' => ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_en : '',
            'subject_name_ar' => ($req->subjectOffering !== null && $req->subjectOffering->subject !== null) ? $req->subjectOffering->subject->name_ar : '',
            'missing_count' => $missingCount,
            'reasons' => $reasons,
        ];
    }
}
