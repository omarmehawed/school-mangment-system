<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Middleware;

use App\Shared\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

final class ApplyUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $localeValue = $user?->preferred_locale->value
            ?? $request->session()->get('locale')
            ?? $request->cookie('locale')
            ?? config('app.locale', 'en');

        $locale = Locale::tryFrom((string) $localeValue) ?? Locale::En;
        App::setLocale($locale->value);

        return $next($request);
    }
}
