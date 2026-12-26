import type { ReactNode } from 'react';
import { WorkspaceLayout } from '@/layouts/workspace-layout';

export function TeacherLayout({ children }: { children: ReactNode }) {
    return (
        <div
            className="min-h-full bg-slate-50/50 text-slate-900"
            data-teacher-workspace="true"
        >
            <WorkspaceLayout variant="teacher">{children}</WorkspaceLayout>
        </div>
    );
}

export default TeacherLayout;
