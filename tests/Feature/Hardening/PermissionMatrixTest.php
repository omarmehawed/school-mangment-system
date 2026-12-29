<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Auth\Support\RoleCatalog;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Models\SchoolProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Parses all per-module permission matrix files in docs/audit/permission-matrix/*.md.
 *
 * @return array{
 *   roles: list<string>,
 *   rows: list<array{
 *     name: string,
 *     method: string,
 *     uri: string,
 *     roles: array<string, string>,
 *     notes: string
 *   }>
 * }
 */
function parseExpandedPermissionMatrix(): array
{
    $dir = base_path('docs/audit/permission-matrix');
    expect(is_dir($dir))->toBeTrue('docs/audit/permission-matrix/ directory must exist.');

    $files = glob($dir.'/*.md') ?: [];
    sort($files);

    $roles = [];
    $rows = [];

    foreach ($files as $file) {
        if (basename($file) === 'README.md') {
            continue;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        expect($lines)->not->toBeFalse();

        $fileRoles = [];
        foreach ($lines as $line) {
            if (str_starts_with($line, '| Route Name |')) {
                $cols = array_map('trim', explode('|', trim($line, '|')));
                $fileRoles = array_slice($cols, 3, -1);
                if ($roles === []) {
                    $roles = $fileRoles;
                }

                continue;
            }

            if (! str_starts_with($line, '| `')) {
                continue;
            }

            $parts = array_map('trim', explode('|', trim($line, '|')));
            $expectedColCount = count($fileRoles) + 4;
            if (count($parts) < $expectedColCount) {
                continue;
            }

            $roleMap = [];
            foreach ($fileRoles as $index => $roleName) {
                $roleMap[$roleName] = $parts[3 + $index];
            }

            $rows[] = [
                'name' => trim($parts[0], '`'),
                'method' => trim($parts[1], '`'),
                'uri' => trim($parts[2], '`'),
                'roles' => $roleMap,
                'notes' => $parts[3 + count($fileRoles)],
            ];
        }
    }

    return ['roles' => $roles, 'rows' => $rows];
}

function makeAuditedRoleUser(string $roleName): User
{
    $user = User::factory()->create([
        'status' => 'active',
        'email_verified_at' => now(),
    ]);
    $user->assignRole($roleName);

    return $user;
}

it('documents every protected, sensitive, and authenticated non-GET route across all 25 roles', function (): void {
    $parsed = parseExpandedPermissionMatrix();
    $catalogRoles = array_map(static fn (array $r): string => $r['name'], RoleCatalog::all());

    expect($parsed['roles'])->toBe($catalogRoles, 'Matrix columns must match all 25 RoleCatalog roles.');

    $documentedKeys = [];
    foreach ($parsed['rows'] as $row) {
        $documentedKeys[$row['name'].'|'.$row['method']] = true;
    }

    /** @var list<string> $sensitivePatterns */
    $sensitivePatterns = config('security-sensitive-routes.patterns', []);
    $isSensitive = static function (string $name) use ($sensitivePatterns): bool {
        foreach ($sensitivePatterns as $pattern) {
            if (preg_match($pattern, $name) === 1) {
                return true;
            }
        }

        return false;
    };

    $liveKeys = [];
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

        $mw = $route->gatherMiddleware();
        $hasAuth = false;
        $hasPermOrRole = false;
        foreach ($mw as $m) {
            if (! is_string($m)) {
                continue;
            }
            if ($m === 'auth' || str_starts_with($m, 'Illuminate\\Auth\\Middleware\\Authenticate')) {
                $hasAuth = true;
            } elseif (str_starts_with($m, 'permission:') || str_starts_with($m, 'role:')) {
                $hasPermOrRole = true;
            }
        }

        $sensitive = $isSensitive($name);
        foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
            $isNonGet = $method !== 'GET';
            if (! $hasPermOrRole && ! ($hasAuth && $isNonGet) && ! ($hasAuth && $sensitive)) {
                continue;
            }
            $liveKeys[$name.'|'.$method] = true;
        }
    }

    $missing = array_keys(array_diff_key($liveKeys, $documentedKeys));
    $stale = array_keys(array_diff_key($documentedKeys, $liveKeys));

    expect($missing)->toBe([], 'Routes missing from docs/audit/permission-matrix/: '.implode(', ', $missing));
    expect($stale)->toBe([], 'Stale routes in docs/audit/permission-matrix/: '.implode(', ', $stale));
});

