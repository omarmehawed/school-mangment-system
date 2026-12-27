<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

final class MinistryReportService
{
    /**
     * Exact Age on October 1st of the academic year's start year (Years / Months / Days).
     *
     * @return array{years: int, months: int, days: int, formatted_en: string, formatted_ar: string, october_first: string}
     */
    public function calculateAgeOnOctober1(?CarbonInterface $dob, ?AcademicYear $year): array
    {
        $refYear = $year?->start_date ? (int) $year->start_date->year : (int) now()->year;
        $oct1 = Carbon::create($refYear, 10, 1)->startOfDay();

        if ($dob === null || $dob->gt($oct1)) {
            return [
                'years' => 0,
                'months' => 0,
                'days' => 0,
                'formatted_en' => '—',
                'formatted_ar' => '—',
                'october_first' => $oct1->toDateString(),
            ];
        }

        $diff = $dob->copy()->startOfDay()->diff($oct1);

        return [
            'years' => $diff->y,
            'months' => $diff->m,
            'days' => $diff->d,
            'formatted_en' => "{$diff->y}y {$diff->m}m {$diff->d}d",
            'formatted_ar' => "{$diff->y} سنة / {$diff->m} شهر / {$diff->d} يوم",
            'october_first' => $oct1->toDateString(),
        ];
    }

    /**
     * Pre-Flight Data Readiness Check (decrypts national_id in PHP and validates 14 digits).
     *
     * @param  list<int>|null  $branchIds
     * @return array{
     *   total_scanned: int,
     *   missing_national_id_count: int,
     *   missing_dob_count: int,
     *   missing_gender_count: int,
     *   missing_guardian_count: int,
     *   ready_count: int,
     *   issues: list<array<string, mixed>>
     * }
     */
    public function dataReadinessCheck(
        ?int $academicYearId,
        ?array $branchIds,
        ?int $stageId = null,
        ?int $gradeLevelId = null,
    ): array {
        $students = $this->baseStudentsQuery($academicYearId, $branchIds, $stageId, $gradeLevelId)->get();

        $missingNid = 0;
        $missingDob = 0;
        $missingGender = 0;
        $missingGuardian = 0;
        $ready = 0;
        $issues = [];

        foreach ($students as $student) {
            $gaps = [];
            $nid = trim((string) ($student->identification_number ?? ''));
            if ($nid === '' || ! preg_match('/^\d{14}$/', $nid)) {
                $missingNid++;
                $gaps[] = 'national_id';
            }
            if ($student->date_of_birth === null) {
                $missingDob++;
                $gaps[] = 'date_of_birth';
            }
            if (empty($student->gender)) {
                $missingGender++;
                $gaps[] = 'gender';
            }
            $guardian = $student->guardians->first();
            if ($guardian === null || (empty($guardian->primary_phone) && empty($guardian->first_name_en) && empty($guardian->first_name_ar))) {
                $missingGuardian++;
                $gaps[] = 'guardian';
            }

            if ($gaps === []) {
                $ready++;
            } else {
                $enr = $student->enrollments->first();
                $issues[] = [
                    'student_id' => $student->id,
                    'student_number' => $student->student_number,
                    'name_en' => $student->fullName('en'),
                    'name_ar' => $student->fullName('ar'),
                    'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                    'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                    'gaps' => $gaps,
                    'profile_url' => "/students/{$student->id}",
                ];
            }
        }

        return [
            'total_scanned' => $students->count(),
            'missing_national_id_count' => $missingNid,
            'missing_dob_count' => $missingDob,
            'missing_gender_count' => $missingGender,
            'missing_guardian_count' => $missingGuardian,
            'ready_count' => $ready,
            'issues' => array_slice($issues, 0, 100),
        ];
    }

