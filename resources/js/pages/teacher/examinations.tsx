import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, BookOpen, CalendarClock, Monitor, Search, ShieldCheck } from 'lucide-react';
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
import type { TeacherExaminationsProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherExaminations({
    filters,
    exams,
    invigilations,
    summary,
    options,
}: TeacherExaminationsProps) {
    const { t, formatDateTime } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.quick_link_examinations'), href: '/teacher/examinations' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [status, setStatus] = useState(filters.status ?? '');

    useInstantSearch('/teacher/examinations', {
        search: search || undefined,
        subject_id: subjectId || undefined,
        status: status || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/examinations',
            {
                search: search || undefined,
                subject_id: subjectId || undefined,
                status: status || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.quick_link_examinations')} />

            <PageHeader
                title={t('teacher_portal.examinations_title')}
                description={t('teacher_portal.examinations_desc')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/examinations">
                            {t('teacher_portal.open_examinations_module')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-3">
                <StatCard label={t('teacher_portal.kpi_total_exams')} value={summary.total_exams} icon={BookOpen} />
                <StatCard label={t('teacher_portal.kpi_upcoming_exams')} value={summary.upcoming_exams_count} icon={CalendarClock} />
                <StatCard label={t('teacher_portal.kpi_invigilation_duties')} value={summary.invigilation_duties_count} icon={ShieldCheck} />
            </div>

            {/* Examinations Table */}
            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-3">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_exams_placeholder')}
                                className="ps-9"
                            />
                        </div>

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
                                <SelectItem value="draft">{t('teacher_portal.status_draft')}</SelectItem>
                                <SelectItem value="scheduled">{t('teacher_portal.status_scheduled')}</SelectItem>
                                <SelectItem value="live">{t('teacher_portal.status_live')}</SelectItem>
                                <SelectItem value="completed">{t('teacher_portal.status_completed')}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    {exams.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.no_upcoming_exams')}
                            description={t('teacher_portal.no_upcoming_exams_desc')}
                            icon={BookOpen}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_title')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_delivery_mode')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_date')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {exams.data.map((exam) => (
                                            <TableRow key={exam.id}>
                                                <TableCell>
                                                    <p className="font-medium">{exam.title}</p>
                                                    <p className="font-mono text-xs text-muted-foreground">{exam.code}</p>
                                                </TableCell>
                                                <TableCell>{exam.subject_name}</TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">{exam.delivery_mode}</Badge>
                                                </TableCell>
                                                <TableCell className="tabular-nums text-xs">
                                                    {exam.window_start_at ? formatDateTime(exam.window_start_at) : '—'}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(exam.status)}>{exam.status}</Badge>
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <div className="flex items-center justify-end gap-1.5">
                                                        {exam.delivery_mode === 'online' && (
                                                            <Button asChild size="sm" variant="outline">
                                                                <Link href={`/examinations/${exam.id}/live-monitor`}>
                                                                    <Monitor className="me-1.5 size-3.5" />
                                                                    {t('teacher_portal.live_monitor')}
                                                                </Link>
                                                            </Button>
                                                        )}
                                                        <Button asChild size="sm" variant="outline">
                                                            <Link href="/examinations">{t('teacher_portal.view_details')}</Link>
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={exams.current_page}
                                lastPage={exams.last_page}
                                total={exams.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>

            {/* Invigilation Duties Section */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('teacher_portal.invigilation_duties_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.invigilation_duties_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {invigilations.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('teacher_portal.no_invigilation_duties')}</p>
                    ) : (
                        <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                            {invigilations.map((duty) => (
                                <div key={duty.id} className="rounded-lg border p-3">
                                    <div className="flex items-start justify-between gap-2">
                                        <p className="text-sm font-semibold">{duty.exam_title ?? duty.exam_code}</p>
                                        <Badge variant="secondary">{duty.role}</Badge>
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">{duty.subject_name}</p>
                                    <p className="mt-1 text-xs text-muted-foreground tabular-nums">
                                        {duty.window_start_at ? formatDateTime(duty.window_start_at) : '—'}
                                    </p>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
