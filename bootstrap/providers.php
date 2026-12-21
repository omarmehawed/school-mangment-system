<?php

use App\Modules\Academic\Providers\AcademicServiceProvider;
use App\Modules\Auth\Providers\AuthModuleServiceProvider;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\SchoolSetup\Providers\SchoolSetupServiceProvider;
use App\Modules\Staff\Providers\StaffServiceProvider;
use App\Modules\StudentAffairs\Providers\StudentAffairsServiceProvider;
use App\Modules\Students\Providers\StudentsServiceProvider;
use App\Modules\Timetable\Providers\TimetableServiceProvider;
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
    StaffServiceProvider::class,
    StudentsServiceProvider::class,
    StudentAffairsServiceProvider::class,
    TimetableServiceProvider::class,
];
