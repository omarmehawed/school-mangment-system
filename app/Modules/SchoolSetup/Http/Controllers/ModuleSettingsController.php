<?php

declare(strict_types=1);

namespace App\Modules\SchoolSetup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Shared\Exceptions\BusinessRuleViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModuleSettingsController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $setupService,
    ) {}

    public function index(): Response
    {
        $school = $this->setupService->getOrInitializeSchool();
        $saved = $school->moduleSettings()->get()->keyBy('module_key');

        $modules = array_map(static function (array $def) use ($saved): array {
            /** @var SchoolModuleSetting|null $setting */
            $setting = $saved->get($def['key']);
            $enabled = $def['type'] === 'core'
                ? true
                : ($setting !== null ? $setting->is_enabled : $def['default_enabled']);

            return [
                ...$def,
                'is_enabled' => $enabled,
            ];
        }, ModuleRegistry::all());

        return Inertia::render('school-setup/modules', [
            'modules' => $modules,
        ]);
    }

    public function toggle(Request $request, string $moduleKey): RedirectResponse
    {
        $school = $this->setupService->getOrInitializeSchool();
        $definition = ModuleRegistry::find($moduleKey);

        if ($definition === null) {
            abort(404, 'Module not found.');
        }

        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
        ]);

        $enable = (bool) $validated['is_enabled'];

        if ($definition['type'] === 'core' && ! $enable) {
            throw new BusinessRuleViolationException(
                message: "Core module '{$moduleKey}' cannot be disabled.",
                errorCode: 'CORE_MODULE_PROTECTED',
            );
        }

        if ($enable && $definition['availability'] !== 'available') {
            throw new BusinessRuleViolationException(
                message: "Module '{$moduleKey}' is not yet implemented in this product build.",
                errorCode: 'MODULE_UNAVAILABLE',
            );
        }

        $enabledKeys = $this->enabledModuleKeys($school->id);

        if ($enable) {
            foreach ($definition['dependencies'] as $dep) {
                if (! in_array($dep, $enabledKeys, true)) {
                    throw new BusinessRuleViolationException(
                        message: "Module '{$moduleKey}' requires '{$dep}' to be enabled first.",
                        errorCode: 'MODULE_DEPENDENCY_MISSING',
                    );
                }
            }
        } else {
            foreach (ModuleRegistry::all() as $other) {
                if (in_array($moduleKey, $other['dependencies'], true) && in_array($other['key'], $enabledKeys, true)) {
                    throw new BusinessRuleViolationException(
                        message: "Cannot disable '{$moduleKey}' while dependent module '{$other['key']}' is enabled.",
                        errorCode: 'MODULE_HAS_ACTIVE_DEPENDENTS',
                    );
                }
            }
        }

        SchoolModuleSetting::query()->updateOrCreate(
            ['school_profile_id' => $school->id, 'module_key' => $moduleKey],
            [
                'is_enabled' => $enable,
                'enabled_at' => $enable ? now() : null,
                'disabled_at' => $enable ? null : now(),
            ],
        );

        return back()->with('success', __('Module configuration updated.'));
    }

    /**
     * @return list<string>
     */
    private function enabledModuleKeys(int $schoolProfileId): array
    {
        $saved = SchoolModuleSetting::query()
            ->where('school_profile_id', $schoolProfileId)
            ->get()
            ->keyBy('module_key');

        $keys = [];
        foreach (ModuleRegistry::all() as $def) {
            /** @var SchoolModuleSetting|null $setting */
            $setting = $saved->get($def['key']);
            $enabled = $def['type'] === 'core'
                ? true
                : ($setting !== null ? $setting->is_enabled : $def['default_enabled']);
            if ($enabled) {
                $keys[] = $def['key'];
            }
        }

        return $keys;
    }
}
