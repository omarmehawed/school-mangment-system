<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/branches', [
            'branches' => $school->branches()->with('manager:id,name,username')->withCount('assignedUsers')->orderByDesc('is_default')->orderBy('name_en')->get(),
            'managers' => User::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'username']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:64', 'unique:branches,code'],
            'branch_type' => ['required', Rule::in(['main', 'campus', 'annex', 'online', 'other'])],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'manager_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'settings_overrides' => ['nullable', 'array'],
        ]);

        $school->branches()->create([
            ...$validated,
            'status' => 'active',
            'is_default' => false,
        ]);

        return back()->with('success', __('Branch created successfully.'));
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:64', Rule::unique('branches', 'code')->ignore($branch->id)],
            'branch_type' => ['required', Rule::in(['main', 'campus', 'annex', 'online', 'other'])],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'manager_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'settings_overrides' => ['nullable', 'array'],
        ]);

        $branch->update($validated);

        return back()->with('success', __('Branch updated successfully.'));
    }

    public function updateStatus(Request $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ]);

        $newStatus = (string) $validated['status'];

        if ($newStatus !== 'active') {
            if ($branch->is_default) {
                throw new BusinessRuleViolationException(
                    message: 'Cannot deactivate or archive the default branch. Assign another default branch first.',
                    errorCode: 'DEFAULT_BRANCH_PROTECTED',
                );
            }

            $otherActive = Branch::query()
                ->where('school_profile_id', $branch->school_profile_id)
                ->where('status', 'active')
                ->where('id', '!=', $branch->id)
                ->count();

            if ($otherActive === 0) {
                throw new BusinessRuleViolationException(
                    message: 'Cannot deactivate the last active branch.',
                    errorCode: 'LAST_ACTIVE_BRANCH_PROTECTED',
                );
            }
        }

        $branch->update(['status' => $newStatus]);

        return back()->with('success', __('Branch status updated.'));
    }

    public function setDefault(Branch $branch): RedirectResponse
    {
        if ($branch->status !== 'active') {
            throw new BusinessRuleViolationException(
                message: 'Only an active branch can be designated as the default branch.',
                errorCode: 'INACTIVE_DEFAULT_BRANCH',
            );
        }

        DB::transaction(function () use ($branch): void {
            Branch::query()
                ->where('school_profile_id', $branch->school_profile_id)
                ->update(['is_default' => false]);

            $branch->update(['is_default' => true]);
        });

        return back()->with('success', __('Default branch updated.'));
    }

    public function assignUsers(Request $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validate([
            'user_ids' => ['present', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $branch->assignedUsers()->sync($validated['user_ids']);

        return back()->with('success', __('Branch user assignments updated.'));
    }

    public function switchActive(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        $this->branchContext->setActiveBranchId($branchId, $user);

        return back()->with('success', __('Active branch context updated.'));
    }
}
