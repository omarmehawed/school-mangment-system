<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Modules\Results\Enums\ResultStatus;
use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\SchoolSetup\Models\GradingPolicy;
use Illuminate\Support\Facades\DB;

/**
 * Copy-on-write versioning for GradingPolicy (Addendum #9).
 *
 * When a GradingPolicy is locked or referenced by any approved/published result,
 * edits NEVER mutate the historical policy in place — instead a new version
 * (`version + 1`, `parent_policy_id`) is created cloning scales & components.
 */
final class GradingPolicyVersioningService
{
    public function requiresCopyOnWrite(GradingPolicy $policy): bool
    {
        if ($policy->is_locked) {
            return true;
        }

        $protectedStatuses = [ResultStatus::Approved->value, ResultStatus::Published->value];

        return SubjectResult::query()
            ->where('grading_policy_id', $policy->id)
            ->whereIn('status', $protectedStatuses)
            ->exists()
            || TermResult::query()
                ->where('grading_policy_id', $policy->id)
                ->whereIn('status', $protectedStatuses)
                ->exists()
            || AnnualResult::query()
                ->where('grading_policy_id', $policy->id)
                ->whereIn('status', $protectedStatuses)
                ->exists();
    }

    /**
     * Updates a policy in-place if unlocked & unreferenced, or creates a new cloned version otherwise.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>|null  $scales
     * @param  list<array<string, mixed>>|null  $components
     */
    public function updatePolicy(
        GradingPolicy $policy,
        array $attributes,
        ?array $scales = null,
        ?array $components = null,
    ): GradingPolicy {
        if (! $this->requiresCopyOnWrite($policy)) {
            return DB::transaction(static function () use ($policy, $attributes, $scales, $components): GradingPolicy {
                $policy->fill($attributes);
                $policy->save();

                if ($scales !== null) {
                    $policy->scales()->delete();
                    foreach ($scales as $idx => $scale) {
                        $policy->scales()->create(array_merge(['sort_order' => $idx + 1], $scale));
                    }
                }

                if ($components !== null) {
                    $policy->components()->delete();
                    foreach ($components as $idx => $component) {
                        $policy->components()->create(array_merge(['sort_order' => $idx + 1], $component));
                    }
                }

                return $policy->fresh(['scales', 'components']) ?? $policy;
            });
        }

        return $this->cloneAsNewVersion($policy, $attributes, $scales, $components);
    }

    /**
     * Explicitly clones a GradingPolicy to `version + 1` with `parent_policy_id = $policy->id`.
     *
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>|null  $scales
     * @param  list<array<string, mixed>>|null  $components
     */
    public function cloneAsNewVersion(
        GradingPolicy $policy,
        array $overrides = [],
        ?array $scales = null,
        ?array $components = null,
    ): GradingPolicy {
        return DB::transaction(static function () use ($policy, $overrides, $scales, $components): GradingPolicy {
            $policy->loadMissing(['scales', 'components']);

            // Lock the historical policy so it remains immutable
            if (! $policy->is_locked) {
                $policy->is_locked = true;
                $policy->save();
            }

            $newPolicy = $policy->replicate([
                'version',
                'parent_policy_id',
                'is_locked',
            ]);

            $newPolicy->fill($overrides);
            $newPolicy->version = $policy->version + 1;
            $newPolicy->parent_policy_id = $policy->id;
            $newPolicy->is_locked = false;
            $newPolicy->save();

            if ($scales !== null) {
                foreach ($scales as $idx => $scale) {
                    $newPolicy->scales()->create(array_merge(['sort_order' => $idx + 1], $scale));
                }
            } else {
                foreach ($policy->scales as $scale) {
                    $newPolicy->scales()->create([
                        'label' => $scale->label,
                        'min_score' => $scale->min_score,
                        'max_score' => $scale->max_score,
                        'gpa_value' => $scale->gpa_value,
                        'description' => $scale->description,
                        'sort_order' => $scale->sort_order,
                    ]);
                }
            }

            if ($components !== null) {
                foreach ($components as $idx => $component) {
                    $newPolicy->components()->create(array_merge(['sort_order' => $idx + 1], $component));
                }
            } else {
                foreach ($policy->components as $component) {
                    $newPolicy->components()->create([
                        'name_en' => $component->name_en,
                        'name_ar' => $component->name_ar,
                        'weight' => $component->weight,
                        'min_score_threshold' => $component->min_score_threshold,
                        'is_required' => $component->is_required,
                        'sort_order' => $component->sort_order,
                    ]);
                }
            }

            return $newPolicy->fresh(['scales', 'components']) ?? $newPolicy;
        });
    }
}
