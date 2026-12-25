<?php

declare(strict_types=1);

namespace App\Modules\Finance;

use App\Modules\Finance\Contracts\FinanceChargeContract;
use App\Modules\Finance\Services\FinanceBillingService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FinanceChargeContract::class, FinanceBillingService::class);
    }

    public function boot(): void
    {
        $routesPath = base_path('routes/finance.php');

        if (is_file($routesPath)) {
            Route::middleware('web')
                ->group($routesPath);
        }
    }
}
