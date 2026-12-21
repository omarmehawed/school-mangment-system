<?php

declare(strict_types=1);

namespace App\Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\BranchGradeLevel;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\SchoolSetup\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BranchAcademicController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('academic/branch-structure', [
            'branches' => Branch::query()->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code', 'status']),
            'gradeLevels' => GradeLevel::query()->with('stage:id,name_en,name_ar')->orderBy('educational_stage_id')->orderBy('display_order')->get(),
            'assignments' => BranchGradeLevel::query()->get(['id', 'branch_id', 'grade_level_id', 'is_available']),
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'is_available' => ['required', 'boolean'],
        ]);

        BranchGradeLevel::query()->updateOrCreate(
            [
                'branch_id' => (int) $validated['branch_id'],
                'grade_level_id' => (int) $validated['grade_level_id'],
            ],
            [
                'is_available' => (bool) $validated['is_available'],
            ],
        );

        return back()->with('success', __('Branch grade availability updated.'));
    }
}
