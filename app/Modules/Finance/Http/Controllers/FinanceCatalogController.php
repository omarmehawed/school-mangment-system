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

final class FinanceCatalogController extends Controller
{
    public function __construct(
        private readonly PriceResolutionService $priceResolution,
    ) {}

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:billable_categories,code'],
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'category_type' => ['sometimes', 'string', 'max:40'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        BillableCategory::query()->create($validated);

        return back()->with('success', 'Billable category created.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billable_category_id' => ['required', 'integer', 'exists:billable_categories,id'],
            'code' => ['required', 'string', 'max:80', 'unique:billable_items,code'],
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'description_en' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'billing_frequency' => ['sometimes', 'string', 'max:30'],
            'source_module' => ['nullable', 'string', 'max:50'],
            'is_mandatory' => ['sometimes', 'boolean'],
            'allow_installments' => ['sometimes', 'boolean'],
            'allow_discounts' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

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
            'code' => ['required', 'string', 'max:80', 'unique:price_lists,code'],
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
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

        PriceList::query()->create([
            ...$validated,
            'currency_code' => strtoupper($validated['currency_code'] ?? FinanceCurrency::defaultCode()),
            'status' => PriceListStatus::Draft,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Price list created.');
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
