import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useLocale } from '@/lib/i18n';

export type LaravelPaginatorLike = {
    current_page?: number;
    last_page?: number;
    total?: number;
    from?: number | null;
    to?: number | null;
    per_page?: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    prev_cursor?: string | null;
    next_cursor?: string | null;
};

type PaginatorModeProps = {
    paginator: LaravelPaginatorLike;
    currentPage?: never;
    lastPage?: never;
    total?: never;
    onPageChange?: never;
};

type CallbackModeProps = {
    paginator?: never;
    currentPage: number;
    lastPage: number;
    total: number;
    onPageChange: (page: number) => void;
};

export type SharedPaginationBarProps = PaginatorModeProps | CallbackModeProps;

/**
 * Unified, RTL-aware pagination bar shared across Administration, Examinations, and Teacher workspaces.
 */
export function PaginationBar(props: SharedPaginationBarProps) {
    const { t, formatNumber } = useLocale();

    if (props.paginator) {
        const { paginator } = props;
        const isCursorMode = paginator.total === undefined || paginator.last_page === undefined;

        if (!isCursorMode && paginator.total === 0) {
            return null;
        }
        if (isCursorMode && !paginator.prev_page_url && !paginator.next_page_url) {
            return null;
        }

        const go = (url: string | null) => {
            if (!url) return;
            router.visit(url, { preserveScroll: true, preserveState: true });
        };

        return (
            <div className="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-xs text-muted-foreground">
                <span>
                    {isCursorMode
                        ? ''
                        : `${t('common.showing')} ${formatNumber(paginator.from ?? 0)}–${formatNumber(paginator.to ?? 0)} / ${formatNumber(paginator.total ?? 0)}`}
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
                    {!isCursorMode && (
                        <span className="px-1 font-medium text-foreground">
                            {formatNumber(paginator.current_page ?? 1)} / {formatNumber(paginator.last_page ?? 1)}
                        </span>
                    )}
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

    const { currentPage, lastPage, total, onPageChange } = props;

    if (lastPage <= 1) {
        return (
            <div className="flex items-center justify-between text-xs text-muted-foreground">
                <span>
                    {t('teacher_portal.total_records')}: {formatNumber(total)}
                </span>
            </div>
        );
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-2 pt-2">
            <p className="text-xs text-muted-foreground">
                {t('teacher_portal.pagination_page')} {formatNumber(currentPage)} / {formatNumber(lastPage)} (
                {formatNumber(total)} {t('teacher_portal.total_records')})
            </p>
            <div className="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={currentPage <= 1}
                    onClick={() => onPageChange(currentPage - 1)}
                >
                    <ChevronLeft className="me-1 size-4 rtl:rotate-180" />
                    {t('teacher_portal.previous')}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={currentPage >= lastPage}
                    onClick={() => onPageChange(currentPage + 1)}
                >
                    {t('teacher_portal.next')}
                    <ChevronRight className="ms-1 size-4 rtl:rotate-180" />
                </Button>
            </div>
        </div>
    );
}
