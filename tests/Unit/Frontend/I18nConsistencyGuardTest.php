<?php

declare(strict_types=1);

use App\Modules\Academic\Enums\ClassroomType;
use App\Modules\Academic\Enums\CurriculumVersionStatus;
use App\Modules\Academic\Enums\OfferingType;
use App\Modules\Academic\Enums\RecordStatus;
use App\Modules\Academic\Enums\SubjectType;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Auth\Enums\AuthEventType;
use App\Modules\Auth\Enums\AuthorizationScope;
use App\Modules\Auth\Support\PermissionCatalog;
use App\Modules\Auth\Support\RoleCatalog;
use App\Modules\SchoolSetup\Enums\AcademicYearStatus;
use App\Modules\SchoolSetup\Enums\AttendanceMode;
use App\Modules\SchoolSetup\Enums\CalendarEventType;
use App\Modules\SchoolSetup\Enums\GradingSystem;
use App\Modules\SchoolSetup\Enums\SchoolClassification;
use App\Modules\SchoolSetup\Enums\SchoolStatus;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Modules\Staff\Enums\ContractStatus;
use App\Modules\Staff\Enums\ContractType;
use App\Modules\Staff\Enums\DocumentCategory;
use App\Modules\Staff\Enums\FloorSupervisorScopeType;
use App\Modules\Staff\Enums\LeaveRequestStatus;
use App\Modules\Staff\Enums\StaffStatus;
use App\Modules\Staff\Enums\StaffType;
use Illuminate\Support\Facades\File;

/**
 * @return array<string, string>
 */
function parseTsTranslationDictionary(string $path): array
{
    $contents = File::get($path);
    $matches = [];
    preg_match_all("/'([^']+)'\s*:\s*(?:'((?:[^'\\\\]|\\\\.)*)'|\"((?:[^\"\\\\]|\\\\.)*)\")/", $contents, $matches, PREG_SET_ORDER);

    $dict = [];
    foreach ($matches as $m) {
        $dict[$m[1]] = $m[2] !== '' ? $m[2] : ($m[3] ?? '');
    }

    return $dict;
}

test('frontend en and ar translation files have identical keys and non-empty values', function (): void {
    $en = parseTsTranslationDictionary(resource_path('js/i18n/en.ts'));
    $ar = parseTsTranslationDictionary(resource_path('js/i18n/ar.ts'));

    expect($en)->not->toBeEmpty();
    expect($ar)->not->toBeEmpty();

    $missingInAr = array_values(array_diff(array_keys($en), array_keys($ar)));
    $missingInEn = array_values(array_diff(array_keys($ar), array_keys($en)));

    expect($missingInAr)->toBeEmpty('Missing Arabic keys: '.implode(', ', $missingInAr));
    expect($missingInEn)->toBeEmpty('Extra Arabic keys not in English: '.implode(', ', $missingInEn));

    foreach ($en as $key => $value) {
        expect(trim($value))->not->toBe('', "Empty English translation for key: {$key}");
    }

    foreach ($ar as $key => $value) {
        expect(trim($value))->not->toBe('', "Empty Arabic translation for key: {$key}");
    }
});

test('all navigation labelKeys exist in both en and ar dictionaries', function (): void {
    $en = parseTsTranslationDictionary(resource_path('js/i18n/en.ts'));
    $ar = parseTsTranslationDictionary(resource_path('js/i18n/ar.ts'));
    $navContents = File::get(resource_path('js/config/navigation.ts'));

    preg_match_all("/labelKey:\s*'([^']+)'/", $navContents, $matches);
    $labelKeys = array_unique($matches[1]);

    expect($labelKeys)->not->toBeEmpty();

    foreach ($labelKeys as $key) {
        expect(array_key_exists($key, $en))->toBeTrue("Navigation key missing in en.ts: {$key}");
        expect(array_key_exists($key, $ar))->toBeTrue("Navigation key missing in ar.ts: {$key}");
    }
});

test('every domain enum provides a non-empty Arabic label for every case', function (): void {
    $enumClasses = [
        AccountStatus::class,
        AuthEventType::class,
        AuthorizationScope::class,
        AcademicYearStatus::class,
        AttendanceMode::class,
        CalendarEventType::class,
        GradingSystem::class,
        SchoolClassification::class,
        SchoolStatus::class,
        ClassroomType::class,
        CurriculumVersionStatus::class,
        OfferingType::class,
        RecordStatus::class,
        SubjectType::class,
        StaffType::class,
        StaffStatus::class,
        ContractType::class,
        ContractStatus::class,
        DocumentCategory::class,
        FloorSupervisorScopeType::class,
        LeaveRequestStatus::class,
    ];

    foreach ($enumClasses as $enumClass) {
        foreach ($enumClass::cases() as $case) {
            $arLabel = $case->label('ar');
            $enLabel = $case->label('en');

            expect(trim($arLabel))->not->toBe('', "{$enumClass}::{$case->name} missing Arabic label");
            expect(trim($enLabel))->not->toBe('', "{$enumClass}::{$case->name} missing English label");
            expect(preg_match('/\p{Arabic}/u', $arLabel))->toBe(1, "{$enumClass}::{$case->name} Arabic label has no Arabic script: {$arLabel}");
        }
    }
});

test('every seeded role, permission, and module registry entry has an Arabic label', function (): void {
    foreach (RoleCatalog::all() as $role) {
        expect(trim($role['display_name_ar']))->not->toBe('', "Role {$role['name']} missing display_name_ar");
        expect(preg_match('/\p{Arabic}/u', $role['display_name_ar']))->toBe(1, "Role {$role['name']} display_name_ar has no Arabic script");
    }

    foreach (PermissionCatalog::all() as $perm) {
        expect(trim($perm['display_name_ar']))->not->toBe('', "Permission {$perm['name']} missing display_name_ar");
        expect(preg_match('/\p{Arabic}/u', $perm['display_name_ar']))->toBe(1, "Permission {$perm['name']} display_name_ar has no Arabic script");
    }

    foreach (ModuleRegistry::all() as $mod) {
        expect(trim($mod['name_ar']))->not->toBe('', "Module {$mod['key']} missing name_ar");
        expect(preg_match('/\p{Arabic}/u', $mod['name_ar']))->toBe(1, "Module {$mod['key']} name_ar has no Arabic script");
    }
});

test('inertia pages do not use hardcoded English Head titles', function (): void {
    $pages = File::allFiles(resource_path('js/pages'));
    $violations = [];

    foreach ($pages as $file) {
        if ($file->getExtension() !== 'tsx') {
            continue;
        }

        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        if ($relativePath === 'resources/js/pages/welcome.tsx') {
            continue;
        }

        $contents = File::get($file->getPathname());
        if (preg_match('/<Head\s+title="[A-Za-z][^"]*"/', $contents) === 1) {
            $violations[] = "{$relativePath}: hardcoded English <Head title=\"...\">";
        }
    }

    expect($violations)->toBeEmpty(implode("\n", $violations));
});
