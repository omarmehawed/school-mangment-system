<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Providers;

use Illuminate\Support\ServiceProvider;

final class TimetableServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
