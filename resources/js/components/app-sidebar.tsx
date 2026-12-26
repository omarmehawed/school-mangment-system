import { Link, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    Award,
    Bell,
    BookOpen,
    Calendar,
    CalendarClock,
    CheckSquare,
    ChevronRight,
    ClipboardCheck,
    ClipboardList,
    CreditCard,
    FileQuestion,
    FileSpreadsheet,
    FileText,
    FolderOpen,
    GraduationCap,
    Home,
    IdCard,
    Inbox,
    Laptop,
    PackageSearch,
    Receipt,
    StickyNote,
    TrendingUp,
    User as UserIcon,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLogo from '@/components/app-logo';
import { NavUser } from '@/components/nav-user';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    SidebarSeparator,
} from '@/components/ui/sidebar';
import type { NavigationGroupId } from '@/config/navigation';
import { getVisibleNavigationGroups } from '@/config/navigation';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useLocale } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

type PortalNavItem = {
    id: string;
    labelEn: string;
    labelAr: string;
    href: string;
    icon: LucideIcon;
};

const STUDENT_NAV_ITEMS: PortalNavItem[] = [
    { id: 'st-home', labelEn: 'Home', labelAr: 'الرئيسية', href: '/portal/student', icon: Home },
    { id: 'st-subjects', labelEn: 'My Subjects', labelAr: 'موادي الدراسية', href: '/portal/student/subjects', icon: BookOpen },
    { id: 'st-homework', labelEn: 'Homework', labelAr: 'الواجبات', href: '/portal/student/homework', icon: ClipboardList },
    { id: 'st-online-exams', labelEn: 'Online Exams', labelAr: 'الاختبارات الإلكترونية', href: '/examinations/online', icon: Laptop },
    { id: 'st-timetable', labelEn: 'My Timetable', labelAr: 'جدولي الدراسي', href: '/portal/student/timetable', icon: CalendarClock },
    { id: 'st-attendance', labelEn: 'Attendance', labelAr: 'الحضور والغياب', href: '/portal/student/attendance', icon: ClipboardCheck },
    { id: 'st-exam-card', labelEn: 'Exam Card', labelAr: 'بطاقة الامتحان', href: '/portal/student/exam-card', icon: IdCard },
    { id: 'st-results', labelEn: 'Results', labelAr: 'النتائج', href: '/portal/student/results', icon: Award },
    { id: 'st-teachers', labelEn: 'Academic Teachers', labelAr: 'معلمو المواد', href: '/portal/student/teachers', icon: GraduationCap },
    { id: 'st-transfers', labelEn: 'Transfer Requests', labelAr: 'طلبات النقل', href: '/portal/student/transfers', icon: ArrowLeftRight },
    { id: 'st-lost-found', labelEn: 'Lost & Found', labelAr: 'المفقودات', href: '/portal/student/lost-and-found', icon: PackageSearch },
    { id: 'st-notifications', labelEn: 'Notifications', labelAr: 'الإشعارات', href: '/portal/student/notifications', icon: Bell },
    { id: 'st-profile', labelEn: 'My Profile', labelAr: 'ملفي الشخصي', href: '/settings/profile', icon: UserIcon },
];

