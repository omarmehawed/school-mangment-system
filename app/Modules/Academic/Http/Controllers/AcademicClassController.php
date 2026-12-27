<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\EducationalStage;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Services\AcademicIntegrityService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AcademicClassController extends Controller
{
    public function __construct(
        private readonly AcademicIntegrityService $integrity,
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        $yearId = $request->has('academic_year_id')
            ? $request->integer('academic_year_id')
            : ($this->yearContext->selectedYearId() ?? 0);
        $branchId = $request->filled('branch_id')
            ? $request->integer('branch_id')
            : (app(\App\Modules\Auth\Contracts\BranchContext::class)->activeBranchId() ?? 0);
        $stageId = $request->integer('educational_stage_id');
        $gradeId = $request->integer('grade_level_id');
        $classroomId = $request->integer('classroom_id');
        $status = trim((string) $request->string('status'));
        $search = trim((string) $request->string('search'));

        $baseQuery = SchoolClass::query()
            ->when($yearId > 0, fn ($q) => $q->where('academic_year_id', $yearId))
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->when($stageId > 0, fn ($q) => $q->whereHas('gradeLevel', fn ($g) => $g->where('educational_stage_id', $stageId)))
            ->when($gradeId > 0, fn ($q) => $q->where('grade_level_id', $gradeId))
            ->when($classroomId > 0, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name_en', 'like', "%{$search}%")
                ->orWhere('name_ar', 'like', "%{$search}%")
                ->orWhere('section_name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")));

        $matchingIds = (clone $baseQuery)->pluck('id');
        $totalClasses = $matchingIds->count();
        $activeClasses = (clone $baseQuery)->where('status', RecordStatus::Active->value)->count();
        $totalCapacity = (int) (clone $baseQuery)->sum('capacity');
        $withoutClassroom = (clone $baseQuery)->whereNull('classroom_id')->count();

        $occupiedSeats = $matchingIds->isEmpty()
            ? 0
            : (int) DB::table('student_enrollments')
                ->whereIn('school_class_id', $matchingIds)
                ->where('enrollment_status', 'active')
                ->count();

        $classes = (clone $baseQuery)
            ->with([
                'academicYear:id,name_en,name_ar,code',
                'branch:id,name_en,name_ar,code',
                'gradeLevel:id,educational_stage_id,name_en,name_ar,code',
                'gradeLevel.stage:id,name_en,name_ar',
                'classroom:id,branch_id,name,code,building,floor,capacity',
            ])
            ->withCount([
                'enrollments as students_count' => fn ($q) => $q->where('enrollment_status', 'active'),
            ])
            ->orderBy('grade_level_id')
            ->orderBy('section_name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('academic/classes', [
            'classes' => $classes,
            'stats' => [
                'total_classes' => $totalClasses,
                'active_classes' => $activeClasses,
                'total_capacity' => $totalCapacity,
                'occupied_seats' => $occupiedSeats,
                'available_seats' => max(0, $totalCapacity - $occupiedSeats),
                'without_classroom' => $withoutClassroom,
            ],
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'status', 'is_current']),
            'branches' => Branch::query()->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar', 'is_default']),
            'stages' => EducationalStage::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'gradeLevels' => GradeLevel::query()->orderBy('display_order')->get(['id', 'educational_stage_id', 'name_en', 'name_ar', 'code', 'default_capacity']),
            'classrooms' => Classroom::query()
                ->where('status', RecordStatus::Active->value)
                ->orderBy('code')
                ->get(['id', 'branch_id', 'name', 'code', 'building', 'floor', 'capacity']),
            'statuses' => RecordStatus::values(),
            'filters' => [
                'search' => $search,
                'academic_year_id' => $yearId ?: '',
                'branch_id' => $branchId ?: '',
                'educational_stage_id' => $stageId ?: '',
                'grade_level_id' => $gradeId ?: '',
                'classroom_id' => $classroomId ?: '',
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64'],
            'section_name' => ['required', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->integrity->assertGradeAvailableAtBranch((int) $validated['branch_id'], (int) $validated['grade_level_id']);
        $this->validateClassroomAssignment(
            isset($validated['classroom_id']) ? (int) $validated['classroom_id'] : null,
            (int) $validated['branch_id'],
            (int) $validated['capacity'],
        );

        $duplicate = SchoolClass::query()
            ->where('academic_year_id', (int) $validated['academic_year_id'])
            ->where('branch_id', (int) $validated['branch_id'])
            ->where('code', (string) $validated['code'])
            ->exists();

        if ($duplicate) {
            throw new BusinessRuleViolationException(
                message: 'An academic class with this code already exists in the selected academic year and branch.',
                errorCode: 'DUPLICATE_ACADEMIC_CLASS',
            );
        }

        SchoolClass::query()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Academic class created.'));
    }

    public function update(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64'],
            'section_name' => ['required', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', Rule::in(RecordStatus::values())],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->integrity->assertGradeAvailableAtBranch((int) $validated['branch_id'], (int) $validated['grade_level_id']);
        $this->validateClassroomAssignment(
            isset($validated['classroom_id']) ? (int) $validated['classroom_id'] : null,
            (int) $validated['branch_id'],
            (int) $validated['capacity'],
        );

        $duplicate = SchoolClass::query()
            ->where('academic_year_id', (int) $validated['academic_year_id'])
            ->where('branch_id', (int) $validated['branch_id'])
            ->where('code', (string) $validated['code'])
            ->where('id', '!=', $schoolClass->id)
            ->exists();

        if ($duplicate) {
            throw new BusinessRuleViolationException(
                message: 'An academic class with this code already exists in the selected academic year and branch.',
                errorCode: 'DUPLICATE_ACADEMIC_CLASS',
            );
        }

        $schoolClass->update($validated);

        return back()->with('success', __('Academic class updated.'));
    }

    public function previewBulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*' => ['string', 'max:20'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $this->integrity->assertGradeAvailableAtBranch((int) $validated['branch_id'], (int) $validated['grade_level_id']);

        /** @var GradeLevel $grade */
        $grade = GradeLevel::query()->findOrFail((int) $validated['grade_level_id']);
        /** @var list<string> $sections */
        $sections = array_values(array_map('strval', $validated['sections']));

        return response()->json([
            'preview' => $this->integrity->previewBulkClasses(
                (int) $validated['academic_year_id'],
                (int) $validated['branch_id'],
                $grade,
                $sections,
                (int) $validated['capacity'],
            ),
        ]);
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*' => ['string', 'max:20'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $this->integrity->assertGradeAvailableAtBranch((int) $validated['branch_id'], (int) $validated['grade_level_id']);

        /** @var GradeLevel $grade */
        $grade = GradeLevel::query()->findOrFail((int) $validated['grade_level_id']);
        /** @var list<string> $sections */
        $sections = array_values(array_map('strval', $validated['sections']));

        $preview = $this->integrity->previewBulkClasses(
            (int) $validated['academic_year_id'],
            (int) $validated['branch_id'],
            $grade,
            $sections,
            (int) $validated['capacity'],
        );

        DB::transaction(function () use ($preview, $validated): void {
            foreach ($preview as $row) {
                if ($row['exists']) {
                    continue;
                }
                SchoolClass::query()->create([
                    'academic_year_id' => (int) $validated['academic_year_id'],
                    'branch_id' => (int) $validated['branch_id'],
                    'grade_level_id' => (int) $validated['grade_level_id'],
                    'name_en' => $row['name_en'],
                    'name_ar' => $row['name_ar'],
                    'code' => $row['code'],
                    'section_name' => $row['section_name'],
                    'capacity' => $row['capacity'],
                    'status' => RecordStatus::Active,
                ]);
            }
        });

        return back()->with('success', __('Academic classes generated safely.'));
    }

    /**
     * Copy ONLY structural class metadata (grade, section, code, capacity) from a previous year.
     * NEVER copies students, enrollments, attendance, grades, or operational records.
     */
    public function copyFromYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'target_academic_year_id' => ['required', 'integer', 'exists:academic_years,id', 'different:source_academic_year_id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $sourceClasses = SchoolClass::query()
            ->where('academic_year_id', (int) $validated['source_academic_year_id'])
            ->where('branch_id', (int) $validated['branch_id'])
            ->where('status', RecordStatus::Active->value)
            ->get();

        DB::transaction(function () use ($sourceClasses, $validated): void {
            foreach ($sourceClasses as $source) {
                SchoolClass::query()->firstOrCreate(
                    [
                        'academic_year_id' => (int) $validated['target_academic_year_id'],
                        'branch_id' => (int) $validated['branch_id'],
                        'code' => $source->code,
                    ],
                    [
                        'grade_level_id' => $source->grade_level_id,
                        'classroom_id' => $source->classroom_id,
                        'name_ar' => $source->name_ar,
                        'name_en' => $source->name_en,
                        'section_name' => $source->section_name,
                        'capacity' => $source->capacity,
                        'status' => RecordStatus::Active,
                    ],
                );
            }
        });

        return back()->with('success', __('Class structure copied to target academic year (structure only).'));
    }

    public function updateStatus(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(RecordStatus::values())],
        ]);

        $schoolClass->update(['status' => $validated['status']]);

        return back()->with('success', __('Academic class status updated.'));
    }

    private function validateClassroomAssignment(?int $classroomId, int $branchId, int $classCapacity): void
    {
        if ($classroomId === null || $classroomId <= 0) {
            return;
        }

        /** @var Classroom|null $classroom */
        $classroom = Classroom::query()->find($classroomId);
        if ($classroom === null) {
            return;
        }

        if ((int) $classroom->branch_id !== $branchId) {
            throw ValidationException::withMessages([
                'classroom_id' => __('The assigned classroom must belong to the same branch as the academic class.'),
            ]);
        }

        if ($classroom->status !== RecordStatus::Active) {
            throw ValidationException::withMessages([
                'classroom_id' => __('Only active classrooms can be assigned to an academic class.'),
            ]);
        }

        if ($classCapacity > (int) $classroom->capacity) {
            throw ValidationException::withMessages([
                'classroom_id' => __("Academic class capacity ({$classCapacity}) exceeds the physical classroom capacity ({$classroom->capacity})."),
            ]);
        }
    }
}
