import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';

export default function AdministrationLayout({ children }: { children: ReactNode }) {
    return <WorkspaceLayout variant="administration">{children}</WorkspaceLayout>;
}
