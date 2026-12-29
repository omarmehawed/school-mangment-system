<?php

declare(strict_types=1);

/**
 * Generates per-module permission matrix markdown files under docs/audit/permission-matrix/
 * plus an index at docs/audit/permission-matrix/README.md and docs/audit/permission-matrix.md
 * covering ALL 25 roles from RoleCatalog and every route with permission/role middleware,
 * every authenticated non-GET route, and every sensitive endpoint in config/security-sensitive-routes.php.
 *
 * Run: php scripts/generate-permission-matrix.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Modules\Auth\Support\RoleCatalog;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

$allRoles = [];
$rolePerms = [];
$roleScopes = [];
foreach (RoleCatalog::all() as $def) {
    $allRoles[] = $def['name'];
    $rolePerms[$def['name']] = array_flip($def['permissions']);
    $roleScopes[$def['name']] = $def['scope']->value;
}

/** @var list<string> $sensitivePatterns */
$sensitivePatterns = config('security-sensitive-routes.patterns', []);
/** @var array<string, string> $controllerScopedPolicies */
$controllerScopedPolicies = config('security-sensitive-routes.controller_scoped_policies', []);

$isSensitive = static function (string $name) use ($sensitivePatterns): bool {
    foreach ($sensitivePatterns as $pattern) {
        if (preg_match($pattern, $name) === 1) {
            return true;
        }
    }

    return false;
};

$byModule = [];
$totalRows = 0;
$flaggedNonGetView = 0;

/** @var Route $route */
foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
    $name = (string) ($route->getName() ?? '');
    if (
        $name === ''
        || str_starts_with($name, 'boost.')
        || str_starts_with($name, 'sanctum.')
        || str_starts_with($name, 'storage.')
        || str_starts_with($name, 'ignition.')
    ) {
        continue;
    }

    $methods = array_values(array_diff($route->methods(), ['HEAD', 'OPTIONS']));
    if ($methods === []) {
        continue;
    }

    $middleware = $route->gatherMiddleware();
    $hasAuth = false;
    $permRules = [];
    $roleRules = [];
    foreach ($middleware as $m) {
        if (! is_string($m)) {
            continue;
        }
        if ($m === 'auth' || str_starts_with($m, 'Illuminate\\Auth\\Middleware\\Authenticate')) {
            $hasAuth = true;
        } elseif (str_starts_with($m, 'permission:')) {
            $permRules[] = explode('|', substr($m, strlen('permission:')));
        } elseif (str_starts_with($m, 'role:')) {
            $roleRules[] = explode('|', substr($m, strlen('role:')));
        }
    }

    $hasPermOrRole = $permRules !== [] || $roleRules !== [];
    $sensitive = $isSensitive($name);

    foreach ($methods as $method) {
        $isNonGet = $method !== 'GET';
        if (! $hasPermOrRole && ! ($hasAuth && $isNonGet) && ! ($hasAuth && $sensitive)) {
            continue;
        }

        $module = explode('.', $name)[0];
        $byModule[$module][] = [
            'name' => $name,
            'method' => $method,
            'uri' => '/'.ltrim($route->uri(), '/'),
            'perm_rules' => $permRules,
            'role_rules' => $roleRules,
            'sensitive' => $sensitive,
        ];
        $totalRows++;
    }
}

ksort($byModule);

$evaluate = static function (array $entry, string $role) use ($rolePerms, $roleScopes): string {
    if ($role === 'School Administrator') {
        if (str_starts_with($entry['name'], 'portal.parent.') || str_starts_with($entry['name'], 'portal.student.')) {
            return 'scoped';
        }

        return 'allow';
    }

    foreach ($entry['role_rules'] as $allowedRoles) {
        if (! in_array($role, $allowedRoles, true)) {
            return '403';
        }
    }

    foreach ($entry['perm_rules'] as $orGroup) {
        $matched = false;
        foreach ($orGroup as $perm) {
            if (isset($rolePerms[$role][$perm])) {
                $matched = true;
                break;
            }
        }
        if (! $matched) {
            return '403';
        }
    }

    $scope = $roleScopes[$role] ?? 'branch_scoped';
    if ($scope !== 'school_wide' || str_starts_with($entry['name'], 'portal.')) {
        return 'scoped';
    }

    return 'allow';
};

