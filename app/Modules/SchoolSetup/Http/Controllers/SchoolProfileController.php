<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Enums\SchoolClassification;
use App\Modules\SchoolSetup\Enums\SchoolStatus;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SchoolProfileController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function show(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/profile', [
            'school' => $school,
            'classifications' => SchoolClassification::values(),
            'statuses' => SchoolStatus::values(),
            'availableStages' => ['kindergarten', 'primary', 'preparatory', 'secondary', 'other'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'official_name' => ['nullable', 'string', 'max:191'],
            'display_name' => ['nullable', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:64', Rule::unique('school_profiles', 'code')->ignore($school->id)],
            'classification' => ['required', Rule::in(SchoolClassification::values())],
            'educational_system' => ['nullable', 'string', 'max:120'],
            'established_year' => ['nullable', 'integer', 'min:1800', 'max:'.date('Y')],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'supported_stages' => ['nullable', 'array'],
            'supported_stages.*' => ['string', Rule::in(['kindergarten', 'primary', 'preparatory', 'secondary', 'other'])],
            'status' => ['sometimes', Rule::in(SchoolStatus::values())],
            'email' => ['nullable', 'email', 'max:191'],
            'primary_phone' => ['nullable', 'string', 'max:40'],
            'alternative_phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
        ]);

        $school->update($validated);

        return back()->with('success', __('School profile updated successfully.'));
    }
}
