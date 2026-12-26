import { Head, router } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, Clock, UserX } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { formatShortDate, pickLocale } from './types';

type CalendarDay = {
    date: string;
    status: string | null;
    record_id: number | null;
    remarks: string | null;
};

type DailyRecord = {
    id: number;
    date: string;
    status: string;
    remarks: string | null;
};

type SubjectBreakdown = {
    subject_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    present: number;
    absent: number;
    late: number;
    total: number;
    rate: number;
};

type Props = {
    student: StudentProfile;
    month: string;
    summary: {
        present: number;
        absent: number;
        late: number;
        excused: number;
        total: number;
        rate: number;
    };
    calendar_days: CalendarDay[];
    daily_records: DailyRecord[];
    subject_breakdown: SubjectBreakdown[];
};

export default function StudentAttendancePage({
    month,
    summary,
    calendar_days,
    daily_records,
    subject_breakdown,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.attendance_title'), href: '/portal/student/attendance' },
    ]);

    const handleMonthChange = (nextMonth: string) => {
        if (!nextMonth) return;
        router.get('/portal/student/attendance', { month: nextMonth }, { preserveState: true, preserveScroll: true });
    };

    const statusKey = (status: string): TranslationKey => {
        switch (status) {
            case 'present':
                return 'student_portal.status_present';
            case 'absent':
                return 'student_portal.status_absent';
            case 'late':
                return 'student_portal.status_late';
            default:
                return 'student_portal.status_excused';
        }
    };

    const statusPillClass = (status: string | null): string => {
        switch (status) {
            case 'present':
                return 'border-emerald-200 bg-emerald-50 text-emerald-800';
            case 'absent':
                return 'border-rose-200 bg-rose-50 text-rose-800';
            case 'late':
                return 'border-amber-200 bg-amber-50 text-amber-800';
            default:
                return 'border-border bg-muted/30 text-muted-foreground';
        }
    };

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.attendance_title')} />

            <PageHeader
                title={t('student_portal.attendance_title')}
                description={t('student_portal.attendance_subtitle')}
                actions={
                    <div className="flex items-center gap-2">
                        <label htmlFor="attendance-month" className="text-xs font-medium text-muted-foreground">
                            {t('student_portal.select_month')}
                        </label>
                        <Input
                            id="attendance-month"
                            type="month"
                            value={month}
                            onChange={(e) => handleMonthChange(e.target.value)}
                            className="w-44"
                        />
                    </div>
                }
            />

            {/* Summary Cards */}
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-5">
                <Card>
                    <CardContent className="p-4">
                        <p className="text-xs text-muted-foreground">{t('student_portal.attendance_rate')}</p>
                        <p className="mt-1 text-2xl font-bold text-primary">{summary.rate}%</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="p-4">
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <CheckCircle2 className="size-3.5 text-emerald-600" />
                            {t('student_portal.status_present')}
                        </p>
                        <p className="mt-1 text-2xl font-bold">{summary.present}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="p-4">
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <Clock className="size-3.5 text-amber-600" />
                            {t('student_portal.status_late')}
                        </p>
                        <p className="mt-1 text-2xl font-bold">{summary.late}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="p-4">
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <UserX className="size-3.5 text-rose-600" />
                            {t('student_portal.status_absent')}
                        </p>
                        <p className="mt-1 text-2xl font-bold">{summary.absent}</p>
                    </CardContent>
                </Card>
                <Card className="col-span-2 lg:col-span-1">
                    <CardContent className="p-4">
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <CalendarDays className="size-3.5 text-muted-foreground" />
                            {t('student_portal.total_days')}
                        </p>
                        <p className="mt-1 text-2xl font-bold">{summary.total}</p>
                    </CardContent>
                </Card>
            </div>

            {/* Per-Subject Period Attendance Progress Bars */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">{t('student_portal.subject_attendance')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {subject_breakdown.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">
                            {t('student_portal.no_subject_attendance')}
                        </p>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {subject_breakdown.map((item) => (
                                <div key={item.subject_id} className="space-y-2 rounded-lg border p-3.5">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="truncate text-sm font-medium">
                                            {pickLocale(isAr, item.subject_name_en, item.subject_name_ar)}
                                        </span>
                                        <span className="text-xs font-semibold text-primary">{item.rate}%</span>
                                    </div>
                                    <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full rounded-full bg-primary"
                                            style={{ width: `${Math.min(100, Math.max(0, item.rate))}%` }}
                                        />
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                        <span>
                                            {t('student_portal.status_present')}: {item.present}
                                        </span>
                                        <span>•</span>
                                        <span>
                                            {t('student_portal.status_late')}: {item.late}
                                        </span>
                                        <span>•</span>
                                        <span>
                                            {t('student_portal.status_absent')}: {item.absent}
                                        </span>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Monthly Calendar Grid */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">{t('student_portal.monthly_calendar')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="grid grid-cols-5 gap-2 sm:grid-cols-7">
                        {calendar_days.map((day) => {
                            const dayNum = day.date.split('-')[2];
                            return (
                                <div
                                    key={day.date}
                                    className={`flex flex-col items-center justify-center rounded-lg border p-2 text-center ${statusPillClass(day.status)}`}
                                >
                                    <span className="text-xs font-semibold">{dayNum}</span>
                                    <span className="mt-0.5 text-[10px]">
                                        {day.status ? t(statusKey(day.status)) : '—'}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                </CardContent>
            </Card>

            {/* Daily History */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="text-base">{t('student_portal.daily_history')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {daily_records.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">
                            {t('student_portal.no_daily_records')}
                        </p>
                    ) : (
                        <div className="space-y-2">
                            {daily_records.map((rec) => (
                                <div
                                    key={rec.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
                                >
                                    <div>
                                        <p className="text-sm font-medium">{formatShortDate(rec.date, locale)}</p>
                                        {rec.remarks && (
                                            <p className="text-xs text-muted-foreground">
                                                {t('student_portal.remarks')}: {rec.remarks}
                                            </p>
                                        )}
                                    </div>
                                    <Badge
                                        variant={
                                            rec.status === 'present'
                                                ? 'default'
                                                : rec.status === 'absent'
                                                  ? 'destructive'
                                                  : 'secondary'
                                        }
                                    >
                                        {t(statusKey(rec.status))}
                                    </Badge>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
