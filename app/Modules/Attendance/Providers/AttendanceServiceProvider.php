<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Providers;

use App\Modules\Attendance\Contracts\TeacherAbsenceQueryContract;
use App\Modules\Attendance\Services\ApprovedLeaveTeacherAbsenceQuery;
use Illuminate\Support\ServiceProvider;

final class AttendanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TeacherAbsenceQueryContract::class, ApprovedLeaveTeacherAbsenceQuery::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
