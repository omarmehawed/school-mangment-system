<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class AcademicDashboardController extends Controller
{
    public function __construct(
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        $selectedYearId = $request->filled('academic_year_id')
            ? (int) $request->query('academic_year_id')
            : $this->yearContext->selectedYearId();
        $branchId = $request->filled('branch_id') ? (int) $request->query('branch_id') : null;
        $stageId = $request->filled('stage_id') ? (int) $request->query('stage_id') : null;
        $gradeId = $request->filled('grade_level_id') ? (int) $request->query('grade_level_id') : null;

        $academicYears = AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'code', 'name_en', 'name_ar', 'status', 'is_current']);
        $branches = Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'code', 'name_en', 'name_ar', 'is_default']);
        $stages = EducationalStage::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'code', 'name_en', 'name_ar']);
        $grades = GradeLevel::query()
            ->where('status', 'active')
            ->when($stageId !== null, static fn ($q) => $q->where('educational_stage_id', $stageId))
            ->orderBy('display_order')
            ->get(['id', 'code', 'name_en', 'name_ar', 'educational_stage_id']);

        $gradeIdsInScope = $grades->pluck('id');
        if ($gradeId !== null) {
            $gradeIdsInScope = collect([$gradeId]);
        }

        // Real DB-backed scoped queries
        $classesQuery = SchoolClass::query()
            ->when($selectedYearId !== null, static fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($stageId !== null || $gradeId !== null, static fn ($q) => $q->whereIn('grade_level_id', $gradeIdsInScope));

        $offeringsQuery = SubjectOffering::query()
            ->where('status', 'active')
            ->when($selectedYearId !== null, static fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId))
            ->when($stageId !== null || $gradeId !== null, static fn ($q) => $q->whereIn('grade_level_id', $gradeIdsInScope));

        $classroomsQuery = Classroom::query()
            ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId));

        $activeTeachersInDepts = TeacherProfile::query()
            ->whereNotNull('academic_department_id')
            ->whereHas('staffProfile', static function ($q) use ($branchId): void {
                $q->where('status', StaffStatus::Active->value)
                    ->when($branchId !== null, static fn ($sub) => $sub->where('branch_id', $branchId));
            })
            ->count();

        // Chart A: Academic Classes by Grade Level
        $classesByGrade = (clone $classesQuery)
            ->selectRaw('grade_level_id, COUNT(*) as total')
            ->groupBy('grade_level_id')
            ->get()
            ->keyBy('grade_level_id');

        $chartClassesByGrade = $grades->map(static fn (GradeLevel $g): array => [
            'name_en' => $g->name_en,
            'name_ar' => $g->name_ar,
            'count' => (int) ($classesByGrade->get($g->id)->total ?? 0),
        ])->values()->all();

        // Chart B: Subjects by Academic Department
        $departments = AcademicDepartment::query()->withCount('subjects')->orderBy('display_order')->get();
        $chartSubjectsByDept = $departments->map(static fn (AcademicDepartment $d): array => [
            'name_en' => $d->name_en,
            'name_ar' => $d->name_ar,
            'count' => (int) $d->subjects_count,
        ])->values()->all();

        // Chart C: Subjects by Subject Type
        $chartSubjectsByType = DB::table('subjects')
            ->selectRaw('subject_type, COUNT(*) as total')
            ->groupBy('subject_type')
            ->get()
            ->map(static fn (object $row): array => [
                'type' => (string) $row->subject_type,
                'count' => (int) $row->total,
            ])->values()->all();

        // Chart D: Classroom Capacity Utilization (from real active enrollments & class capacities)
        $totalClassCapacity = (int) (clone $classesQuery)->sum('capacity');
        $classIds = (clone $classesQuery)->pluck('id');
        $occupiedSeats = $classIds->isNotEmpty()
            ? StudentEnrollment::query()
                ->whereIn('school_class_id', $classIds)
                ->where('enrollment_status', EnrollmentStatus::Active->value)
                ->count()
            : 0;
        $availableSeats = max(0, $totalClassCapacity - $occupiedSeats);

        // Chart E: Branch Academic Structure (classes & active offerings per branch)
        $chartBranchStructure = $branches->map(static function (Branch $b) use ($selectedYearId): array {
            return [
                'name_en' => $b->name_en,
                'name_ar' => $b->name_ar,
                'classes' => SchoolClass::query()
                    ->where('branch_id', $b->id)
                    ->when($selectedYearId !== null, static fn ($q) => $q->where('academic_year_id', $selectedYearId))
                    ->count(),
                'offerings' => SubjectOffering::query()
                    ->where('branch_id', $b->id)
                    ->where('status', 'active')
                    ->when($selectedYearId !== null, static fn ($q) => $q->where('academic_year_id', $selectedYearId))
                    ->count(),
            ];
        })->values()->all();

        return Inertia::render('academic/dashboard', [
            'stats' => [
                'total_stages' => EducationalStage::query()->count(),
                'total_grades' => GradeLevel::query()->count(),
                'total_departments' => $departments->count(),
                'active_department_teachers' => $activeTeachersInDepts,
                'total_subjects' => Subject::query()->count(),
                'active_offerings' => (clone $offeringsQuery)->count(),
                'total_classes' => (clone $classesQuery)->count(),
                'total_classrooms' => (clone $classroomsQuery)->count(),
                'active_classrooms' => (clone $classroomsQuery)->where('status', 'active')->count(),
                'academic_years_count' => $academicYears->count(),
                'branch_availabilities_count' => BranchGradeLevel::query()->where('is_available', true)->count(),
            ],
            'charts' => [
                'classesByGrade' => $chartClassesByGrade,
                'subjectsByDepartment' => $chartSubjectsByDept,
                'subjectsByType' => $chartSubjectsByType,
                'capacityUtilization' => [
                    'occupied' => $occupiedSeats,
                    'available' => $availableSeats,
                    'total' => $totalClassCapacity,
                ],
                'branchStructure' => $chartBranchStructure,
            ],
            'academicYears' => $academicYears,
            'branches' => $branches,
            'stages' => $stages,
            'grades' => $grades,
            'filters' => [
                'academic_year_id' => $selectedYearId !== null ? (string) $selectedYearId : '',
                'branch_id' => $branchId !== null ? (string) $branchId : '',
                'stage_id' => $stageId !== null ? (string) $stageId : '',
                'grade_level_id' => $gradeId !== null ? (string) $gradeId : '',
            ],
        ]);
    }
}
