import { Head } from '@inertiajs/react';
import { BookOpen, CalendarDays, Clock, GraduationCap } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { ScheduleEntry, TeacherScheduleProps } from './types';

const DAY_KEYS: Record<number, string> = {
    0: 'teacher_portal.day_sunday',
    1: 'teacher_portal.day_monday',
    2: 'teacher_portal.day_tuesday',
    3: 'teacher_portal.day_wednesday',
    4: 'teacher_portal.day_thursday',
    5: 'teacher_portal.day_friday',
    6: 'teacher_portal.day_saturday',
};

const WEEK_ORDER = [0, 1, 2, 3, 4, 5, 6];

export default function TeacherSchedule({
    schedule,
    today_day_of_week,
    today_sessions,
    summary,
}: TeacherScheduleProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.tab_schedule'), href: '/teacher/schedule' },
    ]);

    // Extract unique periods ordered by start_time / period_id
    const periodsMap = new Map<number, { id: number; name: string; start_time: string | null; end_time: string | null }>();
    for (const entry of schedule) {
        if (!periodsMap.has(entry.period_id)) {
            periodsMap.set(entry.period_id, {
                id: entry.period_id,
                name: entry.period_name,
                start_time: entry.start_time,
                end_time: entry.end_time,
            });
        }
    }
    const periods = Array.from(periodsMap.values()).sort((a, b) =>
        (a.start_time ?? '').localeCompare(b.start_time ?? '') || a.id - b.id,
    );

    const activeDays = WEEK_ORDER.filter((d) => schedule.some((s) => s.day_of_week === d));
    const displayDays = activeDays.length > 0 ? activeDays : [0, 1, 2, 3, 4];

    const cellLookup = new Map<string, ScheduleEntry[]>();
    for (const entry of schedule) {
        const key = `${entry.day_of_week}-${entry.period_id}`;
        const list = cellLookup.get(key) ?? [];
        list.push(entry);
        cellLookup.set(key, list);
    }

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.tab_schedule')} />

            <PageHeader
                title={t('teacher_portal.schedule_title')}
                description={t('teacher_portal.schedule_desc')}
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('teacher_portal.kpi_weekly_periods')} value={summary.total_weekly_periods} icon={CalendarDays} />
                <StatCard label={t('teacher_portal.kpi_today_sessions')} value={summary.today_sessions_count} icon={Clock} />
                <StatCard label={t('teacher_portal.kpi_assigned_classes')} value={summary.assigned_classes_count} icon={GraduationCap} />
                <StatCard label={t('teacher_portal.kpi_assigned_subjects')} value={summary.assigned_subjects_count} icon={BookOpen} />
            </div>

            {/* Today's Sessions Highlight */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('teacher_portal.today_sessions_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.today_sessions_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {today_sessions.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('teacher_portal.no_sessions_today')}</p>
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {today_sessions.map((entry) => (
                                <div key={entry.id} className="rounded-lg border bg-primary/5 p-3">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-xs font-medium text-primary">{entry.period_name}</span>
                                        <span className="text-xs text-muted-foreground tabular-nums">
                                            {entry.start_time?.slice(0, 5) ?? '—'} – {entry.end_time?.slice(0, 5) ?? '—'}
                                        </span>
                                    </div>
                                    <p className="mt-1 font-semibold">{entry.subject_name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {entry.class_name}
                                        {entry.classroom_name ? ` · ${entry.classroom_name}` : ''}
                                    </p>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Weekly Timetable Grid (periods across top, days along side) */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('teacher_portal.weekly_grid_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.weekly_grid_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {schedule.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.schedule_empty_title')}
                            description={t('teacher_portal.schedule_empty_desc')}
                            icon={CalendarDays}
                        />
                    ) : (
                        <div className="overflow-x-auto rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="min-w-28 text-start">{t('teacher_portal.col_day')}</TableHead>
                                        {periods.map((period) => (
                                            <TableHead key={period.id} className="min-w-40 text-start">
                                                <div className="font-semibold">{period.name}</div>
                                                <div className="text-xs font-normal text-muted-foreground tabular-nums">
                                                    {period.start_time?.slice(0, 5) ?? ''}
                                                    {period.end_time ? ` – ${period.end_time.slice(0, 5)}` : ''}
                                                </div>
                                            </TableHead>
                                        ))}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {displayDays.map((day) => {
                                        const isToday = day === today_day_of_week;
                                        return (
                                            <TableRow key={day} className={isToday ? 'bg-primary/5' : undefined}>
                                                <TableCell className="font-medium align-top">
                                                    <div className="flex items-center gap-1.5">
                                                        <span>{t(DAY_KEYS[day] ?? 'teacher_portal.day_sunday')}</span>
                                                        {isToday && (
                                                            <Badge className="bg-primary/15 text-primary text-[10px]">
                                                                {t('teacher_portal.today_badge')}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                {periods.map((period) => {
                                                    const entries = cellLookup.get(`${day}-${period.id}`) ?? [];
                                                    return (
                                                        <TableCell key={period.id} className="align-top">
                                                            {entries.length === 0 ? (
                                                                <span className="text-xs text-muted-foreground">—</span>
                                                            ) : (
                                                                <div className="space-y-1.5">
                                                                    {entries.map((entry) => (
                                                                        <div
                                                                            key={entry.id}
                                                                            className="rounded-md border bg-background p-2 shadow-2xs"
                                                                        >
                                                                            <p className="text-xs font-semibold">
                                                                                {entry.subject_name}
                                                                            </p>
                                                                            <p className="text-xs text-muted-foreground">
                                                                                {entry.class_name}
                                                                            </p>
                                                                            {entry.classroom_name && (
                                                                                <p className="text-[11px] text-muted-foreground">
                                                                                    {entry.classroom_name}
                                                                                </p>
                                                                            )}
                                                                        </div>
                                                                    ))}
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                    );
                                                })}
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
