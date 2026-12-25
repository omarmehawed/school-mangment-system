import { router, usePage } from '@inertiajs/react';
import { Calendar, Lock, RotateCcw } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { NotificationDropdown } from '@/components/feedback/notification-dropdown';
import { LanguageSwitcher } from '@/components/language-switcher';
import { GlobalSearchTrigger } from '@/components/shared/global-search-modal';
import { ThemeToggle } from '@/components/shared/theme-toggle';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useLocale } from '@/lib/i18n';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

type YearContextProp = {
    selected: { id: number; code: string; name_en: string; name_ar: string; status: string; is_current: boolean };
    current: { id: number; code: string; name_en: string; name_ar: string } | null;
    is_viewing_different: boolean;
    is_read_only: boolean;
} | null;

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const page = usePage<{ academicYearContext?: YearContextProp }>();
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';
    const yearCtx = page.props.academicYearContext ?? null;

    return (
        <div className="flex flex-col">
            <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/50 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6">
                <div className="flex min-w-0 items-center gap-2">
                    <SidebarTrigger className="-ms-1" />
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>

                <div className="flex shrink-0 items-center gap-2">
                    <GlobalSearchTrigger />
                    {yearCtx?.selected && !yearCtx.is_viewing_different && (
                        <Badge variant="outline" className="hidden gap-1.5 font-normal sm:inline-flex">
                            <Calendar className="h-3.5 w-3.5 text-muted-foreground" />
                            <span>{localized(yearCtx.selected)}</span>
                        </Badge>
                    )}
                    <NotificationDropdown />
                    <ThemeToggle />
                    <LanguageSwitcher />
                </div>
            </header>

            {yearCtx?.is_viewing_different && (
                <div className="flex flex-wrap items-center justify-between gap-2 border-b bg-amber-50 px-4 py-2 text-xs text-amber-950 dark:bg-amber-950/40 dark:text-amber-200 md:px-6">
                    <div className="flex flex-wrap items-center gap-2 font-medium">
                        <Calendar className="h-4 w-4 text-amber-700 dark:text-amber-400" />
                        <span>
                            {isAr ? 'تصفح العام الدراسي:' : 'Viewing Academic Year:'}{' '}
                            <strong>{localized(yearCtx.selected)}</strong>
                        </span>
                        {yearCtx.is_read_only && (
                            <Badge variant="outline" className="gap-1 border-amber-400 text-[10px] text-amber-800 dark:text-amber-300">
                                <Lock className="h-3 w-3" />
                                {isAr ? 'وضع القراءة فقط (عام سابق)' : 'Historical Read-Only'}
                            </Badge>
                        )}
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        className="h-7 border-amber-400 bg-background text-xs"
                        onClick={() => router.post('/school-setup/academic-years/reset-context')}
                    >
                        <RotateCcw className="me-1.5 h-3.5 w-3.5" />
                        {isAr ? 'العودة للعام الدراسي الحالي' : 'Return to Current Academic Year'}
                    </Button>
                </div>
            )}
        </div>
    );
}
