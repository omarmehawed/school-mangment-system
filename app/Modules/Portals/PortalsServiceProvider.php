<?php

declare(strict_types=1);

namespace App\Modules\Portals;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class PortalsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = base_path('routes/portals.php');

        if (is_file($routesPath)) {
            Route::middleware('web')
                ->group($routesPath);
        }
    }
}
