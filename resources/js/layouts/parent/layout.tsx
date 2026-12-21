import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';

export default function ParentLayout({ children }: { children: ReactNode }) {
    return <WorkspaceLayout variant="parent">{children}</WorkspaceLayout>;
}
