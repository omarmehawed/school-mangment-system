<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\StudentAffairs\Enums\CaseStatus;
use App\Modules\StudentAffairs\Enums\NoteVisibility;
use App\Modules\StudentAffairs\Models\StudentAffairsCase;
use App\Modules\StudentAffairs\Models\StudentAffairsCaseType;
use App\Modules\StudentAffairs\Models\StudentAffairsNote;
use App\Modules\StudentAffairs\Services\StudentAffairsService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StudentAffairsCaseController extends Controller
{
    public function __construct(
        private readonly StudentAffairsService $affairs,
    ) {}

    public function indexCases(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $cases = StudentAffairsCase::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'caseType:id,name_en,name_ar,code',
                'assignedStaff:id,employee_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'updates',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/cases', [
            'cases' => $cases,
            'caseTypes' => StudentAffairsCaseType::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'staffList' => StaffProfile::query()->where('status', 'active')->orderBy('first_name_en')->limit(200)->get(['id', 'employee_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'statuses' => CaseStatus::values(),
        ]);
    }

    public function storeCase(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'case_type_id' => ['required', 'integer', 'exists:student_affairs_case_types,id'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'assigned_to_staff_id' => ['nullable', 'integer', 'exists:staff_profiles,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        $case = StudentAffairsCase::query()->create([
            ...$validated,
            'case_number' => $this->affairs->nextCaseNumber(),
            'opened_by' => $actor->id,
            'opened_at' => now(),
            'status' => CaseStatus::Open,
        ]);

        $case->updates()->create([
            'old_status' => null,
            'new_status' => CaseStatus::Open->value,
            'note' => 'Case opened',
            'created_by' => $actor->id,
        ]);

        return back()->with('success', __('Student affairs case opened successfully.'));
    }

    public function transitionCase(Request $request, StudentAffairsCase $affairsCase): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'status' => ['required', Rule::in(CaseStatus::values())],
            'note' => ['required', 'string', 'min:3', 'max:2000'],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = CaseStatus::from($validated['status']);
        if (! $affairsCase->status->canTransitionTo($target)) {
            return back()->withErrors(['status' => __('Invalid case status transition.')]);
        }

        $old = $affairsCase->status->value;
        $updates = ['status' => $target];
        if (! empty($validated['resolution'])) {
            $updates['resolution'] = $validated['resolution'];
        }
        if ($target === CaseStatus::Closed) {
            $updates['closed_by'] = $actor->id;
            $updates['closed_at'] = now();
        }

        $affairsCase->update($updates);
        $affairsCase->updates()->create([
            'old_status' => $old,
            'new_status' => $target->value,
            'note' => $validated['note'],
            'created_by' => $actor->id,
        ]);

        return back()->with('success', __('Case status updated successfully.'));
    }

    public function indexNotes(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');
        $canViewRestricted = $actor->can('student_affairs.records.view_restricted');

        $notes = StudentAffairsNote::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->whereNull('archived_at')
            ->when(! $canViewRestricted, static fn ($q) => $q->where('visibility_level', NoteVisibility::GeneralInternal->value))
            ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar', 'author:id,name'])
            ->orderByDesc('record_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/notes', [
            'notes' => $notes,
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'visibilityLevels' => NoteVisibility::values(),
            'canViewRestricted' => $canViewRestricted,
        ]);
    }

    public function storeNote(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'record_type' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:3000'],
            'record_date' => ['required', 'date'],
            'visibility_level' => ['required', Rule::in(NoteVisibility::values())],
        ]);

        StudentAffairsNote::query()->create([
            ...$validated,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return back()->with('success', __('Student affairs record saved successfully.'));
    }

    public function archiveNote(StudentAffairsNote $note): RedirectResponse
    {
        $note->update(['archived_at' => now()]);

        return back()->with('success', __('Student affairs record archived.'));
    }
}
