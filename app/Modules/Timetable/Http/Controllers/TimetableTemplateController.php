<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolSchedule;
use App\Modules\Timetable\Enums\PeriodType;
use App\Modules\Timetable\Models\TimetableTemplate;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        $templates = TimetableTemplate::query()
            ->with(['branch:id,name_en,name_ar', 'periods'])
            ->withCount('versions')
            ->orderByDesc('id')
            ->get();

        $branches = Branch::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
        $schedules = SchoolSchedule::query()->get(['id', 'branch_id', 'working_days', 'opening_time', 'closing_time']);

        return Inertia::render('timetable/templates', [
            'templates' => $templates,
            'branches' => $branches,
            'schedules' => $schedules,
            'periodTypes' => PeriodType::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'code' => [
                'required',
                'string',
                'max:48',
                Rule::unique('timetable_templates', 'code')->where('branch_id', $request->integer('branch_id')),
            ],
            'shift_name' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        TimetableTemplate::query()->create([
            ...$validated,
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        return back()->with('success', __('Timetable template created successfully.'));
    }

    public function update(Request $request, TimetableTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'shift_name' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        $template->update($validated);

        return back()->with('success', __('Timetable template updated successfully.'));
    }

    public function archive(TimetableTemplate $template): RedirectResponse
    {
        $template->update(['status' => 'archived']);

        return back()->with('success', __('Timetable template archived.'));
    }

    public function storePeriod(Request $request, TimetableTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'period_name_en' => ['required', 'string', 'max:120'],
            'period_name_ar' => ['required', 'string', 'max:120'],
            'period_number' => ['required', 'integer', 'min:1', 'max:30'],
            'day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'period_type' => ['required', Rule::in(PeriodType::values())],
            'display_order' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        // Validate against branch operating hours (Phase 05 SchoolSchedule)
        $schedule = SchoolSchedule::query()->where('branch_id', $template->branch_id)->first()
            ?? SchoolSchedule::query()->whereNull('branch_id')->first();

        if ($schedule !== null) {
            if (isset($validated['day_of_week']) && ! in_array((int) $validated['day_of_week'], $schedule->working_days, true)) {
                return back()->withErrors(['day_of_week' => __('Selected day is not a configured working day for this branch.')]);
            }
            $sOpen = substr($schedule->opening_time, 0, 5);
            $sClose = substr($schedule->closing_time, 0, 5);
            if ($validated['start_time'] < $sOpen || $validated['end_time'] > $sClose) {
                return back()->withErrors(['start_time' => __('Period times must fall within branch operating hours.')]);
            }
        }

        // Prevent overlapping periods for same applicable day
        $day = $validated['day_of_week'] ?? null;
        $overlapping = TimetableTemplatePeriod::query()
            ->where('timetable_template_id', $template->id)
            ->where('status', 'active')
            ->where(static function ($q) use ($day): void {
                if ($day === null) {
                    return;
                }
                $q->whereNull('day_of_week')->orWhere('day_of_week', (int) $day);
            })
            ->where('start_time', '<', $validated['end_time'].':00')
            ->where('end_time', '>', $validated['start_time'].':00')
            ->exists();

        if ($overlapping) {
            return back()->withErrors(['start_time' => __('Period time range overlaps with an existing period in this template.')]);
        }

        TimetableTemplatePeriod::query()->create([
            'timetable_template_id' => $template->id,
            ...$validated,
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'status' => 'active',
        ]);

        return back()->with('success', __('Timetable period added successfully.'));
    }

    public function deletePeriod(TimetableTemplatePeriod $period): RedirectResponse
    {
        $period->update(['status' => 'archived']);

        return back()->with('success', __('Timetable period archived.'));
    }
}
