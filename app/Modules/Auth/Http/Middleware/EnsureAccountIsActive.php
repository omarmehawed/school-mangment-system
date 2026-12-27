<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Enums\AccountStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $isTrashedUser = method_exists($user, 'trashed') && $user->trashed();
        if (! $isTrashedUser && $user->isActive()) {
            return $next($request);
        }

        $status = $user->status;

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($status === AccountStatus::PendingActivation) {
            return redirect()->route('account.pending');
        }

        return redirect()->route('account.disabled');
    }
}
