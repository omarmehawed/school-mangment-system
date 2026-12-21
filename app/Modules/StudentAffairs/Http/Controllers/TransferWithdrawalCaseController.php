<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\StudentAffairs\Models\StudentTransferCase;
use App\Modules\StudentAffairs\Models\StudentWithdrawalCase;
use App\Modules\StudentAffairs\Models\StudentWithdrawalClearanceItem;
use App\Modules\StudentAffairs\Services\StudentAffairsService;
use App\Modules\Students\Enums\MovementType;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class TransferWithdrawalCaseController extends Controller
{
    public function __construct(
        private readonly StudentAffairsService $affairs,
    ) {}

    public function indexTransfers(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $cases = StudentTransferCase::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'enrollment.branch:id,name_en,name_ar',
                'enrollment.schoolClass:id,name_en,name_ar',
                'destinationBranch:id,name_en,name_ar',
                'destinationClass:id,name_en,name_ar',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/transfer-cases', [
            'cases' => $cases,
            'enrollments' => StudentEnrollment::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar', 'branch:id,name_en,name_ar'])
                ->where('enrollment_status', 'active')
                ->orderByDesc('id')
                ->limit(200)
                ->get(),
            'branches' => Branch::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'classes' => SchoolClass::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'branch_id', 'grade_level_id', 'name_en', 'name_ar', 'code']),
        ]);
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_enrollment_id' => ['required', 'integer', 'exists:student_enrollments,id'],
            'transfer_type' => ['required', Rule::in(MovementType::values())],
            'destination_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'destination_school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        /** @var StudentEnrollment $enrollment */
        $enrollment = StudentEnrollment::query()->findOrFail((int) $validated['student_enrollment_id']);

        StudentTransferCase::query()->create([
            'case_number' => $this->affairs->nextTransferCaseNumber(),
            'student_id' => $enrollment->student_id,
            'student_enrollment_id' => $enrollment->id,
            'transfer_type' => $validated['transfer_type'],
            'requested_by' => $actor->id,
            'requested_at' => now(),
            'reason' => $validated['reason'],
            'destination_branch_id' => isset($validated['destination_branch_id']) ? (int) $validated['destination_branch_id'] : null,
            'destination_school_class_id' => isset($validated['destination_school_class_id']) ? (int) $validated['destination_school_class_id'] : null,
            'administrative_status' => 'open',
        ]);

        return back()->with('success', __('Transfer administration case opened.'));
    }

    public function executeTransfer(Request $request, StudentTransferCase $transferCase): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->affairs->approveAndExecuteTransferCase($transferCase, $actor);

        return back()->with('success', __('Transfer case approved and executed via Phase 08 EnrollmentService.'));
    }

    public function indexWithdrawals(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $cases = StudentWithdrawalCase::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar,status',
                'enrollment.academicYear:id,name_en,name_ar',
                'clearanceItems',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/withdrawal-cases', [
            'cases' => $cases,
            'enrollments' => StudentEnrollment::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->with(['student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar'])
                ->where('enrollment_status', 'active')
                ->orderByDesc('id')
                ->limit(200)
                ->get(),
        ]);
    }

    public function storeWithdrawal(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_enrollment_id' => ['required', 'integer', 'exists:student_enrollments,id'],
            'effective_withdrawal_date' => ['nullable', 'date'],
            'withdrawal_reason' => ['required', 'string', 'min:3', 'max:1000'],
            'destination_school' => ['nullable', 'string', 'max:191'],
        ]);

        /** @var StudentEnrollment $enrollment */
        $enrollment = StudentEnrollment::query()->findOrFail((int) $validated['student_enrollment_id']);

        DB::transaction(function () use ($enrollment, $validated, $actor): void {
            $case = StudentWithdrawalCase::query()->create([
                'case_number' => $this->affairs->nextWithdrawalCaseNumber(),
                'student_id' => $enrollment->student_id,
                'student_enrollment_id' => $enrollment->id,
                'requested_by' => $actor->id,
                'request_date' => now()->toDateString(),
                'effective_withdrawal_date' => $validated['effective_withdrawal_date'] ?? now()->toDateString(),
                'withdrawal_reason' => $validated['withdrawal_reason'],
                'destination_school' => $validated['destination_school'] ?? null,
                'administrative_status' => 'clearance_in_progress',
            ]);

            foreach (['student_affairs', 'library', 'finance', 'transportation'] as $type) {
                $case->clearanceItems()->create([
                    'clearance_type' => $type,
                    'status' => 'pending',
                ]);
            }
        });

        return back()->with('success', __('Withdrawal case opened with clearance checklist.'));
    }

    public function updateClearance(Request $request, StudentWithdrawalClearanceItem $clearanceItem): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'cleared', 'waived', 'blocked'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clearanceItem->update([
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? $clearanceItem->notes,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', __('Clearance item updated.'));
    }

    public function completeWithdrawal(Request $request, StudentWithdrawalCase $withdrawalCase): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->affairs->completeWithdrawalCase($withdrawalCase, $actor);

        return back()->with('success', __('Withdrawal completed and Phase 08 student/enrollment status updated.'));
    }
}
