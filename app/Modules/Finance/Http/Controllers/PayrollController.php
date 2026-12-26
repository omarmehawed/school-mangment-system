<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Finance\Models\PayrollItem;
use App\Modules\Finance\Models\PayrollRun;
use App\Modules\Finance\Services\PayrollService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Staff\Models\StaffProfile;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $payrollService,
    ) {}

    public function upsertProfile(Request $request, StaffProfile $staffProfile): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $staffProfile->branch_id);

        $validated = $request->validate([
            'base_salary' => ['required', 'numeric', 'min:0'],
            'housing_allowance' => ['nullable', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_allowances' => ['nullable', 'numeric', 'min:0'],
            'social_insurance_deduction' => ['nullable', 'numeric', 'min:0'],
            'tax_deduction' => ['nullable', 'numeric', 'min:0'],
            'default_payment_method' => ['required', 'in:cash,bank_transfer,cheque'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_number' => ['nullable', 'string', 'max:120'],
            'effective_from' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->payrollService->upsertSalaryProfile($staffProfile->id, $validated, $actor->id);

        return back()->with('success', __('Salary profile saved successfully.'));
    }

    public function generateRun(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'title' => ['nullable', 'string', 'max:150'],
        ]);

        $branchId = isset($validated['branch_id']) && is_numeric($validated['branch_id'])
            ? (int) $validated['branch_id']
            : (int) Branch::query()->orderByDesc('is_default')->value('id');

        FinanceBranchScope::assertBranchAccess($actor, $branchId);

        try {
            $this->payrollService->generateMonthlyRun(
                $branchId,
                (int) $validated['year'],
                (int) $validated['month'],
                $actor->id,
                $validated['title'] ?? null,
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['payroll' => $e->getMessage()]);
        }

        return back()->with('success', __('Monthly payroll run generated successfully.'));
    }

    public function adjustItem(Request $request, PayrollItem $item): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $item->run?->branch_id);

        $validated = $request->validate([
            'bonuses' => ['required', 'numeric', 'min:0'],
            'absence_deduction' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->payrollService->adjustItem(
                $item,
                (string) $validated['bonuses'],
                (string) $validated['absence_deduction'],
                $validated['notes'] ?? null,
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['payroll' => $e->getMessage()]);
        }

        return back()->with('success', __('Payroll item adjusted.'));
    }

    public function approveRun(Request $request, PayrollRun $run): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $run->branch_id);

        try {
            $this->payrollService->approveRun($run, $actor->id);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['payroll' => $e->getMessage()]);
        }

        return back()->with('success', __('Payroll run approved and ready for disbursement.'));
    }

    public function payItem(Request $request, PayrollItem $item): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $item->run?->branch_id);

        $validated = $request->validate([
            'payment_method' => ['nullable', 'in:cash,bank_transfer,cheque'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $this->payrollService->markItemPaid(
                $item,
                $actor->id,
                $validated['payment_method'] ?? null,
                $validated['payment_reference'] ?? null,
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['payroll' => $e->getMessage()]);
        }

        return back()->with('success', __('Salary marked as paid.'));
    }

    public function payAll(Request $request, PayrollRun $run): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $run->branch_id);

        $validated = $request->validate([
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $this->payrollService->payAllItems($run, $actor->id, $validated['payment_reference'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['payroll' => $e->getMessage()]);
        }

        return back()->with('success', __('All pending salaries in this run have been marked paid.'));
    }

    public function payslipPdf(Request $request, PayrollItem $item, ChromiumPdfService $pdfService): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $item->run?->branch_id);

        return $this->renderPayslipPdf($item, $pdfService);
    }

    public function runSummaryPdf(Request $request, PayrollRun $run, ChromiumPdfService $pdfService): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        FinanceBranchScope::assertBranchAccess($actor, $run->branch_id);

        $run->load(['branch', 'items.staffProfile', 'approver:id,name', 'payer:id,name']);
        $locale = app()->getLocale();
        $title = $locale === 'ar' ? "كشف مرتبات {$run->title}" : "Payroll Summary — {$run->title}";

        return $pdfService->downloadView(
            'pdf.finance.payroll-summary',
            [
                'locale' => $locale,
                'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
                'title' => $title,
                'run' => $run,
            ],
            "payroll-{$run->year}-{$run->month}.pdf",
            inline: true,
        );
    }

    /**
     * Staff & Teacher Self-Service: "My Payslips" (strictly scoped to logged-in user — zero IDOR).
     */
    public function myPayslips(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $staff = StaffProfile::query()->where('user_id', $user->id)->first();

        $payslips = $staff !== null
            ? PayrollItem::query()
                ->with('run')
                ->where('staff_profile_id', $staff->id)
                ->where('payment_status', 'paid')
                ->orderByDesc('paid_at')
                ->limit(24)
                ->get()
            : collect();

        return Inertia::render('staff/my-payslips', [
            'payslips' => $payslips,
            'staffName' => PayrollService::staffDisplayName($staff, app()->getLocale() === 'ar'),
        ]);
    }

    public function myPayslipPdf(Request $request, PayrollItem $item, ChromiumPdfService $pdfService): Response
    {
        /** @var User $user */
        $user = $request->user();
        $staff = StaffProfile::query()->where('user_id', $user->id)->first();

        // Strict IDOR protection: user can ONLY download their own paid payslip
        abort_if($staff === null || $item->staff_profile_id !== $staff->id || $item->payment_status !== 'paid', 403);

        return $this->renderPayslipPdf($item, $pdfService);
    }

    private function renderPayslipPdf(PayrollItem $item, ChromiumPdfService $pdfService): Response
    {
        $item->load(['run.branch', 'staffProfile', 'payer:id,name']);
        $locale = app()->getLocale();
        $title = $locale === 'ar' ? 'قسيمة راتب شهرية' : 'Monthly Salary Payslip';

        return $pdfService->downloadView(
            'pdf.finance.payslip',
            [
                'locale' => $locale,
                'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
                'title' => $title,
                'item' => $item,
                'staffName' => PayrollService::staffDisplayName($item->staffProfile, $locale === 'ar'),
            ],
            "payslip-{$item->id}.pdf",
            inline: true,
        );
    }
}
