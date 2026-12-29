<?php

namespace App\Providers;
use Illuminate\Support\Facades\URL;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolBranding;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (request()->header('X-Forwarded-Proto') === 'https') {
        URL::forceScheme('https');
    }
        $this->configureDefaults();
        $this->registerReferenceCacheInvalidators();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Automatic write-invalidation for ReferenceDataCacheService so cached reference data
     * never goes stale after create/update/delete.
     */
    protected function registerReferenceCacheInvalidators(): void
    {
        $forgetSchool = static fn () => app(ReferenceDataCacheService::class)->forgetSchoolContext();
        foreach ([SchoolProfile::class, SchoolBranding::class, SchoolLocalizationSetting::class] as $modelClass) {
            $modelClass::saved($forgetSchool);
            $modelClass::deleted($forgetSchool);
        }

        $forgetModules = static fn () => app(ReferenceDataCacheService::class)->forgetEnabledModules();
        SchoolModuleSetting::saved($forgetModules);
        SchoolModuleSetting::deleted($forgetModules);

        $forgetBranches = static fn () => app(ReferenceDataCacheService::class)->forgetBranches();
        Branch::saved($forgetBranches);
        Branch::deleted($forgetBranches);

        $forgetGrades = static fn () => app(ReferenceDataCacheService::class)->forgetGradeLevels();
        GradeLevel::saved($forgetGrades);
        GradeLevel::deleted($forgetGrades);

        $forgetSubjects = static fn () => app(ReferenceDataCacheService::class)->forgetSubjects();
        Subject::saved($forgetSubjects);
        Subject::deleted($forgetSubjects);

        $forgetCategories = static fn () => app(ReferenceDataCacheService::class)->forgetBillableCategories();
        BillableCategory::saved($forgetCategories);
        BillableCategory::deleted($forgetCategories);
    }
}
