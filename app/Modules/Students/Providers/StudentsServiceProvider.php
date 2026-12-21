<?php

declare(strict_types=1);

namespace App\Modules\Students\Providers;

use App\Modules\Students\Models\Student;
use App\Modules\Students\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class StudentsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Student::class, StudentPolicy::class);

        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
