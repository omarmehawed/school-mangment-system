<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class GlobalContextController extends Controller
{
    public function switchBranch(Request $request, BranchContext $branchContext): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        $branchContext->setActiveBranchId($branchId, $user);

        return back();
    }

    public function switchAcademicYear(Request $request, AcademicYearContext $yearContext): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $year = AcademicYear::query()->findOrFail((int) $validated['academic_year_id']);
        $yearContext->setSelectedYear($year);

        return back();
    }
}
