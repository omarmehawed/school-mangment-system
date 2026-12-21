<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolScheduleController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function show(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/schedule', [
            'schedules' => SchoolSchedule::query()
                ->where('school_profile_id', $school->id)
                ->with('branch:id,name_en,name_ar')
                ->orderByRaw('branch_id IS NOT NULL')
                ->get(),
            'branches' => $school->branches()->where('status', 'active')->get(['id', 'name_en', 'name_ar']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', 'min:0', 'max:6'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
            'arrival_time' => ['nullable', 'date_format:H:i'],
            'dismissal_time' => ['nullable', 'date_format:H:i'],
            'breaks' => ['nullable', 'array'],
            'breaks.*.name' => ['required_with:breaks', 'string', 'max:80'],
            'breaks.*.start' => ['required_with:breaks', 'date_format:H:i'],
            'breaks.*.end' => ['required_with:breaks', 'date_format:H:i'],
        ]);

        SchoolSchedule::query()->updateOrCreate(
            [
                'school_profile_id' => $school->id,
                'branch_id' => $validated['branch_id'] ?? null,
            ],
            [
                'working_days' => array_values(array_unique(array_map('intval', $validated['working_days']))),
                'opening_time' => $validated['opening_time'].':00',
                'closing_time' => $validated['closing_time'].':00',
                'arrival_time' => isset($validated['arrival_time']) ? $validated['arrival_time'].':00' : null,
                'dismissal_time' => isset($validated['dismissal_time']) ? $validated['dismissal_time'].':00' : null,
                'breaks' => $validated['breaks'] ?? [],
            ],
        );

        return back()->with('success', __('School schedule saved successfully.'));
    }
}
