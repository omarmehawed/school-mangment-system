import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    Award,
    Bell,
    CalendarClock,
    CheckCircle2,
    ClipboardCheck,
    ClipboardList,
    Clock,
    UserCheck,
    Wallet,
} from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type {
    AttendanceSummary,
    ChildFinancialSummary,
    ParentHomeworkItem,
    ParentPortalBaseProps,
    PortalNotificationItem,
} from './types';
import { formatCurrency, formatDateTime, pickLocale, withChildQuery } from './types';

type ScheduleEntry = {
    id: number;
    period_name_en: string;
    period_name_ar: string;
    start_time: string | null;
    end_time: string | null;
    subject_name_en: string | null;
    subject_name_ar: string | null;
    entry_type: string;
};

type AttendanceRecord = {
    id: number;
    date: string;
    status: string;
    remarks: string | null;
};

type UpcomingExam = {
    id: number;
    code: string;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    duration_minutes: number | null;
    window_start_at: string | null;
    window_end_at: string | null;
    status: string;
};

type LatestTermResult = {
    id: number;
    academic_year_en: string;
    academic_year_ar: string;
    term_name_en: string;
    term_name_ar: string;
    percentage: number;
    grade_label: string | null;
    passed: boolean;
    class_rank: number | null;
};

type Props = ParentPortalBaseProps & {
    today_schedule: ScheduleEntry[];
    today_attendance: AttendanceRecord | null;
    attendance_summary: AttendanceSummary | null;
    upcoming_homework: ParentHomeworkItem[];
    upcoming_exams: UpcomingExam[];
    financial_summary: ChildFinancialSummary | null;
    latest_result: LatestTermResult | null;
    open_summons_count: number;
    recent_notifications: PortalNotificationItem[];
};

