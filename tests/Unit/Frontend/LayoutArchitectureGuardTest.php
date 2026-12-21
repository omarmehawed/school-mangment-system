<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

test('inertia pages never import layout components or render shell/header primitives', function (): void {
    $pagesDir = resource_path('js/pages');
    $files = File::allFiles($pagesDir);

    $violations = [];

    foreach ($files as $file) {
        if ($file->getExtension() !== 'tsx') {
            continue;
        }

        $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        $contents = File::get($file->getPathname());

        if (preg_match('/from\s+[\'"]@\/layouts\//', $contents) === 1) {
            $violations[] = "{$relativePath}: imports a layout from @/layouts/ (layouts must be applied centrally in resources/js/app.tsx)";
        }

        if (preg_match('/\b(AppShell|AppSidebar|AppSidebarHeader|SidebarTrigger)\b/', $contents) === 1) {
            $violations[] = "{$relativePath}: references shell/header primitive directly";
        }
    }

    expect($violations)->toBeEmpty(implode("\n", $violations));
});

test('nested role workspace layouts never wrap themselves in AppLayout or AppShell', function (): void {
    $nestedLayouts = [
        'resources/js/layouts/workspace-layout.tsx',
        'resources/js/layouts/administration/layout.tsx',
        'resources/js/layouts/teacher/layout.tsx',
        'resources/js/layouts/student/layout.tsx',
        'resources/js/layouts/parent/layout.tsx',
        'resources/js/layouts/staff/layout.tsx',
        'resources/js/layouts/settings/layout.tsx',
    ];

    $violations = [];

    foreach ($nestedLayouts as $relativePath) {
        $fullPath = base_path($relativePath);
        if (! File::exists($fullPath)) {
            continue;
        }

        $contents = File::get($fullPath);

        if (preg_match('/(from\s+[\'"]@\/layouts\/app-layout[\'"]|<(AppLayout|AppShell|AppSidebar|AppSidebarHeader)\b)/', $contents) === 1) {
            $violations[] = "{$relativePath}: nested layout must not import AppLayout or render AppLayout/AppShell/AppSidebar/AppSidebarHeader";
        }
    }

    expect($violations)->toBeEmpty(implode("\n", $violations));
});
