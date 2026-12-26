<?php

declare(strict_types=1);

namespace App\Modules\Core\Services;

use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Finance\Models\BillableCategory;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized Tier-M reference data cache (Redis in production, configured store in tests).
 *
 * STRICT RULES:
 * - Caches ONLY low-change, high-frequency school reference data (school profile/branding,
 *   enabled modules, active branches, grade levels, subjects, billable categories).
 * - NEVER caches financial balances, invoices, payments, exam attempts, or suspension state.
 * - Automatically invalidated on every model saved/deleted event (registered in AppServiceProvider).
 * - Warm hits execute ZERO SQL queries (Schema::hasTable is evaluated only on cache miss).
 */
final class ReferenceDataCacheService
{
    public const KEY_SCHOOL_CONTEXT = 'ref:school_context:v1';

    public const KEY_ENABLED_MODULES = 'ref:enabled_modules:v1';

    public const KEY_ACTIVE_BRANCHES = 'ref:active_branches:v1';

    public const KEY_GRADE_LEVELS = 'ref:grade_levels:v1';

    public const KEY_SUBJECTS = 'ref:subjects:v1';

    public const KEY_BILLABLE_CATEGORIES = 'ref:billable_categories:v1';

    private const TTL_SECONDS = 3600; // 1 hour (with instant write-invalidation)

    /**
     * @return array<string, mixed>|null
     */
    public function schoolContext(): ?array
    {
        return Cache::remember(self::KEY_SCHOOL_CONTEXT, self::TTL_SECONDS, static function (): ?array {
            if (! Schema::hasTable('school_profiles')) {
                return null;
            }

            $profile = SchoolProfile::query()
                ->with(['branding', 'localization', 'branches' => static fn ($q) => $q->where('status', 'active')])
                ->first();

            if ($profile === null) {
                return null;
            }

            return [
                'name_en' => $profile->name_en,
                'name_ar' => $profile->name_ar,
                'display_name' => $profile->display_name,
                'setup_completed' => $profile->setup_completed_at !== null,
                'branch_count' => $profile->branches->count(),
                'branding' => $profile->branding !== null ? [
                    'primary_color' => $profile->branding->primary_color,
                    'secondary_color' => $profile->branding->secondary_color,
                    'accent_color' => $profile->branding->accent_color,
                    'main_logo_path' => $profile->branding->main_logo_path,
                ] : null,
                'localization' => $profile->localization !== null ? [
                    'timezone' => $profile->localization->timezone,
                    'date_format' => $profile->localization->date_format,
                    'time_format' => $profile->localization->time_format,
                    'week_start_day' => $profile->localization->week_start_day,
                    'number_format' => $profile->localization->number_format,
                    'currency_code' => $profile->localization->currency_code,
                ] : null,
            ];
        });
    }

    /**
     * @return list<string>|null
     */
    public function enabledModules(): ?array
    {
        /** @var array{exists: bool, keys: list<string>} $cached */
        $cached = Cache::remember(self::KEY_ENABLED_MODULES, self::TTL_SECONDS, static function (): array {
            if (! Schema::hasTable('school_module_settings')) {
                return ['exists' => false, 'keys' => []];
            }

            $exists = SchoolModuleSetting::query()->exists();
            if (! $exists) {
                return ['exists' => false, 'keys' => []];
            }

            return [
                'exists' => true,
                'keys' => SchoolModuleSetting::query()
                    ->where('is_enabled', true)
                    ->pluck('module_key')
                    ->values()
                    ->all(),
            ];
        });

        return $cached['exists'] ? $cached['keys'] : null;
    }

