<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use App\Models\User;
use App\Modules\Finance\Enums\ChargeStatus;
use App\Modules\Finance\Enums\DiscountStatus;
use App\Modules\Finance\Models\Charge;
use App\Modules\Finance\Models\ChargeDiscount;
use App\Modules\Finance\Models\StudentFinancialAccount;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Finance\Support\MoneyMath;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-3 & F-5 (Decision D3): Single authoritative discount & waiver service.
 *
 * Guarantees:
 * - Discounts start as PendingApproval unless actor has `finance.discounts.approve`
 *   AND calculated discount amount <= configured self-approval threshold.
 * - Charge final_amount / remaining_amount only change upon approval.
 * - Reducing a charge to 0.00 via discount/waiver sets status to Discounted/Waived, NEVER Paid.
 */
final class DiscountService
{
    public function __construct(
        private readonly FinanceBillingService $billingService,
    ) {}

    public function selfApprovalThreshold(): string
    {
        $settings = SchoolModuleSetting::query()
            ->where('module_key', 'finance')
            ->value('settings');

        if (is_array($settings) && isset($settings['discount_self_approve_limit'])) {
            return MoneyMath::normalize((string) $settings['discount_self_approve_limit']);
        }

        return '0.00';
    }

    public function requestCustomDiscount(
        Charge $charge,
        string $nameEn,
        string $nameAr,
        string $discountType,
        string $value,
        string $reason,
        User $actor,
        bool $isWaiver = false,
    ): ChargeDiscount {
        return DB::transaction(function () use ($charge, $nameEn, $nameAr, $discountType, $value, $reason, $actor, $isWaiver): ChargeDiscount {
            /** @var Charge $lockedCharge */
            $lockedCharge = Charge::query()->whereKey($charge->id)->lockForUpdate()->firstOrFail();

            $normalizedValue = MoneyMath::normalize($value);
            if (! MoneyMath::isPositive($normalizedValue)) {
                throw ValidationException::withMessages([
                    'value' => __('Discount value must be greater than zero.'),
                ]);
            }

            $base = (string) $lockedCharge->remaining_amount;
            $calculated = $discountType === 'percentage'
                ? MoneyMath::min($base, MoneyMath::percent((string) $lockedCharge->original_amount, $normalizedValue))
                : MoneyMath::min($base, $normalizedValue);

            if (! MoneyMath::isPositive($calculated)) {
                throw ValidationException::withMessages([
                    'value' => __('Calculated discount amount must be greater than zero.'),
                ]);
            }

            // Decision D3: Auto-approve ONLY when actor has finance.discounts.approve AND amount <= threshold.
            $threshold = $this->selfApprovalThreshold();
            $canAutoApprove = $actor->can('finance.discounts.approve')
                && MoneyMath::isPositive($threshold)
                && MoneyMath::cmp($calculated, $threshold) <= 0;

            $discount = ChargeDiscount::query()->create([
                'charge_id' => $lockedCharge->id,
                'discount_id' => null,
                'discount_name_en_snapshot' => trim($nameEn),
                'discount_name_ar_snapshot' => trim($nameAr),
                'discount_type_snapshot' => $discountType,
                'value_snapshot' => $normalizedValue,
                'calculated_amount' => $calculated,
                'status' => $canAutoApprove ? DiscountStatus::Approved : DiscountStatus::Pending,
                'reason' => trim($reason),
                'requested_by' => $actor->id,
                'approved_by' => $canAutoApprove ? $actor->id : null,
                'approved_at' => $canAutoApprove ? now() : null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if ($canAutoApprove) {
                $this->applyApprovedDiscountToCharge($lockedCharge, $calculated, $isWaiver);
            }

            return $discount;
        });
    }

    public function approve(ChargeDiscount $discount, User $approver, bool $allowSelfApprove = false, bool $isWaiver = false): ChargeDiscount
    {
        if (! $approver->can('finance.discounts.approve')) {
            abort(403, 'You do not have permission to approve discounts.');
        }

        if (! $allowSelfApprove && (int) $discount->requested_by === (int) $approver->id) {
            throw ValidationException::withMessages([
                'discount' => __('A discount request must be approved by a different authorized user.'),
            ]);
        }

        return DB::transaction(function () use ($discount, $approver, $isWaiver): ChargeDiscount {
            /** @var ChargeDiscount $lockedDiscount */
            $lockedDiscount = ChargeDiscount::query()->whereKey($discount->id)->lockForUpdate()->firstOrFail();

            if ($lockedDiscount->status !== DiscountStatus::Pending) {
                throw ValidationException::withMessages([
                    'discount' => __('Only pending discounts can be approved.'),
                ]);
            }

            /** @var Charge $lockedCharge */
            $lockedCharge = Charge::query()->whereKey($lockedDiscount->charge_id)->lockForUpdate()->firstOrFail();

            $applied = MoneyMath::min((string) $lockedCharge->remaining_amount, (string) $lockedDiscount->calculated_amount);

            $lockedDiscount->update([
                'calculated_amount' => $applied,
                'status' => DiscountStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'updated_by' => $approver->id,
            ]);

            $this->applyApprovedDiscountToCharge($lockedCharge, $applied, $isWaiver);

            return $lockedDiscount->fresh() ?? $lockedDiscount;
        });
    }

    public function reject(ChargeDiscount $discount, User $approver, ?string $reason = null): ChargeDiscount
    {
        if (! $approver->can('finance.discounts.approve')) {
            abort(403, 'You do not have permission to reject discounts.');
        }

        return DB::transaction(static function () use ($discount, $approver, $reason): ChargeDiscount {
            /** @var ChargeDiscount $locked */
            $locked = ChargeDiscount::query()->whereKey($discount->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== DiscountStatus::Pending) {
                throw ValidationException::withMessages([
                    'discount' => __('Only pending discounts can be rejected.'),
                ]);
            }

            $locked->update([
                'status' => DiscountStatus::Rejected,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : $locked->reason,
                'updated_by' => $approver->id,
            ]);

            return $locked->fresh() ?? $locked;
        });
    }

    private function applyApprovedDiscountToCharge(Charge $lockedCharge, string $amount, bool $isWaiver): void
    {
        if ($isWaiver) {
            $lockedCharge->waived_amount = MoneyMath::add((string) ($lockedCharge->waived_amount ?? '0.00'), $amount);
        } else {
            $lockedCharge->discount_amount = MoneyMath::add((string) $lockedCharge->discount_amount, $amount);
        }

        $totalReduction = MoneyMath::add(
            (string) $lockedCharge->discount_amount,
            (string) ($lockedCharge->waived_amount ?? '0.00')
        );
        $lockedCharge->final_amount = MoneyMath::max(
            '0.00',
            MoneyMath::add(
                MoneyMath::sub((string) $lockedCharge->original_amount, $totalReduction),
                (string) $lockedCharge->tax_amount
            )
        );
        $lockedCharge->remaining_amount = MoneyMath::max(
            '0.00',
            MoneyMath::sub((string) $lockedCharge->final_amount, (string) $lockedCharge->paid_amount)
        );

        // F-3: NEVER mark a 0-paid discounted/waived charge as Paid.
        if (MoneyMath::isZero((string) $lockedCharge->remaining_amount)) {
            if (MoneyMath::isPositive((string) $lockedCharge->paid_amount)) {
                $lockedCharge->status = ChargeStatus::Paid;
            } elseif ($isWaiver || MoneyMath::isPositive((string) ($lockedCharge->waived_amount ?? '0.00'))) {
                $lockedCharge->status = ChargeStatus::Waived;
            } else {
                $lockedCharge->status = ChargeStatus::Discounted;
            }
        }

        $lockedCharge->save();

        if ($lockedCharge->student_financial_account_id !== null) {
            $account = StudentFinancialAccount::query()->find($lockedCharge->student_financial_account_id);
            if ($account !== null) {
                $this->billingService->recalculateAccount($account);
            }
        }
    }
}
