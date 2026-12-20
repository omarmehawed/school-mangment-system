import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { useLocale } from '@/lib/i18n';

export function PageLoader({ label }: { label?: string }) {
    const { t } = useLocale();

    return (
        <div className="flex min-h-48 flex-col items-center justify-center gap-3 text-sm text-muted-foreground">
            <Spinner className="size-6" />
            <span>{label ?? t('common.loading')}</span>
        </div>
    );
}

export function TableSkeleton({ rows = 5, columns = 5 }: { rows?: number; columns?: number }) {
    return (
        <div className="space-y-3 rounded-lg border p-4">
            <div className="grid gap-3" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }}>
                {Array.from({ length: columns }).map((_, c) => (
                    <Skeleton key={`h-${c}`} className="h-5 w-3/4" />
                ))}
            </div>
            {Array.from({ length: rows }).map((_, r) => (
                <div key={`r-${r}`} className="grid gap-3" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }}>
                    {Array.from({ length: columns }).map((__, c) => (
                        <Skeleton key={`c-${r}-${c}`} className="h-4 w-full" />
                    ))}
                </div>
            ))}
        </div>
    );
}
