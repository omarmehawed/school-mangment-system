<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\StudentAffairs\Models\StudentAffairsSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StudentAffairsSettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('student-affairs/settings', [
            'settings' => StudentAffairsSetting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'summons_approval_required' => ['required', 'boolean'],
            'guardian_reschedule_allowed' => ['required', 'boolean'],
            'guardian_can_submit_requests' => ['required', 'boolean'],
            'default_appointment_duration_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'overdue_grace_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'repeated_no_show_threshold' => ['required', 'integer', 'min:1', 'max:10'],
            'restricted_incident_default' => ['required', 'boolean'],
            'document_language_policy' => ['required', Rule::in(['ar', 'en', 'both'])],
        ]);

        StudentAffairsSetting::current()->update($validated);

        return back()->with('success', __('Student Affairs settings updated successfully.'));
    }
}
