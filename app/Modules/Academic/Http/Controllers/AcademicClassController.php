<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Services\AcademicIntegrityService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicClassController extends Controller
{
    public function __construct(
        private readonly AcademicIntegrityService $integrity,
    ) {}

    public function index(Request $request): Response
    {
        $yearId = $request->integer('academic_year_id');
        $branchId = $request->integer('branch_id');
        $gradeId = $request->integer('grade_level_id');

        $classes = SchoolClass::query()
            ->with([
                'academicYear:id,name_en,name_ar,code',
                'branch:id,name_en,name_ar,code',
                'gradeLevel:id,name_en,name_ar,code',
            ])
            ->when($yearId > 0, fn ($q) => $q->where('academic_year_id', $yearId))
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->when($gradeId > 0, fn ($q) => $q->where('grade_level_id', $gradeId))
            ->orderBy('grade_level_id')
            ->orderBy('section_name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('academic/classes', [
            'classes' => $classes,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'branches' => Branch::query()->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'gradeLevels' => GradeLevel::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code', 'default_capacity']),
            'filters' => [
                'academic_year_id' => $yearId ?: '',
                'branch_id' => $branchId ?: '',
                'grade_level_id' => $gradeId ?: '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64'],
            'section_name' => ['required', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->integrity->assertGradeAvailableAtBranch((int) $validated['branch_id'], (int) $validated['grade_level_id']);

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
}
