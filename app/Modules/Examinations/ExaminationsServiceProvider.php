<?php

declare(strict_types=1);

namespace App\Modules\Examinations;

use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Policies\ExamPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ExaminationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Exam::class, ExamPolicy::class);

        $routesPath = base_path('routes/examinations.php');

        if (is_file($routesPath)) {
            Route::middleware('web')
                ->group($routesPath);
        }
    }
}
