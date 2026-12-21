import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';

export default function StaffLayout({ children }: { children: ReactNode }) {
    return <WorkspaceLayout variant="staff">{children}</WorkspaceLayout>;
}
