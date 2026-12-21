<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Providers;

use Illuminate\Support\ServiceProvider;

final class StudentAffairsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
