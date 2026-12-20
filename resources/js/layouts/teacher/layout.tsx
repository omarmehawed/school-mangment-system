import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';
import type { BreadcrumbItem } from '@/types';

export default function TeacherLayout({ children, breadcrumbs = [] }: { children: ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    return (
        <WorkspaceLayout variant="teacher" breadcrumbs={breadcrumbs}>
            {children}
        </WorkspaceLayout>
    );
}
