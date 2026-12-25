<?php

declare(strict_types=1);

namespace App\Modules\Results;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ResultsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = base_path('routes/results.php');

        if (is_file($routesPath)) {
            Route::middleware('web')
                ->group($routesPath);
        }
    }
}
