<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Models\User;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Policies\RolePolicy;
use App\Modules\Auth\Policies\UserPolicy;
use App\Modules\Auth\Services\AuthenticationLogService;
use App\Modules\Auth\Services\SessionBranchContext;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BranchContext::class, SessionBranchContext::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        // Guarantee School Administrator / Super Admin ALWAYS passes permission checks cleanly (zero stale-cache 403s)
        Gate::before(static function (User $user, string $ability): ?bool {
            if ($user->isSchoolAdministrator()) {
                return true;
            }

            return null;
        });

        // Log logout events cleanly without touching Fortify's core controller
        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                app(AuthenticationLogService::class)->record(
                    eventType: AuthEventType::Logout,
                    result: 'success',
                    user: $event->user,
                );
            }
        });

        // Track password reset completion and clear forced password change flag
        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill([
                    'password_changed_at' => now(),
                    'must_change_password' => false,
                ])->saveQuietly();

                app(AuthenticationLogService::class)->record(
                    eventType: AuthEventType::PasswordResetCompleted,
                    result: 'success',
                    user: $event->user,
                );
            }
        });
    }
}
