<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\OfferingType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Academic\Services\AcademicIntegrityService;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SubjectOfferingController extends Controller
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
        $branchId = $request->integer('branch_id');
        $gradeId = $request->integer('grade_level_id');

        $offerings = SubjectOffering::query()
            ->with([
                'academicYear:id,name_en,name_ar,code',
                'branch:id,name_en,name_ar,code',
                'gradeLevel:id,name_en,name_ar,code',
                'subject:id,name_en,name_ar,code',
            ])
            ->when($yearId > 0, fn ($q) => $q->where('academic_year_id', $yearId))
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->when($gradeId > 0, fn ($q) => $q->where('grade_level_id', $gradeId))
            ->orderBy('display_order')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('academic/subject-offerings', [
            'offerings' => $offerings,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar']),
            'branches' => Branch::query()->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'gradeLevels' => GradeLevel::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar']),
            'subjects' => Subject::query()->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'offeringTypes' => OfferingType::values(),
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
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'offering_type' => ['required', Rule::in(OfferingType::values())],
            'display_order' => ['sometimes', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->integrity->assertGradeAvailableAtBranch((int) $validated['branch_id'], (int) $validated['grade_level_id']);

        $exists = SubjectOffering::query()
            ->where('academic_year_id', (int) $validated['academic_year_id'])
            ->where('branch_id', (int) $validated['branch_id'])
            ->where('grade_level_id', (int) $validated['grade_level_id'])
            ->where('subject_id', (int) $validated['subject_id'])
            ->exists();

        if ($exists) {
            throw new BusinessRuleViolationException(
                message: 'A subject offering already exists for this academic year, branch, grade level, and subject.',
                errorCode: 'DUPLICATE_SUBJECT_OFFERING',
            );
        }

        SubjectOffering::query()->create([
            ...$validated,
            'display_order' => (int) ($validated['display_order'] ?? 1),
            'status' => RecordStatus::Active,
        ]);

        return back()->with('success', __('Subject offering created.'));
    }

    public function updateStatus(Request $request, SubjectOffering $subjectOffering): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(RecordStatus::values())],
        ]);

        $subjectOffering->update(['status' => $validated['status']]);

        return back()->with('success', __('Subject offering status updated.'));
    }
}
