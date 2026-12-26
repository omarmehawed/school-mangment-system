import type { ReactNode } from 'react';

type PageHeaderProps = {
    title: string;
    description?: string;
    actions?: ReactNode;
    badge?: ReactNode;
};

export function PageHeader({ title, description, actions, badge }: PageHeaderProps) {
    return (
        <div className="flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                    <h1 className="break-words text-xl font-semibold tracking-tight sm:text-2xl">{title}</h1>
                    {badge}
                </div>
                {description && <p className="break-words text-sm text-muted-foreground">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}
