<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Enums\AcademicYearStatus;
use App\Modules\SchoolSetup\Enums\SchoolStatus;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SetupWizardController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function show(): Response
    {
        $school = $this->setupService->getOrInitializeSchool()->load([
            'branding',
            'localization',
            'branches',
            'academicYears.terms',
            'moduleSettings',
        ]);

        return Inertia::render('school-setup/wizard', [
            'school' => $school,
            'availableModules' => array_values(array_filter(
                ModuleRegistry::all(),
                static fn (array $m): bool => $m['type'] === 'optional' && $m['availability'] === 'available',
            )),
            'defaultSchedule' => SchoolSchedule::query()
                ->where('school_profile_id', $school->id)
                ->whereNull('branch_id')
                ->first(),
        ]);
    }

    public function saveStep(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'step' => ['required', 'integer', 'min:1', 'max:13'],
            'payload' => ['nullable', 'array'],
        ]);

        $step = (int) $validated['step'];
        /** @var array<string, mixed> $payload */
        $payload = $validated['payload'] ?? [];

        DB::transaction(function () use ($school, $step, $payload): void {
            $draft = $school->wizard_draft ?? [];
            $draft["step_{$step}"] = $payload;

            $school->forceFill([
                'wizard_current_step' => max($school->wizard_current_step, $step),
                'wizard_draft' => $draft,
            ])->save();

            // Persist idempotently on key steps so repeating a step never duplicates records
            if ($step === 2 && isset($payload['name_en'], $payload['name_ar'])) {
                $school->update([
                    'name_en' => (string) $payload['name_en'],
                    'name_ar' => (string) $payload['name_ar'],
                    'display_name' => isset($payload['display_name']) ? (string) $payload['display_name'] : (string) $payload['name_en'],
                    'classification' => isset($payload['classification']) ? (string) $payload['classification'] : $school->classification->value,
                    'educational_system' => isset($payload['educational_system']) ? (string) $payload['educational_system'] : $school->educational_system,
                    'email' => isset($payload['email']) && $payload['email'] !== '' ? (string) $payload['email'] : null,
                    'primary_phone' => isset($payload['primary_phone']) && $payload['primary_phone'] !== '' ? (string) $payload['primary_phone'] : null,
                ]);
            }

            if ($step === 3 && $school->branding !== null && isset($payload['primary_color'])) {
                $school->branding->update([
                    'primary_color' => (string) $payload['primary_color'],
                    'secondary_color' => (string) ($payload['secondary_color'] ?? $school->branding->secondary_color),
                    'accent_color' => (string) ($payload['accent_color'] ?? $school->branding->accent_color),
                ]);
            }

            if ($step === 5 && $school->localization !== null && isset($payload['timezone'])) {
                $school->localization->update([
                    'default_locale' => (string) ($payload['default_locale'] ?? 'en'),
                    'timezone' => (string) $payload['timezone'],
                    'currency_code' => (string) ($payload['currency_code'] ?? 'EGP'),
                ]);
            }

            if ($step === 6 && isset($payload['code'], $payload['name_en'], $payload['name_ar'], $payload['start_date'], $payload['end_date'])) {
                AcademicYear::query()->updateOrCreate(
                    ['code' => (string) $payload['code']],
                    [
                        'school_profile_id' => $school->id,
                        'name_en' => (string) $payload['name_en'],
                        'name_ar' => (string) $payload['name_ar'],
                        'start_date' => (string) $payload['start_date'],
                        'end_date' => (string) $payload['end_date'],
                        'status' => AcademicYearStatus::Active,
                        'is_current' => true,
                    ],
                );
            }

            if ($step === 11 && isset($payload['enabled_modules']) && is_array($payload['enabled_modules'])) {
                $selected = array_map('strval', $payload['enabled_modules']);
                foreach (ModuleRegistry::all() as $mod) {
                    if ($mod['type'] !== 'optional' || $mod['availability'] !== 'available') {
                        continue;
                    }
                    $enable = in_array($mod['key'], $selected, true);
                    SchoolModuleSetting::query()->updateOrCreate(
                        ['school_profile_id' => $school->id, 'module_key' => $mod['key']],
                        [
                            'is_enabled' => $enable,
                            'enabled_at' => $enable ? now() : null,
                            'disabled_at' => $enable ? null : now(),
                        ],
                    );
                }
            }
        });

        return back()->with('success', "Step {$step} progress saved.");
    }

    public function complete(): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $school->forceFill([
            'status' => SchoolStatus::Active,
            'wizard_current_step' => 13,
            'setup_completed_at' => now(),
        ])->save();

        return redirect()->route('school-setup.profile')
            ->with('success', __('Initial school setup completed successfully.'));
    }
}
