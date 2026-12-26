<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Responses;

use App\Models\User;
use App\Modules\Auth\Services\UserAccountSummaryService;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

final class LoginResponse implements LoginResponseContract
{
    public function __construct(
        private readonly UserAccountSummaryService $accountSummary,
    ) {}

    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        /** @var User|null $user */
        $user = $request->user();
        $defaultHome = $this->resolveHomeUrl($user);

        /** @var string|null $intended */
        $intended = $request->session()->pull('url.intended');

        if ($intended !== null && $user !== null && $this->isIntendedCompatible($user, $intended)) {
            return redirect()->to($intended);
        }

        return $this->redirectTo($defaultHome);
    }

    private function redirectTo(string $url): RedirectResponse
    {
        return redirect()->to($url);
    }

    private function resolveHomeUrl(?User $user): string
    {
        if ($user === null || $user->isSchoolAdministrator()) {
            return route('dashboard');
        }

        $summary = $this->accountSummary->forUser($user);

        if (
            $summary['role_type'] === 'student'
            && $user->can('portal.student.access')
        ) {
            $student = Student::query()->where('user_id', $user->id)->first(['id', 'is_platform_suspended']);
            if ($student !== null) {
                return $student->is_platform_suspended
                    ? route('portal.student.suspended')
                    : route('portal.student.home');
            }
        }

        if (
            $summary['role_type'] === 'parent'
            && $user->can('portal.parent.access')
            && Guardian::query()->where('user_id', $user->id)->exists()
        ) {
            return route('portal.parent.home');
        }

        if ($summary['role_type'] === 'teacher' && $user->can('teacher_portal.access')) {
            return route('teacher.dashboard');
        }

        return route('dashboard');
    }

    private function isIntendedCompatible(User $user, string $intendedUrl): bool
    {
        $path = (string) (parse_url($intendedUrl, PHP_URL_PATH) ?? '/');

        // Never redirect into Student Portal if the user has no linked student profile
        if (str_starts_with($path, '/portal/student')) {
            return ! $user->isSchoolAdministrator()
                && $user->can('portal.student.access')
                && Student::query()->where('user_id', $user->id)->exists();
        }

        // Never redirect into Parent Portal if the user has no linked guardian profile
        if (str_starts_with($path, '/portal/parent')) {
            return ! $user->isSchoolAdministrator()
                && $user->can('portal.parent.access')
                && Guardian::query()->where('user_id', $user->id)->exists();
        }

        // Never redirect into Teacher Portal if the user lacks teacher portal access
        if (str_starts_with($path, '/teacher')) {
            return $user->can('teacher_portal.access');
        }

        // Non-admin Students/Parents should not land on admin-only routes from a stale intended URL
        if (! $user->isSchoolAdministrator()) {
            $summary = $this->accountSummary->forUser($user);
            if (in_array($summary['role_type'], ['student', 'parent'], true)) {
                return str_starts_with($path, '/settings');
            }
        }

        return true;
    }
}
