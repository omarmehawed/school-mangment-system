import { Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Bell,
    Calendar,
    CreditCard,
    FileText,
    GraduationCap,
    Megaphone,
    ShieldAlert,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { useLocale } from '@/lib/i18n';

export type DeferredWidgetsPayload = {
    student_affairs?: {
        recent_students: Array<{
            id: number;
            student_number: string | null;
            name_en: string;
            name_ar: string;
            avatar_url: string | null;
            status: string;
            is_platform_suspended: boolean;
            updated_at: string | null;
            actor: AuditActor;
        }>;
        unblock_requests: Array<{
            id: number;
            name_en: string;
            name_ar: string;
            avatar_url: string | null;
            suspension_type: string | null;
            note: string | null;
            requested_at: string | null;
        }>;
        can_admissions: boolean;
    };
    finance?: {
        currency_code: string;
        cash_drawer_open: boolean;
        cash_drawer_session_number: string | null;
        channels_today: {
            cash: string;
            pos_visa: string;
            online: string;
        };
        latest_payments: Array<{
            id: number;
            reference: string;
            amount: string;
            currency_code: string;
            channel: string;
            student_name_en: string;
            student_name_ar: string;
            receipt_url: string;
            created_at: string | null;
        }>;
    };
    examinations?: {
        upcoming: Array<{
            id: number;
            exam_date: string | null;
            start_time: string | null;
            end_time: string | null;
            room: string | null;
            grade_en: string;
            grade_ar: string;
            subject_en: string;
            subject_ar: string;
        }>;
    };
    attendance?: {
        sessions_today: number;
        submitted_today: number;
    };
    staff_access?: {
        recent_staff: Array<{
            id: number;
            employee_number: string | null;
            name_en: string;
            name_ar: string;
            job_title_en: string | null;
            job_title_ar: string | null;
            avatar_url: string | null;
        }>;
    };
};

export type AnnouncementsWidgetPayload = {
    unread_notifications: number;
    announcements: Array<{
        id: number;
        title_en: string;
        title_ar: string;
        priority: string;
        published_at: string | null;
    }>;
};

export function DashboardWidgetsSkeleton() {
    return (
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {[1, 2].map((i) => (
                <Card key={i} className="bg-white">
                    <CardHeader className="pb-3">
                        <Skeleton className="h-5 w-44" />
                    </CardHeader>
                    <CardContent className="space-y-3">
                        <Skeleton className="h-12 w-full rounded-lg" />
                        <Skeleton className="h-12 w-full rounded-lg" />
                        <Skeleton className="h-12 w-full rounded-lg" />
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}

function ViewAllLink({ href, isAr }: { href: string; isAr: boolean }) {
    return (
        <Button asChild variant="ghost" size="sm" className="h-7 gap-1 px-2 text-xs text-primary">
            <Link href={href}>
                {isAr ? 'عرض الكل' : 'View All'}
                {isAr ? <ArrowLeft className="size-3.5" /> : <ArrowRight className="size-3.5" />}
            </Link>
        </Button>
    );
}

export function StudentAffairsWidgetCard({
    data,
}: {
    data: NonNullable<DeferredWidgetsPayload['student_affairs']>;
}) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card className="bg-white" data-test="widget-student-affairs">
            <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                <CardTitle className="flex items-center gap-2 text-base">
                    <GraduationCap className="size-4 text-primary" />
                    {isAr ? 'شؤون الطلاب والملفات' : 'Students & Admissions Queue'}
                </CardTitle>
                <ViewAllLink href="/students" isAr={isAr} />
            </CardHeader>
            <CardContent className="space-y-4">
                {data.unblock_requests.length > 0 && (
                    <div className="space-y-2 rounded-xl border border-amber-200 bg-amber-50/60 p-3">
                        <p className="flex items-center gap-1.5 text-xs font-semibold text-amber-900">
                            <ShieldAlert className="size-3.5 text-amber-600" />
                            {isAr ? 'طلبات فك إيقاف المنصة' : 'Pending Platform Unblock Requests'}
                        </p>
                        {data.unblock_requests.map((u) => (
                            <Link
                                key={`unblock-${u.id}`}
                                href={`/students/${u.id}`}
                                className="flex items-center justify-between gap-2 rounded-lg bg-white px-2.5 py-2 text-xs shadow-2xs hover:bg-muted/30"
                            >
                                <div className="flex min-w-0 items-center gap-2">
                                    <UserAvatar src={u.avatar_url} name={isAr ? u.name_ar : u.name_en} size="xs" />
                                    <span className="truncate font-medium">{isAr ? u.name_ar : u.name_en}</span>
                                </div>
                                <Badge variant="outline" className="shrink-0 text-[10px]">
                                    {u.suspension_type || 'hold'}
                                </Badge>
                            </Link>
                        ))}
                    </div>
                )}

                <div className="space-y-2">
                    {data.recent_students.length === 0 ? (
                        <p className="py-6 text-center text-xs text-muted-foreground">
                            {isAr ? 'لا توجد تحديثات حديثة للطلاب.' : 'No recent student updates.'}
                        </p>
                    ) : (
                        data.recent_students.map((s) => {
                            const name = isAr ? s.name_ar || s.name_en : s.name_en || s.name_ar;
                            return (
                                <Link
                                    key={s.id}
                                    href={`/students/${s.id}`}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-xl border p-2.5 transition-colors hover:bg-muted/30"
                                >
                                    <div className="flex min-w-0 items-center gap-2.5">
                                        <UserAvatar src={s.avatar_url} name={name} size="sm" />
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">{name}</p>
                                            <AuditAttribution actor={s.actor} timestamp={s.updated_at} action="updated" />
                                        </div>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-1.5">
                                        {s.is_platform_suspended && (
                                            <Badge variant="destructive" className="text-[10px]">
                                                {isAr ? 'موقوف' : 'Hold'}
                                            </Badge>
                                        )}
                                        <Badge variant="outline" className="font-mono text-[10px]">
                                            {s.student_number ?? `#${s.id}`}
                                        </Badge>
                                    </div>
                                </Link>
                            );
                        })
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

export function FinanceCashierWidgetCard({
    data,
}: {
    data: NonNullable<DeferredWidgetsPayload['finance']>;
}) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card className="bg-white" data-test="widget-finance">
            <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                <CardTitle className="flex items-center gap-2 text-base">
                    <Wallet className="size-4 text-emerald-600" />
                    {isAr ? 'الخزينة والتحصيلات اليومية' : 'Finance & Cashier Desk'}
                </CardTitle>
                <ViewAllLink href="/finance" isAr={isAr} />
            </CardHeader>
            <CardContent className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border bg-muted/20 px-3 py-2.5 text-xs">
                    <div className="flex items-center gap-2">
                        <span
                            className={`size-2.5 rounded-full ${data.cash_drawer_open ? 'bg-emerald-500' : 'bg-amber-500'}`}
                        />
                        <span className="font-medium">
                            {data.cash_drawer_open
                                ? isAr
                                    ? `وردية الخزنة مفتوحة (${data.cash_drawer_session_number ?? ''})`
                                    : `Cash Drawer Open (${data.cash_drawer_session_number ?? ''})`
                                : isAr
                                  ? 'وردية الخزنة مغلقة'
                                  : 'Cash Drawer Closed'}
                        </span>
                    </div>
                    <Button asChild size="sm" variant="outline" className="h-7 text-xs">
                        <Link href="/finance?tab=payments">{isAr ? 'تحصيل دفعة' : 'Collect Payment'}</Link>
                    </Button>
                </div>

                {/* 3-Channel Today Mini-Breakdown */}
                <div className="grid grid-cols-3 gap-2 text-center">
                    <div className="rounded-lg border p-2">
                        <p className="text-[10px] text-muted-foreground">{isAr ? 'كاش المدرسة' : 'Cash'}</p>
                        <p className="mt-0.5 text-xs font-bold text-emerald-700" dir="ltr">
                            {data.channels_today.cash}
                        </p>
                    </div>
                    <div className="rounded-lg border p-2">
                        <p className="text-[10px] text-muted-foreground">{isAr ? 'فيزا POS' : 'POS Visa'}</p>
                        <p className="mt-0.5 text-xs font-bold text-sky-700" dir="ltr">
                            {data.channels_today.pos_visa}
                        </p>
                    </div>
                    <div className="rounded-lg border p-2">
                        <p className="text-[10px] text-muted-foreground">{isAr ? 'أونلاين' : 'Online'}</p>
                        <p className="mt-0.5 text-xs font-bold text-violet-700" dir="ltr">
                            {data.channels_today.online}
                        </p>
                    </div>
                </div>

                {/* Latest Payments */}
                <div className="space-y-1.5">
                    {data.latest_payments.length === 0 ? (
                        <p className="py-4 text-center text-xs text-muted-foreground">
                            {isAr ? 'لا توجد مدفوعات مسجلة بعد.' : 'No payments recorded yet.'}
                        </p>
                    ) : (
                        data.latest_payments.map((tx) => (
                            <div
                                key={tx.id}
                                className="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
                            >
                                <div className="min-w-0">
                                    <p className="truncate font-medium">
                                        {isAr ? tx.student_name_ar : tx.student_name_en}
                                    </p>
                                    <p className="font-mono text-[10px] text-muted-foreground">{tx.reference}</p>
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <span className="font-semibold text-emerald-700" dir="ltr">
                                        {tx.amount} {tx.currency_code}
                                    </span>
                                    <a
                                        href={tx.receipt_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[10px] font-medium hover:bg-muted"
                                    >
                                        <FileText className="size-3" />
                                        PDF
                                    </a>
                                </div>
                            </div>
                        ))
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

export function ExaminationsWidgetCard({
    data,
}: {
    data: NonNullable<DeferredWidgetsPayload['examinations']>;
}) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card className="bg-white" data-test="widget-examinations">
            <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                <CardTitle className="flex items-center gap-2 text-base">
                    <Calendar className="size-4 text-primary" />
                    {isAr ? 'الامتحانات القادمة' : 'Upcoming Exam Timetable'}
                </CardTitle>
                <ViewAllLink href="/examinations/timetable" isAr={isAr} />
            </CardHeader>
            <CardContent className="space-y-2">
                {data.upcoming.length === 0 ? (
                    <p className="py-6 text-center text-xs text-muted-foreground">
                        {isAr ? 'لا توجد امتحانات مجدولة قادمة.' : 'No upcoming scheduled exams.'}
                    </p>
                ) : (
                    data.upcoming.map((e) => (
                        <div
                            key={e.id}
                            className="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3 py-2 text-xs"
                        >
                            <div className="min-w-0">
                                <p className="truncate font-semibold">
                                    {isAr ? e.subject_ar : e.subject_en} — {isAr ? e.grade_ar : e.grade_en}
                                </p>
                                {e.room && <p className="text-[11px] text-muted-foreground">{e.room}</p>}
                            </div>
                            <Badge variant="secondary" className="shrink-0 font-mono text-[11px]" dir="ltr">
                                {e.exam_date} · {e.start_time?.slice(0, 5)}
                            </Badge>
                        </div>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

export function AttendanceWidgetCard({
    data,
}: {
    data: NonNullable<DeferredWidgetsPayload['attendance']>;
}) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const pending = Math.max(0, data.sessions_today - data.submitted_today);

    return (
        <Card className="bg-white" data-test="widget-attendance">
            <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                <CardTitle className="flex items-center gap-2 text-base">
                    <UserCheck className="size-4 text-emerald-600" />
                    {isAr ? 'ملخص حضور اليوم' : "Today's Attendance Overview"}
                </CardTitle>
                <ViewAllLink href="/attendance" isAr={isAr} />
            </CardHeader>
            <CardContent className="grid grid-cols-2 gap-3">
                <div className="rounded-xl border bg-emerald-50/40 p-3">
                    <p className="text-xs text-muted-foreground">{isAr ? 'كشوف مرصودة' : 'Submitted Registers'}</p>
                    <p className="mt-1 text-2xl font-bold text-emerald-700">{data.submitted_today}</p>
                </div>
                <div className="rounded-xl border bg-amber-50/40 p-3">
                    <p className="text-xs text-muted-foreground">{isAr ? 'كشوف متبقية' : 'Pending Registers'}</p>
                    <p className="mt-1 text-2xl font-bold text-amber-700">{pending}</p>
                </div>
            </CardContent>
        </Card>
    );
}

export function StaffAccessWidgetCard({
    data,
}: {
    data: NonNullable<DeferredWidgetsPayload['staff_access']>;
}) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card className="bg-white" data-test="widget-staff-access">
            <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                <CardTitle className="flex items-center gap-2 text-base">
                    <Users className="size-4 text-primary" />
                    {isAr ? 'الكادر الوظيفي والمعلمون' : 'Staff & Teachers'}
                </CardTitle>
                <ViewAllLink href="/staff" isAr={isAr} />
            </CardHeader>
            <CardContent className="space-y-2">
                {data.recent_staff.length === 0 ? (
                    <p className="py-6 text-center text-xs text-muted-foreground">
                        {isAr ? 'لا يوجد موظفون مسجلون بعد.' : 'No active staff profiles yet.'}
                    </p>
                ) : (
                    data.recent_staff.map((st) => {
                        const name = isAr ? st.name_ar || st.name_en : st.name_en || st.name_ar;
                        return (
                            <Link
                                key={st.id}
                                href={`/staff/${st.id}`}
                                className="flex items-center justify-between gap-2 rounded-xl border px-3 py-2 text-xs hover:bg-muted/30"
                            >
                                <div className="flex min-w-0 items-center gap-2.5">
                                    <UserAvatar src={st.avatar_url} name={name} size="sm" />
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">{name}</p>
                                        <p className="truncate text-[11px] text-muted-foreground">
                                            {isAr ? st.job_title_ar || st.job_title_en : st.job_title_en || st.job_title_ar}
                                        </p>
                                    </div>
                                </div>
                                {st.employee_number && (
                                    <Badge variant="outline" className="shrink-0 font-mono text-[10px]">
                                        {st.employee_number}
                                    </Badge>
                                )}
                            </Link>
                        );
                    })
                )}
            </CardContent>
        </Card>
    );
}

export function AnnouncementsWidgetCard({ data }: { data: AnnouncementsWidgetPayload }) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card className="bg-white" data-test="widget-announcements">
            <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                <CardTitle className="flex items-center gap-2 text-base">
                    <Megaphone className="size-4 text-primary" />
                    {isAr ? 'الإعلانات وإشعاراتي' : 'School Announcements & Notifications'}
                </CardTitle>
                <div className="flex items-center gap-2">
                    {data.unread_notifications > 0 && (
                        <Badge variant="destructive" className="gap-1 text-[11px]">
                            <Bell className="size-3" />
                            {data.unread_notifications}
                        </Badge>
                    )}
                    <ViewAllLink href="/notifications" isAr={isAr} />
                </div>
            </CardHeader>
            <CardContent className="space-y-2">
                {data.announcements.length === 0 ? (
                    <p className="py-6 text-center text-xs text-muted-foreground">
                        {isAr ? 'لا توجد إعلانات مدرسية حالياً.' : 'No school announcements at the moment.'}
                    </p>
                ) : (
                    data.announcements.map((a) => (
                        <div key={a.id} className="flex items-center justify-between gap-2 rounded-xl border px-3 py-2 text-xs">
                            <p className="truncate font-medium">{isAr ? a.title_ar : a.title_en}</p>
                            <Badge variant={a.priority === 'urgent' ? 'destructive' : 'secondary'} className="shrink-0 text-[10px]">
                                {a.priority}
                            </Badge>
                        </div>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

export function QuickActionIcon({ name }: { name: string }) {
    switch (name) {
        case 'credit-card':
            return <CreditCard className="size-4" />;
        case 'wallet':
            return <Wallet className="size-4" />;
        case 'calendar':
            return <Calendar className="size-4" />;
        case 'user-check':
            return <UserCheck className="size-4" />;
        case 'shield-alert':
            return <ShieldAlert className="size-4" />;
        case 'megaphone':
            return <Megaphone className="size-4" />;
        default:
            return <GraduationCap className="size-4" />;
    }
}
