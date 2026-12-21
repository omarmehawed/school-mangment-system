import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';

export default function StudentLayout({ children }: { children: ReactNode }) {
    return <WorkspaceLayout variant="student">{children}</WorkspaceLayout>;
}
