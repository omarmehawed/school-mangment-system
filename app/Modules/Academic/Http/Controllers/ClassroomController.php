<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function __construct(
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $branchId = $request->filled('branch_id')
            ? $request->integer('branch_id')
            : (app(\App\Modules\Auth\Contracts\BranchContext::class)->activeBranchId() ?? 0);
        $building = trim((string) $request->string('building'));
        $floor = trim((string) $request->string('floor'));
        $roomType = trim((string) $request->string('room_type'));
        $status = trim((string) $request->string('status'));
        $minCapacity = $request->integer('min_capacity');
        $maxCapacity = $request->integer('max_capacity');
        $selectedYearId = $this->yearContext->selectedYearId();

        $baseQuery = Classroom::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('room_number', 'like', "%{$search}%")
                ->orWhere('building', 'like', "%{$search}%")))
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->when($building !== '', fn ($q) => $q->where('building', $building))
            ->when($floor !== '', fn ($q) => $q->where('floor', $floor))
            ->when($roomType !== '', fn ($q) => $q->where('room_type', $roomType))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($minCapacity > 0, fn ($q) => $q->where('capacity', '>=', $minCapacity))
            ->when($maxCapacity > 0, fn ($q) => $q->where('capacity', '<=', $maxCapacity));

        $labTypes = [
            ClassroomType::ComputerLab->value,
            ClassroomType::ScienceLab->value,
            ClassroomType::Laboratory->value,
        ];

        $totalClassrooms = (clone $baseQuery)->count();
        $activeClassrooms = (clone $baseQuery)->where('status', RecordStatus::Active->value)->count();
        $standardClassrooms = (clone $baseQuery)->where('room_type', ClassroomType::Standard->value)->count();
        $laboratories = (clone $baseQuery)->whereIn('room_type', $labTypes)->count();
        $totalPhysicalCapacity = (int) (clone $baseQuery)->sum('capacity');
        $assignedClassrooms = (clone $baseQuery)
            ->whereHas('schoolClasses', function ($q) use ($selectedYearId): void {
                $q->where('status', RecordStatus::Active->value);
                if ($selectedYearId !== null) {
                    $q->where('academic_year_id', $selectedYearId);
                }
            })
            ->count();

        $classrooms = (clone $baseQuery)
            ->with([
                'branch:id,name_en,name_ar,code',
                'schoolClasses' => function ($q) use ($selectedYearId): void {
                    $q->select(['id', 'classroom_id', 'academic_year_id', 'name_en', 'name_ar', 'code', 'section_name', 'status'])
                        ->where('status', RecordStatus::Active->value);
                    if ($selectedYearId !== null) {
                        $q->where('academic_year_id', $selectedYearId);
                    }
                },
            ])
            ->orderBy('branch_id')
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        $buildings = Classroom::query()
            ->whereNotNull('building')
            ->where('building', '!=', '')
            ->distinct()
            ->orderBy('building')
            ->pluck('building');

        $floors = Classroom::query()
            ->whereNotNull('floor')
            ->where('floor', '!=', '')
            ->distinct()
            ->orderBy('floor')
            ->pluck('floor');

        return Inertia::render('academic/classrooms', [
            'classrooms' => $classrooms,
            'stats' => [
                'total_classrooms' => $totalClassrooms,
                'active_classrooms' => $activeClassrooms,
                'standard_classrooms' => $standardClassrooms,
                'laboratories' => $laboratories,
                'total_physical_capacity' => $totalPhysicalCapacity,
                'assigned_classrooms' => $assignedClassrooms,
            ],
            'branches' => Branch::query()->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'buildings' => $buildings,
            'floors' => $floors,
            'roomTypes' => ClassroomType::values(),
            'statuses' => RecordStatus::values(),
            'filters' => [
                'search' => $search,
                'branch_id' => $branchId ?: '',
                'building' => $building,
                'floor' => $floor,
                'room_type' => $roomType,
                'status' => $status,
                'min_capacity' => $minCapacity ?: '',
                'max_capacity' => $maxCapacity ?: '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', Rule::unique('classrooms', 'code')->where('branch_id', $request->integer('branch_id'))],
            'building' => ['nullable', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:40'],
            'room_number' => ['nullable', 'string', 'max:40'],
            'room_type' => ['required', Rule::in(ClassroomType::values())],
            'capacity' => ['required', 'integer', 'min:1', 'max:2000'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:60'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Classroom::query()->create([...$validated, 'status' => RecordStatus::Active]);

        return back()->with('success', __('Classroom created.'));
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('classrooms', 'code')
                    ->where('branch_id', $request->integer('branch_id'))
                    ->ignore($classroom->id),
            ],
            'building' => ['nullable', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:40'],
            'room_number' => ['nullable', 'string', 'max:40'],
            'room_type' => ['required', Rule::in(ClassroomType::values())],
            'capacity' => ['required', 'integer', 'min:1', 'max:2000'],
            'status' => ['required', Rule::in(RecordStatus::values())],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $classroom->update($validated);

        return back()->with('success', __('Classroom updated.'));
    }

    public function updateStatus(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(RecordStatus::values())],
        ]);

        $classroom->update(['status' => $validated['status']]);

        return back()->with('success', __('Classroom status updated.'));
    }
}
