<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamCommittee;
use App\Modules\Examinations\Models\ExamInvigilatorAssignment;
use App\Modules\Examinations\Models\ExamSeatAllocation;
use App\Modules\Examinations\Services\ExamAllocationService;
use App\Modules\Examinations\Services\ExamScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ExamCommitteeController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ExamAllocationService $allocationService,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'exam_period_id' => ['nullable', 'integer', 'exists:exam_periods,id'],
            'code' => ['required', 'string', 'max:60', 'unique:exam_committees,code'],
            'name_en' => ['required', 'string', 'max:180'],
            'name_ar' => ['required', 'string', 'max:180'],
            'type' => ['sometimes', 'string', 'max:40'],
            'status' => ['sometimes', 'string', 'max:20'],
        ]);

        abort_unless($this->scopeService->canAccessBranch($user, (int) $validated['branch_id']), 403);

        $this->allocationService->createCommittee($validated);

        return back()->with('success', 'Exam committee created.');
    }

    public function update(Request $request, ExamCommittee $committee): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessBranch($user, $committee->branch_id), 403);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'exam_period_id' => ['nullable', 'integer', 'exists:exam_periods,id'],
            'code' => ['required', 'string', 'max:60', Rule::unique('exam_committees', 'code')->ignore($committee->id)],
            'name_en' => ['required', 'string', 'max:180'],
            'name_ar' => ['required', 'string', 'max:180'],
            'type' => ['sometimes', 'string', 'max:40'],
            'status' => ['sometimes', 'string', 'max:20'],
        ]);

        $committee->update($validated);

        return back()->with('success', 'Exam committee updated.');
    }

    public function storeRoom(Request $request, ExamCommittee $committee): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessBranch($user, $committee->branch_id), 403);

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'exam_capacity' => ['required', 'integer', 'min:1'],
        ]);

        $classroom = Classroom::query()->findOrFail((int) $validated['classroom_id']);
        $this->allocationService->addCommitteeRoom($committee, $classroom, (int) $validated['exam_capacity']);

        return back()->with('success', 'Committee room saved.');
    }

    public function autoAllocate(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'committee_ids' => ['required', 'array', 'min:1'],
            'committee_ids.*' => ['integer', 'exists:exam_committees,id'],
            'seat_prefix' => ['nullable', 'string', 'max:12'],
        ]);

        $res = $this->allocationService->autoAllocateSeats(
            $exam,
            array_values(array_map('intval', $validated['committee_ids'])),
            $user,
            (string) ($validated['seat_prefix'] ?? 'EX'),
        );

        return back()->with('success', sprintf('Allocated %d seats (%d remaining unallocated).', $res['allocated'], $res['remaining_unallocated']));
    }

    public function manualAllocate(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'exam_committee_id' => ['required', 'integer', 'exists:exam_committees,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'seat_number' => ['nullable', 'string', 'max:40'],
        ]);

        $this->allocationService->manualAllocateSeat(
            $exam,
            (int) $validated['student_id'],
            (int) $validated['exam_committee_id'],
            (int) $validated['classroom_id'],
            $validated['seat_number'] ?? null,
            $user,
        );

        return back()->with('success', 'Seat allocated.');
    }

    public function reallocate(Request $request, ExamSeatAllocation $allocation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $allocation->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'to_committee_id' => ['required', 'integer', 'exists:exam_committees,id'],
            'to_classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'to_seat_number' => ['nullable', 'string', 'max:40'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->allocationService->reallocateSeat(
            $allocation,
            (int) $validated['to_committee_id'],
            (int) $validated['to_classroom_id'],
            $validated['to_seat_number'] ?? null,
            (string) $validated['reason'],
            $user,
        );

        return back()->with('success', 'Seat reallocated and logged.');
    }

    public function exportSeats(Request $request, Exam $exam): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        return $this->allocationService->exportSeatsXlsx($exam);
    }

    public function importSeats(Request $request, Exam $exam): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $result = $this->allocationService->importSeats($exam, $file, $user);

        return response()->json($result);
    }

    public function assignInvigilator(Request $request, Exam $exam): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'exam_committee_id' => ['required', 'integer', 'exists:exam_committees,id'],
            'staff_profile_id' => ['required', 'integer', 'exists:staff_profiles,id'],
            'role' => ['sometimes', Rule::in(['primary', 'assistant'])],
        ]);

        $this->allocationService->assignInvigilator(
            $exam,
            (int) $validated['exam_committee_id'],
            (int) $validated['staff_profile_id'],
            (string) ($validated['role'] ?? 'primary'),
        );

        return back()->with('success', 'Invigilator assigned.');
    }

    public function replaceInvigilator(Request $request, ExamInvigilatorAssignment $assignment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $assignment->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'replaced_by_staff_id' => ['required', 'integer', 'exists:staff_profiles,id'],
            'replacement_reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->allocationService->replaceInvigilator(
            $assignment,
            (int) $validated['replaced_by_staff_id'],
            (string) $validated['replacement_reason'],
        );

        return back()->with('success', 'Invigilator replaced.');
    }
}
