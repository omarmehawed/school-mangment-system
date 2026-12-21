import type { ReactNode } from 'react';

export type WorkspaceVariant = 'administration' | 'teacher' | 'student' | 'parent' | 'staff';

type WorkspaceLayoutProps = {
    variant: WorkspaceVariant;
    children: ReactNode;
};

/**
 * Shared nested content wrapper for role-based layout variants.
 * Composed inside the single persistent AppLayout via app.tsx (never renders AppShell/AppSidebar/Header).
 * Frontend layout selection never grants authorization; Laravel policies remain authoritative.
 */
export function WorkspaceLayout({ variant, children }: WorkspaceLayoutProps) {
    return (
        <div
            className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6"
            data-workspace={variant}
        >
            {children}
        </div>
    );
}
