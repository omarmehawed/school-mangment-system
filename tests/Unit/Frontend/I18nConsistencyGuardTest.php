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

test('no new inline isAr/locale static-text ternaries are allowed outside en.ts/ar.ts', function (): void {
    // Documented legacy ceilings from Phases 05–10 (Phase 11, 12A, and all new files MUST remain at 0).
    // Counts may only decrease over time — never increase.
    $legacyAllowlist = [
        'resources/js/components/app-sidebar-header.tsx' => 3,
        'resources/js/components/language-switcher.tsx' => 1,
        'resources/js/components/timetable/schedule-renderer.tsx' => 3,
        'resources/js/lib/i18n.ts' => 3,
        'resources/js/pages/academic/branch-structure.tsx' => 3,
        'resources/js/pages/academic/classes.tsx' => 42,
        'resources/js/pages/academic/classrooms.tsx' => 29,
        'resources/js/pages/academic/dashboard.tsx' => 31,
        'resources/js/pages/academic/department-show.tsx' => 51,
        'resources/js/pages/academic/departments.tsx' => 22,
        'resources/js/pages/academic/subject-show.tsx' => 28,
        'resources/js/pages/academic/subjects.tsx' => 38,
        'resources/js/pages/admissions/apply.tsx' => 144,
        'resources/js/pages/guardian/summons.tsx' => 1,
        'resources/js/pages/school-setup/academic-years.tsx' => 19,
        'resources/js/pages/school-setup/branding.tsx' => 7,
        'resources/js/pages/school-setup/localization.tsx' => 4,
        'resources/js/pages/school-setup/modules.tsx' => 4,
        'resources/js/pages/school-setup/profile.tsx' => 6,
        'resources/js/pages/school-setup/schedule.tsx' => 5,
        'resources/js/pages/school-setup/wizard.tsx' => 4,
        'resources/js/pages/staff/create.tsx' => 13,
        'resources/js/pages/staff/edit.tsx' => 4,
        'resources/js/pages/staff/index.tsx' => 1,
        'resources/js/pages/student-affairs/behavior-hub.tsx' => 47,
        'resources/js/pages/student-affairs/dashboard.tsx' => 31,
        'resources/js/pages/student-affairs/parent-days.tsx' => 16,
        'resources/js/pages/students/admission-settings.tsx' => 29,
        'resources/js/pages/students/application-show.tsx' => 44,
        'resources/js/pages/students/applications.tsx' => 33,
        'resources/js/pages/students/class-distribution.tsx' => 30,
        'resources/js/pages/students/guardians.tsx' => 7,
        'resources/js/pages/students/index.tsx' => 5,
        'resources/js/pages/students/show.tsx' => 13,
        'resources/js/pages/timetable/basic-timings.tsx' => 44,
        'resources/js/pages/timetable/builder.tsx' => 30,
        'resources/js/pages/timetable/class-planning.tsx' => 42,
        'resources/js/pages/timetable/history.tsx' => 29,
        'resources/js/pages/timetable/my-timetable.tsx' => 3,
        'resources/js/pages/timetable/overview.tsx' => 27,
        'resources/js/pages/timetable/publishing.tsx' => 31,
        'resources/js/pages/timetable/student-timetable.tsx' => 6,
        'resources/js/pages/timetable/views.tsx' => 6,
    ];

    $pattern = '/(?:isAr|locale\s*===\s*[\'"]ar[\'"])\s*\?\s*([\'"])((?:\\\\.|(?!\1).)*?)\1\s*:\s*([\'"])((?:\\\\.|(?!\3).)*?)\3/u';
    $violations = [];

    foreach (['resources/js/pages', 'resources/js/components', 'resources/js/lib'] as $dir) {
        $files = File::allFiles(base_path($dir));
        foreach ($files as $file) {
            if (! in_array($file->getExtension(), ['ts', 'tsx'], true)) {
                continue;
            }

            $relative = str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname()));
            $count = (int) preg_match_all($pattern, File::get($file->getPathname()));
            $maxAllowed = $legacyAllowlist[$relative] ?? 0;

            if ($count > $maxAllowed) {
                $violations[] = "{$relative}: found {$count} inline static-text isAr/locale ternaries (max allowed: {$maxAllowed}). Move static UI strings into resources/js/i18n/en.ts and ar.ts.";
            }
        }
    }

    expect($violations)->toBeEmpty(implode("\n", $violations));
});
