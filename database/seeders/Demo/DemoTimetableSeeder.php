<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\SchoolSetup\Models\AcademicTerm;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeachingAssignment;
use App\Modules\Timetable\Enums\AvailabilityPolicy;
use App\Modules\Timetable\Enums\DeliveryMode;
use App\Modules\Timetable\Enums\ExceptionType;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Enums\TeachingAssignmentRole;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\ClassSubjectRequirement;
use App\Modules\Timetable\Models\TeacherWorkloadRule;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableEntryTeacher;
use App\Modules\Timetable\Models\TimetableException;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

final class DemoTimetableSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('username', 'admin')->first();
        $principal = User::query()->where('username', 'principal')->first();

        $mainBranch = Branch::query()->where('code', 'MAIN')->firstOrFail();
        $eastBranch = Branch::query()->where('code', 'EAST')->firstOrFail();
        $currentYear = AcademicYear::query()->where('code', 'AY-2026-2027')->firstOrFail();
        $term1 = AcademicTerm::query()->where('academic_year_id', $currentYear->id)->where('code', 'T1')->firstOrFail();
        $term2 = AcademicTerm::query()->where('academic_year_id', $currentYear->id)->where('code', 'T2')->firstOrFail();

        // 1. Timetable Settings Singleton
        TimetableSetting::query()->updateOrCreate(
            ['singleton_key' => 1],
            [
                'default_availability_policy' => AvailabilityPolicy::BranchHoursAvailable,
                'classroom_capacity_policy' => 'active_enrollment',
                'capacity_threshold_percent' => 100,
                'max_periods_per_day_default' => 6,
                'max_periods_per_week_default' => 24,
                'max_consecutive_periods_default' => 3,
                'min_break_minutes_between_blocks' => 0,
                'min_branch_travel_minutes' => 30,
                'require_specialization_match' => false,
                'allow_incomplete_publish_with_override' => true,
                'require_approval_before_publish' => false,
            ],
        );

        // 2. Timetable Templates & Bell Periods (Main + East)
        $mainTemplate = TimetableTemplate::query()->updateOrCreate(
            ['branch_id' => $mainBranch->id, 'code' => 'MAIN-STD'],
            [
                'name_en' => 'Main Campus Standard Bell Schedule',
                'name_ar' => 'الجدول الزمني القياسي — الفرع الرئيسي',
                'shift_name' => 'Morning Shift',
                'description' => '7 teaching periods (45 min) with Morning Assembly, Recess Break, and Lunch/Prayer Break.',
                'effective_from' => '2026-09-01',
                'effective_to' => '2027-06-30',
                'status' => 'active',
                'created_by' => $admin?->id,
            ],
        );

        $mainPeriodsSpec = [
            ['num' => 0, 'en' => 'Morning Assembly', 'ar' => 'طابور الصباح', 'start' => '07:45:00', 'end' => '08:00:00', 'type' => PeriodType::Assembly, 'order' => 1],
            ['num' => 1, 'en' => 'Period 1', 'ar' => 'الحصة الأولى', 'start' => '08:00:00', 'end' => '08:45:00', 'type' => PeriodType::Teaching, 'order' => 2],
            ['num' => 2, 'en' => 'Period 2', 'ar' => 'الحصة الثانية', 'start' => '08:45:00', 'end' => '09:30:00', 'type' => PeriodType::Teaching, 'order' => 3],
            ['num' => 3, 'en' => 'Period 3', 'ar' => 'الحصة الثالثة', 'start' => '09:30:00', 'end' => '10:15:00', 'type' => PeriodType::Teaching, 'order' => 4],
            ['num' => 91, 'en' => 'Morning Break', 'ar' => 'الفسحة الصباحية', 'start' => '10:15:00', 'end' => '10:45:00', 'type' => PeriodType::Break, 'order' => 5],
            ['num' => 4, 'en' => 'Period 4', 'ar' => 'الحصة الرابعة', 'start' => '10:45:00', 'end' => '11:30:00', 'type' => PeriodType::Teaching, 'order' => 6],
            ['num' => 5, 'en' => 'Period 5', 'ar' => 'الحصة الخامسة', 'start' => '11:30:00', 'end' => '12:15:00', 'type' => PeriodType::Teaching, 'order' => 7],
            ['num' => 6, 'en' => 'Period 6', 'ar' => 'الحصة السادسة', 'start' => '12:15:00', 'end' => '13:00:00', 'type' => PeriodType::Teaching, 'order' => 8],
            ['num' => 92, 'en' => 'Lunch & Prayer Break', 'ar' => 'استراحة الغداء والصلاة', 'start' => '13:00:00', 'end' => '13:30:00', 'type' => PeriodType::Lunch, 'order' => 9],
            ['num' => 7, 'en' => 'Period 7', 'ar' => 'الحصة السابعة', 'start' => '13:30:00', 'end' => '14:15:00', 'type' => PeriodType::Teaching, 'order' => 10],
        ];

        $mainTeachingPeriods = [];
        foreach ($mainPeriodsSpec as $p) {
            $period = TimetableTemplatePeriod::query()->updateOrCreate(
                ['timetable_template_id' => $mainTemplate->id, 'period_number' => $p['num'], 'day_of_week' => null],
                [
                    'period_name_en' => $p['en'],
                    'period_name_ar' => $p['ar'],
                    'start_time' => $p['start'],
                    'end_time' => $p['end'],
                    'period_type' => $p['type'],
                    'display_order' => $p['order'],
                    'status' => 'active',
                ],
            );
            if ($p['type'] === PeriodType::Teaching) {
                $mainTeachingPeriods[$p['num']] = $period;
            }
        }

        $eastTemplate = TimetableTemplate::query()->updateOrCreate(
            ['branch_id' => $eastBranch->id, 'code' => 'EAST-STD'],
            [
                'name_en' => 'East Campus Standard Bell Schedule',
                'name_ar' => 'الجدول الزمني القياسي — فرع الشرق',
                'shift_name' => 'Morning Shift',
                'description' => '6 teaching periods (45 min) with Recess Break.',
                'effective_from' => '2026-09-01',
                'effective_to' => '2027-06-30',
                'status' => 'active',
                'created_by' => $admin?->id,
            ],
        );

        $eastPeriodsSpec = [
            ['num' => 1, 'en' => 'Period 1', 'ar' => 'الحصة الأولى', 'start' => '08:00:00', 'end' => '08:45:00', 'type' => PeriodType::Teaching, 'order' => 1],
            ['num' => 2, 'en' => 'Period 2', 'ar' => 'الحصة الثانية', 'start' => '08:45:00', 'end' => '09:30:00', 'type' => PeriodType::Teaching, 'order' => 2],
            ['num' => 3, 'en' => 'Period 3', 'ar' => 'الحصة الثالثة', 'start' => '09:30:00', 'end' => '10:15:00', 'type' => PeriodType::Teaching, 'order' => 3],
            ['num' => 91, 'en' => 'Recess Break', 'ar' => 'الفسحة', 'start' => '10:15:00', 'end' => '10:45:00', 'type' => PeriodType::Break, 'order' => 4],
            ['num' => 4, 'en' => 'Period 4', 'ar' => 'الحصة الرابعة', 'start' => '10:45:00', 'end' => '11:30:00', 'type' => PeriodType::Teaching, 'order' => 5],
            ['num' => 5, 'en' => 'Period 5', 'ar' => 'الحصة الخامسة', 'start' => '11:30:00', 'end' => '12:15:00', 'type' => PeriodType::Teaching, 'order' => 6],
            ['num' => 6, 'en' => 'Period 6', 'ar' => 'الحصة السادسة', 'start' => '12:15:00', 'end' => '13:00:00', 'type' => PeriodType::Teaching, 'order' => 7],
        ];

        $eastTeachingPeriods = [];
        foreach ($eastPeriodsSpec as $p) {
            $period = TimetableTemplatePeriod::query()->updateOrCreate(
                ['timetable_template_id' => $eastTemplate->id, 'period_number' => $p['num'], 'day_of_week' => null],
                [
                    'period_name_en' => $p['en'],
                    'period_name_ar' => $p['ar'],
                    'start_time' => $p['start'],
                    'end_time' => $p['end'],
                    'period_type' => $p['type'],
                    'display_order' => $p['order'],
                    'status' => 'active',
                ],
            );
            if ($p['type'] === PeriodType::Teaching) {
                $eastTeachingPeriods[$p['num']] = $period;
            }
        }

        // 3. Teacher Workload Rules
        foreach (TeacherProfile::query()->get() as $teacher) {
            TeacherWorkloadRule::query()->updateOrCreate(
                ['teacher_profile_id' => $teacher->id, 'academic_year_id' => $currentYear->id],
                [
                    'max_periods_per_day' => 6,
                    'max_periods_per_week' => 24,
                    'max_consecutive_periods' => 3,
                    'max_daily_teaching_minutes' => 270,
                    'min_break_minutes' => 0,
                    'min_branch_travel_minutes' => 30,
                ],
            );
        }

        // 4. Class Subject Requirements (derived from active TeachingAssignments & SubjectOfferings)
        $assignments = TeachingAssignment::query()
            ->with(['schoolClass', 'subject', 'teacherProfile'])
            ->where('academic_year_id', $currentYear->id)
            ->where('is_active', true)
            ->get();

        $csrByClassSubject = [];
        foreach ($assignments as $ta) {
            $cls = $ta->schoolClass;
            if ($cls === null) {
                continue;
            }

            $offering = SubjectOffering::query()
                ->where('academic_year_id', $currentYear->id)
                ->where('branch_id', $cls->branch_id)
                ->where('grade_level_id', $cls->grade_level_id)
                ->where('subject_id', $ta->subject_id)
                ->first();

            if ($offering === null) {
                continue;
            }

            $subjCode = $ta->subject->code ?? '';
            $reqRoomType = match ($subjCode) {
                'CS' => 'computer_lab',
                'ART' => 'art_room',
                default => null,
            };

            $csr = ClassSubjectRequirement::query()->updateOrCreate(
                ['school_class_id' => $cls->id, 'subject_offering_id' => $offering->id],
                [
                    'weekly_periods_required' => $ta->weekly_periods ?? 3,
                    'max_periods_per_day' => 2,
                    'consecutive_periods_preferred' => in_array($subjCode, ['CS', 'ART'], true),
                    'required_classroom_type' => $reqRoomType,
                    'requires_physical_classroom' => true,
                    'delivery_mode' => $subjCode === 'CS' ? DeliveryMode::Lab : DeliveryMode::InPerson,
                    'status' => 'active',
                ],
            );

            if ($ta->class_subject_requirement_id !== $csr->id) {
                $ta->update(['class_subject_requirement_id' => $csr->id]);
            }

            $csrByClassSubject[$cls->code.':'.$subjCode] = ['csr' => $csr, 'ta' => $ta];
        }

        // 5. Timetable Versions (Main Term 1 Published, Main Term 2 Draft, East Term 1 Published)
        $mainV1 = TimetableVersion::query()->updateOrCreate(
            ['code' => 'TT-MAIN-2026-T1'],
            [
                'name' => 'Main Campus — Term 1 Official Timetable (2026-2027)',
                'academic_year_id' => $currentYear->id,
                'academic_term_id' => $term1->id,
                'branch_id' => $mainBranch->id,
                'timetable_template_id' => $mainTemplate->id,
                'version_number' => 1,
                'effective_from' => '2026-09-01',
                'effective_to' => '2027-01-31',
                'status' => TimetableVersionStatus::Published,
                'created_by' => $admin?->id,
                'approved_by' => $principal?->id,
                'approved_at' => now()->subMonths(3),
                'published_by' => $admin?->id,
                'published_at' => now()->subMonths(3),
                'notes' => 'Conflict-free active schedule for Main Campus sections.',
            ],
        );

        $mainV2Draft = TimetableVersion::query()->updateOrCreate(
            ['code' => 'TT-MAIN-2026-T2-DRAFT'],
            [
                'name' => 'Main Campus — Term 2 Working Draft (2026-2027)',
                'academic_year_id' => $currentYear->id,
                'academic_term_id' => $term2->id,
                'branch_id' => $mainBranch->id,
                'timetable_template_id' => $mainTemplate->id,
                'version_number' => 2,
                'effective_from' => '2027-02-07',
                'effective_to' => '2027-06-30',
                'status' => TimetableVersionStatus::Draft,
                'cloned_from_version_id' => $mainV1->id,
                'created_by' => $admin?->id,
                'notes' => 'Draft copy ready for Term 2 adjustments, validation, and publication.',
            ],
        );

        $eastV1 = TimetableVersion::query()->updateOrCreate(
            ['code' => 'TT-EAST-2026-T1'],
            [
                'name' => 'East Campus — Term 1 Official Timetable (2026-2027)',
                'academic_year_id' => $currentYear->id,
                'academic_term_id' => $term1->id,
                'branch_id' => $eastBranch->id,
                'timetable_template_id' => $eastTemplate->id,
                'version_number' => 1,
                'effective_from' => '2026-09-01',
                'effective_to' => '2027-01-31',
                'status' => TimetableVersionStatus::Published,
                'created_by' => $admin?->id,
                'approved_by' => $principal?->id,
                'approved_at' => now()->subMonths(3),
                'published_by' => $admin?->id,
                'published_at' => now()->subMonths(3),
            ],
        );

        // 6. Populate conflict-free Timetable Entries for Main V1 (only if empty so re-runs stay idempotent)
        $classes = SchoolClass::query()->where('academic_year_id', $currentYear->id)->get()->keyBy('code');
        $rooms = Classroom::query()->get()->keyBy('code');

        $homeRooms = [
            'G4-A' => 'M-101',
            'G4-B' => 'M-102',
            'G7-A' => 'M-201',
            'G7-B' => 'M-202',
            'G8-A' => 'M-203',
            'G10-A' => 'M-301',
            'G4-E1' => 'E-101',
            'G7-E1' => 'E-102',
        ];

        $this->seedVersionGrid($mainV1, ['G4-A', 'G4-B', 'G7-A', 'G7-B', 'G8-A', 'G10-A'], $mainTeachingPeriods, $classes, $rooms, $homeRooms, $csrByClassSubject, 'MAIN');
        $this->seedVersionGrid($eastV1, ['G4-E1', 'G7-E1'], $eastTeachingPeriods, $classes, $rooms, $homeRooms, $csrByClassSubject, 'EAST');

        // 7. Timetable Exceptions on Main V1
        $sampleEntry = TimetableEntry::query()
            ->where('timetable_version_id', $mainV1->id)
            ->orderBy('id')
            ->first();

        if ($sampleEntry !== null) {
            TimetableException::query()->updateOrCreate(
                [
                    'timetable_version_id' => $mainV1->id,
                    'timetable_entry_id' => $sampleEntry->id,
                    'exception_date' => now()->addDays(3)->toDateString(),
                ],
                [
                    'exception_type' => ExceptionType::RoomChanged,
                    'replacement_classroom_id' => $rooms['M-SCI1']->id,
                    'reason' => 'Smartboard maintenance in homeroom; temporary move to Science Lab 1.',
                    'status' => 'active',
                    'created_by' => $admin?->id,
                    'approved_by' => $principal?->id,
                ],
            );
        }

        // 8. Timetable Change Logs
        foreach ([$mainV1, $mainV2Draft, $eastV1] as $ver) {
            if (TimetableChangeLog::query()->where('timetable_version_id', $ver->id)->count() === 0) {
                TimetableChangeLog::query()->create([
                    'timetable_version_id' => $ver->id,
                    'action' => $ver->status === TimetableVersionStatus::Published ? 'published' : 'created',
                    'actor_user_id' => $admin?->id,
                    'reason' => $ver->status === TimetableVersionStatus::Published
                        ? 'Validated with zero hard conflicts and published for active term.'
                        : 'Cloned from Term 1 for Term 2 planning.',
                    'diff_summary' => ['entries' => TimetableEntry::query()->where('timetable_version_id', $ver->id)->count()],
                ]);
            }
        }
    }

    /**
     * Deterministic, zero-conflict greedy slot allocator for demo timetable grids.
     *
     * @param  list<string>  $classCodes
     * @param  array<int, TimetableTemplatePeriod>  $teachingPeriods
     * @param  Collection<string, SchoolClass>  $classes
     * @param  Collection<string, Classroom>  $rooms
     * @param  array<string, string>  $homeRooms
     * @param  array<string, array{csr: ClassSubjectRequirement, ta: TeachingAssignment}>  $csrByClassSubject
     */
    private function seedVersionGrid(
        TimetableVersion $version,
        array $classCodes,
        array $teachingPeriods,
        $classes,
        $rooms,
        array $homeRooms,
        array $csrByClassSubject,
        string $branchCode,
    ): void {
        if (TimetableEntry::query()->where('timetable_version_id', $version->id)->exists()) {
            return;
        }

        $days = [0, 1, 2, 3, 4]; // Sun..Thu
        $periodNums = array_keys($teachingPeriods);

        // Occupancy maps: [day][periodNum][id] = true
        $classBusy = [];
        $teacherBusy = [];
        $roomBusy = [];

        foreach ($classCodes as $clsCode) {
            $cls = $classes[$clsCode] ?? null;
            if ($cls === null) {
                continue;
            }

            // Collect all requirements for this class
            $reqs = [];
            foreach ($csrByClassSubject as $key => $bundle) {
                if (str_starts_with($key, $clsCode.':')) {
                    $subjCode = substr($key, strlen($clsCode) + 1);
                    $reqs[] = ['subj' => $subjCode, 'csr' => $bundle['csr'], 'ta' => $bundle['ta']];
                }
            }

            foreach ($reqs as $req) {
                $needed = (int) $req['csr']->weekly_periods_required;
                $placed = 0;
                $teacherId = $req['ta']->teacher_profile_id;
                $subjCode = $req['subj'];

                $preferredRoomCode = match ($subjCode) {
                    'CS' => $branchCode === 'MAIN' ? 'M-CS1' : 'E-LAB1',
                    'ART' => $branchCode === 'MAIN' ? 'M-ART1' : ($homeRooms[$clsCode] ?? 'E-101'),
                    default => $homeRooms[$clsCode] ?? ($branchCode === 'MAIN' ? 'M-101' : 'E-101'),
                };
                $roomId = $rooms[$preferredRoomCode]->id ?? null;

                // Spread across days first (max 1 per day on pass 1, then allow 2nd on pass 2)
                for ($pass = 0; $pass < 2 && $placed < $needed; $pass++) {
                    foreach ($days as $day) {
                        if ($placed >= $needed) {
                            break;
                        }
                        foreach ($periodNums as $pNum) {
                            if (($classBusy[$day][$pNum][$cls->id] ?? false)
                                || ($teacherBusy[$day][$pNum][$teacherId] ?? false)
                                || ($roomId !== null && ($roomBusy[$day][$pNum][$roomId] ?? false))) {
                                continue;
                            }

                            $entry = TimetableEntry::query()->create([
                                'timetable_version_id' => $version->id,
                                'school_class_id' => $cls->id,
                                'class_subject_requirement_id' => $req['csr']->id,
                                'timetable_template_period_id' => $teachingPeriods[$pNum]->id,
                                'day_of_week' => $day,
                                'classroom_id' => $roomId,
                                'delivery_mode' => $subjCode === 'CS' ? DeliveryMode::Lab : DeliveryMode::InPerson,
                            ]);

                            TimetableEntryTeacher::query()->create([
                                'timetable_entry_id' => $entry->id,
                                'teaching_assignment_id' => $req['ta']->id,
                                'teacher_profile_id' => $teacherId,
                                'assignment_role' => TeachingAssignmentRole::Primary,
                            ]);

                            $classBusy[$day][$pNum][$cls->id] = true;
                            $teacherBusy[$day][$pNum][$teacherId] = true;
                            if ($roomId !== null) {
                                $roomBusy[$day][$pNum][$roomId] = true;
                            }

                            $placed++;
                            break; // move to next day for balanced weekly distribution
                        }
                    }
                }
            }
        }
    }
}
