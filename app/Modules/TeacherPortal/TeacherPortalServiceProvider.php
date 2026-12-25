<?php

declare(strict_types=1);

namespace App\Modules\TeacherPortal;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class TeacherPortalServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = base_path('routes/teacher_portal.php');

        if (is_file($routesPath)) {
            Route::middleware('web')
                ->group($routesPath);
        }
    }
}
