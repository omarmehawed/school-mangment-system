<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Enums\PriceListStatus;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\Finance\Models\BillableItem;
use App\Modules\Finance\Models\PriceList;
use App\Modules\Finance\Models\PriceListItem;
use App\Modules\Finance\Services\PriceResolutionService;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Finance\Support\FinanceCurrency;
use App\Modules\Finance\Support\MoneyMath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class FinanceCatalogController extends Controller
{
    public function __construct(
        private readonly PriceResolutionService $priceResolution,
    ) {}

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:60', 'unique:billable_categories,code'],
            'name_en' => ['nullable', 'string', 'max:255', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:255', 'required_without:name_en'],
            'category_type' => ['sometimes', 'string', 'max:40'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        $validated['name_en'] = $nameEn !== '' ? $nameEn : $nameAr;
        $validated['name_ar'] = $nameAr !== '' ? $nameAr : $nameEn;
        $validated['code'] = ! empty($validated['code'])
            ? strtoupper(trim((string) $validated['code']))
            : 'CAT-'.Str::upper(Str::random(6));

        BillableCategory::query()->create($validated);

        return back()->with('success', 'Billable category created.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billable_category_id' => ['required', 'integer', 'exists:billable_categories,id'],
            'code' => ['nullable', 'string', 'max:80', 'unique:billable_items,code'],
            'name_en' => ['nullable', 'string', 'max:255', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:255', 'required_without:name_en'],
            'description_en' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'billing_frequency' => ['sometimes', 'string', 'max:30'],
            'source_module' => ['nullable', 'string', 'max:50'],
            'is_mandatory' => ['sometimes', 'boolean'],
            'allow_installments' => ['sometimes', 'boolean'],
            'allow_discounts' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        $validated['name_en'] = $nameEn !== '' ? $nameEn : $nameAr;
        $validated['name_ar'] = $nameAr !== '' ? $nameAr : $nameEn;
        $validated['code'] = ! empty($validated['code'])
            ? strtoupper(trim((string) $validated['code']))
            : 'FEE-'.Str::upper(Str::random(6));

        BillableItem::query()->create($validated);

        return back()->with('success', 'Billable item created.');
    }

    public function storePriceList(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'educational_stage_id' => ['nullable', 'integer', 'exists:educational_stages,id'],
            'grade_level_id' => ['nullable', 'integer', 'exists:grade_levels,id'],
            'study_system' => ['nullable', 'string', 'max:60'],
            'code' => ['nullable', 'string', 'max:80', 'unique:price_lists,code'],
            'name_en' => ['nullable', 'string', 'max:255', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:255', 'required_without:name_en'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        FinanceBranchScope::assertBranchAccess($user, $branchId);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        $code = ! empty($validated['code'])
            ? strtoupper(trim((string) $validated['code']))
            : 'PL-'.now()->format('Y').'-'.Str::upper(Str::random(5));

        PriceList::query()->create([
            ...$validated,
            'code' => $code,
            'name_en' => $nameEn !== '' ? $nameEn : $nameAr,
            'name_ar' => $nameAr !== '' ? $nameAr : $nameEn,
            'currency_code' => strtoupper($validated['currency_code'] ?? FinanceCurrency::defaultCode()),
            'status' => PriceListStatus::Draft,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Price list created.');
    }

    /**
     * Saves per-grade prices for a BillableItem in an AcademicYear in one shot,
     * automatically creating/updating published PriceLists and PriceListItems.
     */
    public function saveGradeFeeMatrix(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'billable_item_id' => ['required', 'integer', 'exists:billable_items,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'grades.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        FinanceBranchScope::assertBranchAccess($user, $branchId);

        $academicYear = \App\Modules\SchoolSetup\Models\AcademicYear::query()->findOrFail((int) $validated['academic_year_id']);
        $billableItem = BillableItem::query()->findOrFail((int) $validated['billable_item_id']);
        $currency = FinanceCurrency::defaultCode();
        $savedCount = 0;

        DB::transaction(static function () use ($validated, $academicYear, $billableItem, $branchId, $currency, $user, &$savedCount): void {
            foreach ($validated['grades'] as $entry) {
                $rawPrice = $entry['price'] ?? null;
                if ($rawPrice === null || $rawPrice === '') {
                    continue;
                }

                $gradeLevelId = (int) $entry['grade_level_id'];
                $gradeLevel = \App\Modules\Academic\Models\GradeLevel::query()->findOrFail($gradeLevelId);

                $priceList = PriceList::query()
                    ->where('academic_year_id', $academicYear->id)
                    ->where('grade_level_id', $gradeLevelId)
                    ->when($branchId !== null, static fn ($q) => $q->where('branch_id', $branchId), static fn ($q) => $q->whereNull('branch_id'))
                    ->whereNull('study_system')
                    ->first();

                if ($priceList === null) {
                    $code = sprintf('PL-%d-G%d%s', $academicYear->id, $gradeLevelId, $branchId !== null ? "-B{$branchId}" : '');
                    if (PriceList::query()->where('code', $code)->exists()) {
                        $code .= '-'.Str::upper(Str::random(4));
                    }

                    $priceList = PriceList::query()->create([
                        'academic_year_id' => $academicYear->id,
                        'branch_id' => $branchId,
                        'educational_stage_id' => $gradeLevel->educational_stage_id,
                        'grade_level_id' => $gradeLevelId,
                        'code' => $code,
                        'name_en' => "{$gradeLevel->name_en} ({$academicYear->name_en})",
                        'name_ar' => "{$gradeLevel->name_ar} ({$academicYear->name_ar})",
                        'status' => PriceListStatus::Published,
                        'effective_from' => $academicYear->start_date?->toDateString() ?? now()->toDateString(),
                        'effective_to' => $academicYear->end_date?->toDateString(),
                        'currency_code' => $currency,
                        'created_by' => $user->id,
                        'published_by' => $user->id,
                        'published_at' => Carbon::now(),
                    ]);
                } elseif ($priceList->status !== PriceListStatus::Published) {
                    $priceList->update([
                        'status' => PriceListStatus::Published,
                        'published_by' => $user->id,
                        'published_at' => Carbon::now(),
                    ]);
                }

                PriceListItem::query()->updateOrCreate(
                    [
                        'price_list_id' => $priceList->id,
                        'billable_item_id' => $billableItem->id,
                        'student_category_code' => null,
                    ],
                    [
                        'price' => MoneyMath::normalize((string) $rawPrice),
                    ],
                );
                $savedCount++;
            }
        });

        return back()->with('success', __('Saved :count grade price(s) for :item.', [
            'count' => $savedCount,
            'item' => $billableItem->name_en,
        ]));
    }

    public function publishPriceList(Request $request, PriceList $priceList): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $priceList->branch_id);

        $priceList->status = PriceListStatus::Published;
        $priceList->published_by = $user->id;
        $priceList->published_at = Carbon::now();
        $priceList->save();

        return back()->with('success', 'Price list published.');
    }

    public function storePriceListItem(Request $request, PriceList $priceList): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }
        FinanceBranchScope::assertBranchAccess($user, $priceList->branch_id);
        $validated = $request->validate([
            'billable_item_id' => ['required', 'integer', 'exists:billable_items,id'],
            'educational_stage_id' => ['nullable', 'integer', 'exists:educational_stages,id'],
            'grade_level_id' => ['nullable', 'integer', 'exists:grade_levels,id'],
            'study_system_code' => ['nullable', 'string', 'max:60'],
            'student_category_code' => ['nullable', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        PriceListItem::query()->create([
            ...$validated,
            'price_list_id' => $priceList->id,
            'price' => MoneyMath::normalize((string) $validated['price']),
            'is_active' => true,
        ]);

        return back()->with('success', 'Price list item added.');
    }

    public function resolvePricePreview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'billable_item_id' => ['required', 'integer', 'exists:billable_items,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer'],
            'educational_stage_id' => ['nullable', 'integer'],
            'grade_level_id' => ['nullable', 'integer'],
            'study_system' => ['nullable', 'string'],
            'student_category_code' => ['nullable', 'string'],
            'effective_date' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        if ($branchId !== null) {
            FinanceBranchScope::assertBranchAccess($user, $branchId);
        }

        $result = $this->priceResolution->resolve((int) $validated['billable_item_id'], [
            'academic_year_id' => (int) $validated['academic_year_id'],
            'branch_id' => $branchId,
            'educational_stage_id' => isset($validated['educational_stage_id']) ? (int) $validated['educational_stage_id'] : null,
            'grade_level_id' => isset($validated['grade_level_id']) ? (int) $validated['grade_level_id'] : null,
            'study_system' => $validated['study_system'] ?? null,
            'student_category_code' => $validated['student_category_code'] ?? null,
            'effective_date' => $validated['effective_date'] ?? null,
        ]);

        return response()->json([
            'resolved' => $result['resolved'],
            'conflict' => $result['conflict'],
            'price' => $result['price'],
            'currency_code' => $result['currency_code'],
            'explanation' => $result['explanation'],
            'conflicts' => $result['conflicts'],
            'snapshot' => $result['snapshot'],
        ]);
    }
}