it('requires every sensitive endpoint to declare permission/role middleware or an explicit controller policy', function (): void {
    /** @var list<string> $sensitivePatterns */
    $sensitivePatterns = config('security-sensitive-routes.patterns', []);
    /** @var array<string, string> $controllerScopedPolicies */
    $controllerScopedPolicies = config('security-sensitive-routes.controller_scoped_policies', []);

    $unprotected = [];

    /** @var Route $route */
    foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
        $name = (string) ($route->getName() ?? '');
        if ($name === '' || str_starts_with($name, 'boost.') || str_starts_with($name, 'storage.')) {
            continue;
        }

        $matches = false;
        foreach ($sensitivePatterns as $pattern) {
            if (preg_match($pattern, $name) === 1) {
                $matches = true;
                break;
            }
        }
        if (! $matches) {
            continue;
        }

        $hasPermOrRole = false;
        foreach ($route->gatherMiddleware() as $m) {
            if (is_string($m) && (str_starts_with($m, 'permission:') || str_starts_with($m, 'role:'))) {
                $hasPermOrRole = true;
                break;
            }
        }

        if (! $hasPermOrRole && ! array_key_exists($name, $controllerScopedPolicies)) {
            $unprotected[] = $name;
        }
    }

    expect($unprotected)->toBe(
        [],
        'Sensitive routes missing permission/role middleware and not registered in config/security-sensitive-routes.php: '.implode(', ', $unprotected)
    );
});

it('matches route middleware authorization across all 25 roles for every matrix row', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $parsed = parseExpandedPermissionMatrix();
    expect(count($parsed['rows']))->toBeGreaterThan(700);

    $users = [];
    foreach ($parsed['roles'] as $roleName) {
        $users[$roleName] = makeAuditedRoleUser($roleName);
    }

    /** @var array<string, Route> $routesByName */
    $routesByName = [];
    foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
        $name = (string) ($route->getName() ?? '');
        if ($name !== '') {
            $routesByName[$name] = $route;
        }
    }

    foreach ($parsed['rows'] as $row) {
        $route = $routesByName[$row['name']] ?? null;
        expect($route)->not->toBeNull("Route [{$row['name']}] not found in router.");

        $permRules = [];
        $roleRules = [];
        foreach ($route->gatherMiddleware() as $mw) {
            if (! is_string($mw)) {
                continue;
            }
            if (str_starts_with($mw, 'permission:')) {
                $permRules[] = explode('|', substr($mw, strlen('permission:')));
            } elseif (str_starts_with($mw, 'role:')) {
                $roleRules[] = explode('|', substr($mw, strlen('role:')));
            }
        }

        foreach ($parsed['roles'] as $roleName) {
            $user = $users[$roleName];
            $allowedByMiddleware = true;

            foreach ($roleRules as $orRoles) {
                if (! $user->hasAnyRole($orRoles)) {
                    $allowedByMiddleware = false;
                    break;
                }
            }

            if ($allowedByMiddleware) {
                foreach ($permRules as $orPerms) {
                    if (! $user->hasAnyPermission($orPerms)) {
                        $allowedByMiddleware = false;
                        break;
                    }
                }
            }

            $expected = $row['roles'][$roleName];
            if ($expected === '403') {
                expect($allowedByMiddleware)->toBeFalse(
                    "Expected 403 for role [{$roleName}] on [{$row['method']} {$row['name']}], but middleware allows it."
                );
            } else {
                expect($allowedByMiddleware)->toBeTrue(
                    "Expected [{$expected}] for role [{$roleName}] on [{$row['method']} {$row['name']}], but middleware denies it."
                );
            }
        }
    }
});

