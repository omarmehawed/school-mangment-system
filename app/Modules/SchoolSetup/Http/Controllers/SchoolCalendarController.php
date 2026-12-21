<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Models\SchoolCalendarEvent;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SchoolCalendarController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function index(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();

        return Inertia::render('school-setup/calendar', [
            'events' => SchoolCalendarEvent::query()
                ->where('school_profile_id', $school->id)
                ->with('branch:id,name_en,name_ar')
                ->orderBy('start_date')
                ->get(),
            'branches' => $school->branches()->where('status', 'active')->get(['id', 'name_en', 'name_ar']),
            'eventTypes' => CalendarEventType::values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_ar' => ['required', 'string', 'max:191'],
            'event_type' => ['required', Rule::in(CalendarEventType::values())],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'cancelled'])],
        ]);

        SchoolCalendarEvent::query()->create([
            ...$validated,
            'school_profile_id' => $school->id,
            'status' => $validated['status'] ?? 'draft',
        ]);

        return back()->with('success', __('Calendar event created.'));
    }

    public function updateStatus(Request $request, SchoolCalendarEvent $event): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'published', 'cancelled'])],
        ]);

        $event->update(['status' => $validated['status']]);

        return back()->with('success', __('Calendar event status updated.'));
    }

    public function destroy(SchoolCalendarEvent $event): RedirectResponse
    {
        if ($event->status !== 'draft') {
            throw new BusinessRuleViolationException(
                message: 'Only draft calendar events may be deleted; cancel published events instead.',
                errorCode: 'PUBLISHED_EVENT_PROTECTED',
            );
        }

        $event->delete();

        return back()->with('success', __('Draft calendar event deleted.'));
    }
}
