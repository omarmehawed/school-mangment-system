<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $branchId = $request->integer('branch_id');
        $roomType = trim((string) $request->string('room_type'));

        $classrooms = Classroom::query()
            ->with('branch:id,name_en,name_ar,code')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('building', 'like', "%{$search}%")))
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->when($roomType !== '', fn ($q) => $q->where('room_type', $roomType))
            ->orderBy('branch_id')
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('academic/classrooms', [
            'classrooms' => $classrooms,
            'branches' => Branch::query()->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'roomTypes' => ClassroomType::values(),
            'statuses' => RecordStatus::values(),
            'filters' => [
                'search' => $search,
                'branch_id' => $branchId ?: '',
                'room_type' => $roomType,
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

    public function updateStatus(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(RecordStatus::values())],
        ]);

        $classroom->update(['status' => $validated['status']]);

        return back()->with('success', __('Classroom status updated.'));
    }
}
