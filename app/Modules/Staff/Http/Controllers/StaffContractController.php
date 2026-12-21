<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Enums\ContractStatus;
use App\Modules\Staff\Enums\ContractType;
use App\Modules\Staff\Models\StaffContract;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Services\StaffAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class StaffContractController extends Controller
{
    public function __construct(
        private readonly StaffAuditService $audit,
    ) {}

    public function store(Request $request, StaffProfile $staff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('view', $staff);

        $validated = $request->validate([
            'contract_number' => ['required', 'string', 'max:64', 'unique:staff_contracts,contract_number'],
            'contract_type' => ['required', Rule::in(ContractType::values())],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(ContractStatus::values())],
            'probation_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'working_hours_per_week' => ['nullable', 'integer', 'min:1', 'max:80'],
            'terms_notes' => ['nullable', 'string', 'max:2000'],
            'renewal_of_contract_id' => ['nullable', 'integer', 'exists:staff_contracts,id'],
        ]);

        if ($validated['status'] === ContractStatus::Active->value) {
            $hasActive = StaffContract::query()
                ->where('staff_profile_id', $staff->id)
                ->where('status', ContractStatus::Active->value)
                ->exists();

            if ($hasActive && empty($validated['renewal_of_contract_id'])) {
                throw ValidationException::withMessages([
                    'status' => __('This staff member already has an active contract. Terminate or renew the existing contract first.'),
                ]);
            }
        }

        DB::transaction(function () use ($validated, $staff, $actor): void {
            if ($validated['status'] === ContractStatus::Active->value && ! empty($validated['renewal_of_contract_id'])) {
                StaffContract::query()
                    ->where('id', (int) $validated['renewal_of_contract_id'])
                    ->where('staff_profile_id', $staff->id)
                    ->update(['status' => ContractStatus::Expired]);
            }

            $contract = StaffContract::query()->create([
                ...$validated,
                'staff_profile_id' => $staff->id,
                'created_by' => $actor->id,
            ]);

            $this->audit->log($staff, 'contract_created', "Created contract {$contract->contract_number}", $actor, [
                'contract_id' => $contract->id,
                'contract_type' => $contract->contract_type->value,
            ]);
        });

        return back()->with('success', __('Staff contract saved successfully.'));
    }

    public function terminate(Request $request, StaffContract $contract): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var StaffProfile $staff */
        $staff = $contract->staffProfile()->firstOrFail();
        $this->authorize('view', $staff);

        $contract->update([
            'status' => ContractStatus::Terminated,
            'end_date' => now()->toDateString(),
        ]);

        $this->audit->log($staff, 'contract_terminated', "Terminated contract {$contract->contract_number}", $actor, [
            'contract_id' => $contract->id,
        ]);

        return back()->with('success', __('Staff contract terminated.'));
    }
}
