<?php

use App\Modules\Academic\Providers\AcademicServiceProvider;
use App\Modules\Auth\Providers\AuthModuleServiceProvider;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\SchoolSetup\Providers\SchoolSetupServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    HorizonServiceProvider::class,
    CoreServiceProvider::class,
    AuthModuleServiceProvider::class,
    SchoolSetupServiceProvider::class,
    AcademicServiceProvider::class,
];
