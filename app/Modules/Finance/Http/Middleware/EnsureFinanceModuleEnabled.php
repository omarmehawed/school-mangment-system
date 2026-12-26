<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Middleware;

use App\Modules\Finance\Contracts\FinanceChargeContract;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureFinanceModuleEnabled
{
    public function __construct(
        private readonly FinanceChargeContract $financeContract,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->financeContract->isFinanceEnabled()) {
            abort(403, 'Finance module is currently disabled.');
        }

        return $next($request);
    }
}
