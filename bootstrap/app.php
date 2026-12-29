<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\Auth\Http\Middleware\ApplyUserLocale;
use App\Modules\Auth\Http\Middleware\EnsureAccountIsActive;
use App\Modules\Auth\Http\Middleware\EnsurePasswordChanged;
use App\Shared\Exceptions\ApplicationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'locale']);
        $middleware->validateCsrfTokens(except: ['webhooks/payments/*', 'api/gate/events']);
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            ApplyUserLocale::class,
            EnsureAccountIsActive::class,
            EnsurePasswordChanged::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ApplicationException $e, Request $request): ?JsonResponse {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => $e->errorCode(),
                    'message' => $e->getMessage(),
                ], $e->statusCode());
            }

            return null;
        });

        // Deliverable 5: Branded Bilingual Inertia Error Pages (403, 404, 419, 429, 500, 503)
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $exception, Request $request) {
            $status = $response->getStatusCode();
            if (
                in_array($status, [403, 404, 419, 429, 500, 503], true)
                && ! $request->is('api/*')
                && (! $request->expectsJson() || $request->header('X-Inertia'))
                && ! (app()->environment('local') && $status === 500 && config('app.debug'))
            ) {
                $safeMessage = in_array($status, [403, 404], true) && $exception->getMessage() !== ''
                    ? $exception->getMessage()
                    : null;

                return \Inertia\Inertia::render('errors/error-page', [
                    'status' => $status,
                    'message' => $safeMessage,
                    'homeUrl' => '/dashboard',
                ])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
