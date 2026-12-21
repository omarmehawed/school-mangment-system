import { Badge } from '@/components/ui/badge';
import { useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const STATUS_STYLES: Record<string, string> = {
    active: 'border-transparent bg-success/15 text-success',
    published: 'border-transparent bg-success/15 text-success',
    pending_activation: 'border-transparent bg-warning/20 text-warning-foreground dark:text-warning',
    draft: 'border-transparent bg-warning/20 text-warning-foreground dark:text-warning',
    planned: 'border-transparent bg-info/15 text-info',
    suspended: 'border-transparent bg-destructive/15 text-destructive',
    temporarily_closed: 'border-transparent bg-destructive/15 text-destructive',
    disabled: 'border-transparent bg-muted text-muted-foreground',
    archived: 'border-transparent bg-muted text-muted-foreground',
    closed: 'border-transparent bg-muted text-muted-foreground',
    inactive: 'border-transparent bg-muted text-muted-foreground',
};

export function StatusBadge({ status, className }: { status: string; className?: string }) {
    const { enumLabel } = useLocale();
    const label = enumLabel('status', status);

    return (
        <Badge variant="outline" className={cn('font-medium', STATUS_STYLES[status] ?? '', className)}>
            {label === `enums.status.${status}` ? status : label}
        </Badge>
    );
}
