<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Attendance\Services\AttendanceScopeService;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * System-wide Global Search (Addendum v2 §3).
 * Strictly enforces permissions and branch/class/guardian scopes with zero data leakage.
 */
final class GlobalSearchController extends Controller
{
    public function __construct(
        private readonly AttendanceScopeService $scopeService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null || ! $user->can('global_search.use')) {
            abort(403);
        }

        $q = trim($request->string('q')->toString());
        if (mb_strlen($q) < 2) {
            return response()->json(['students' => [], 'staff' => [], 'applications' => []]);
        }

        $students = [];
        if ($user->can('students.view')) {
            $allowedClasses = $this->scopeService->accessibleClassIds($user, now());
            $students = Student::query()
                ->where(static function ($query) use ($q): void {
                    $query->where('first_name', 'like', "%{$q}%")
                        ->orWhere('father_full_name', 'like', "%{$q}%")
                        ->orWhere('student_number', 'like', "%{$q}%");
                })
                ->when($allowedClasses !== null, static function ($query) use ($allowedClasses): void {
                    $query->whereHas('enrollments', static fn ($eq) => $eq->whereIn('school_class_id', $allowedClasses)->where('enrollment_status', 'active'));
                })
                ->limit(6)
                ->get(['id', 'student_number', 'first_name', 'father_full_name'])
                ->map(static fn (Student $s): array => [
                    'id' => $s->id,
                    'label' => trim(($s->first_name ?? '').' '.($s->father_full_name ?? '')) ?: ($s->student_number ?? ''),
                    'sublabel' => $s->student_number ?? '',
                    'href' => "/students/{$s->id}",
                ])
                ->values()
                ->all();
        }

        $staff = [];
        if ($user->can('staff.view')) {
            $accessibleBranches = $this->scopeService->accessibleBranchIds($user);
            $staff = StaffProfile::query()
                ->where(static function ($query) use ($q): void {
                    $query->where('first_name_en', 'like', "%{$q}%")
                        ->orWhere('last_name_en', 'like', "%{$q}%")
                        ->orWhere('first_name_ar', 'like', "%{$q}%")
                        ->orWhere('last_name_ar', 'like', "%{$q}%")
                        ->orWhere('employee_number', 'like', "%{$q}%");
                })
                ->when($accessibleBranches !== null, fn ($query) => $query->whereIn('branch_id', $accessibleBranches))
                ->limit(5)
                ->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'employee_number'])
                ->map(static function (StaffProfile $sp): array {
                    $en = trim(($sp->first_name_en ?? '').' '.($sp->last_name_en ?? ''));
                    $ar = trim(($sp->first_name_ar ?? '').' '.($sp->last_name_ar ?? ''));

                    return [
                        'id' => $sp->id,
                        'label' => $en !== '' ? $en : $ar,
                        'sublabel' => $sp->employee_number,
                        'href' => "/staff/{$sp->id}",
                    ];
                })
                ->values()
                ->all();
        }

        $applications = [];
        if ($user->can('admission_applications.view')) {
            $accessibleBranches = $this->scopeService->accessibleBranchIds($user);
            $applications = AdmissionApplication::query()
                ->where(static function ($query) use ($q): void {
                    $query->where('application_number', 'like', "%{$q}%")
                        ->orWhere('student_first_name', 'like', "%{$q}%");
                })
                ->when($accessibleBranches !== null, fn ($query) => $query->whereIn('branch_id', $accessibleBranches))
                ->limit(5)
                ->get(['id', 'application_number', 'student_first_name', 'student_father_full_name'])
                ->map(static fn (AdmissionApplication $a): array => [
                    'id' => $a->id,
                    'label' => trim(($a->student_first_name ?? '').' '.($a->student_father_full_name ?? '')),
                    'sublabel' => $a->application_number,
                    'href' => "/students/applications/{$a->id}",
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'students' => $students,
            'staff' => $staff,
            'applications' => $applications,
        ]);
    }
}
