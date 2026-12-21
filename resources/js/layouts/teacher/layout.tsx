import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';

export default function TeacherLayout({ children }: { children: ReactNode }) {
    return <WorkspaceLayout variant="teacher">{children}</WorkspaceLayout>;
}
