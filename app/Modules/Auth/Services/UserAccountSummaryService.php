<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Models\AuthenticationLog;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserAccountSummaryService
{
    /**
     * Build a dynamic account summary for the authenticated user across all workspaces.
     *
     * @return array{
     *     full_name: string,
     *     email: string|null,
     *     username: string,
     *     phone: string|null,
     *     status: string,
     *     avatar_url: string|null,
     *     account_number: string|null,
     *     role_type: 'student'|'parent'|'teacher'|'administrator'|'staff',
     *     role_label: string,
     *     role_names: list<string>,
     *     grade_name: string|null,
     *     class_name: string|null,
     *     student_class_label: string|null,
     *     job_title: string|null,
     *     department_name: string|null,
     *     linked_children_count: int|null,
     *     last_login_at: string|null,
     *     created_at: string|null,
     *     profile_url: string
     * }
     */
    public function forUser(User $user): array
    {
        $locale = app()->getLocale();
        $isAr = $locale === 'ar';

        /** @var list<string> $roles */
        $roles = array_values(array_map(static fn (mixed $role): string => (string) $role, $user->getRoleNames()->all()));
        $primaryRole = $roles[0] ?? null;

        $student = Schema::hasTable('students')
            ? Student::query()
                ->where('user_id', $user->id)
                ->with(['enrollments' => fn ($q) => $q->with(['gradeLevel', 'schoolClass'])->latest('enrollment_date')])
                ->first()
            : null;

        $staff = Schema::hasTable('staff_profiles')
            ? StaffProfile::query()
                ->where('user_id', $user->id)
                ->with('department')
                ->first()
            : null;

        $guardian = Schema::hasTable('guardians')
            ? Guardian::query()
                ->where('user_id', $user->id)
                ->withCount('students')
                ->first()
            : null;

        $roleType = $this->resolveRoleType($user, $roles, $student !== null, $guardian !== null);
        $roleLabel = $this->formatRoleLabel($primaryRole, $roleType);

        $avatarPath = $user->avatar_path
            ?? ($student !== null ? ($student->photo_path ?: $student->profile_photo_path) : null)
            ?? ($staff !== null ? $staff->photo_path : null)
            ?? ($guardian !== null ? $guardian->profile_photo_path : null);
        $avatarUrl = $this->resolveAvatarUrl($avatarPath);

        $gradeName = null;
        $className = null;
        $studentClassLabel = null;

        if ($student !== null) {
            $activeEnrollment = $student->enrollments->first(
                fn ($enrollment) => $enrollment->enrollment_status->value === 'active',
            ) ?? $student->enrollments->first();

            if ($activeEnrollment !== null) {
                $gradeLevel = $activeEnrollment->gradeLevel;
                $schoolClass = $activeEnrollment->schoolClass;
                $gradeName = $gradeLevel !== null
                    ? ($isAr ? ($gradeLevel->name_ar ?? $gradeLevel->name_en) : ($gradeLevel->name_en ?? $gradeLevel->name_ar))
                    : null;
                $className = $schoolClass !== null
                    ? ($isAr ? ($schoolClass->name_ar ?? $schoolClass->name_en) : ($schoolClass->name_en ?? $schoolClass->name_ar))
                    : null;

                $parts = array_values(array_filter([$gradeName, $className], fn ($v) => is_string($v) && $v !== ''));
                $studentClassLabel = $parts !== [] ? implode(' — ', $parts) : null;
            }
        }

        $jobTitle = $staff !== null
            ? ($isAr ? ($staff->job_title_ar ?? $staff->job_title_en) : ($staff->job_title_en ?? $staff->job_title_ar))
            : null;

        $departmentName = $staff?->department !== null
            ? ($isAr ? ($staff->department->name_ar ?? $staff->department->name_en) : ($staff->department->name_en ?? $staff->department->name_ar))
            : null;

        $accountNumber = ($student !== null ? $student->student_number : null)
            ?? ($staff !== null ? (string) ($staff->getAttribute('employee_code') ?? $staff->getAttribute('staff_number') ?? $user->username) : $user->username);

        return [
            'full_name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone' => $user->phone,
            'status' => $user->status->value,
            'avatar_url' => $avatarUrl,
            'account_number' => $accountNumber !== '' ? $accountNumber : null,
            'role_type' => $roleType,
            'role_label' => $roleLabel,
            'role_names' => $roles,
            'grade_name' => $gradeName,
            'class_name' => $className,
            'student_class_label' => $studentClassLabel,
            'job_title' => $jobTitle,
            'department_name' => $departmentName,
            'linked_children_count' => $guardian !== null ? (int) ($guardian->students_count ?? 0) : null,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
            'profile_url' => route('profile.edit', absolute: false),
        ];
    }

    /**
     * Return active or recognized login sessions for the authenticated user without exposing raw tokens.
     *
     * @return list<array{
     *     id: string,
     *     device: string,
     *     browser: string,
     *     platform: string,
     *     ip_address: string|null,
     *     last_activity_at: string|null,
     *     login_at: string|null,
     *     is_current: bool
     * }>
     */
    public function activeSessions(User $user, Request $request): array
    {
        $entries = [];
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : '';
        $currentUa = (string) $request->userAgent();
        $currentIp = $request->ip();

        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            $dbSessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->limit(50)
                ->get();

            foreach ($dbSessions as $row) {
                $parsed = $this->parseUserAgent((string) ($row->user_agent ?? ''));
                $lastActivity = isset($row->last_activity)
                    ? Carbon::createFromTimestamp((int) $row->last_activity)->toIso8601String()
                    : null;

                $entries[] = [
                    'id' => 'sess_'.substr(hash('sha256', (string) $row->id), 0, 12),
                    'device' => $parsed['device'],
                    'browser' => $parsed['browser'],
                    'platform' => $parsed['platform'],
                    'ip_address' => $row->ip_address ? (string) $row->ip_address : null,
                    'last_activity_at' => $lastActivity,
                    'login_at' => $lastActivity,
                    'is_current' => $currentSessionId !== '' && hash_equals($currentSessionId, (string) $row->id),
                ];
            }
        }

        if ($entries === [] && Schema::hasTable('authentication_logs')) {
            $logs = AuthenticationLog::query()
                ->where('user_id', $user->id)
                ->where('result', 'success')
                ->latest('created_at')
                ->limit(50)
                ->get();

            $markedCurrent = false;

            foreach ($logs as $log) {
                $ua = (string) ($log->user_agent ?? '');
                $parsed = $this->parseUserAgent($ua);
                $isCurrent = ! $markedCurrent
                    && $currentIp !== null
                    && $log->ip_address === $currentIp
                    && ($ua === '' || $ua === $currentUa);

                if ($isCurrent) {
                    $markedCurrent = true;
                }

                $entries[] = [
                    'id' => 'auth_'.$log->id,
                    'device' => $parsed['device'],
                    'browser' => $parsed['browser'],
                    'platform' => $parsed['platform'],
                    'ip_address' => $log->ip_address,
                    'last_activity_at' => $log->created_at->toIso8601String(),
                    'login_at' => $log->created_at->toIso8601String(),
                    'is_current' => $isCurrent,
                ];
            }
        }

        $hasCurrent = collect($entries)->contains(fn (array $e) => $e['is_current']);
        if (! $hasCurrent) {
            $parsed = $this->parseUserAgent($currentUa);
            array_unshift($entries, [
                'id' => 'current_session',
                'device' => $parsed['device'],
                'browser' => $parsed['browser'],
                'platform' => $parsed['platform'],
                'ip_address' => $currentIp,
                'last_activity_at' => now()->toIso8601String(),
                'login_at' => $user->last_login_at?->toIso8601String() ?? now()->toIso8601String(),
                'is_current' => true,
            ]);
        }

        return $entries;
    }

    /**
     * @param  list<string>  $roles
     * @return 'student'|'parent'|'teacher'|'administrator'|'staff'
     */
    private function resolveRoleType(User $user, array $roles, bool $hasStudent, bool $hasGuardian): string
    {
        if ($user->isSchoolAdministrator()) {
            return 'administrator';
        }

        $lowerRoles = array_map(static fn (string $r) => strtolower($r), $roles);

        foreach ($lowerRoles as $role) {
            if (str_contains($role, 'admin')) {
                return 'administrator';
            }
        }

        if (in_array('teacher', $lowerRoles, true) || collect($lowerRoles)->contains(fn ($r) => str_contains($r, 'teacher'))) {
            return 'teacher';
        }

        if ($hasStudent || in_array('student', $lowerRoles, true)) {
            return 'student';
        }

        if ($hasGuardian || in_array('parent', $lowerRoles, true) || in_array('guardian', $lowerRoles, true)) {
            return 'parent';
        }

        return 'staff';
    }

    private function formatRoleLabel(?string $primaryRole, string $roleType): string
    {
        if ($primaryRole !== null && $primaryRole !== '') {
            return Str::headline(str_replace(['_', '-'], ' ', $primaryRole));
        }

        return match ($roleType) {
            'administrator' => 'Administrator',
            'teacher' => 'Teacher',
            'student' => 'Student',
            'parent' => 'Parent',
            default => 'Staff',
        };
    }

    private function resolveAvatarUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::url($path);
    }

    /**
     * @return array{device: string, browser: string, platform: string}
     */
    private function parseUserAgent(string $ua): array
    {
        if ($ua === '') {
            return [
                'device' => 'Web Browser',
                'browser' => 'Unknown Browser',
                'platform' => 'Unknown OS',
            ];
        }

        $platform = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS X'), str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Microsoft Edge',
            str_contains($ua, 'OPR/'), str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') => 'Google Chrome',
            str_contains($ua, 'Firefox/') => 'Mozilla Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Web Browser',
        };

        $device = str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone')
            ? 'Mobile Device'
            : (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet') ? 'Tablet' : 'Desktop');

        return [
            'device' => $device,
            'browser' => $browser,
            'platform' => $platform,
        ];
    }
}