$dir = __DIR__.'/../docs/audit/permission-matrix';
if (! is_dir($dir)) {
    mkdir($dir, 0775, true);
}

// Clean stale module files before writing fresh ones.
foreach (glob($dir.'/*.md') ?: [] as $old) {
    unlink($old);
}

$indexLines = [
    '# Permission Matrix Index (T-PERM-2)',
    '',
    '**Generated:** '.date('Y-m-d').' · **Roles:** '.count($allRoles).' (all roles in `RoleCatalog`) · **Total Route-Method Entries:** '.$totalRows.'.',
    '**Legend:** `allow` = full school access · `scoped` = allowed within branch / class / own-record scope · `403` = denied by middleware.',
    '**Enforcement:** `tests/Feature/Hardening/PermissionMatrixTest.php` verifies 100% route coverage, sensitive endpoint policy registration (`config/security-sensitive-routes.php`), and all 25 roles.',
    '',
    '| Module | Route-Method Entries | File |',
    '|---|---:|---|',
];

$headerCols = array_merge(['Route Name', 'Method', 'URI'], $allRoles, ['Notes']);
$headerLine = '| '.implode(' | ', $headerCols).' |';
$sepLine = '|'.implode('|', array_fill(0, count($headerCols), '---')).'|';

foreach ($byModule as $module => $entries) {
    usort($entries, static fn (array $a, array $b): int => [$a['name'], $a['method']] <=> [$b['name'], $b['method']]);

    $lines = [
        "# Permission Matrix — `{$module}`",
        '',
        '**Entries:** '.count($entries).' · **Roles:** '.count($allRoles),
        '',
        $headerLine,
        $sepLine,
    ];

    foreach ($entries as $entry) {
        $cells = [];
        foreach ($allRoles as $role) {
            $cells[] = $evaluate($entry, $role);
        }

        $notes = [];
        if ($entry['method'] !== 'GET') {
            foreach ($entry['perm_rules'] as $orGroup) {
                foreach ($orGroup as $perm) {
                    if (str_ends_with($perm, '.view')) {
                        $notes[] = 'P0-1: non-GET accepts `'.$perm.'`';
                        $flaggedNonGetView++;
                        break 2;
                    }
                }
            }
        }
        if ($entry['perm_rules'] === [] && $entry['role_rules'] === []) {
            $policy = $controllerScopedPolicies[$entry['name']] ?? null;
            $notes[] = $policy !== null
                ? 'controller-scoped: '.$policy
                : 'auth-only (self-scope)';
        }

        $lines[] = sprintf(
            '| `%s` | `%s` | `%s` | %s | %s |',
            $entry['name'],
            $entry['method'],
            $entry['uri'],
            implode(' | ', $cells),
            implode('; ', $notes)
        );
    }

    $filename = preg_replace('/[^a-z0-9_-]/i', '-', $module).'.md';
    file_put_contents($dir.'/'.$filename, implode("\n", $lines)."\n");
    $indexLines[] = sprintf('| `%s` | %d | [%s](%s) |', $module, count($entries), $filename, $filename);
}

$indexLines[] = '';
$indexLines[] = "**Non-GET routes accepting `.view` permissions flagged:** {$flaggedNonGetView}";
$indexLines[] = '';

file_put_contents($dir.'/README.md', implode("\n", $indexLines));

// Keep top-level docs/audit/permission-matrix.md as a pointer to the split per-module directory.
$pointer = implode("\n", [
    '# Permission Matrix (T-PERM-2)',
    '',
    'The permission matrix has been expanded to **all '.count($allRoles).' roles** and **'.$totalRows.' route-method entries** across **'.count($byModule).' modules**, split by module under [`docs/audit/permission-matrix/README.md`](permission-matrix/README.md).',
    '',
    '- Regenerate: `php scripts/generate-permission-matrix.php`',
    '- Verify: `php artisan test --filter=PermissionMatrixTest`',
    '',
]);
file_put_contents(__DIR__.'/../docs/audit/permission-matrix.md', $pointer);

echo "Generated {$totalRows} route-method rows across ".count($byModule).' modules ('.count($allRoles)." roles). Flagged {$flaggedNonGetView} non-GET .view routes.\n";
