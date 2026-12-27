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
        $yearContextSvc = app(AcademicYearContext::class);
        $yearContextProp = $yearContextSvc->toInertiaProp();
        $academicYearsList = \Illuminate\Support\Facades\Schema::hasTable('academic_years')
            ? \App\Modules\SchoolSetup\Models\AcademicYear::query()
                ->orderByDesc('is_current')
                ->orderByDesc('start_date')
                ->get(['id', 'code', 'name_en', 'name_ar', 'status', 'is_current'])
                ->map(static fn ($y): array => [
                    'id' => $y->id,
                    'code' => $y->code,
                    'name_en' => $y->name_en,
                    'name_ar' => $y->name_ar,
                    'status' => is_object($y->status) ? $y->status->value : (string) $y->status,
                    'is_current' => (bool) $y->is_current,
                ])
                ->values()
                ->all()
            : [];

        $activeBranchId = $user !== null ? app(\App\Modules\Auth\Contracts\BranchContext::class)->activeBranchId() : null;
        $activeBranches = $refCache->activeBranches();
        $selectedBranch = $activeBranchId !== null
            ? collect($activeBranches)->firstWhere('id', $activeBranchId)
            : null;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => $locale->value,
            'direction' => $locale->direction(),
            'school' => $schoolContext,
            'enabledModules' => $enabledModules,
            'academicYearContext' => $yearContextProp,
            'activeAcademicYear' => $yearContextProp['selected'] ?? null,
            'academicYears' => $academicYearsList,
            'branchContext' => [
                'selected_branch_id' => $activeBranchId,
                'selected_branch' => $selectedBranch,
                'branches' => $activeBranches,
                'is_all_branches' => $activeBranchId === null,
                'can_switch' => $user !== null && ($user->isSchoolAdministrator() || $user->can('core.dashboard.view')),
            ],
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
