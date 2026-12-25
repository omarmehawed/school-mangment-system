<?php

use App\Modules\Academic\Providers\AcademicServiceProvider;
use App\Modules\Attendance\Providers\AttendanceServiceProvider;
use App\Modules\Auth\Providers\AuthModuleServiceProvider;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\Examinations\ExaminationsServiceProvider;
use App\Modules\Finance\FinanceServiceProvider;
use App\Modules\Learning\Providers\LearningServiceProvider;
use App\Modules\Portals\PortalsServiceProvider;
use App\Modules\Results\ResultsServiceProvider;
use App\Modules\SchoolSetup\Providers\SchoolSetupServiceProvider;
use App\Modules\Staff\Providers\StaffServiceProvider;
use App\Modules\StudentAffairs\Providers\StudentAffairsServiceProvider;
use App\Modules\Students\Providers\StudentsServiceProvider;
use App\Modules\TeacherPortal\TeacherPortalServiceProvider;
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
    AttendanceServiceProvider::class,
    LearningServiceProvider::class,
    ExaminationsServiceProvider::class,
    ResultsServiceProvider::class,
    PortalsServiceProvider::class,
    FinanceServiceProvider::class,
    TeacherPortalServiceProvider::class,
];
