import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';
import type { BreadcrumbItem } from '@/types';

export default function ParentLayout({ children, breadcrumbs = [] }: { children: ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    return (
        <WorkspaceLayout variant="parent" breadcrumbs={breadcrumbs}>
            {children}
        </WorkspaceLayout>
    );
}
