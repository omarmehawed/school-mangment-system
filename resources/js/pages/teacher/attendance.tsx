import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, CheckCircle2, ClipboardCheck, Clock, Lock } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { TeacherAttendanceProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherAttendance({
    filters,
    sessions,
    today_sessions,
    summary,
    options,
}: TeacherAttendanceProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.quick_link_attendance'), href: '/teacher/attendance' },
    ]);

    const [classId, setClassId] = useState(filters.school_class_id ? String(filters.school_class_id) : '');
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');

    useInstantSearch('/teacher/attendance', {
        school_class_id: classId || undefined,
        subject_id: subjectId || undefined,
        status: status || undefined,
        date_from: dateFrom || undefined,
        date_to: dateTo || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/attendance',
            {
                school_class_id: classId || undefined,
                subject_id: subjectId || undefined,
                status: status || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.quick_link_attendance')} />

            <PageHeader
                title={t('teacher_portal.attendance_title')}
                description={t('teacher_portal.attendance_desc')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/attendance">
                            {t('teacher_portal.open_attendance_register')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label={t('teacher_portal.kpi_total_sessions')} value={summary.total_sessions} icon={ClipboardCheck} />
                <StatCard label={t('teacher_portal.kpi_today_recorded')} value={summary.today_recorded_count} icon={Clock} />
                <StatCard label={t('teacher_portal.kpi_open_sessions')} value={summary.open_sessions} icon={ClipboardCheck} />
                <StatCard label={t('teacher_portal.kpi_submitted_sessions')} value={summary.submitted_sessions} icon={CheckCircle2} />
                <StatCard label={t('teacher_portal.kpi_locked_sessions')} value={summary.locked_sessions} icon={Lock} />
            </div>

            {/* Today's Sessions Quick-Open Strip */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('teacher_portal.today_attendance_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.today_attendance_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {today_sessions.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('teacher_portal.no_sessions_today')}</p>
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {today_sessions.map((item) => (
                                <div
                                    key={`${item.school_class_id}-${item.subject_id}`}
                                    className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold">{item.class_name}</p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {item.subject_name} · {item.recorded_count}/{item.total_students}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <Badge className={statusBadgeClass(item.status)}>
                                            {t(`teacher_portal.attendance_status_${item.status}`)}
                                        </Badge>
                                        <Button asChild size="sm" variant="outline">
                                            <Link href="/attendance">
                                                <ArrowUpRight className="size-3.5" />
                                            </Link>
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Filters + Past Attendance Sessions Table */}
            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <Select value={classId || 'all'} onValueChange={(v) => setClassId(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_classes')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_classes')}</SelectItem>
                                {options.classes.map((cls) => (
                                    <SelectItem key={cls.id} value={String(cls.id)}>
                                        {cls.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={subjectId || 'all'} onValueChange={(v) => setSubjectId(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_subjects')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_subjects')}</SelectItem>
                                {options.subjects.map((sub) => (
                                    <SelectItem key={sub.id} value={String(sub.id)}>
                                        {sub.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={status || 'all'} onValueChange={(v) => setStatus(v === 'all' ? '' : v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.filter_all_statuses')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_statuses')}</SelectItem>
                                <SelectItem value="open">{t('teacher_portal.attendance_status_open')}</SelectItem>
                                <SelectItem value="submitted">{t('teacher_portal.attendance_status_submitted')}</SelectItem>
                                <SelectItem value="locked">{t('teacher_portal.attendance_status_locked')}</SelectItem>
                            </SelectContent>
                        </Select>

                        <Input
                            type="date"
                            value={dateFrom}
                            onChange={(e) => setDateFrom(e.target.value)}
                            aria-label={t('teacher_portal.filter_date_from')}
                        />
                        <Input
                            type="date"
                            value={dateTo}
                            onChange={(e) => setDateTo(e.target.value)}
                            aria-label={t('teacher_portal.filter_date_to')}
                        />
                    </div>

                    {sessions.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.attendance_empty_title')}
                            description={t('teacher_portal.attendance_empty_desc')}
                            icon={ClipboardCheck}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_date')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_class')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_present')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_absent')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_late')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {sessions.data.map((session) => (
                                            <TableRow key={session.id}>
                                                <TableCell className="tabular-nums">{formatDate(session.session_date)}</TableCell>
                                                <TableCell className="font-medium">{session.class_name}</TableCell>
                                                <TableCell>{session.subject_name ?? '—'}</TableCell>
                                                <TableCell className="tabular-nums text-emerald-700">{session.present_count}</TableCell>
                                                <TableCell className="tabular-nums text-red-700">{session.absent_count}</TableCell>
                                                <TableCell className="tabular-nums text-amber-700">{session.late_count}</TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(session.status)}>
                                                        {t(`teacher_portal.attendance_status_${session.status}`)}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <Button asChild size="sm" variant="outline">
                                                        <Link href="/attendance">
                                                            {t('teacher_portal.open_register')}
                                                        </Link>
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={sessions.current_page}
                                lastPage={sessions.last_page}
                                total={sessions.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
