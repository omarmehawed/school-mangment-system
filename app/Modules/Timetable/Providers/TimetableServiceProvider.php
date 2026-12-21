<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Providers;

use Illuminate\Support\ServiceProvider;

final class TimetableServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = __DIR__.'/../Routes/web.php';

        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }
    }
}