    /**
     * Report 1: Comprehensive Student Registry (سجل قيد الطلاب الشامل / بيانات الإحصاء).
     *
     * @param  list<int>|null  $branchIds
     * @return list<array<string, mixed>>
     */
    public function studentRegistry(
        ?AcademicYear $year,
        ?array $branchIds,
        ?int $stageId = null,
        ?int $gradeLevelId = null,
    ): array {
        $students = $this->baseStudentsQuery($year?->id, $branchIds, $stageId, $gradeLevelId)->get();

        $rows = [];
        foreach ($students as $idx => $s) {
            $enr = $s->enrollments->first();
            $guardian = $s->guardians->first();
            $age = $this->calculateAgeOnOctober1($s->date_of_birth, $year);
            $genderVal = is_object($s->gender) ? $s->gender->value : (string) ($s->gender ?? '');

            $rows[] = [
                'serial' => $idx + 1,
                'student_id' => $s->id,
                'student_number' => $s->student_number ?? '',
                'national_id' => trim((string) ($s->identification_number ?? '')),
                'name_en' => $s->fullName('en'),
                'name_ar' => $s->fullName('ar'),
                'gender' => $genderVal,
                'gender_ar' => $genderVal === 'female' ? 'أنثى' : ($genderVal === 'male' ? 'ذكر' : '—'),
                'nationality' => $s->nationality ?? 'Egyptian',
                'date_of_birth' => $s->date_of_birth?->toDateString() ?? '',
                'age_oct1_years' => $age['years'],
                'age_oct1_months' => $age['months'],
                'age_oct1_days' => $age['days'],
                'age_oct1_ar' => $age['formatted_ar'],
                'age_oct1_en' => $age['formatted_en'],
                'enrollment_status' => is_object($enr?->enrollment_status) ? $enr->enrollment_status->value : (string) ($enr?->enrollment_status ?? 'active'),
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'class_name' => $enr?->schoolClass?->name_ar ?? $enr?->schoolClass?->name_en ?? '—',
                'guardian_name_ar' => $guardian?->fullName('ar') ?? '—',
                'guardian_name_en' => $guardian?->fullName('en') ?? '—',
                'guardian_national_id' => '',
                'guardian_phone' => $guardian?->primary_phone ?? '',
                'address' => $s->address ?? $s->city ?? '',
            ];
        }

        return $rows;
    }

