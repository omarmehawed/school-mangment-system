<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Middleware;

use App\Modules\SchoolSetup\Services\AcademicYearContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces read-only protection on academic-year-scoped write operations
 * when an administrator is viewing a historical (closed or archived) academic year.
 */
final class ProtectHistoricalAcademicYear
{
    public function __construct(
        private readonly AcademicYearContext $yearContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) && $this->yearContext->isHistoricalReadOnly()) {
            // Allow switching/resetting year context or explicitly targeting a non-historical year
            $targetYearId = $request->input('academic_year_id');
            if ($targetYearId !== null && (int) $targetYearId !== $this->yearContext->selectedYearId()) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('Historical academic years (Closed/Archived) are read-only. Return to the Current Academic Year to make changes.'),
                ], 403);
            }

            return back()->with('error', __('Historical academic years (Closed/Archived) are read-only. Return to the Current Academic Year to make changes.'));
        }

        return $next($request);
    }
}