    /**
     * @return list<array{id: int, code: string, name_en: string, name_ar: string}>
     */
    public function activeBranches(): array
    {
        return Cache::remember(self::KEY_ACTIVE_BRANCHES, self::TTL_SECONDS, static function (): array {
            if (! Schema::hasTable('branches')) {
                return [];
            }

            return Branch::query()
                ->where('status', 'active')
                ->orderBy('name_en')
                ->get(['id', 'code', 'name_en', 'name_ar'])
                ->map(static fn (Branch $b): array => [
                    'id' => $b->id,
                    'code' => (string) $b->code,
                    'name_en' => (string) $b->name_en,
                    'name_ar' => (string) $b->name_ar,
                ])
                ->values()
                ->all();
        });
    }

    /**
     * @return list<array{id: int, educational_stage_id: int|null, name_en: string, name_ar: string}>
     */
    public function gradeLevels(): array
    {
        return Cache::remember(self::KEY_GRADE_LEVELS, self::TTL_SECONDS, static function (): array {
            if (! Schema::hasTable('grade_levels')) {
                return [];
            }

            return GradeLevel::query()
                ->orderBy('display_order')
                ->orderBy('id')
                ->get(['id', 'educational_stage_id', 'name_en', 'name_ar'])
                ->map(static fn (GradeLevel $g): array => [
                    'id' => $g->id,
                    'educational_stage_id' => $g->educational_stage_id,
                    'name_en' => (string) $g->name_en,
                    'name_ar' => (string) $g->name_ar,
                ])
                ->values()
                ->all();
        });
    }

    /**
     * @return list<array{id: int, code: string|null, name_en: string, name_ar: string}>
     */
    public function subjects(): array
    {
        return Cache::remember(self::KEY_SUBJECTS, self::TTL_SECONDS, static function (): array {
            if (! Schema::hasTable('subjects')) {
                return [];
            }

            return Subject::query()
                ->where('status', 'active')
                ->orderBy('name_en')
                ->get(['id', 'code', 'name_en', 'name_ar'])
                ->map(static fn (Subject $s): array => [
                    'id' => $s->id,
                    'code' => $s->code,
                    'name_en' => (string) $s->name_en,
                    'name_ar' => (string) $s->name_ar,
                ])
                ->values()
                ->all();
        });
    }

    /**
     * @return list<array{id: int, code: string, name_en: string, name_ar: string, category_type: string}>
     */
    public function billableCategories(): array
    {
        return Cache::remember(self::KEY_BILLABLE_CATEGORIES, self::TTL_SECONDS, static function (): array {
            if (! Schema::hasTable('billable_categories')) {
                return [];
            }

            return BillableCategory::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'code', 'name_en', 'name_ar', 'category_type'])
                ->map(static fn (BillableCategory $c): array => [
                    'id' => $c->id,
                    'code' => (string) $c->code,
                    'name_en' => (string) $c->name_en,
                    'name_ar' => (string) $c->name_ar,
                    'category_type' => (string) $c->category_type,
                ])
                ->values()
                ->all();
        });
    }

    public function forgetSchoolContext(): void
    {
        Cache::forget(self::KEY_SCHOOL_CONTEXT);
    }

    public function forgetEnabledModules(): void
    {
        Cache::forget(self::KEY_ENABLED_MODULES);
    }

    public function forgetBranches(): void
    {
        Cache::forget(self::KEY_ACTIVE_BRANCHES);
        Cache::forget(self::KEY_SCHOOL_CONTEXT);
    }

    public function forgetGradeLevels(): void
    {
        Cache::forget(self::KEY_GRADE_LEVELS);
    }

    public function forgetSubjects(): void
    {
        Cache::forget(self::KEY_SUBJECTS);
    }

    public function forgetBillableCategories(): void
    {
        Cache::forget(self::KEY_BILLABLE_CATEGORIES);
    }

    public function forgetAll(): void
    {
        Cache::forget(self::KEY_SCHOOL_CONTEXT);
        Cache::forget(self::KEY_ENABLED_MODULES);
        Cache::forget(self::KEY_ACTIVE_BRANCHES);
        Cache::forget(self::KEY_GRADE_LEVELS);
        Cache::forget(self::KEY_SUBJECTS);
        Cache::forget(self::KEY_BILLABLE_CATEGORIES);
    }
}
