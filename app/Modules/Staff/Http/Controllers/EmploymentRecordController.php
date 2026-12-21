<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Enums\AvailabilityType;
use App\Modules\Staff\Enums\EmploymentRecordStatus;
use App\Modules\Staff\Enums\VerificationStatus;
use App\Modules\Staff\Models\EmployeeBranchAssignment;
use App\Modules\Staff\Models\EmployeeCertification;
use App\Modules\Staff\Models\EmployeeQualification;
use App\Modules\Staff\Models\EmploymentRecord;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\TeacherAvailabilityRule;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\Staff\Models\TeacherSubjectSpecialization;
use App\Modules\Staff\Services\EmploymentHistoryService;
use App\Modules\Staff\Services\StaffAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class EmploymentRecordController extends Controller
{
    public function __construct(
        private readonly EmploymentHistoryService $history,
        private readonly StaffAuditService $audit,
    ) {}

    public function storeEmploymentRecord(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'job_position_id' => ['required', 'integer', 'exists:job_positions,id'],
            'employment_type_id' => ['required', 'integer', 'exists:employment_types,id'],
            'school_department_id' => ['nullable', 'integer', 'exists:school_departments,id'],
            'reporting_to_staff_id' => ['nullable', 'integer', 'exists:staff_profiles,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date'],
            'probation_start_date' => ['nullable', 'date'],
            'probation_end_date' => ['nullable', 'date'],
            'employment_status' => ['required', Rule::in(EmploymentRecordStatus::values())],
            'termination_reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->history->createEmploymentRecord($staff, [
            'job_position_id' => (int) $validated['job_position_id'],
            'employment_type_id' => (int) $validated['employment_type_id'],
            'school_department_id' => isset($validated['school_department_id']) ? (int) $validated['school_department_id'] : null,
            'reporting_to_staff_id' => isset($validated['reporting_to_staff_id']) ? (int) $validated['reporting_to_staff_id'] : null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? null,
            'probation_start_date' => $validated['probation_start_date'] ?? null,
            'probation_end_date' => $validated['probation_end_date'] ?? null,
            'employment_status' => $validated['employment_status'],
            'termination_reason' => $validated['termination_reason'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ], $actor);

        return back()->with('success', __('Employment record created successfully.'));
    }

    public function transitionEmploymentRecord(Request $request, EmploymentRecord $employmentRecord): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $employmentRecord->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'employment_status' => ['required', Rule::in(EmploymentRecordStatus::values())],
            'end_date' => ['nullable', 'date'],
            'termination_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->history->transitionEmploymentRecord(
            $employmentRecord,
            EmploymentRecordStatus::from($validated['employment_status']),
            $validated['end_date'] ?? null,
            $validated['termination_reason'] ?? null,
            $actor,
        );

        return back()->with('success', __('Employment record status updated.'));
    }

    public function storeBranchAssignment(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'employment_record_id' => ['nullable', 'integer', 'exists:employment_records,id'],
            'is_primary' => ['boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->history->createBranchAssignment($staff, [
            'branch_id' => (int) $validated['branch_id'],
            'employment_record_id' => isset($validated['employment_record_id']) ? (int) $validated['employment_record_id'] : null,
            'is_primary' => (bool) ($validated['is_primary'] ?? false),
            'effective_from' => $validated['effective_from'],
            'effective_to' => $validated['effective_to'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ], $actor);

        return back()->with('success', __('Branch assignment created successfully.'));
    }

    public function endBranchAssignment(Request $request, EmployeeBranchAssignment $assignment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $assignment->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $assignment->update([
            'status' => 'ended',
            'effective_to' => $assignment->effective_to ?? now()->toDateString(),
        ]);

        $this->audit->log($staff, 'branch_assignment_ended', "Ended branch assignment #{$assignment->id}", $actor);

        return back()->with('success', __('Branch assignment ended.'));
    }

    public function storeSpecialization(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'grade_level_id' => ['nullable', 'integer', 'exists:grade_levels,id'],
            'educational_stage_id' => ['nullable', 'integer', 'exists:educational_stages,id'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'proficiency_level' => ['nullable', 'string', 'max:32'],
            'is_primary' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $teacher = TeacherProfile::query()->firstOrCreate(['staff_profile_id' => $staff->id]);

        $this->history->addTeacherSpecialization($teacher, [
            'subject_id' => (int) $validated['subject_id'],
            'grade_level_id' => isset($validated['grade_level_id']) ? (int) $validated['grade_level_id'] : null,
            'educational_stage_id' => isset($validated['educational_stage_id']) ? (int) $validated['educational_stage_id'] : null,
            'experience_years' => isset($validated['experience_years']) ? (int) $validated['experience_years'] : null,
            'proficiency_level' => $validated['proficiency_level'] ?? null,
            'is_primary' => (bool) ($validated['is_primary'] ?? false),
            'notes' => $validated['notes'] ?? null,
        ], $actor);

        return back()->with('success', __('Teacher specialization added successfully.'));
    }

    public function destroySpecialization(Request $request, TeacherSubjectSpecialization $specialization): RedirectResponse
    {
        /** @var TeacherProfile $teacher */
        $teacher = $specialization->teacherProfile()->firstOrFail();
        /** @var StaffProfile $staff */
        $staff = $teacher->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $specialization->delete();

        return back()->with('success', __('Teacher specialization removed.'));
    }

    public function storeQualification(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'qualification_name' => ['required', 'string', 'max:191'],
            'qualification_type' => ['required', 'string', 'max:64'],
            'institution_name' => ['required', 'string', 'max:191'],
            'field_of_study' => ['nullable', 'string', 'max:191'],
            'country' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'graduation_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'grade_or_result' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $staff->employeeQualifications()->create([
            ...$validated,
            'verification_status' => VerificationStatus::Pending,
        ]);

        $this->audit->log($staff, 'qualification_added', "Added qualification: {$validated['qualification_name']}", $actor);

        return back()->with('success', __('Qualification added successfully.'));
    }

    public function verifyQualification(Request $request, EmployeeQualification $qualification): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $qualification->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(VerificationStatus::values())],
        ]);

        $status = VerificationStatus::from($validated['verification_status']);
        $qualification->update([
            'verification_status' => $status,
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        $this->audit->log($staff, 'qualification_verified', "Qualification #{$qualification->id} marked {$status->value}", $actor);

        return back()->with('success', __('Qualification verification updated.'));
    }

    public function storeExperience(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:191'],
            'job_title' => ['required', 'string', 'max:150'],
            'employment_type' => ['nullable', 'string', 'max:64'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['boolean'],
            'description' => ['nullable', 'string', 'max:2000'],
            'responsibilities' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $staff->employeeExperiences()->create([
            ...$validated,
            'is_current' => (bool) ($validated['is_current'] ?? false),
        ]);

        $this->audit->log($staff, 'experience_added', "Added prior experience at {$validated['organization_name']}", $actor);

        return back()->with('success', __('Work experience added successfully.'));
    }

    public function storeCertification(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'certificate_name' => ['required', 'string', 'max:191'],
            'issuing_organization' => ['required', 'string', 'max:191'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'related_document_id' => ['nullable', 'integer', 'exists:staff_documents,id'],
        ]);

        $staff->employeeCertifications()->create([
            ...$validated,
            'verification_status' => VerificationStatus::Pending,
        ]);

        $this->audit->log($staff, 'certification_added', "Added certification: {$validated['certificate_name']}", $actor);

        return back()->with('success', __('Certification added successfully.'));
    }

    public function verifyCertification(Request $request, EmployeeCertification $certification): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $certification->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(VerificationStatus::values())],
        ]);

        $status = VerificationStatus::from($validated['verification_status']);
        $certification->update(['verification_status' => $status]);

        $this->audit->log($staff, 'certification_verified', "Certification #{$certification->id} marked {$status->value}", $actor);

        return back()->with('success', __('Certification verification updated.'));
    }

    public function storeAvailability(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'availability_type' => ['required', Rule::in(AvailabilityType::values())],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $teacher = TeacherProfile::query()->firstOrCreate(['staff_profile_id' => $staff->id]);

        $this->history->addAvailabilityRule($teacher, [
            'day_of_week' => (int) $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'availability_type' => $validated['availability_type'],
            'effective_from' => $validated['effective_from'] ?? null,
            'effective_to' => $validated['effective_to'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ], $actor);

        return back()->with('success', __('Teacher availability rule added successfully.'));
    }

    public function destroyAvailability(Request $request, TeacherAvailabilityRule $availabilityRule): RedirectResponse
    {
        /** @var TeacherProfile $teacher */
        $teacher = $availabilityRule->teacherProfile()->firstOrFail();
        /** @var StaffProfile $staff */
        $staff = $teacher->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $availabilityRule->delete();

        return back()->with('success', __('Teacher availability rule removed.'));
    }
}
