import { Link, router, usePage } from '@inertiajs/react';
import { Building2, Calendar, Check, ChevronDown, Lock, LogOut, RotateCcw, User as UserIcon } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { NotificationDropdown } from '@/components/feedback/notification-dropdown';
import { LanguageSwitcher } from '@/components/language-switcher';
import { GlobalSearchTrigger } from '@/components/shared/global-search-modal';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useGlobalContext } from '@/hooks/use-global-context';
import { useInitials } from '@/hooks/use-initials';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { useLocale } from '@/lib/i18n';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import type { Auth, BreadcrumbItem as BreadcrumbItemType } from '@/types';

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
    const page = usePage<{ academicYearContext?: YearContextProp; auth?: Auth }>();
    const { locale, localized, t } = useLocale();
    const isAr = locale === 'ar';
    const yearCtx = page.props.academicYearContext ?? null;
    const auth = page.props.auth;
    const user = auth?.user;
    const account = auth?.account;
    const getInitials = useInitials();
    const cleanup = useMobileNavigation();

    const {
        activeBranchId,
        activeBranch,
        branches,
        canSwitchBranch,
        activeAcademicYear,
        academicYears,
    } = useGlobalContext();

    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    const switchBranch = (branchId: number | null) => {
        router.post('/context/branch', { branch_id: branchId }, { preserveScroll: true });
    };

    const switchAcademicYear = (academicYearId: number) => {
        router.post('/context/academic-year', { academic_year_id: academicYearId }, { preserveScroll: true });
    };

    const displayName = account?.full_name ?? user?.name ?? '';
    const avatarUrl = account?.avatar_url ?? user?.avatar ?? undefined;

    return (
        <div className="flex flex-col">
            <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/50 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6">
                <div className="flex min-w-0 items-center gap-2">
                    <SidebarTrigger className="-ms-1 hidden lg:inline-flex" />
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>

                <div className="flex shrink-0 items-center gap-2">
                    <GlobalSearchTrigger />

                    {/* Global Top-Bar Branch Switcher */}
                    {canSwitchBranch && branches.length > 0 && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    className="hidden h-8 gap-1.5 text-xs font-normal sm:inline-flex"
                                    data-test="topbar-branch-switcher"
                                >
                                    <Building2 className="h-3.5 w-3.5 text-muted-foreground" />
                                    <span className="max-w-[120px] truncate">
                                        {activeBranch
                                            ? (isAr ? activeBranch.name_ar : activeBranch.name_en)
                                            : (isAr ? 'جميع الفروع' : 'All Branches')}
                                    </span>
                                    <ChevronDown className="h-3 w-3 text-muted-foreground" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-52">
                                <DropdownMenuItem
                                    onClick={() => switchBranch(null)}
                                    className="flex cursor-pointer items-center justify-between"
                                >
                                    <span>{isAr ? 'جميع الفروع' : 'All Branches'}</span>
                                    {activeBranchId === null && <Check className="h-3.5 w-3.5 text-primary" />}
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                {branches.map((b) => (
                                    <DropdownMenuItem
                                        key={b.id}
                                        onClick={() => switchBranch(b.id)}
                                        className="flex cursor-pointer items-center justify-between"
                                    >
                                        <span className="truncate">{isAr ? b.name_ar : b.name_en}</span>
                                        {activeBranchId === b.id && <Check className="h-3.5 w-3.5 text-primary" />}
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}

                    {/* Global Top-Bar Interactive Academic Year Switcher */}
                    {activeAcademicYear && academicYears.length > 0 && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    className="hidden h-8 gap-1.5 text-xs font-normal sm:inline-flex"
                                    data-test="topbar-year-switcher"
                                >
                                    <Calendar className="h-3.5 w-3.5 text-muted-foreground" />
                                    <span>{localized(activeAcademicYear)}</span>
                                    <ChevronDown className="h-3 w-3 text-muted-foreground" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-52">
                                {academicYears.map((y) => (
                                    <DropdownMenuItem
                                        key={y.id}
                                        onClick={() => switchAcademicYear(y.id)}
                                        className="flex cursor-pointer items-center justify-between"
                                    >
                                        <div className="flex items-center gap-1.5">
                                            <span>{localized(y)}</span>
                                            {y.is_current && (
                                                <Badge variant="secondary" className="px-1 py-0 text-[10px]">
                                                    {isAr ? 'الحالي' : 'Current'}
                                                </Badge>
                                            )}
                                        </div>
                                        {activeAcademicYear.id === y.id && <Check className="h-3.5 w-3.5 text-primary" />}
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}

                    <NotificationDropdown />
                    <LanguageSwitcher />

                    {user ? (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="ghost"
                                    className="flex h-9 items-center gap-2 rounded-full border border-border/60 bg-background px-2 pe-2.5 hover:bg-accent"
                                    data-test="topbar-profile-trigger"
                                >
                                    <Avatar className="h-7 w-7 rounded-full">
                                        <AvatarImage src={avatarUrl} alt={displayName} />
                                        <AvatarFallback className="bg-primary/10 text-[11px] font-semibold text-primary">
                                            {getInitials(displayName)}
                                        </AvatarFallback>
                                    </Avatar>
                                    <span className="hidden max-w-[130px] truncate text-sm font-medium sm:inline">
                                        {displayName}
                                    </span>
                                    <ChevronDown className="h-3.5 w-3.5 text-muted-foreground" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-52 rounded-lg">
                                <DropdownMenuItem asChild>
                                    <Link
                                        href={editProfile()}
                                        prefetch
                                        onClick={cleanup}
                                        className="flex w-full cursor-pointer items-center gap-2"
                                        data-test="topbar-my-profile-link"
                                    >
                                        <UserIcon className="h-4 w-4 text-muted-foreground" />
                                        <span>{t('profile.my_profile')}</span>
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem asChild>
                                    <Link
                                        href={logout()}
                                        method="post"
                                        as="button"
                                        onClick={handleLogout}
                                        className="flex w-full cursor-pointer items-center gap-2 text-destructive focus:text-destructive"
                                        data-test="topbar-sign-out-button"
                                    >
                                        <LogOut className="h-4 w-4" />
                                        <span>{t('profile.sign_out')}</span>
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    ) : null}
                </div>
            </header>

            {yearCtx?.is_viewing_different && (
                <div className="flex flex-wrap items-center justify-between gap-2 border-b bg-amber-50 px-4 py-2 text-xs text-amber-950 md:px-6">
                    <div className="flex flex-wrap items-center gap-2 font-medium">
                        <Calendar className="h-4 w-4 text-amber-700" />
                        <span>
                            {isAr ? 'تصفح العام الدراسي:' : 'Viewing Academic Year:'}{' '}
                            <strong>{localized(yearCtx.selected)}</strong>
                        </span>
                        {yearCtx.is_read_only && (
                            <Badge variant="outline" className="gap-1 border-amber-400 text-[10px] text-amber-800">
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
