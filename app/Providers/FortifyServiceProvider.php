<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Services\AuthenticationLogService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            \Laravel\Fortify\Contracts\LoginResponse::class,
            \App\Modules\Auth\Http\Responses\LoginResponse::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Authenticate using either username or email while enforcing AccountStatus and audit logging.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $identifier = Str::lower(trim((string) $request->input(Fortify::username(), '')));
            $password = (string) $request->input('password', '');
            $authLogs = app(AuthenticationLogService::class);

            if ($identifier === '' || $password === '') {
                return null;
            }

            $user = User::query()
                ->whereRaw('LOWER(username) = ?', [$identifier])
                ->orWhereRaw('LOWER(email) = ?', [$identifier])
                ->first();

            if ($user === null || ! Hash::check($password, $user->password)) {
                $authLogs->record(
                    eventType: AuthEventType::LoginFailed,
                    result: 'failed',
                    user: $user,
                    attemptedIdentifier: $identifier,
                    request: $request,
                );

                return null;
            }

            if (! $user->status->canAuthenticate()) {
                $authLogs->record(
                    eventType: AuthEventType::LoginBlockedStatus,
                    result: 'blocked',
                    user: $user,
                    attemptedIdentifier: $identifier,
                    request: $request,
                    metadata: ['status' => $user->status->value],
                );

                $locale = app()->getLocale();
                $message = match ($user->status) {
                    AccountStatus::PendingActivation => $locale === 'ar'
                        ? 'حسابك بانتظار التفعيل. يرجى التواصل مع إدارة المدرسة.'
                        : 'Your account is pending activation. Please contact school administration.',
                    AccountStatus::Suspended => $locale === 'ar'
                        ? 'تم إيقاف حسابك مؤقتاً. يرجى التواصل مع إدارة المدرسة.'
                        : 'Your account has been suspended. Please contact school administration.',
                    AccountStatus::Disabled, AccountStatus::Archived => $locale === 'ar'
                        ? 'هذا الحساب معطّل ولا يمكن تسجيل الدخول به.'
                        : 'This account is disabled and cannot sign in.',
                    default => 'Account is not active.',
                };

                throw ValidationException::withMessages([
                    Fortify::username() => [$message],
                ]);
            }

            $user->forceFill(['last_login_at' => now()])->saveQuietly();

            $authLogs->record(
                eventType: AuthEventType::LoginSucceeded,
                result: 'success',
                user: $user,
                attemptedIdentifier: $identifier,
                request: $request,
            );

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => Features::enabled(Features::registration()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
