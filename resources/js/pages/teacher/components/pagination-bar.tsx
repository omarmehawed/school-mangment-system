import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useLocale } from '@/lib/i18n';

type PaginationBarProps = {
    currentPage: number;
    lastPage: number;
    total: number;
    onPageChange: (page: number) => void;
};

export function PaginationBar({ currentPage, lastPage, total, onPageChange }: PaginationBarProps) {
    const { t } = useLocale();

    if (lastPage <= 1) {
        return (
            <div className="flex items-center justify-between text-xs text-muted-foreground">
                <span>
                    {t('teacher_portal.total_records')}: {total}
                </span>
            </div>
        );
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-2 pt-2">
            <p className="text-xs text-muted-foreground">
                {t('teacher_portal.pagination_page')} {currentPage} / {lastPage} ({total}{' '}
                {t('teacher_portal.total_records')})
            </p>
            <div className="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={currentPage <= 1}
                    onClick={() => onPageChange(currentPage - 1)}
                >
                    <ChevronLeft className="size-4" />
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
                    <ChevronRight className="size-4" />
                </Button>
            </div>
        </div>
    );
}
