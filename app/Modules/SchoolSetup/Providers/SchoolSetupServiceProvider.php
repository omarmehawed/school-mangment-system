<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Providers;

use App\Modules\SchoolSetup\Services\SchoolSetupService;
use Illuminate\Support\ServiceProvider;

class SchoolSetupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SchoolSetupService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
