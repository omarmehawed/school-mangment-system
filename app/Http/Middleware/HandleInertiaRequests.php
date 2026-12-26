<?php

namespace App\Http\Middleware;

use App\Modules\Attendance\Services\SidebarBadgeService;
use App\Modules\Auth\Services\UserAccountSummaryService;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Shared\Enums\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::En;

        $schoolContext = null;
        if (Schema::hasTable('school_profiles')) {
            $profile = SchoolProfile::query()->with(['branding', 'localization', 'branches' => fn ($q) => $q->where('status', 'active')])->first();
            if ($profile !== null) {
                $schoolContext = [
                    'name_en' => $profile->name_en,
                    'name_ar' => $profile->name_ar,
                    'display_name' => $profile->display_name,
                    'setup_completed' => $profile->setup_completed_at !== null,
                    'branch_count' => $profile->branches->count(),
                    'branding' => $profile->branding !== null ? [
                        'primary_color' => $profile->branding->primary_color,
                        'secondary_color' => $profile->branding->secondary_color,
                        'accent_color' => $profile->branding->accent_color,
                        'main_logo_path' => $profile->branding->main_logo_path,
                    ] : null,
                    'localization' => $profile->localization !== null ? [
                        'timezone' => $profile->localization->timezone,
                        'date_format' => $profile->localization->date_format,
                        'time_format' => $profile->localization->time_format,
                        'week_start_day' => $profile->localization->week_start_day,
                        'number_format' => $profile->localization->number_format,
                        'currency_code' => $profile->localization->currency_code,
                    ] : null,
                ];
            }
        }

        $enabledModules = null;
        if (Schema::hasTable('school_module_settings') && SchoolModuleSetting::query()->exists()) {
            $enabledModules = SchoolModuleSetting::query()
                ->where('is_enabled', true)
                ->pluck('module_key')
                ->values()
                ->all();
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => $locale->value,
            'direction' => $locale->direction(),
            'school' => $schoolContext,
            'enabledModules' => $enabledModules,
            'academicYearContext' => app(AcademicYearContext::class)->toInertiaProp(),
            'auth' => [
                'user' => $user,
                'account' => $user !== null ? app(UserAccountSummaryService::class)->forUser($user) : null,
                'roles' => $user !== null ? $user->getRoleNames()->values()->all() : [],
                'permissions' => $user !== null ? $user->getAllPermissions()->pluck('name')->values()->all() : [],
                'is_school_administrator' => $user?->isSchoolAdministrator() ?? false,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'last_receipt_url' => $request->session()->get('last_receipt_url'),
                'last_payment_reference' => $request->session()->get('last_payment_reference'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'sidebarBadges' => app(SidebarBadgeService::class)->forUser($user),
        ];
    }
}
