<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Finance\Models\SchoolOtherFee;
use App\Modules\Finance\Services\ThreePillarFinanceService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ThreePillarFinanceController extends Controller
{
    public function __construct(
        private readonly ThreePillarFinanceService $service,
    ) {}

    public function setTuitionFees(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'target_scope' => ['required', 'string', 'in:all_grades,specific_grades,specific_students'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'custom_amount' => ['nullable', 'numeric', 'min:0'],
            'grade_prices' => ['nullable', 'array'],
            'grade_prices.*.grade_level_id' => ['required_with:grade_prices', 'integer'],
            'grade_prices.*.price' => ['nullable', 'numeric', 'min:0'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $res = $this->service->setTuitionFees($validated, $user->id);

        return back()->with('success', __('Tuition fees saved: :billed billed, :skipped already billed.', [
            'billed' => $res['billed_count'],
            'skipped' => $res['skipped_count'],
        ]));
    }

    public function createInstallments(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'stages' => ['required', 'array', 'min:2', 'max:24'],
            'stages.*.label' => ['nullable', 'string', 'max:120'],
            'stages.*.amount' => ['required', 'numeric', 'gt:0'],
            'stages.*.due_date' => ['required', 'date'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $count = $this->service->createFlexibleInstallments($validated, $user->id);

        return back()->with('success', __('Created flexible installment plan for :count student(s).', ['count' => $count]));
    }

    public function storeOtherFee(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'name_en' => ['nullable', 'string', 'max:255', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:255', 'required_without:name_en'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'obligation_type' => ['required', 'string', 'in:mandatory,optional'],
            'expires_at' => ['nullable', 'date', 'required_if:obligation_type,optional'],
            'target_scope' => ['required', 'string', 'in:all_grades,specific_grades,specific_students'],
            'target_ids' => ['nullable', 'array'],
            'target_ids.*' => ['integer'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $this->service->saveOtherFee($validated, $user->id);

        return back()->with('success', __('Other fee created successfully.'));
    }

    public function updateOtherFee(Request $request, SchoolOtherFee $otherFee): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'name_en' => ['nullable', 'string', 'max:255', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:255', 'required_without:name_en'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'obligation_type' => ['required', 'string', 'in:mandatory,optional'],
            'expires_at' => ['nullable', 'date', 'required_if:obligation_type,optional'],
            'target_scope' => ['required', 'string', 'in:all_grades,specific_grades,specific_students'],
            'target_ids' => ['nullable', 'array'],
            'target_ids.*' => ['integer'],
            'payment_gateway_id' => ['nullable', 'integer', 'exists:payment_gateways,id'],
            'allowed_online_methods' => ['nullable', 'string', 'in:card_only,wallet_only,both'],
        ]);

        $this->service->saveOtherFee($validated, $user->id, $otherFee);

        return back()->with('success', __('Other fee updated successfully.'));
    }

    public function destroyOtherFee(Request $request, SchoolOtherFee $otherFee): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->service->deleteOtherFee($otherFee, $user->id);

        return back()->with('success', __('Other fee deleted.'));
    }

    public function applyQuickDiscount(Request $request, Student $student): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'discount_type' => ['required', 'string', 'in:fixed,percentage'],
            'value' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->applyQuickTuitionDiscount($student, $validated, $user->id);

        return back()->with('success', __('Tuition discount applied and balance recalculated.'));
    }
}
