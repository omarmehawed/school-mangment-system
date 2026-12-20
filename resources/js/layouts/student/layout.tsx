import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';
import type { BreadcrumbItem } from '@/types';

export default function StudentLayout({ children, breadcrumbs = [] }: { children: ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    return (
        <WorkspaceLayout variant="student" breadcrumbs={breadcrumbs}>
            {children}
        </WorkspaceLayout>
    );
}
