<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SchoolLocalizationController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function show(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();
        $localization = $school->localization ?? SchoolLocalizationSetting::query()->create([
            'school_profile_id' => $school->id,
            'default_locale' => 'en',
            'enabled_locales' => ['en', 'ar'],
            'timezone' => 'Africa/Cairo',
        ]);

        return Inertia::render('school-setup/localization', [
            'localization' => $localization,
            'currencies' => ['EGP', 'SAR', 'AED', 'USD', 'EUR', 'GBP', 'KWD', 'QAR', 'JOD'],
            'timezones' => ['Africa/Cairo', 'Asia/Riyadh', 'Asia/Dubai', 'Asia/Amman', 'Asia/Kuwait', 'UTC', 'Europe/London'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();
        $localization = $school->localization ?? SchoolLocalizationSetting::query()->create([
            'school_profile_id' => $school->id,
            'default_locale' => 'en',
            'enabled_locales' => ['en', 'ar'],
            'timezone' => 'Africa/Cairo',
        ]);

        $validated = $request->validate([
            'default_locale' => ['required', Rule::in(['en', 'ar'])],
            'enabled_locales' => ['required', 'array', 'min:1'],
            'enabled_locales.*' => ['string', Rule::in(['en', 'ar'])],
            'timezone' => ['required', 'timezone'],
            'date_format' => ['required', 'string', 'max:32'],
            'time_format' => ['required', 'string', 'max:32'],
            'week_start_day' => ['required', 'integer', 'min:0', 'max:6'],
            'number_format' => ['required', Rule::in(['western', 'arabic_indic'])],
            'decimal_separator' => ['required', 'string', 'max:2'],
            'thousands_separator' => ['required', 'string', 'max:2'],
            'currency_code' => ['required', 'string', 'size:3'],
            'secondary_calendar' => ['nullable', Rule::in(['hijri'])],
        ]);

        $localization->update($validated);

        return back()->with('success', __('Localization settings updated successfully.'));
    }
}