it('enforces live HTTP 403 boundaries across Finance, Exams, Students, Portals, Learning, Attendance, and Admin', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'Matrix Test School',
        'name_ar' => 'مدرسة اختبار الصلاحيات',
        'code' => 'MTX-SCH',
    ]);

    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );

    $users = [];
    foreach (['School Administrator', 'Branch Manager', 'Accountant', 'Student Affairs Officer', 'Teacher', 'Parent', 'Student'] as $roleName) {
        $users[$roleName] = makeAuditedRoleUser($roleName);
    }

    $dummyStudent = Student::query()->create([
        'student_number' => 'STU-MTX-001',
        'first_name' => 'Matrix',
        'last_name' => 'Student',
        'first_name_en' => 'Matrix',
        'last_name_en' => 'Student',
        'first_name_ar' => 'طالب',
        'last_name_ar' => 'اختبار',
    ]);

    // Finance GET & POST
    foreach (['Student Affairs Officer', 'Teacher', 'Parent', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->get(route('finance.index'))->assertForbidden();
        $this->actingAs($users[$deniedRole])->post(route('finance.expenses.one-time.store'), [])->assertForbidden();
    }

    // Students PUT, PATCH, DELETE
    foreach (['Accountant', 'Teacher', 'Parent', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->put(route('students.update', ['student' => $dummyStudent->id]), [])->assertForbidden();
    }
    foreach (['Branch Manager', 'Accountant', 'Teacher', 'Parent', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->patch(route('students.platform-access', ['student' => $dummyStudent->id]), [])->assertForbidden();
        $this->actingAs($users[$deniedRole])->delete(route('students.destroy', ['student' => $dummyStudent->id]))->assertForbidden();
    }

    // Examinations GET
    foreach (['Accountant', 'Student Affairs Officer', 'Parent', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->get(route('examinations.timetable.index'))->assertForbidden();
    }

    // Learning Resources GET
    foreach (['Accountant', 'Parent', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->get(route('learning.index'))->assertForbidden();
    }

    // Attendance GET
    foreach (['Accountant', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->get(route('attendance.index'))->assertForbidden();
    }

    // Admin Users GET
    foreach (['Accountant', 'Teacher', 'Parent', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->get(route('admin.users.index'))->assertForbidden();
    }

    // Portals GET
    foreach (['Branch Manager', 'Accountant', 'Student Affairs Officer', 'Teacher', 'Student'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->get(route('portal.parent.fees'))->assertForbidden();
    }
    foreach (['Branch Manager', 'Accountant', 'Student Affairs Officer', 'Teacher', 'Parent'] as $deniedRole) {
        $this->actingAs($users[$deniedRole])->get(route('portal.student.home'))->assertForbidden();
    }
});

it('denies cross-branch finance access with 403 for a branch-scoped Branch Manager', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'Branch Scope School',
        'name_ar' => 'مدرسة نطاق الفروع',
        'code' => 'BR-SCP',
    ]);

    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );

    $branchA = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Branch A',
        'name_ar' => 'فرع أ',
        'code' => 'BR-A',
        'is_default' => true,
    ]);

    $branchB = Branch::query()->create([
        'school_profile_id' => $school->id,
        'name_en' => 'Branch B',
        'name_ar' => 'فرع ب',
        'code' => 'BR-B',
        'is_default' => false,
    ]);

    $manager = makeAuditedRoleUser('Branch Manager');
    DB::table('user_branch_assignments')->insert([
        'user_id' => $manager->id,
        'branch_id' => $branchA->id,
        'is_primary' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($manager)
        ->get(route('finance.index', ['branch_id' => $branchB->id]))
        ->assertForbidden();
});

it('blocks cross-child access in the parent portal when requesting another family child', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = SchoolProfile::query()->create([
        'name_en' => 'Parent Scope School',
        'name_ar' => 'مدرسة نطاق أولياء الأمور',
        'code' => 'PR-SCP',
    ]);

    SchoolModuleSetting::query()->updateOrCreate(
        ['school_profile_id' => $school->id, 'module_key' => 'finance'],
        ['is_enabled' => true]
    );

    $parentAUser = makeAuditedRoleUser('Parent');
    $parentBUser = makeAuditedRoleUser('Parent');

    $guardianA = Guardian::query()->create([
        'user_id' => $parentAUser->id,
        'first_name' => 'Parent',
        'last_name' => 'Alpha',
        'first_name_en' => 'Parent',
        'last_name_en' => 'Alpha',
        'first_name_ar' => 'ولي أمر',
        'last_name_ar' => 'ألفا',
        'primary_phone' => '01000000001',
    ]);

    $guardianB = Guardian::query()->create([
        'user_id' => $parentBUser->id,
        'first_name' => 'Parent',
        'last_name' => 'Beta',
        'first_name_en' => 'Parent',
        'last_name_en' => 'Beta',
        'first_name_ar' => 'ولي أمر',
        'last_name_ar' => 'بيتا',
        'primary_phone' => '01000000002',
    ]);

    $childA = Student::query()->create([
        'student_number' => 'STU-PA-001',
        'first_name' => 'Child',
        'last_name' => 'Alpha',
        'first_name_en' => 'Child',
        'last_name_en' => 'Alpha',
        'first_name_ar' => 'طالب',
        'last_name_ar' => 'ألفا',
    ]);

    $childB = Student::query()->create([
        'student_number' => 'STU-PB-001',
        'first_name' => 'Child',
        'last_name' => 'Beta',
        'first_name_en' => 'Child',
        'last_name_en' => 'Beta',
        'first_name_ar' => 'طالب',
        'last_name_ar' => 'بيتا',
    ]);

    $guardianA->students()->attach($childA->id, ['relationship_type' => 'father', 'is_primary_contact' => true]);
    $guardianB->students()->attach($childB->id, ['relationship_type' => 'father', 'is_primary_contact' => true]);

    $response = $this->actingAs($parentAUser)
        ->postJson(route('portal.parent.payments.checkout'), [
            'student_id' => $childB->id,
            'amount' => 100,
        ]);

    expect($response->status())->toBeIn([403, 404, 422]);
});
