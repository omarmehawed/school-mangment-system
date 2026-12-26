import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, CheckCircle2, Clock, FileText, Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { TeacherHomeworkProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherHomework({ filters, homework, summary, options }: TeacherHomeworkProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.homework_count'), href: '/teacher/homework' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [classId, setClassId] = useState(filters.school_class_id ? String(filters.school_class_id) : '');
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [status, setStatus] = useState(filters.status ?? '');

    useInstantSearch('/teacher/homework', {
        search: search || undefined,
        school_class_id: classId || undefined,
        subject_id: subjectId || undefined,
        status: status || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/homework',
            {
                search: search || undefined,
                school_class_id: classId || undefined,
                subject_id: subjectId || undefined,
                status: status || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.homework_count')} />

            <PageHeader
                title={t('teacher_portal.homework_title')}
                description={t('teacher_portal.homework_desc')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/learning">
                            {t('teacher_portal.open_learning_workspace')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-3">
                <StatCard label={t('teacher_portal.kpi_total_homework')} value={summary.total_homework} icon={FileText} />
                <StatCard label={t('teacher_portal.kpi_published_homework')} value={summary.published_count} icon={CheckCircle2} />
                <StatCard label={t('teacher_portal.kpi_homework_grading')} value={summary.awaiting_grading_count} icon={Clock} />
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_homework_placeholder')}
                                className="ps-9"
                            />
                        </div>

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
                                <SelectItem value="draft">{t('teacher_portal.status_draft')}</SelectItem>
                                <SelectItem value="published">{t('teacher_portal.status_published')}</SelectItem>
                                <SelectItem value="closed">{t('teacher_portal.status_closed')}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    {homework.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.homework_empty_title')}
                            description={t('teacher_portal.homework_empty_desc')}
                            icon={FileText}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_title')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_class')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_due_date')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_submissions')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {homework.data.map((hw) => (
                                            <TableRow key={hw.id}>
                                                <TableCell>
                                                    <p className="font-medium">{hw.title}</p>
                                                    {hw.lesson_title && (
                                                        <p className="text-xs text-muted-foreground">{hw.lesson_title}</p>
                                                    )}
                                                </TableCell>
                                                <TableCell>{hw.class_name}</TableCell>
                                                <TableCell>{hw.subject_name}</TableCell>
                                                <TableCell className="tabular-nums text-sm">
                                                    {hw.due_at ? formatDate(hw.due_at) : '—'}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex flex-wrap items-center gap-1.5 text-xs">
                                                        <Badge variant="outline" className="tabular-nums">
                                                            {hw.submissions_count} {t('teacher_portal.submitted_label')}
                                                        </Badge>
                                                        {hw.awaiting_grading_count > 0 && (
                                                            <Badge className="bg-amber-100 text-amber-800 tabular-nums">
                                                                {hw.awaiting_grading_count} {t('teacher_portal.awaiting_label')}
                                                            </Badge>
                                                        )}
                                                        <Badge className="bg-emerald-100 text-emerald-800 tabular-nums">
                                                            {hw.graded_count} {t('teacher_portal.graded_label')}
                                                        </Badge>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(hw.status)}>{hw.status}</Badge>
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <Button asChild size="sm" variant="outline">
                                                        <Link href="/learning">{t('teacher_portal.grade_submissions')}</Link>
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={homework.current_page}
                                lastPage={homework.last_page}
                                total={homework.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
