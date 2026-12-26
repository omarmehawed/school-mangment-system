<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\PriceListStatus;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\PriceListItem;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Support\Carbon;

final class PriceResolutionService
{
    /**
     * Resolves the applicable published price for a billable item given academic/student context.
     *
     * @param  array{
     *     academic_year_id: int,
     *     branch_id?: ?int,
     *     educational_stage_id?: ?int,
     *     grade_level_id?: ?int,
     *     study_system?: ?string,
     *     student_category_code?: ?string,
     *     effective_date?: ?string
     * }  $context
     * @return array{
     *     resolved: bool,
     *     conflict: bool,
     *     price: ?string,
     *     currency_code: string,
     *     price_list_item: ?PriceListItem,
     *     explanation: string,
     *     conflicts: list<array{price_list_item_id: int, price_list_id: int, price: string, specificity: int}>,
     *     snapshot: array<string, mixed>
     * }
     */
    public function resolve(int $billableItemId, array $context): array
    {
        $academicYearId = $context['academic_year_id'];
        $branchId = $context['branch_id'] ?? null;
        $stageId = $context['educational_stage_id'] ?? null;
        $gradeId = $context['grade_level_id'] ?? null;
        $studySystem = isset($context['study_system']) && $context['study_system'] !== '' ? $context['study_system'] : null;
        $studentCategory = isset($context['student_category_code']) && $context['student_category_code'] !== '' ? $context['student_category_code'] : null;
        $effectiveDate = isset($context['effective_date']) && $context['effective_date'] !== ''
            ? Carbon::parse($context['effective_date'])->toDateString()
            : now()->toDateString();

        $billableItem = BillableItem::query()->find($billableItemId);

        $candidates = PriceListItem::query()
            ->with('priceList')
            ->where('billable_item_id', $billableItemId)
            ->where('is_active', true)
            ->whereHas('priceList', static function ($query) use ($academicYearId, $effectiveDate): void {
                $query->where('academic_year_id', $academicYearId)
                    ->where('status', PriceListStatus::Published->value)
                    ->whereDate('effective_from', '<=', $effectiveDate)
                    ->where(static function ($q) use ($effectiveDate): void {
                        $q->whereNull('effective_to')
                            ->orWhereDate('effective_to', '>=', $effectiveDate);
                    });
            })
            ->where(static function ($query) use ($effectiveDate): void {
                $query->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $effectiveDate);
            })
            ->where(static function ($query) use ($effectiveDate): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $effectiveDate);
            })
            ->get();

        /** @var list<array{item: PriceListItem, specificity: int, reasons: list<string>}> $matched */
        $matched = [];

        foreach ($candidates as $item) {
            $list = $item->priceList;
            if ($list === null) {
                continue;
            }

            if ($list->branch_id !== null && $list->branch_id !== $branchId) {
                continue;
            }

            $itemStageId = $item->educational_stage_id ?? $list->educational_stage_id;
            if ($itemStageId !== null && $itemStageId !== $stageId) {
                continue;
            }

            $itemGradeId = $item->grade_level_id ?? $list->grade_level_id;
            if ($itemGradeId !== null && $itemGradeId !== $gradeId) {
                continue;
            }

            $itemStudySystem = $item->study_system_code ?? $list->study_system;
            if ($itemStudySystem !== null && $itemStudySystem !== '' && $itemStudySystem !== $studySystem) {
                continue;
            }

            if ($item->student_category_code !== null && $item->student_category_code !== '' && $item->student_category_code !== $studentCategory) {
                continue;
            }

            $specificity = 0;
            $reasons = ["price_list:{$list->code}"];

            if ($list->branch_id !== null) {
                $specificity += 10;
                $reasons[] = "branch:{$list->branch_id}";
            }
            if ($itemStageId !== null) {
                $specificity += 20;
                $reasons[] = "stage:{$itemStageId}";
            }
            if ($itemGradeId !== null) {
                $specificity += 40;
                $reasons[] = "grade:{$itemGradeId}";
            }
            if ($itemStudySystem !== null && $itemStudySystem !== '') {
                $specificity += 5;
                $reasons[] = "study_system:{$itemStudySystem}";
            }
            if ($item->student_category_code !== null && $item->student_category_code !== '') {
                $specificity += 8;
                $reasons[] = "student_category:{$item->student_category_code}";
            }

            $matched[] = [
                'item' => $item,
                'specificity' => $specificity,
                'reasons' => $reasons,
            ];
        }

        if ($matched === []) {
            return [
                'resolved' => false,
                'conflict' => false,
                'price' => null,
                'currency_code' => FinanceCurrency::defaultCode(),
                'price_list_item' => null,
                'explanation' => 'No active published price list rule matched the provided context.',
                'conflicts' => [],
                'snapshot' => [
                    'billable_item_id' => $billableItemId,
                    'billable_item_code' => $billableItem?->code,
                    'effective_date' => $effectiveDate,
                    'context' => $context,
                    'resolved' => false,
                ],
            ];
        }

        usort($matched, static fn (array $a, array $b): int => $b['specificity'] <=> $a['specificity']);
        $topSpecificity = $matched[0]['specificity'];
        $topMatches = array_values(array_filter(
            $matched,
            static fn (array $m): bool => $m['specificity'] === $topSpecificity
        ));

        if (count($topMatches) > 1) {
            $conflicts = array_map(static fn (array $m): array => [
                'price_list_item_id' => $m['item']->id,
                'price_list_id' => $m['item']->price_list_id,
                'price' => MoneyMath::normalize((string) $m['item']->price),
                'specificity' => $m['specificity'],
            ], $topMatches);

            $firstList = $topMatches[0]['item']->priceList;

            return [
                'resolved' => false,
                'conflict' => true,
                'price' => null,
                'currency_code' => $firstList !== null ? $firstList->currency_code : FinanceCurrency::defaultCode(),
                'price_list_item' => null,
                'explanation' => sprintf(
                    'Conflicting active price rules detected (%d rules at specificity %d).',
                    count($topMatches),
                    $topSpecificity
                ),
                'conflicts' => $conflicts,
                'snapshot' => [
                    'billable_item_id' => $billableItemId,
                    'effective_date' => $effectiveDate,
                    'conflict' => true,
                    'conflicts' => $conflicts,
                ],
            ];
        }

        $winner = $topMatches[0]['item'];
        $winnerList = $winner->priceList;
        $price = MoneyMath::normalize((string) $winner->price);
        $currency = $winnerList !== null ? $winnerList->currency_code : FinanceCurrency::defaultCode();
        $explanation = sprintf(
            'Matched %s (v%d) with specificity %d via [%s].',
            $winnerList !== null ? $winnerList->code : 'unknown',
            $winnerList !== null ? $winnerList->version : 1,
            $topSpecificity,
            implode(', ', $topMatches[0]['reasons'])
        );

        return [
            'resolved' => true,
            'conflict' => false,
            'price' => $price,
            'currency_code' => $currency,
            'price_list_item' => $winner,
            'explanation' => $explanation,
            'conflicts' => [],
            'snapshot' => [
                'resolved_at' => now()->toIso8601String(),
                'effective_date' => $effectiveDate,
                'billable_item_id' => $billableItemId,
                'billable_item_code' => $billableItem?->code,
                'price_list_id' => $winner->price_list_id,
                'price_list_code' => $winnerList?->code,
                'price_list_version' => $winnerList?->version,
                'price_list_item_id' => $winner->id,
                'price' => $price,
                'currency_code' => $currency,
                'specificity' => $topSpecificity,
                'explanation' => $explanation,
            ],
        ];
    }
}
