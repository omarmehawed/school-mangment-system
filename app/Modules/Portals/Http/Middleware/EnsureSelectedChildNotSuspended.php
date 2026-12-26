<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Middleware;

use App\Modules\Portals\Services\PortalAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guardrail #2: Enforces child-scoped platform suspension in the Parent Portal.
 * Active children browse normally; suspended children redirect strictly to
 * `/portal/parent/fees?child_id={id}` while preserving `child_id` and allowing `child_id=all`.
 */
final class EnsureSelectedChildNotSuspended
{
    public function __construct(
        private readonly PortalAccessService $accessService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || $user->isSchoolAdministrator()) {
            return $next($request);
        }

        $rawChildId = $request->query('child_id');
        if ($rawChildId === 'all') {
            return $next($request);
        }

        $guardian = \App\Modules\Students\Models\Guardian::query()
            ->where('user_id', $user->id)
            ->first();

        if ($guardian === null) {
            return $next($request);
        }

        $links = $this->accessService->unblockedGuardianLinks($guardian);
        if ($links->isEmpty()) {
            return $next($request);
        }

        $selectedLink = is_numeric($rawChildId)
            ? $links->firstWhere('student_id', (int) $rawChildId)
            : $links->first();

        $student = $selectedLink?->student;
        if ($student !== null && $student->is_platform_suspended) {
            if ($student->checkAndClearExpiredSuspension()) {
                return $next($request);
            }

            return redirect()->route('portal.parent.fees', ['child_id' => $student->id]);
        }

        return $next($request);
    }
}
