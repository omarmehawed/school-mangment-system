import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/app-layout';
import { useLocale } from '@/lib/i18n';
import type { BreadcrumbItem } from '@/types';

export type WorkspaceVariant = 'administration' | 'teacher' | 'student' | 'parent' | 'staff';

type WorkspaceLayoutProps = {
    variant: WorkspaceVariant;
    breadcrumbs?: BreadcrumbItem[];
    children: ReactNode;
};

/**
 * Shared foundation for role-based layout variants.
 * Frontend layout selection never grants authorization; Laravel policies remain authoritative.
 */
export function WorkspaceLayout({ variant, breadcrumbs = [], children }: WorkspaceLayoutProps) {
    const { t } = useLocale();

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6" data-workspace={variant}>
                <div className="flex items-center justify-end">
                    <Badge variant="outline" className="text-xs font-normal">
                        {t(`layouts.${variant}`)}
                    </Badge>
                </div>
                {children}
            </div>
        </AppLayout>
    );
}
