import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';
import type { BreadcrumbItem } from '@/types';

export default function AdministrationLayout({ children, breadcrumbs = [] }: { children: ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    return (
        <WorkspaceLayout variant="administration" breadcrumbs={breadcrumbs}>
            {children}
        </WorkspaceLayout>
    );
}
