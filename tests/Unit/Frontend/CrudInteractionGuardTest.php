<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

/**
 * Automated CRUD interaction standard guard.
 *
 * Enforces docs/frontend/CRUD-INTERACTION-STANDARDS.md:
 * 1. New create.tsx / edit.tsx pages cannot be added unless documented in the allowlist.
 * 2. Pages must never render *CreateCard* components.
 * 3. Standard list pages must not render inline <form> elements outside <FormDialog>.
 */
test('only documented dedicated-page exceptions may use create.tsx or edit.tsx', function (): void {
    $allowlist = [
        'resources/js/pages/admin/roles/create.tsx',
        'resources/js/pages/admin/roles/edit.tsx',
        'resources/js/pages/admin/users/create.tsx',
        'resources/js/pages/admin/users/edit.tsx',
        'resources/js/pages/staff/create.tsx',
        'resources/js/pages/staff/edit.tsx',
    ];

    $pagesDir = resource_path('js/pages');
    $files = File::allFiles($pagesDir);
    $violations = [];

    foreach ($files as $file) {
        if ($file->getExtension() !== 'tsx') {
            continue;
        }

        $filename = $file->getFilename();
        if (! in_array($filename, ['create.tsx', 'edit.tsx'], true)) {
            continue;
        }

        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $relativePath = str_replace('\\', '/', $relativePath);

        if (! in_array($relativePath, $allowlist, true)) {
            $violations[] = "{$relativePath}: undocumented create/edit page — use PageHeader button + <FormDialog> or document exception in docs/frontend/CRUD-INTERACTION-STANDARDS.md";
        }
    }

    expect($violations)->toBeEmpty(implode("\n", $violations));
});

test('no page renders a CreateCard component', function (): void {
    $pagesDir = resource_path('js/pages');
    $files = File::allFiles($pagesDir);
    $violations = [];

    foreach ($files as $file) {
        if ($file->getExtension() !== 'tsx') {
            continue;
        }

        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $contents = File::get($file->getPathname());

        if (preg_match('/<\w*CreateCard\b/', $contents) === 1) {
            $violations[] = "{$relativePath}: renders an inline CreateCard component (use PageHeader button + <FormDialog>)";
        }
    }

    expect($violations)->toBeEmpty(implode("\n", $violations));
});

test('migrated resource list pages use FormDialog instead of inline forms', function (): void {
    $listPages = [
        'resources/js/pages/academic/stages.tsx',
        'resources/js/pages/academic/grade-levels.tsx',
        'resources/js/pages/academic/departments.tsx',
        'resources/js/pages/academic/subject-categories.tsx',
        'resources/js/pages/academic/subjects.tsx',
        'resources/js/pages/academic/subject-offerings.tsx',
        'resources/js/pages/academic/curricula.tsx',
        'resources/js/pages/academic/teaching-plans.tsx',
        'resources/js/pages/academic/classes.tsx',
        'resources/js/pages/academic/classrooms.tsx',
        'resources/js/pages/school-setup/academic-years.tsx',
        'resources/js/pages/school-setup/branches.tsx',
        'resources/js/pages/school-setup/calendar.tsx',
        'resources/js/pages/school-setup/departments.tsx',
        'resources/js/pages/school-setup/grading.tsx',
        'resources/js/pages/school-setup/attendance.tsx',
        'resources/js/pages/staff/classifications.tsx',
        'resources/js/pages/staff/teaching-assignments.tsx',
        'resources/js/pages/staff/floor-supervisors.tsx',
        'resources/js/pages/staff/leave.tsx',
        'resources/js/pages/students/guardians.tsx',
        'resources/js/pages/students/admission-periods.tsx',
        'resources/js/pages/students/enrollments.tsx',
        'resources/js/pages/student-affairs/cases.tsx',
        'resources/js/pages/student-affairs/notes.tsx',
        'resources/js/pages/student-affairs/incidents.tsx',
        'resources/js/pages/student-affairs/discipline.tsx',
        'resources/js/pages/student-affairs/summons.tsx',
        'resources/js/pages/student-affairs/meetings.tsx',
        'resources/js/pages/student-affairs/requests.tsx',
        'resources/js/pages/student-affairs/certificates.tsx',
        'resources/js/pages/student-affairs/transfer-cases.tsx',
        'resources/js/pages/student-affairs/withdrawal-cases.tsx',
        'resources/js/pages/student-affairs/follow-ups.tsx',
        'resources/js/pages/timetable/basic-timings.tsx',
        'resources/js/pages/timetable/class-planning.tsx',
        'resources/js/pages/timetable/builder.tsx',
        'resources/js/pages/timetable/publishing.tsx',
        'resources/js/pages/timetable/history.tsx',
        'resources/js/pages/attendance/index.tsx',
        'resources/js/pages/guardian/attendance.tsx',
        'resources/js/pages/learning/index.tsx',
        'resources/js/pages/learning/space-show.tsx',
    ];

    $violations = [];

    foreach ($listPages as $relativePath) {
        $fullPath = base_path($relativePath);
        if (! File::exists($fullPath)) {
            $violations[] = "{$relativePath}: expected list page file is missing";

            continue;
        }

        $contents = File::get($fullPath);

        if (! str_contains($contents, '<FormDialog')) {
            $violations[] = "{$relativePath}: list page does not use <FormDialog>";
        }

        if (preg_match('/<form\b/', $contents) === 1) {
            $violations[] = "{$relativePath}: renders a raw inline <form> outside <FormDialog>";
        }
    }

    expect($violations)->toBeEmpty(implode("\n", $violations));
});