const PARENT_NAV_ITEMS: PortalNavItem[] = [
    { id: 'pr-home', labelEn: 'Home', labelAr: 'الرئيسية', href: '/portal/parent', icon: Home },
    { id: 'pr-children', labelEn: 'My Children', labelAr: 'أبنائي', href: '/portal/parent/children', icon: Users },
    { id: 'pr-attendance', labelEn: 'Attendance', labelAr: 'الحضور والغياب', href: '/portal/parent/attendance', icon: ClipboardCheck },
    { id: 'pr-timetable', labelEn: 'Timetable', labelAr: 'الجدول الدراسي', href: '/portal/parent/timetable', icon: CalendarClock },
    { id: 'pr-homework', labelEn: 'Homework', labelAr: 'الواجبات', href: '/portal/parent/homework', icon: ClipboardList },
    { id: 'pr-online-exams', labelEn: 'Online Exams', labelAr: 'الاختبارات الإلكترونية', href: '/portal/parent/online-exams', icon: Laptop },
    { id: 'pr-exam-schedule', labelEn: 'Exam Schedule', labelAr: 'جدول الامتحانات', href: '/portal/parent/exam-schedule', icon: Calendar },
    { id: 'pr-results', labelEn: 'Results', labelAr: 'النتائج', href: '/portal/parent/results', icon: Award },
    { id: 'pr-fees', labelEn: 'My Fees', labelAr: 'الرسوم الدراسية', href: '/portal/parent/fees', icon: Receipt },
    { id: 'pr-payments', labelEn: 'Payments', labelAr: 'المدفوعات', href: '/portal/parent/payments', icon: CreditCard },
    { id: 'pr-requests', labelEn: 'Requests', labelAr: 'الطلبات', href: '/portal/parent/requests', icon: Inbox },
    { id: 'pr-transfers', labelEn: 'Transfer Requests', labelAr: 'طلبات النقل', href: '/portal/parent/transfers', icon: ArrowLeftRight },
    { id: 'pr-summons', labelEn: 'Summons', labelAr: 'استدعاءات ولي الأمر', href: '/portal/parent/summons', icon: FileText },
    { id: 'pr-lost-found', labelEn: 'Lost & Found', labelAr: 'المفقودات', href: '/portal/parent/lost-and-found', icon: PackageSearch },
    { id: 'pr-notifications', labelEn: 'Notifications', labelAr: 'الإشعارات', href: '/portal/parent/notifications', icon: Bell },
    { id: 'pr-profile', labelEn: 'My Profile', labelAr: 'ملفي الشخصي', href: '/settings/profile', icon: UserIcon },
];

const TEACHER_NAV_ITEMS: PortalNavItem[] = [
    { id: 'tr-dashboard', labelEn: 'Dashboard', labelAr: 'لوحة التحكم', href: '/teacher', icon: Home },
    { id: 'tr-calendar', labelEn: 'My Calendar & Tasks', labelAr: 'التقويم والمهام', href: '/teacher/calendar', icon: Calendar },
    { id: 'tr-schedule', labelEn: 'My Schedule', labelAr: 'جدولي', href: '/teacher/schedule', icon: CalendarClock },
    { id: 'tr-classes', labelEn: 'My Classes', labelAr: 'فصولي', href: '/teacher/classes', icon: GraduationCap },
    { id: 'tr-students', labelEn: 'My Students', labelAr: 'طلابي', href: '/teacher/students', icon: Users },
    { id: 'tr-subjects', labelEn: 'My Subjects', labelAr: 'موادي', href: '/teacher/subjects', icon: BookOpen },
    { id: 'tr-attendance', labelEn: 'Attendance', labelAr: 'الحضور والغياب', href: '/teacher/attendance', icon: ClipboardCheck },
    { id: 'tr-lessons', labelEn: 'Lessons & Planning', labelAr: 'الدروس والتخطيط', href: '/teacher/lessons', icon: FileText },
    { id: 'tr-resources', labelEn: 'Learning Resources', labelAr: 'المصادر التعليمية', href: '/teacher/resources', icon: FolderOpen },
    { id: 'tr-homework', labelEn: 'Homework', labelAr: 'الواجبات', href: '/teacher/homework', icon: ClipboardList },
    { id: 'tr-qbank', labelEn: 'Question Bank', labelAr: 'بنك الأسئلة', href: '/teacher/question-bank', icon: FileQuestion },
    { id: 'tr-quizzes', labelEn: 'Quizzes & Assessments', labelAr: 'الاختبارات القصيرة', href: '/teacher/quizzes', icon: CheckSquare },
    { id: 'tr-exams', labelEn: 'Examinations', labelAr: 'الامتحانات', href: '/teacher/examinations', icon: Laptop },
    { id: 'tr-gradebook', labelEn: 'Gradebook', labelAr: 'سجل الدرجات', href: '/teacher/gradebook', icon: FileSpreadsheet },
    { id: 'tr-progress', labelEn: 'Student Progress', labelAr: 'تقدم الطلاب', href: '/teacher/progress', icon: TrendingUp },
    { id: 'tr-notes', labelEn: 'Student Notes', labelAr: 'ملاحظات الطلاب', href: '/teacher/notes', icon: StickyNote },
    { id: 'tr-requests', labelEn: 'Requests', labelAr: 'الطلبات', href: '/teacher/requests', icon: Inbox },
    { id: 'tr-profile', labelEn: 'My Profile', labelAr: 'ملفي الشخصي', href: '/settings/profile', icon: UserIcon },
];

