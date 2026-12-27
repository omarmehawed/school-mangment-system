import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type MobileCardField = {
    label: ReactNode;
    value: ReactNode;
    fullWidth?: boolean;
};

type MobileRecordCardProps = {
    /** Leading visual: UserAvatar or compact rounded icon container */
    avatar?: ReactNode;
    /** Optional selection checkbox for tables with bulk actions */
    checkbox?: ReactNode;
    /** Primary bold title */
    title: ReactNode;
    /** Muted subtitle underneath the title (code, email, reference #) */
    subtitle?: ReactNode;
    /** Status badge aligned cleanly on the end side */
    status?: ReactNode;
    /** Middle 2-column key/value metadata rows */
    fields?: MobileCardField[];
    /** Optional custom content block between metadata and actions */
    children?: ReactNode;
    /** Bottom actions bar separated by border-t */
    actions?: ReactNode;
    /** Highlight card when selected */
    selected?: boolean;
    className?: string;
};

export function MobileRecordCard({
    avatar,
    checkbox,
    title,
    subtitle,
    status,
    fields = [],
    children,
    actions,
    selected = false,
    className,
}: MobileRecordCardProps) {
    return (
        <div
            className={cn(
                'rounded-xl border bg-white p-3.5 shadow-xs transition-colors',
                selected && 'border-primary/50 bg-primary/[0.02] ring-1 ring-primary/20',
                className,
            )}
        >
            {/* Top Header Row: Checkbox + Avatar + Title/Subtitle + Status */}
            <div className="flex items-start justify-between gap-2.5">
                <div className="flex min-w-0 flex-1 items-start gap-2.5">
                    {checkbox && <div className="mt-0.5 shrink-0">{checkbox}</div>}
                    {avatar && <div className="shrink-0">{avatar}</div>}
                    <div className="min-w-0 flex-1">
                        <div className="truncate text-sm font-semibold text-foreground">{title}</div>
                        {subtitle && (
                            <div className="mt-0.5 truncate text-xs text-muted-foreground">{subtitle}</div>
                        )}
                    </div>
                </div>
                {status && <div className="shrink-0">{status}</div>}
            </div>

            {/* Middle Metadata Grid (2-column clean key-value rows) */}
            {fields.length > 0 && (
                <div className="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 border-t border-border/60 pt-2.5 text-xs">
                    {fields.map((field, idx) => (
                        <div key={idx} className={cn('min-w-0', field.fullWidth && 'col-span-2')}>
                            <div className="text-[11px] text-muted-foreground">{field.label}</div>
                            <div className="mt-0.5 break-words font-medium text-foreground">{field.value}</div>
                        </div>
                    ))}
                </div>
            )}

            {children && <div className="mt-2.5">{children}</div>}

            {/* Bottom Actions Bar */}
            {actions && (
                <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-border/60 pt-3 [&>*]:min-h-9">
                    {actions}
                </div>
            )}
        </div>
    );
}
