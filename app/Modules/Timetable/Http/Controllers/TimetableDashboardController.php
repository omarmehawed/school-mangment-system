<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Services\TimetableQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableDashboardController extends Controller
{
    public function __construct(
        private readonly TimetableQueryService $queries,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $recentActivity = TimetableChangeLog::query()
            ->with(['version:id,name,code,status', 'actor:id,name'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return Inertia::render('timetable/dashboard', [
            'stats' => $this->queries->dashboardStats($actor),
            'recentActivity' => $recentActivity,
        ]);
    }

    public function settings(): Response
    {
        return Inertia::render('timetable/settings', [
            'settings' => TimetableSetting::current(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_availability_policy' => ['required', Rule::in(['branch_hours_available', 'require_explicit_rules'])],
            'classroom_capacity_policy' => ['required', Rule::in(['active_enrollment', 'class_capacity', 'threshold_percent'])],
            'capacity_threshold_percent' => ['required', 'integer', 'min:50', 'max:150'],
            'max_periods_per_day_default' => ['required', 'integer', 'min:1', 'max:14'],
            'max_periods_per_week_default' => ['required', 'integer', 'min:1', 'max:60'],
            'max_consecutive_periods_default' => ['required', 'integer', 'min:1', 'max:10'],
            'min_break_minutes_between_blocks' => ['required', 'integer', 'min:0', 'max:120'],
            'min_branch_travel_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'require_specialization_match' => ['required', 'boolean'],
            'allow_incomplete_publish_with_override' => ['required', 'boolean'],
            'require_approval_before_publish' => ['required', 'boolean'],
        ]);

        TimetableSetting::current()->update($validated);

        return back()->with('success', __('Timetable policy settings updated successfully.'));
    }
}
