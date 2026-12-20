import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';
import type { BreadcrumbItem } from '@/types';

export default function StaffLayout({ children, breadcrumbs = [] }: { children: ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    return (
        <WorkspaceLayout variant="staff" breadcrumbs={breadcrumbs}>
            {children}
        </WorkspaceLayout>
    );
}
