<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Timetable\Enums\AvailabilityPolicy;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Models\TimetableSetting;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class BasicTimingsController extends Controller
{
    public function index(Request $request): Response
    {
        $branches = Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'is_default']);
        $branchId = $request->integer('branch_id') ?: null;

        $templates = TimetableTemplate::query()
            ->with(['branch:id,name_en,name_ar', 'periods'])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('id')
            ->get()
            ->map(function (TimetableTemplate $tpl): array {
                return array_merge($tpl->toArray(), [
                    'is_locked' => $tpl->isLockedByPublishedVersion(),
                ]);
            });

        $schedules = SchoolSchedule::query()
            ->with('branch:id,name_en,name_ar')
            ->get();

        return Inertia::render('timetable/basic-timings', [
            'templates' => $templates,
            'branches' => $branches,
            'schedules' => $schedules,
            'settings' => TimetableSetting::current(),
            'periodTypes' => array_map(static fn (PeriodType $t): string => $t->value, PeriodType::cases()),
            'availabilityPolicies' => array_map(static fn (AvailabilityPolicy $p): string => $p->value, AvailabilityPolicy::cases()),
            'filters' => [
                'branch_id' => $branchId,
            ],
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:48', Rule::unique('timetable_templates', 'code')->where('branch_id', $request->integer('branch_id'))],
            'shift_name' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        TimetableTemplate::query()->create(array_merge($validated, [
            'status' => 'active',
            'created_by' => $request->user()?->id,
        ]));

        return back()->with('success', 'Timetable template created.');
    }

    public function updateTemplate(Request $request, TimetableTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'shift_name' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'archived'])],
        ]);

        $template->update($validated);

        return back()->with('success', 'Timetable template updated.');
    }

    public function storePeriod(Request $request, TimetableTemplate $template): RedirectResponse
    {
        if ($template->isLockedByPublishedVersion()) {
            throw ValidationException::withMessages([
                'template' => 'This template is used by a published timetable and cannot be modified retroactively. Create a new template instead.',
            ]);
        }

        $validated = $request->validate([
            'period_name_en' => ['required', 'string', 'max:120'],
            'period_name_ar' => ['required', 'string', 'max:120'],
            'period_number' => ['required', 'integer', 'min:0', 'max:30'],
            'day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'period_type' => ['required', Rule::enum(PeriodType::class)],
            'display_order' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $template->periods()->create(array_merge($validated, ['status' => 'active']));

        return back()->with('success', 'Period slot added.');
    }

    public function updatePeriod(Request $request, TimetableTemplatePeriod $period): RedirectResponse
    {
        $template = $period->template;
        if ($template && $template->isLockedByPublishedVersion()) {
            throw ValidationException::withMessages([
                'period' => 'Cannot modify periods on a template locked by a published timetable. Create a new template.',
            ]);
        }

        $validated = $request->validate([
            'period_name_en' => ['required', 'string', 'max:120'],
            'period_name_ar' => ['required', 'string', 'max:120'],
            'period_number' => ['required', 'integer', 'min:0', 'max:30'],
            'day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'period_type' => ['required', Rule::enum(PeriodType::class)],
            'display_order' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $period->update($validated);

        return back()->with('success', 'Period slot updated.');
    }

    public function destroyPeriod(TimetableTemplatePeriod $period): RedirectResponse
    {
        $template = $period->template;
        if ($template && $template->isLockedByPublishedVersion()) {
            throw ValidationException::withMessages([
                'period' => 'Cannot delete periods from a template locked by a published timetable.',
            ]);
        }

        if ($period->entries()->exists()) {
            throw ValidationException::withMessages([
                'period' => 'Cannot delete a period that already has scheduled entries. Remove those entries first.',
            ]);
        }

        $period->delete();

        return back()->with('success', 'Period slot removed.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_availability_policy' => ['required', Rule::enum(AvailabilityPolicy::class)],
            'classroom_capacity_policy' => ['required', Rule::in(['active_enrollment', 'class_capacity', 'threshold_percent'])],
            'capacity_threshold_percent' => ['required', 'integer', 'min:50', 'max:150'],
            'max_periods_per_day_default' => ['required', 'integer', 'min:1', 'max:15'],
            'max_periods_per_week_default' => ['required', 'integer', 'min:1', 'max:60'],
            'max_consecutive_periods_default' => ['required', 'integer', 'min:1', 'max:10'],
            'min_break_minutes_between_blocks' => ['required', 'integer', 'min:0', 'max:120'],
            'min_branch_travel_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'require_specialization_match' => ['required', 'boolean'],
            'require_approval_before_publish' => ['required', 'boolean'],
        ]);

        TimetableSetting::current()->update($validated);

        return back()->with('success', 'Timetable policy settings updated.');
    }
}
