import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useLocale } from '@/lib/i18n';
import type { Paginated } from '../types';

type Props<T> = {
    paginator: Paginated<T>;
};

export function PaginationBar<T>({ paginator }: Props<T>) {
    const { t, formatNumber } = useLocale();

    if (paginator.total === 0) {
        return null;
    }

    const go = (url: string | null) => {
        if (!url) {
            return;
        }
        router.visit(url, { preserveScroll: true, preserveState: true });
    };

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-xs text-muted-foreground">
            <span>
                {t('common.showing')} {formatNumber(paginator.from ?? 0)}–{formatNumber(paginator.to ?? 0)} / {formatNumber(paginator.total)}
            </span>
            <div className="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={!paginator.prev_page_url}
                    onClick={() => go(paginator.prev_page_url)}
                >
                    <ChevronLeft className="me-1 h-3.5 w-3.5 rtl:rotate-180" />
                    {t('actions.previous')}
                </Button>
                <span className="px-1 font-medium text-foreground">
                    {formatNumber(paginator.current_page)} / {formatNumber(paginator.last_page)}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={!paginator.next_page_url}
                    onClick={() => go(paginator.next_page_url)}
                >
                    {t('actions.next')}
                    <ChevronRight className="ms-1 h-3.5 w-3.5 rtl:rotate-180" />
                </Button>
            </div>
        </div>
    );
}
