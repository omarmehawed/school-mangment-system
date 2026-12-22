<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\OfferingType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Enums\SubjectType;
use App\Modules\Academic\Models\AcademicDepartment;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectCategory;
use App\Modules\Academic\Models\SubjectOffering;
use App\Modules\Academic\Models\TeachingPlan;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Modules\Staff\Models\TeacherProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class SubjectController extends Controller
{
    public function __construct(
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $deptId = trim((string) $request->query('department_id', ''));
        $catId = trim((string) $request->query('category_id', ''));
        $type = trim((string) $request->query('subject_type', ''));
        $status = trim((string) $request->query('status', ''));

        $subjects = Subject::query()
            ->with(['category:id,name_en,name_ar,code', 'academicDepartment:id,name_en,name_ar,code'])
            ->withCount('offerings')
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($deptId !== '', static fn ($q) => $q->where('academic_department_id', (int) $deptId))
            ->when($catId !== '', static fn ($q) => $q->where('subject_category_id', (int) $catId))
            ->when($type !== '', static fn ($q) => $q->where('subject_type', $type))
            ->when($status !== '', static fn ($q) => $q->where('status', $status))
            ->orderBy('display_order')
            ->orderBy('name_en')
            ->paginate(15)
            ->withQueryString();

        // Compute distinct available years & grades count per subject on current page
        $subjectIds = collect($subjects->items())->pluck('id');
        $offeringAgg = SubjectOffering::query()
            ->whereIn('subject_id', $subjectIds)
            ->where('status', 'active')
            ->selectRaw('subject_id, COUNT(DISTINCT academic_year_id) as years_count, COUNT(DISTINCT grade_level_id) as grades_count')
            ->groupBy('subject_id')
            ->get()
            ->keyBy('subject_id');

        $subjects->through(static function (Subject $s) use ($offeringAgg): array {
            $agg = $offeringAgg->get($s->id);

            return [
                ...$s->toArray(),
                'available_years_count' => (int) ($agg->years_count ?? 0),
                'available_grades_count' => (int) ($agg->grades_count ?? 0),
            ];
        });

        $branches = Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'is_default']);

        return Inertia::render('academic/subjects', [
            'subjects' => $subjects,
            'allSubjects' => Subject::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'stats' => [
                'total' => Subject::query()->count(),
                'active' => Subject::query()->where('status', RecordStatus::Active->value)->count(),
                'core' => Subject::query()->where('subject_type', SubjectType::Core->value)->count(),
                'elective_optional' => Subject::query()->whereIn('subject_type', [SubjectType::Elective->value, SubjectType::Optional->value])->count(),
                'without_department' => Subject::query()->whereNull('academic_department_id')->count(),
            ],
            'categories' => SubjectCategory::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'departments' => AcademicDepartment::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'code', 'name_en', 'name_ar', 'is_current']),
            'defaultYearId' => $this->yearContext->selectedYearId(),
            'branches' => $branches,
            'grades' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'subjectTypes' => SubjectType::values(),
            'deliveryNatures' => ['theoretical', 'practical', 'co_curricular'],
            'offeringTypes' => OfferingType::values(),
            'statuses' => RecordStatus::values(),
            'filters' => [
                'search' => $search,
                'department_id' => $deptId,
                'category_id' => $catId,
                'subject_type' => $type,
                'status' => $status,
            ],
        ]);
    }

    public function show(Subject $subject): Response
    {
        $subject->load([
            'category:id,name_en,name_ar,code',
            'academicDepartment:id,name_en,name_ar,code',
            'offerings.academicYear:id,code,name_en,name_ar',
            'offerings.branch:id,name_en,name_ar',
            'offerings.gradeLevel:id,name_en,name_ar,code',
            'curricula.stage:id,name_en,name_ar',
            'curricula.gradeLevel:id,name_en,name_ar,code',
            'curricula.versions.academicYear:id,code,name_en,name_ar',
            'curricula.versions.units.objectives',
        ]);

        $teachingPlans = TeachingPlan::query()
            ->with([
                'academicYear:id,name_en,name_ar',
                'gradeLevel:id,name_en,name_ar',
                'curriculumVersion:id,version_number,version_name',
                'items.unit:id,code,name_en,name_ar',
            ])
            ->whereHas('subjectOffering', static fn ($q) => $q->where('subject_id', $subject->id))
            ->orderByDesc('id')
            ->get();

        $teachers = TeacherProfile::query()
            ->with(['staffProfile:id,first_name,last_name,first_name_en,last_name_en,employee_number,status', 'academicDepartment:id,name_en,name_ar'])
            ->where(static function ($q) use ($subject): void {
                $q->whereHas('teachableSubjects', static fn ($s) => $s->where('subjects.id', $subject->id))
                    ->orWhereHas('subjectSpecializations', static fn ($s) => $s->where('subject_id', $subject->id))
                    ->orWhereHas('teachingAssignments', static fn ($a) => $a->where('subject_id', $subject->id)->where('is_active', true));
            })
            ->get();

        return Inertia::render('academic/subject-show', [
            'subject' => $subject,
            'teachingPlans' => $teachingPlans,
            'teachers' => $teachers,
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'code', 'name_en', 'name_ar', 'is_current']),
            'defaultYearId' => $this->yearContext->selectedYearId(),
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'grades' => GradeLevel::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name_en', 'name_ar', 'code']),
            'offeringTypes' => OfferingType::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'unique:subjects,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'subject_category_id' => ['nullable', 'integer', 'exists:subject_categories,id'],
            'academic_department_id' => ['nullable', 'integer', 'exists:academic_departments,id'],
            'subject_type' => ['required', Rule::in(SubjectType::values())],
            'delivery_nature' => ['nullable', Rule::in(['theoretical', 'practical', 'co_curricular'])],
            'display_color' => ['nullable', 'string', 'max:20'],
            'display_order' => ['required', 'integer', 'min:1', 'max:999'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        Subject::query()->create([
            ...$validated,
            'delivery_nature' => $validated['delivery_nature'] ?? 'theoretical',
            'status' => $validated['status'] ?? RecordStatus::Active->value,
        ]);

        return back()->with('success', __('Subject created successfully.'));
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'subject_category_id' => ['nullable', 'integer', 'exists:subject_categories,id'],
            'academic_department_id' => ['nullable', 'integer', 'exists:academic_departments,id'],
            'subject_type' => ['required', Rule::in(SubjectType::values())],
            'delivery_nature' => ['nullable', Rule::in(['theoretical', 'practical', 'co_curricular'])],
            'display_color' => ['nullable', 'string', 'max:20'],
            'display_order' => ['required', 'integer', 'min:1', 'max:999'],
            'status' => ['sometimes', Rule::in(RecordStatus::values())],
        ]);

        $subject->update($validated);

        return back()->with('success', __('Subject updated successfully.'));
    }

    /**
     * Bulk Manage Subject Availability (reuses subject_offerings unique constraint without duplicating Subject records).
     */
    public function bulkAvailability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'grade_level_ids' => ['required', 'array', 'min:1'],
            'grade_level_ids.*' => ['integer', 'exists:grade_levels,id'],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
            'offering_type' => ['required', Rule::in(OfferingType::values())],
        ]);

        $branchId = $validated['branch_id'] ?? Branch::query()->where('status', 'active')->orderByDesc('is_default')->value('id');
        $created = 0;
        $updated = 0;

        foreach ($validated['grade_level_ids'] as $gradeId) {
            foreach ($validated['subject_ids'] as $subjectId) {
                $existing = SubjectOffering::query()->where([
                    'academic_year_id' => (int) $validated['academic_year_id'],
                    'branch_id' => (int) $branchId,
                    'grade_level_id' => (int) $gradeId,
                    'subject_id' => (int) $subjectId,
                ])->first();

                if ($existing !== null) {
                    $existing->update([
                        'offering_type' => $validated['offering_type'],
                        'status' => RecordStatus::Active,
                    ]);
                    $updated++;
                } else {
                    SubjectOffering::query()->create([
                        'academic_year_id' => (int) $validated['academic_year_id'],
                        'branch_id' => (int) $branchId,
                        'grade_level_id' => (int) $gradeId,
                        'subject_id' => (int) $subjectId,
                        'offering_type' => $validated['offering_type'],
                        'status' => RecordStatus::Active,
                    ]);
                    $created++;
                }
            }
        }

        return back()->with('success', __('Subject availability saved (:created created, :updated existing updated).', [
            'created' => $created,
            'updated' => $updated,
        ]));
    }
}
