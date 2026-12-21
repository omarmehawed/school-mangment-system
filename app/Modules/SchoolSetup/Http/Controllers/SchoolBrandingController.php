<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Models\SchoolBranding;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Shared\Support\StoragePaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SchoolBrandingController extends Controller
{
    /**
     * @var list<string>
     */
    private const array LOGO_SLOTS = [
        'main_logo',
        'alt_logo',
        'light_logo',
        'dark_logo',
        'favicon',
        'login_logo',
    ];

    /**
     * @var list<string>
     */
    private const array APPROVED_FONTS_EN = ['Instrument Sans', 'Inter', 'Plus Jakarta Sans', 'System UI'];

    /**
     * @var list<string>
     */
    private const array APPROVED_FONTS_AR = ['Noto Sans Arabic', 'Cairo', 'Tajawal', 'IBM Plex Sans Arabic'];

    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function show(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();
        $branding = $school->branding ?? SchoolBranding::query()->create(['school_profile_id' => $school->id]);

        return Inertia::render('school-setup/branding', [
            'school' => $school,
            'branding' => $branding,
            'approvedFontsEn' => self::APPROVED_FONTS_EN,
            'approvedFontsAr' => self::APPROVED_FONTS_AR,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();
        $branding = $school->branding ?? SchoolBranding::query()->create(['school_profile_id' => $school->id]);

        $hexRule = ['required', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'];

        $validated = $request->validate([
            'primary_color' => $hexRule,
            'secondary_color' => $hexRule,
            'accent_color' => $hexRule,
            'background_color' => $hexRule,
            'sidebar_color' => $hexRule,
            'header_color' => $hexRule,
            'font_en' => ['required', 'string', Rule::in(self::APPROVED_FONTS_EN)],
            'font_ar' => ['required', 'string', Rule::in(self::APPROVED_FONTS_AR)],
        ]);

        $branding->update($validated);

        return back()->with('success', __('School branding updated successfully.'));
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();
        $branding = $school->branding ?? SchoolBranding::query()->create(['school_profile_id' => $school->id]);

        $validated = $request->validate([
            'slot' => ['required', 'string', Rule::in(self::LOGO_SLOTS)],
            'file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,ico', 'max:2048'],
        ]);

        $slot = (string) $validated['slot'];
        $column = "{$slot}_path";

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $disk = Storage::disk(StoragePaths::DISK_PUBLIC);

        /** @var string|null $oldPath */
        $oldPath = $branding->getAttribute($column);
        if (is_string($oldPath) && $oldPath !== '' && $disk->exists($oldPath)) {
            $disk->delete($oldPath);
        }

        $storedPath = $file->store('school-assets/branding', StoragePaths::DISK_PUBLIC);

        $branding->forceFill([$column => $storedPath])->save();

        return back()->with('success', __('Logo uploaded successfully.'));
    }

    public function reset(): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();
        $branding = $school->branding;

        if ($branding !== null) {
            $branding->update([
                'primary_color' => '#1d4ed8',
                'secondary_color' => '#0284c7',
                'accent_color' => '#059669',
                'background_color' => '#ffffff',
                'sidebar_color' => '#f8fafc',
                'header_color' => '#ffffff',
                'font_en' => 'Instrument Sans',
                'font_ar' => 'Noto Sans Arabic',
            ]);
        }

        return back()->with('success', __('Branding colors and typography reset to defaults.'));
    }
}
