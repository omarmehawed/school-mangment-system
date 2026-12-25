<?php

declare(strict_types=1);

namespace App\Modules\Timetable\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Timetable\Enums\ChangeRequestStatus;
use App\Modules\Timetable\Enums\ExceptionType;
use App\Modules\Timetable\Models\TimetableChangeLog;
use App\Modules\Timetable\Models\TimetableChangeRequest;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableException;
use App\Modules\Timetable\Models\TimetableTemplatePeriod;
use App\Modules\Timetable\Models\TimetableVersion;
use App\Modules\Timetable\Services\DepartmentOwnershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TimetableHistoryController extends Controller
{
    public function __construct(
        private readonly DepartmentOwnershipService $ownership,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSupervisory = $user ? $this->ownership->isSupervisoryAdmin($user) : false;
        $managedDeptIds = $user ? $this->ownership->managedDepartmentIds($user) : [];

        $versions = TimetableVersion::query()
            ->orderByDesc('id')
            ->get(['id', 'name_en', 'name_ar', 'version_number', 'status', 'branch_id', 'timetable_template_id']);

        $selectedVersionId = $request->integer('version_id') ?: ($versions->first()?->id ?? 0);
        $selectedVersion = $versions->firstWhere('id', $selectedVersionId);

        $changeLogs = TimetableChangeLog::query()
            ->with(['actor:id,name', 'version:id,name_en,name_ar,version_number'])
            ->when($selectedVersionId > 0, fn ($q) => $q->where('timetable_version_id', $selectedVersionId))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $changeRequests = TimetableChangeRequest::query()
            ->with([
                'requester:id,name',
                'resolver:id,name',
                'requestingDepartment:id,name_en,name_ar',
                'targetDepartment:id,name_en,name_ar',
                'entry.schoolClass.gradeLevel',
                'entry.subject',
                'entry.period',
                'suggestedPeriod',
            ])
            ->when($selectedVersionId > 0, fn ($q) => $q->where('timetable_version_id', $selectedVersionId))
            ->orderByDesc('id')
            ->get();

        $exceptions = TimetableException::query()
            ->with([
                'entry.schoolClass.gradeLevel',
                'entry.subject',
                'entry.period',
                'replacementClassroom:id,name,code',
                'replacementPeriod:id,period_name_en,period_name_ar,start_time,end_time',
                'creator:id,name',
                'approver:id,name',
            ])
            ->when($selectedVersionId > 0, fn ($q) => $q->where('timetable_version_id', $selectedVersionId))
            ->orderByDesc('exception_date')
            ->limit(100)
            ->get();

        $entries = $selectedVersion
            ? TimetableEntry::query()
                ->with(['schoolClass:id,name_en,name_ar', 'subject:id,name_en,name_ar', 'period:id,period_name_en,period_name_ar,start_time,end_time'])
                ->where('timetable_version_id', $selectedVersion->id)
                ->limit(250)
                ->get()
            : collect();

        $classrooms = $selectedVersion
            ? Classroom::query()->where('branch_id', $selectedVersion->branch_id)->where('status', 'active')->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        $periods = $selectedVersion
            ? TimetableTemplatePeriod::query()->where('timetable_template_id', $selectedVersion->timetable_template_id)->where('status', 'active')->orderBy('display_order')->get(['id', 'period_name_en', 'period_name_ar', 'start_time', 'end_time'])
            : collect();

        return Inertia::render('timetable/history', [
            'versions' => $versions,
            'selectedVersionId' => $selectedVersionId ?: null,
            'changeLogs' => $changeLogs,
            'changeRequests' => $changeRequests,
            'exceptions' => $exceptions,
            'entries' => $entries,
            'classrooms' => $classrooms,
            'periods' => $periods,
            'exceptionTypes' => array_map(static fn (ExceptionType $e): string => $e->value, ExceptionType::cases()),
            'ownership' => [
                'is_supervisory' => $isSupervisory,
                'managed_department_ids' => $managedDeptIds,
            ],
        ]);
    }

    public function resolveChangeRequest(Request $request, TimetableChangeRequest $changeRequest): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $this->ownership->canManageDepartment($user, $changeRequest->target_department_id)) {
            abort(403, 'Only the owning department head or supervisory administrator can resolve this request.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([ChangeRequestStatus::Approved->value, ChangeRequestStatus::Rejected->value, ChangeRequestStatus::Countered->value])],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
            'release_entry' => ['boolean'],
        ]);

        DB::transaction(function () use ($changeRequest, $validated, $user): void {
            $before = $changeRequest->toArray();
            $changeRequest->update([
                'status' => ChangeRequestStatus::from($validated['status']),
                'resolved_by' => $user->id,
                'resolution_note' => $validated['resolution_note'] ?? null,
                'resolved_at' => now(),
            ]);

            $after = $changeRequest->fresh()?->toArray();
            $versionId = $changeRequest->timetable_version_id;
            $entry = $changeRequest->entry;
            $shouldRelease = $validated['status'] === ChangeRequestStatus::Approved->value
                && ($validated['release_entry'] ?? false)
                && $entry !== null
                && $entry->version?->isEditable();

            TimetableChangeLog::record(
                'change_request.'.$validated['status'],
                $versionId,
                $shouldRelease ? null : $changeRequest->timetable_entry_id,
                $user->id,
                $before,
                $after,
                $validated['resolution_note'] ?? null,
            );

            if ($shouldRelease && $entry !== null) {
                $entryBefore = $entry->toArray();
                $entry->delete();
                TimetableChangeLog::record('entry.released_via_request', $versionId, null, $user->id, $entryBefore, null, $validated['resolution_note'] ?? null);
            }
        });

        return back()->with('success', 'Schedule change request updated.');
    }

    public function storeException(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'timetable_version_id' => ['required', 'integer', 'exists:timetable_versions,id'],
            'timetable_entry_id' => ['required', 'integer', 'exists:timetable_entries,id'],
            'exception_date' => ['required', 'date'],
            'exception_type' => ['required', Rule::enum(ExceptionType::class)],
            'replacement_classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'replacement_period_id' => ['nullable', 'integer', 'exists:timetable_template_periods,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $exception = TimetableException::query()->create(array_merge($validated, [
            'status' => 'pending',
            'created_by' => $request->user()?->id,
        ]));

        TimetableChangeLog::record('exception.created', $exception->timetable_version_id, $exception->timetable_entry_id, $request->user()?->id, null, $exception->toArray(), $validated['reason']);

        return back()->with('success', 'Temporary schedule exception recorded.');
    }

    public function updateExceptionStatus(Request $request, TimetableException $exception): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'cancelled'])],
        ]);

        $before = $exception->toArray();
        $exception->update([
            'status' => $validated['status'],
            'approved_by' => $request->user()?->id,
            'approved_at' => $validated['status'] === 'approved' ? now() : $exception->approved_at,
        ]);

        TimetableChangeLog::record('exception.'.$validated['status'], $exception->timetable_version_id, $exception->timetable_entry_id, $request->user()?->id, $before, $exception->fresh()->toArray());

        return back()->with('success', 'Temporary exception status updated.');
    }
}
