<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\SchoolSetup\Models\SchoolDepartment;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function index(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/departments', [
            'departments' => $school->departments()->with(['branch:id,name_en,name_ar', 'head:id,name,username'])->orderBy('name_en')->get(),
            'branches' => $school->branches()->where('status', 'active')->get(['id', 'name_en', 'name_ar']),
            'users' => User::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'username']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:64', 'unique:school_departments,code'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'head_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $school->departments()->create([
            ...$validated,
            'status' => 'active',
        ]);

        return back()->with('success', __('Department created successfully.'));
    }

    public function update(Request $request, SchoolDepartment $department): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:64', Rule::unique('school_departments', 'code')->ignore($department->id)],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'head_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['sometimes', Rule::in(['active', 'inactive', 'archived'])],
        ]);

        $department->update($validated);

        return back()->with('success', __('Department updated successfully.'));
    }
}