export function AppSidebar() {
    const page = usePage<{
        auth?: Auth;
        enabledModules?: string[] | null;
        sidebarBadges?: Record<string, number>;
    }>();
    const permissions = page.props.auth?.permissions ?? [];
    const isSchoolAdministrator = page.props.auth?.is_school_administrator ?? false;
    const roleType = page.props.auth?.account?.role_type ?? (isSchoolAdministrator ? 'administrator' : 'staff');
    const enabledModules = page.props.enabledModules ?? null;
    const { isRtl, locale, t, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const sidebarBadges = page.props.sidebarBadges ?? {};
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

    const portalSidebar = useMemo(() => {
        if (isSchoolAdministrator) {
            return null;
        }
        if (roleType === 'student') {
            return {
                homeHref: '/portal/student',
                label: isAr ? 'بوابة الطالب' : 'Student Portal',
                items: STUDENT_NAV_ITEMS,
            };
        }
        if (roleType === 'parent') {
            return {
                homeHref: '/portal/parent',
                label: isAr ? 'بوابة ولي الأمر' : 'Parent Portal',
                items: PARENT_NAV_ITEMS,
            };
        }
        if (roleType === 'teacher') {
            return {
                homeHref: '/teacher',
                label: isAr ? 'بوابة المعلم' : 'Teacher Portal',
                items: TEACHER_NAV_ITEMS,
            };
        }
        return null;
    }, [isSchoolAdministrator, roleType, isAr]);

    const groups = useMemo(
        () => getVisibleNavigationGroups(permissions, { isSchoolAdministrator, enabledModules }),
        [permissions, isSchoolAdministrator, enabledModules],
    );

    const pinnedGroups = groups.filter((g) => !g.collapsible);
    const collapsibleGroups = groups.filter((g) => g.collapsible);

    const activeGroupId = useMemo<NavigationGroupId | null>(() => {
        for (const group of collapsibleGroups) {
            const hasActive = group.items.some((item) => isCurrentUrl(item.href) || isCurrentOrParentUrl(item.href));
            if (hasActive) {
                return group.id;
            }
        }
        return null;
    }, [collapsibleGroups, isCurrentUrl, isCurrentOrParentUrl]);

    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>(() =>
        activeGroupId ? { [activeGroupId]: true } : {},
    );

    useEffect(() => {
        if (activeGroupId) {
            setOpenGroups((prev) => (prev[activeGroupId] ? prev : { ...prev, [activeGroupId]: true }));
        }
    }, [activeGroupId]);

    const toggleGroup = (id: NavigationGroupId, open: boolean) => {
        setOpenGroups((prev) => ({ ...prev, [id]: open }));
    };

    return (
        <Sidebar side={isRtl ? 'right' : 'left'} collapsible="icon" variant="inset">
            <SidebarHeader className="border-b border-sidebar-border/60 pb-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={portalSidebar ? portalSidebar.homeHref : dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-1 py-2">
                {portalSidebar ? (
                    <SidebarGroup className="px-2 py-0.5">
                        <SidebarGroupLabel className="px-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                            {portalSidebar.label}
                        </SidebarGroupLabel>
                        <SidebarMenu className="gap-0.5">
                            {portalSidebar.items.map((item) => {
                                const Icon = item.icon;
                                const label = isAr ? item.labelAr : item.labelEn;
                                const active =
                                    item.href === portalSidebar.homeHref
                                        ? isCurrentUrl(item.href)
                                        : isCurrentUrl(item.href) || isCurrentOrParentUrl(item.href);

                                return (
                                    <SidebarMenuItem key={item.id}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={active}
                                            tooltip={{ children: label }}
                                            className="h-9 rounded-md font-medium"
                                        >
                                            <Link href={item.href} prefetch>
                                                <Icon className="h-4 w-4 shrink-0" />
                                                <span className="truncate">{label}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                ) : (
                    <>
                        {/* Pinned top-level overview links */}
                        {pinnedGroups.map((group) => (
                            <SidebarGroup key={group.id} className="px-2 py-0.5">
                                <SidebarMenu>
                                    {group.items.map((item) => {
                                        const Icon = item.icon;
                                        const label = t(item.labelKey);
                                        const active = isCurrentUrl(item.href);

                                        return (
                                            <SidebarMenuItem key={item.id}>
                                                <SidebarMenuButton
                                                    asChild
                                                    isActive={active}
                                                    tooltip={{ children: label }}
                                                    className="font-medium"
                                                >
                                                    <Link href={item.href} prefetch>
                                                        <Icon className="h-4 w-4 shrink-0" />
                                                        <span>{label}</span>
                                                    </Link>
                                                </SidebarMenuButton>
                                            </SidebarMenuItem>
                                        );
                                    })}
                                </SidebarMenu>
                            </SidebarGroup>
                        ))}

                        {pinnedGroups.length > 0 && collapsibleGroups.length > 0 && (
                            <SidebarSeparator className="my-1.5 opacity-60" />
                        )}

                        {/* Collapsible categorized dropdown menus */}
                        <SidebarGroup className="px-2 py-0">
                            <SidebarMenu className="gap-1">
                                {collapsibleGroups.map((group) => {
                                    const GroupIcon = group.icon;
                                    const groupLabel = t(group.labelKey);
                                    const isGroupActive = group.id === activeGroupId;
                                    const isOpen = Boolean(openGroups[group.id]);

                                    return (
                                        <Collapsible
                                            key={group.id}
                                            asChild
                                            open={isOpen}
                                            onOpenChange={(open) => toggleGroup(group.id, open)}
                                            className="group/collapsible"
                                        >
                                            <SidebarMenuItem>
                                                <CollapsibleTrigger asChild>
                                                    <SidebarMenuButton
                                                        tooltip={{ children: groupLabel }}
                                                        isActive={isGroupActive && !isOpen}
                                                        className="h-9 rounded-md font-medium text-sidebar-foreground/90 transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-accent/80 data-[active=true]:font-semibold"
                                                    >
                                                        <GroupIcon
                                                            className={`h-4 w-4 shrink-0 ${
                                                                isGroupActive
                                                                    ? 'text-primary'
                                                                    : 'text-sidebar-foreground/65'
                                                            }`}
                                                        />
                                                        <span className="truncate">{groupLabel}</span>
                                                        <span className="ms-auto flex items-center gap-1.5 group-data-[collapsible=icon]:hidden">
                                                            <span className="rounded-full bg-sidebar-accent px-1.5 py-0.5 text-[10px] leading-none font-medium text-sidebar-foreground/70">
                                                                {formatNumber(group.items.length)}
                                                            </span>
                                                            <ChevronRight className="h-3.5 w-3.5 text-sidebar-foreground/60 transition-transform duration-200 rtl:rotate-180 group-data-[state=open]/collapsible:rotate-90" />
                                                        </span>
                                                    </SidebarMenuButton>
                                                </CollapsibleTrigger>

                                                <CollapsibleContent className="overflow-hidden">
                                                    <SidebarMenuSub className="mt-1 space-y-0.5 border-sidebar-border/70">
                                                        {group.items.map((item) => {
                                                            const ItemIcon = item.icon;
                                                            const itemLabel = t(item.labelKey);
                                                            const active = isCurrentUrl(item.href);

                                                            return (
                                                                <SidebarMenuSubItem key={item.id}>
                                                                    <SidebarMenuSubButton
                                                                        asChild
                                                                        isActive={active}
                                                                        className="h-8 rounded-md text-[13px] transition-colors data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground"
                                                                    >
                                                                        <Link href={item.href} prefetch>
                                                                            <ItemIcon className="h-3.5 w-3.5 shrink-0 opacity-75" />
                                                                            <span className="truncate">{itemLabel}</span>
                                                                            {item.id === 'attendance-hub' && sidebarBadges.attendance ? (
                                                                                <span className="ms-auto rounded-full bg-destructive px-1.5 py-0.5 text-[10px] leading-none font-semibold text-destructive-foreground">
                                                                                    {formatNumber(sidebarBadges.attendance)}
                                                                                </span>
                                                                            ) : null}
                                                                            {item.id === 'learning-hub' && sidebarBadges.learning ? (
                                                                                <span className="ms-auto rounded-full bg-amber-600 px-1.5 py-0.5 text-[10px] leading-none font-semibold text-white">
                                                                                    {formatNumber(sidebarBadges.learning)}
                                                                                </span>
                                                                            ) : null}
                                                                        </Link>
                                                                    </SidebarMenuSubButton>
                                                                </SidebarMenuSubItem>
                                                            );
                                                        })}
                                                    </SidebarMenuSub>
                                                </CollapsibleContent>
                                            </SidebarMenuItem>
                                        </Collapsible>
                                    );
                                })}
                            </SidebarMenu>
                        </SidebarGroup>
                    </>
                )}
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border/60 pt-2">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
