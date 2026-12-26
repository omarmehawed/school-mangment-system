import { Deferred, Head, Link, usePage } from '@inertiajs/react';
import {
    Banknote,
    Building2,
    Calendar,
    ClipboardList,
    CreditCard,
    GraduationCap,
    ShieldCheck,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';
import {
    AnnouncementsWidgetCard,
    AttendanceWidgetCard,
    DashboardWidgetsSkeleton,
    ExaminationsWidgetCard,
    FinanceCashierWidgetCard,
    QuickActionIcon,
    StaffAccessWidgetCard,
    StudentAffairsWidgetCard,
    type AnnouncementsWidgetPayload,
    type DeferredWidgetsPayload,
} from './dashboard/components/dashboard-widgets';

type QuickActionItem = {
    id: string;
    label_en: string;
    label_ar: string;
    href: string;
    icon: string;
};

type KpiItem = {
    id: string;
    module: string;
    label_en: string;
    label_ar: string;
    value: string;
    sub_en?: string;
    sub_ar?: string;
    icon: string;
    tone: string;
    href: string;
};

type Props = {
    dashboardContext?: {
        today_iso: string;
        currency_code: string;
        branch_scoped: boolean;
        branch: { id: number; name_en: string; name_ar: string } | null;
    } | null;
    quickActions?: QuickActionItem[];
    kpis?: KpiItem[];
    announcementsWidget?: AnnouncementsWidgetPayload;
    deferredWidgets?: DeferredWidgetsPayload;
};

function KpiIcon({ name }: { name: string }) {
    switch (name) {
        case 'graduation-cap':
            return <GraduationCap className="size-4 text-primary" />;
        case 'clipboard-list':
            return <ClipboardList className="size-4 text-amber-600" />;
        case 'user-check':
            return <UserCheck className="size-4 text-emerald-600" />;
        case 'credit-card':
            return <CreditCard className="size-4 text-emerald-600" />;
        case 'wallet':
            return <Wallet className="size-4 text-primary" />;
        case 'banknote':
            return <Banknote className="size-4 text-primary" />;
        case 'calendar':
            return <Calendar className="size-4 text-primary" />;
        default:
            return <Users className="size-4 text-muted-foreground" />;
    }
}

export default function Dashboard({
    dashboardContext,
    quickActions = [],
    kpis = [],
    announcementsWidget = { unread_notifications: 0, announcements: [] },
    deferredWidgets,
}: Props) {
    const page = usePage<{
        auth: Auth;
        academicYearContext?: { selected?: { name_en: string; name_ar: string } | null } | null;
    }>();
    const user = page.props.auth.user;
    const account = page.props.auth.account;
    const year = page.props.academicYearContext?.selected ?? null;
    const { locale, t, formatDate } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('navigation.dashboard'), href: dashboard() }]);

    const displayName = account?.full_name ?? user.name;
    const avatarUrl = account?.avatar_url ?? user.avatar ?? null;
    const roleLabel = account?.role_label ?? page.props.auth.roles?.[0] ?? (isAr ? 'موظف' : 'Staff');
    const branchName = dashboardContext?.branch
        ? isAr
            ? dashboardContext.branch.name_ar
            : dashboardContext.branch.name_en
        : null;
    const yearName = year ? (isAr ? year.name_ar : year.name_en) : null;

    // Adaptive KPI columns so 1, 2, 3, 4, or 6 KPIs never leave awkward empty slots
    const kpiGridCols =
        kpis.length === 1
            ? 'grid-cols-1 max-w-md'
            : kpis.length === 2
              ? 'grid-cols-1 sm:grid-cols-2'
              : kpis.length === 3
                ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'
                : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4';

    return (
        <>
            <Head title={t('navigation.dashboard')} />
            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Executive Personalized Header Card */}
                <Card
                    className="overflow-hidden border-primary/20 bg-gradient-to-r from-primary/8 via-white to-white shadow-xs"
                    data-test="dynamic-dashboard-header"
                >
                    <CardContent className="flex flex-col gap-4 p-5 md:p-6">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex min-w-0 items-center gap-3.5">
                                <UserAvatar src={avatarUrl} name={displayName} size="xl" eager />
                                <div className="min-w-0 space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h1 className="truncate text-xl font-bold tracking-tight sm:text-2xl">
                                            {isAr ? `مرحباً بعودتك، ${displayName}` : `Welcome back, ${displayName}`}
                                        </h1>
                                        <Badge variant="secondary" className="gap-1">
                                            <ShieldCheck className="size-3.5 text-primary" />
                                            {roleLabel}
                                        </Badge>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                        {branchName && (
                                            <span className="inline-flex items-center gap-1">
                                                <Building2 className="size-3.5" />
                                                {branchName}
                                            </span>
                                        )}
                                        {yearName && (
                                            <span className="inline-flex items-center gap-1">
                                                <Calendar className="size-3.5" />
                                                {yearName}
                                            </span>
                                        )}
                                        {dashboardContext?.today_iso && (
                                            <span>{formatDate(dashboardContext.today_iso)}</span>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Dynamic Permission-Gated Quick Actions */}
                        {quickActions.length > 0 && (
                            <div
                                className="flex flex-wrap items-center gap-2 border-t pt-3.5"
                                data-test="dynamic-quick-actions"
                            >
                                {quickActions.map((act) => (
                                    <Button key={act.id} asChild size="sm" variant="outline" className="bg-white">
                                        <Link href={act.href}>
                                            <QuickActionIcon name={act.icon} />
                                            <span className="ms-1.5">{isAr ? act.label_ar : act.label_en}</span>
                                        </Link>
                                    </Button>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Adaptive Permission-Gated KPI Strip */}
                {kpis.length > 0 && (
                    <div className={`grid gap-4 ${kpiGridCols}`} data-test="dynamic-kpi-strip">
                        {kpis.map((kpi) => (
                            <Link key={kpi.id} href={kpi.href} className="group block">
                                <Card className="h-full bg-white transition-all hover:border-primary/40 hover:shadow-xs">
                                    <CardContent className="p-4">
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="text-xs font-medium text-muted-foreground">
                                                {isAr ? kpi.label_ar : kpi.label_en}
                                            </p>
                                            <KpiIcon name={kpi.icon} />
                                        </div>
                                        <p className="mt-2 text-2xl font-bold tracking-tight text-foreground" dir="ltr">
                                            {kpi.value}
                                        </p>
                                        {(kpi.sub_en || kpi.sub_ar) && (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {isAr ? kpi.sub_ar : kpi.sub_en}
                                            </p>
                                        )}
                                    </CardContent>
                                </Card>
                            </Link>
                        ))}
                    </div>
                )}

                {/* Minimal-Permission Graceful Fallback Banner */}
                {kpis.length === 0 && quickActions.length === 0 && (
                    <Card className="border-primary/20 bg-primary/5" data-test="minimal-workspace-fallback">
                        <CardContent className="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 className="text-base font-semibold">
                                    {isAr ? 'مساحة العمل المخصصة لك' : 'Your Assigned Workspace'}
                                </h2>
                                <p className="mt-0.5 text-sm text-muted-foreground">
                                    {isAr
                                        ? 'تظهر في هذه الصفحة الأدوات والبيانات المصرح بها لدورك فقط. استخدم القائمة للوصول إلى الأقسام المتاحة لك.'
                                        : 'This dashboard displays only the tools and data permitted for your role. Use the navigation menu to access your assigned sections.'}
                                </p>
                            </div>
                            <Button asChild variant="outline" size="sm" className="shrink-0 bg-white">
                                <Link href="/settings/profile">{t('profile.my_profile')}</Link>
                            </Button>
                        </CardContent>
                    </Card>
                )}

                {/* Deferred Heavy Secondary Widgets + Always-Available Announcements */}
                <Deferred data="deferredWidgets" fallback={<DashboardWidgetsSkeleton />}>
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2" data-test="dynamic-widgets-grid">
                        {deferredWidgets?.student_affairs && (
                            <StudentAffairsWidgetCard data={deferredWidgets.student_affairs} />
                        )}
                        {deferredWidgets?.finance && (
                            <FinanceCashierWidgetCard data={deferredWidgets.finance} />
                        )}
                        {deferredWidgets?.examinations && (
                            <ExaminationsWidgetCard data={deferredWidgets.examinations} />
                        )}
                        {deferredWidgets?.attendance && (
                            <AttendanceWidgetCard data={deferredWidgets.attendance} />
                        )}
                        {deferredWidgets?.staff_access && (
                            <StaffAccessWidgetCard data={deferredWidgets.staff_access} />
                        )}
                        <AnnouncementsWidgetCard data={announcementsWidget} />
                    </div>
                </Deferred>
            </div>
        </>
    );
}
