<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Enums\ContractStatus;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use App\Modules\Staff\Models\EmployeeCertification;
use App\Modules\Staff\Models\StaffContract;
use App\Modules\Staff\Models\StaffDocument;
use App\Modules\Staff\Models\StaffProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class StaffDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $baseQuery = StaffProfile::query()->visibleTo($actor);
        $visibleIds = (clone $baseQuery)->pluck('id');
        $cutoff = now()->addDays(60)->toDateString();

        $metrics = [
            'total_employees' => $visibleIds->count(),
            'active_employees' => (clone $baseQuery)->where('status', StaffStatus::Active->value)->count(),
            'teachers' => (clone $baseQuery)->whereHas('teacherProfile')->count(),
            'administrative' => (clone $baseQuery)->where('staff_type', StaffType::Administrative->value)->count(),
            'support' => (clone $baseQuery)->whereIn('staff_type', [StaffType::Support->value, StaffType::Other->value])->count(),
            'on_leave' => (clone $baseQuery)->where('status', StaffStatus::OnLeave->value)->count(),
            'suspended' => (clone $baseQuery)->where('status', StaffStatus::Suspended->value)->count(),
            'unlinked_accounts' => (clone $baseQuery)->whereNull('user_id')->count(),
            'expiring_contracts' => StaffContract::query()
                ->whereIn('staff_profile_id', $visibleIds)
                ->where('status', ContractStatus::Active->value)
                ->whereNotNull('end_date')
                ->whereDate('end_date', '<=', $cutoff)
                ->count(),
            'expiring_certifications' => EmployeeCertification::query()
                ->whereIn('staff_profile_id', $visibleIds)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', $cutoff)
                ->count(),
            'expiring_documents' => StaffDocument::query()
                ->whereIn('staff_profile_id', $visibleIds)
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<=', $cutoff)
                ->count(),
        ];

        $recentEmployees = (clone $baseQuery)
            ->with(['branch:id,name_en,name_ar', 'department:id,name_en,name_ar'])
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'employee_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'job_title_en', 'job_title_ar', 'staff_type', 'status', 'branch_id', 'school_department_id', 'hire_date']);

        return Inertia::render('staff/dashboard', [
            'metrics' => $metrics,
            'recentEmployees' => $recentEmployees,
        ]);
    }
}