    /**
     * Report 2: School Enrollment & Class Density Statistics (الإحصاء العددي للمدرسة والكثافات).
     *
     * @param  list<int>|null  $branchIds
     * @return array{rows: list<array<string, mixed>>, grand_total: array<string, mixed>}
     */
    public function enrollmentDensity(
        ?int $academicYearId,
        ?array $branchIds,
        ?int $stageId = null,
        ?int $gradeLevelId = null,
    ): array {
        $grades = GradeLevel::query()
            ->with('stage:id,name_en,name_ar')
            ->when($stageId !== null, static fn (Builder $q) => $q->where('educational_stage_id', $stageId))
            ->when($gradeLevelId !== null, static fn (Builder $q) => $q->where('id', $gradeLevelId))
            ->orderBy('id')
            ->get(['id', 'educational_stage_id', 'name_en', 'name_ar']);

        $classCounts = SchoolClass::query()
            ->when($academicYearId !== null, static fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->when($branchIds !== null, static fn (Builder $q) => $q->whereIn('branch_id', $branchIds))
            ->selectRaw('grade_level_id, COUNT(*) as classes_count')
            ->groupBy('grade_level_id')
            ->pluck('classes_count', 'grade_level_id');

        $enrollmentAgg = DB::table('student_enrollments')
            ->join('students', 'students.id', '=', 'student_enrollments.student_id')
            ->whereNull('students.deleted_at')
            ->where('student_enrollments.enrollment_status', EnrollmentStatus::Active->value)
            ->when($academicYearId !== null, static fn ($q) => $q->where('student_enrollments.academic_year_id', $academicYearId))
            ->when($branchIds !== null, static fn ($q) => $q->whereIn('student_enrollments.branch_id', $branchIds))
            ->selectRaw("
                student_enrollments.grade_level_id,
                SUM(CASE WHEN LOWER(COALESCE(students.gender, '')) = 'male' THEN 1 ELSE 0 END) as male_count,
                SUM(CASE WHEN LOWER(COALESCE(students.gender, '')) = 'female' THEN 1 ELSE 0 END) as female_count,
                COUNT(DISTINCT student_enrollments.student_id) as total_students
            ")
            ->groupBy('student_enrollments.grade_level_id')
            ->get()
            ->keyBy('grade_level_id');

        $rows = [];
        $totClasses = 0;
        $totMale = 0;
        $totFemale = 0;
        $totStudents = 0;

        foreach ($grades as $g) {
            $agg = $enrollmentAgg->get($g->id);
            $classes = (int) ($classCounts[$g->id] ?? 0);
            $male = (int) ($agg->male_count ?? 0);
            $female = (int) ($agg->female_count ?? 0);
            $total = (int) ($agg->total_students ?? 0);
            $density = $classes > 0 ? round($total / $classes, 1) : (float) $total;

            $totClasses += $classes;
            $totMale += $male;
            $totFemale += $female;
            $totStudents += $total;

            $rows[] = [
                'grade_level_id' => $g->id,
                'stage_en' => $g->stage?->name_en ?? '—',
                'stage_ar' => $g->stage?->name_ar ?? '—',
                'grade_en' => $g->name_en,
                'grade_ar' => $g->name_ar,
                'classes_count' => $classes,
                'male_count' => $male,
                'female_count' => $female,
                'total_students' => $total,
                'avg_density' => $density,
            ];
        }

        return [
            'rows' => $rows,
            'grand_total' => [
                'classes_count' => $totClasses,
                'male_count' => $totMale,
                'female_count' => $totFemale,
                'total_students' => $totStudents,
                'avg_density' => $totClasses > 0 ? round($totStudents / $totClasses, 1) : 0.0,
            ],
        ];
    }

    /**
     * Report 3: Student Movement Register (كشف حركة الطلاب — التحويلات والسحب وتجميد القيد).
     *
     * @param  list<int>|null  $branchIds
     * @return list<array<string, mixed>>
     */
    public function studentMovements(?int $academicYearId, ?array $branchIds): array
    {
        $rows = [];

        $enrollments = StudentEnrollment::query()
            ->with(['student:id,student_number,first_name,father_full_name,first_name_en,last_name_en,first_name_ar,last_name_ar,status', 'gradeLevel:id,name_en,name_ar'])
            ->whereIn('enrollment_status', ['transferred', 'withdrawn', 'graduated', 'suspended'])
            ->when($academicYearId !== null, static fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->when($branchIds !== null, static fn (Builder $q) => $q->whereIn('branch_id', $branchIds))
            ->orderByDesc('updated_at')
            ->limit(250)
            ->get();

        foreach ($enrollments as $enr) {
            $status = is_object($enr->enrollment_status) ? $enr->enrollment_status->value : (string) $enr->enrollment_status;
            $rows[] = [
                'student_id' => $enr->student_id,
                'student_number' => $enr->student?->student_number ?? '—',
                'name_en' => $enr->student?->fullName('en') ?? '—',
                'name_ar' => $enr->student?->fullName('ar') ?? '—',
                'grade_en' => $enr->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr->gradeLevel?->name_ar ?? '—',
                'movement_type' => $status,
                'effective_date' => ($enr->end_date ?? $enr->updated_at)?->toDateString() ?? '—',
                'reason' => $enr->notes ?? '—',
            ];
        }

        // Also include platform-suspended students with administrative/disciplinary holds
        $suspendedStudents = Student::query()
            ->with(['enrollments' => static fn ($q) => $q->with('gradeLevel:id,name_en,name_ar')->latest('id')])
            ->where('is_platform_suspended', true)
            ->when($branchIds !== null, static fn (Builder $q) => $q->whereHas('enrollments', static fn ($eq) => $eq->whereIn('branch_id', $branchIds)))
            ->limit(100)
            ->get();

        foreach ($suspendedStudents as $st) {
            $enr = $st->enrollments->first();
            $rows[] = [
                'student_id' => $st->id,
                'student_number' => $st->student_number ?? '—',
                'name_en' => $st->fullName('en'),
                'name_ar' => $st->fullName('ar'),
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'movement_type' => 'suspended',
                'effective_date' => $st->platform_suspended_at?->toDateString() ?? now()->toDateString(),
                'reason' => $st->platform_suspended_reason ?: ($st->platform_suspension_type ?? '—'),
            ];
        }

        return $rows;
    }

    /**
     * Report 4: Official Exam Seating / 12-D Roster (كشف 12 د / أرقام الجلوس واللجان).
     *
     * @param  list<int>|null  $branchIds
     * @return list<array<string, mixed>>
     */
    public function exam12DRoster(?int $academicYearId, ?array $branchIds, ?int $gradeLevelId = null): array
    {
        if (! Schema::hasTable('exam_seat_allocations')) {
            return [];
        }

        $query = DB::table('exam_seat_allocations')
            ->join('students', 'students.id', '=', 'exam_seat_allocations.student_id')
            ->leftJoin('exam_committees', 'exam_committees.id', '=', 'exam_seat_allocations.exam_committee_id')
            ->leftJoin('classrooms', 'classrooms.id', '=', 'exam_seat_allocations.classroom_id')
            ->whereNull('students.deleted_at')
            ->select([
                'exam_seat_allocations.id',
                'exam_seat_allocations.student_id',
                'exam_seat_allocations.seat_number',
                'exam_committees.name_ar as committee_name',
                'classrooms.name as committee_code',
            ])
            ->orderBy('exam_seat_allocations.seat_number')
            ->limit(500);

        $allocs = $query->get();
        if ($allocs->isEmpty()) {
            return [];
        }

        $students = Student::query()
            ->with(['enrollments' => static fn ($q) => $q->with('gradeLevel:id,name_en,name_ar')->latest('id')])
            ->whereIn('id', $allocs->pluck('student_id')->unique())
            ->when($branchIds !== null, static fn (Builder $q) => $q->whereHas('enrollments', static fn ($eq) => $eq->whereIn('branch_id', $branchIds)))
            ->when($gradeLevelId !== null, static fn (Builder $q) => $q->whereHas('enrollments', static fn ($eq) => $eq->where('grade_level_id', $gradeLevelId)))
            ->get()
            ->keyBy('id');

        $rows = [];
        $serial = 1;
        foreach ($allocs as $a) {
            $s = $students->get($a->student_id);
            if ($s === null) {
                continue;
            }
            $enr = $s->enrollments->first();
            $rows[] = [
                'serial' => $serial++,
                'student_id' => $s->id,
                'student_number' => $s->student_number ?? '',
                'name_en' => $s->fullName('en'),
                'name_ar' => $s->fullName('ar'),
                'national_id' => trim((string) ($s->identification_number ?? '')),
                'grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'seat_number' => (string) ($a->seat_number ?? ''),
                'committee' => (string) ($a->committee_name ?? $a->committee_code ?? '—'),
            ];
        }

        return $rows;
    }

    /**
     * Builds a styled RTL/LTR PhpSpreadsheet workbook with explicit DataType::TYPE_STRING for National IDs.
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float>>  $dataRows
     * @param  list<int>  $stringColIndices  1-based column indices forced to TYPE_STRING (e.g. National ID)
     */
    public function buildSpreadsheet(array $headers, array $dataRows, array $stringColIndices = [], bool $rtl = true): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft($rtl);

        foreach ($headers as $idx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}1", $label);
        }

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($headers)));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 2;
        foreach ($dataRows as $row) {
            foreach ($row as $colIdx => $val) {
                $colNumber = $colIdx + 1;
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNumber);
                if (in_array($colNumber, $stringColIndices, true)) {
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", (string) $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue("{$colLetter}{$rowNum}", $val);
                }
            }
            $rowNum++;
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * @param  list<int>|null  $branchIds
     * @return Builder<Student>
     */
    private function baseStudentsQuery(
        ?int $academicYearId,
        ?array $branchIds,
        ?int $stageId,
        ?int $gradeLevelId,
    ): Builder {
        return Student::query()
            ->with([
                'enrollments' => static fn ($q) => $q
                    ->with(['gradeLevel:id,educational_stage_id,name_en,name_ar', 'schoolClass:id,name_en,name_ar'])
                    ->when($academicYearId !== null, static fn ($eq) => $eq->where('academic_year_id', $academicYearId))
                    ->latest('id'),
                'guardians' => static fn ($q) => $q->select([
                    'guardians.id', 'guardians.first_name_en', 'guardians.last_name_en',
                    'guardians.first_name_ar', 'guardians.last_name_ar', 'guardians.primary_phone',
                ]),
            ])
            ->where('status', 'active')
            ->whereHas('enrollments', static function (Builder $eq) use ($academicYearId, $branchIds, $stageId, $gradeLevelId): void {
                $eq->where('enrollment_status', EnrollmentStatus::Active->value)
                    ->when($academicYearId !== null, static fn ($q) => $q->where('academic_year_id', $academicYearId))
                    ->when($branchIds !== null, static fn ($q) => $q->whereIn('branch_id', $branchIds))
                    ->when($gradeLevelId !== null, static fn ($q) => $q->where('grade_level_id', $gradeLevelId))
                    ->when($stageId !== null, static fn ($q) => $q->whereHas('gradeLevel', static fn ($gq) => $gq->where('educational_stage_id', $stageId)));
            })
            ->orderBy('id');
    }
}
