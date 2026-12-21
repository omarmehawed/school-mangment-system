<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Timetable\Enums\ExceptionType;
use App\Modules\Timetable\Enums\TimetableVersionStatus;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableException;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableExceptionController extends Controller
{
    public function indexHistory(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleIds = TimetableVersion::query()->visibleTo($actor)->pluck('id');

        $logs = TimetableChangeLog::query()
            ->whereIn('timetable_version_id', $visibleIds)
            ->with(['version:id,name,code,version_number,status', 'actor:id,name,username'])
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('timetable/history', [
            'logs' => $logs,
        ]);
    }

    public function indexExceptions(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleIds = TimetableVersion::query()->visibleTo($actor)->pluck('id');

        $exceptions = TimetableException::query()
            ->whereIn('timetable_version_id', $visibleIds)
            ->with([
                'version:id,name,code,branch_id',
                'entry.schoolClass:id,name_en,name_ar',
                'entry.requirement.subjectOffering.subject:id,name_en,name_ar',
                'entry.period:id,period_name_en,period_name_ar,start_time,end_time',
                'replacementPeriod:id,period_name_en,period_name_ar,start_time,end_time',
                'replacementClassroom:id,name,code',
                'creator:id,name',
            ])
            ->orderByDesc('exception_date')
            ->paginate(20)
            ->withQueryString();

        $publishedVersions = TimetableVersion::query()
            ->visibleTo($actor)
            ->where('status', TimetableVersionStatus::Published)
            ->with(['branch:id,name_en,name_ar'])
            ->orderByDesc('id')
            ->get();

        $entries = TimetableEntry::query()
            ->whereIn('timetable_version_id', $publishedVersions->pluck('id'))
            ->with([
                'schoolClass:id,name_en,name_ar',
                'requirement.subjectOffering.subject:id,name_en,name_ar',
                'period:id,period_name_en,period_name_ar,start_time,end_time',
            ])
            ->limit(250)
            ->get();

        return Inertia::render('timetable/exceptions', [
            'exceptions' => $exceptions,
            'publishedVersions' => $publishedVersions,
            'entries' => $entries,
            'periods' => TimetableTemplatePeriod::query()->where('status', 'active')->orderBy('display_order')->limit(100)->get(['id', 'timetable_template_id', 'period_name_en', 'period_name_ar', 'start_time', 'end_time']),
            'classrooms' => Classroom::query()->where('status', RecordStatus::Active)->orderBy('name')->limit(150)->get(['id', 'branch_id', 'name', 'code']),
            'exceptionTypes' => ExceptionType::values(),
        ]);
    }

    public function storeException(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'timetable_version_id' => ['required', 'integer', 'exists:timetable_versions,id'],
            'timetable_entry_id' => ['required', 'integer', 'exists:timetable_entries,id'],
            'exception_date' => ['required', 'date'],
            'exception_type' => ['required', Rule::in(ExceptionType::values())],
            'replacement_day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'replacement_period_id' => ['nullable', 'integer', 'exists:timetable_template_periods,id'],
            'replacement_classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $version = TimetableVersion::query()->findOrFail((int) $validated['timetable_version_id']);
        $entry = TimetableEntry::query()->findOrFail((int) $validated['timetable_entry_id']);

        if ($version->status !== TimetableVersionStatus::Published) {
            return back()->withErrors(['timetable_version_id' => __('Temporary exceptions can only be attached to a Published timetable version.')]);
        }

        if ($entry->timetable_version_id !== $version->id) {
            return back()->withErrors(['timetable_entry_id' => __('Selected session does not belong to the chosen timetable version.')]);
        }

        if ($validated['exception_date'] < $version->effective_from->toDateString()
            || $validated['exception_date'] > $version->effective_to->toDateString()) {
            return back()->withErrors(['exception_date' => __('Exception date must fall within the published timetable effective date range.')]);
        }

        // Prevent overlapping active exception for same entry & date
        $duplicate = TimetableException::query()
            ->where('timetable_entry_id', $entry->id)
            ->whereDate('exception_date', $validated['exception_date'])
            ->where('status', 'active')
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['exception_date' => __('An active temporary exception already exists for this session on the selected date.')]);
        }

        $exception = TimetableException::query()->create([
            ...$validated,
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        TimetableChangeLog::query()->create([
            'timetable_version_id' => $version->id,
            'action' => 'exception_created',
            'actor_user_id' => $actor->id,
            'reason' => $validated['reason'],
            'diff_summary' => [
                'exception_id' => $exception->id,
                'exception_date' => $validated['exception_date'],
                'exception_type' => $validated['exception_type'],
            ],
        ]);

        return back()->with('success', __('Temporary timetable exception recorded without modifying the recurring weekly schedule.'));
    }

    public function cancelException(TimetableException $exception): RedirectResponse
    {
        $exception->update(['status' => 'cancelled']);

        return back()->with('success', __('Temporary timetable exception cancelled.'));
    }
}
