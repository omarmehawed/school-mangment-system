<?php

declare(strict_types=1);

namespace App\Modules\Portals\Http\Middleware;

use App\Modules\Students\Models\Student;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guardrail #3: Blocks all Student Portal, online exam, and student learning routes
 * when the authenticated student is financially suspended (`is_platform_suspended = true`),
 * redirecting cleanly to `/portal/student/suspended` without loops.
 */
final class EnsureStudentPlatformNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || $user->isSchoolAdministrator()) {
            return $next($request);
        }

        if ($request->routeIs('portal.student.suspended') || $request->routeIs('logout')) {
            return $next($request);
        }

        $student = Student::query()
            ->where('user_id', $user->id)
            ->first();

        if ($student !== null && $student->is_platform_suspended) {
            if ($student->checkAndClearExpiredSuspension()) {
                return $next($request);
            }

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'message' => __('Your account is temporarily suspended.'),
                    'suspended' => true,
                    'suspension_type' => $student->platform_suspension_type,
                ], 403);
            }

            return redirect()->route('portal.student.suspended');
        }

        return $next($request);
    }
}