export default function ParentHomePage({
    children,
    selected_child_id,
    selectedChild,
    canViewFinancial,
    today_schedule,
    today_attendance,
    attendance_summary,
    upcoming_homework,
    upcoming_exams,
    financial_summary,
    latest_result,
    open_summons_count,
    recent_notifications,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('portal.parent.title'), href: '/portal/parent' }]);

    const attendanceStatusLabel = (status: string): string => {
        switch (status) {
            case 'present':
                return t('portal.parent.status_present');
            case 'absent':
                return t('portal.parent.status_absent');
            case 'late':
                return t('portal.parent.status_late');
            case 'left_early':
                return t('portal.parent.status_left_early');
            default:
                return t('portal.parent.status_excused');
        }
    };

    const attendanceBadgeVariant = (status: string): 'default' | 'destructive' | 'secondary' | 'outline' => {
        if (status === 'present') return 'default';
        if (status === 'absent') return 'destructive';
        return 'secondary';
    };

    const resolveNotificationTitle = (data: Record<string, unknown>): string => {
        const ar = typeof data.title_ar === 'string' ? data.title_ar : '';
        const en = typeof data.title_en === 'string' ? data.title_en : '';
        const plain = typeof data.title === 'string' ? data.title : '';
        return pickLocale(isAr, en, ar) || plain || t('portal.parent.notifications_title');
    };

    const resolveNotificationMessage = (data: Record<string, unknown>): string => {
        const ar = typeof data.message_ar === 'string' ? data.message_ar : '';
        const en = typeof data.message_en === 'string' ? data.message_en : '';
        const plain = typeof data.message === 'string' ? data.message : '';
        return pickLocale(isAr, en, ar) || plain;
    };

    const showFinanceCard = canViewFinancial && financial_summary !== null;

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.home_title')} />

            <PageHeader
                title={t('portal.parent.home_title')}
                description={t('portal.parent.home_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {/* Mini KPI Strip */}
            <div className={`grid gap-4 sm:grid-cols-2 ${showFinanceCard ? 'lg:grid-cols-5' : 'lg:grid-cols-4'}`}>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.kpi_attendance_rate')}</p>
                            <p className="mt-1 text-2xl font-bold text-primary">
                                {attendance_summary ? `${attendance_summary.rate}%` : '—'}
                            </p>
                        </div>
                        <div className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <UserCheck className="size-5" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.kpi_upcoming_homework')}</p>
                            <p className="mt-1 text-2xl font-bold">{upcoming_homework.length}</p>
                        </div>
                        <div className="flex size-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                            <ClipboardList className="size-5" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.kpi_upcoming_exams')}</p>
                            <p className="mt-1 text-2xl font-bold">{upcoming_exams.length}</p>
                        </div>
                        <div className="flex size-10 items-center justify-center rounded-lg bg-violet-50 text-violet-700">
                            <ClipboardCheck className="size-5" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('portal.parent.kpi_open_summons')}</p>
                            <p className="mt-1 text-2xl font-bold">{open_summons_count}</p>
                        </div>
                        <div
                            className={`flex size-10 items-center justify-center rounded-lg ${
                                open_summons_count > 0 ? 'bg-rose-50 text-rose-700' : 'bg-muted text-muted-foreground'
                            }`}
                        >
                            <AlertTriangle className="size-5" />
                        </div>
                    </CardContent>
                </Card>

                {showFinanceCard && financial_summary && (
                    <Card className={financial_summary.overdue_balance > 0 ? 'border-rose-200' : undefined}>
                        <CardContent className="flex items-center justify-between p-4">
                            <div className="min-w-0">
                                <p className="text-xs text-muted-foreground">
                                    {t('portal.parent.kpi_financial_balance')}
                                </p>
                                <p className="mt-1 truncate text-xl font-bold">
                                    {formatCurrency(
                                        financial_summary.outstanding_balance,
                                        financial_summary.currency_code,
                                        locale,
                                    )}
                                </p>
                                {financial_summary.overdue_balance > 0 && (
                                    <p className="text-[11px] font-medium text-rose-600">
                                        {t('portal.parent.overdue_label')}:{' '}
                                        {formatCurrency(
                                            financial_summary.overdue_balance,
                                            financial_summary.currency_code,
                                            locale,
                                        )}
                                    </p>
                                )}
                            </div>
                            <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                <Wallet className="size-5" />
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>

            {/* Today's Attendance & Latest Result Strip */}
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <CheckCircle2 className="size-4 text-primary" />
                            {t('portal.parent.today_attendance')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={withChildQuery('/portal/parent/attendance', selected_child_id)}>
                                {t('portal.parent.view_all')}
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {today_attendance ? (
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3.5">
                                <div className="space-y-1">
                                    <div className="flex items-center gap-2">
                                        <Badge variant={attendanceBadgeVariant(today_attendance.status)}>
                                            {attendanceStatusLabel(today_attendance.status)}
                                        </Badge>
                                        <span className="text-xs text-muted-foreground">{today_attendance.date}</span>
                                    </div>
                                    {today_attendance.remarks && (
                                        <p className="text-xs text-muted-foreground">{today_attendance.remarks}</p>
                                    )}
                                </div>
                                {attendance_summary && (
                                    <div className="flex items-center gap-3 text-xs text-muted-foreground">
                                        <span>
                                            {t('portal.parent.status_present')}: {attendance_summary.present}
                                        </span>
                                        <span>
                                            {t('portal.parent.status_absent')}: {attendance_summary.absent}
                                        </span>
                                        <span>
                                            {t('portal.parent.status_late')}: {attendance_summary.late}
                                        </span>
                                    </div>
                                )}
                            </div>
                        ) : (
                            <p className="py-4 text-center text-sm text-muted-foreground">
                                {t('portal.parent.attendance_not_recorded')}
                            </p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Award className="size-4 text-primary" />
                            {t('portal.parent.latest_result')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={withChildQuery('/portal/parent/results', selected_child_id)}>
                                {t('portal.parent.view_all')}
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {latest_result ? (
                            <div className="flex items-center justify-between gap-4 rounded-lg border p-3.5">
                                <div className="min-w-0 space-y-1">
                                    <p className="truncate font-semibold">
                                        {pickLocale(isAr, latest_result.term_name_en, latest_result.term_name_ar)}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {pickLocale(
                                            isAr,
                                            latest_result.academic_year_en,
                                            latest_result.academic_year_ar,
                                        )}
                                    </p>
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <span className="text-xl font-bold text-primary">{latest_result.percentage}%</span>
                                    {latest_result.grade_label && (
                                        <Badge variant="outline">{latest_result.grade_label}</Badge>
                                    )}
                                    <Badge variant={latest_result.passed ? 'default' : 'destructive'}>
                                        {latest_result.passed
                                            ? t('portal.parent.status_passed')
                                            : t('portal.parent.status_failed')}
                                    </Badge>
                                </div>
                            </div>
                        ) : (
                            <p className="py-4 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_results_yet')}
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Schedule + Homework + Exams + Notifications */}
            <div className="grid gap-6 lg:grid-cols-2">
                {/* Today's Schedule */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <CalendarClock className="size-4 text-primary" />
                            {t('portal.parent.today_schedule')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={withChildQuery('/portal/parent/timetable', selected_child_id)}>
                                {t('portal.parent.view_all')}
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {today_schedule.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_classes_today')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {today_schedule.map((entry) => (
                                    <div
                                        key={entry.id}
                                        className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {pickLocale(isAr, entry.subject_name_en, entry.subject_name_ar) ||
                                                    pickLocale(isAr, entry.period_name_en, entry.period_name_ar)}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {pickLocale(isAr, entry.period_name_en, entry.period_name_ar)}
                                            </p>
                                        </div>
                                        {(entry.start_time || entry.end_time) && (
                                            <Badge variant="outline" className="shrink-0 font-mono text-xs">
                                                <Clock className="me-1 size-3" />
                                                {entry.start_time ?? ''}
                                                {entry.end_time ? ` - ${entry.end_time}` : ''}
                                            </Badge>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Upcoming Homework */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ClipboardList className="size-4 text-primary" />
                            {t('portal.parent.upcoming_homework')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={withChildQuery('/portal/parent/homework', selected_child_id)}>
                                {t('portal.parent.view_all')}
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {upcoming_homework.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_upcoming_homework')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {upcoming_homework.slice(0, 5).map((hw) => (
                                    <div
                                        key={hw.id}
                                        className="flex items-start justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{hw.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {pickLocale(isAr, hw.subject_name_en, hw.subject_name_ar)}
                                            </p>
                                        </div>
                                        {hw.due_at && (
                                            <Badge variant="secondary" className="shrink-0 text-xs">
                                                {formatDateTime(hw.due_at, locale)}
                                            </Badge>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Upcoming Exams */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ClipboardCheck className="size-4 text-primary" />
                            {t('portal.parent.upcoming_exams')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={withChildQuery('/portal/parent/online-exams', selected_child_id)}>
                                {t('portal.parent.view_all')}
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {upcoming_exams.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_upcoming_exams')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {upcoming_exams.slice(0, 5).map((exam) => (
                                    <div
                                        key={exam.id}
                                        className="flex items-start justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">{exam.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {pickLocale(isAr, exam.subject_name_en, exam.subject_name_ar)}
                                            </p>
                                        </div>
                                        {exam.window_start_at && (
                                            <Badge variant="outline" className="shrink-0 text-xs">
                                                {formatDateTime(exam.window_start_at, locale)}
                                            </Badge>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Recent Notifications */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Bell className="size-4 text-primary" />
                            {t('portal.parent.recent_notifications')}
                        </CardTitle>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={withChildQuery('/portal/parent/notifications', selected_child_id)}>
                                {t('portal.parent.view_all')}
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {recent_notifications.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_notifications')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {recent_notifications.slice(0, 5).map((item) => {
                                    const message = resolveNotificationMessage(item.data);
                                    return (
                                        <div
                                            key={item.id}
                                            className={`rounded-lg border p-3 ${
                                                item.read_at === null ? 'border-primary/30 bg-primary/5' : ''
                                            }`}
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <p className="truncate text-sm font-medium">
                                                    {resolveNotificationTitle(item.data)}
                                                </p>
                                                {item.read_at === null && (
                                                    <Badge variant="default" className="shrink-0 text-[10px]">
                                                        {t('portal.parent.unread_badge')}
                                                    </Badge>
                                                )}
                                            </div>
                                            {message && (
                                                <p className="mt-0.5 line-clamp-2 text-xs text-muted-foreground">
                                                    {message}
                                                </p>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
