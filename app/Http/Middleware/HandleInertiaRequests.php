<?php

namespace App\Http\Middleware;

use App\Modules\Attendance\Services\SidebarBadgeService;
use App\Modules\Auth\Services\UserAccountSummaryService;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\SchoolSetup\Services\AcademicYearContext;
use App\Shared\Enums\Locale;
use Illuminate\Http\Request;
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
        $refCache = app(ReferenceDataCacheService::class);

        $schoolContext = $refCache->schoolContext();
        $enabledModules = $refCache->enabledModules();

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
