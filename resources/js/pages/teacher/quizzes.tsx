import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, CheckCircle2, ClipboardList, Clock, Search } from 'lucide-react';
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
import type { TeacherQuizzesProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherQuizzes({
    filters,
    quizzes,
    quizzes_module_ready,
    summary,
    options,
}: TeacherQuizzesProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.nav_quizzes'), href: '/teacher/quizzes' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [classId, setClassId] = useState(filters.school_class_id ? String(filters.school_class_id) : '');
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [status, setStatus] = useState(filters.status ?? '');

    useInstantSearch('/teacher/quizzes', {
        search: search || undefined,
        school_class_id: classId || undefined,
        subject_id: subjectId || undefined,
        status: status || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/quizzes',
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

    const classNameMap = new Map(options.classes.map((c) => [c.id, c.name]));
    const subjectNameMap = new Map(options.subjects.map((s) => [s.id, s.name]));

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.nav_quizzes')} />

            <PageHeader
                title={t('teacher_portal.quizzes_title')}
                description={t('teacher_portal.quizzes_desc')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/learning/quizzes">
                            {t('teacher_portal.open_quiz_builder')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-3">
                <StatCard label={t('teacher_portal.kpi_total_quizzes')} value={summary.total_quizzes} icon={ClipboardList} />
                <StatCard label={t('teacher_portal.kpi_published_quizzes')} value={summary.published_count} icon={CheckCircle2} />
                <StatCard label={t('teacher_portal.kpi_quizzes_grading')} value={summary.awaiting_grading_count} icon={Clock} />
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_quizzes_placeholder')}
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

                    {!quizzes_module_ready || quizzes.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.quizzes_empty_title')}
                            description={t('teacher_portal.quizzes_empty_desc')}
                            icon={ClipboardList}
                            action={
                                <Button asChild size="sm" variant="outline">
                                    <Link href="/learning/quizzes">{t('teacher_portal.open_quiz_builder')}</Link>
                                </Button>
                            }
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
                                            <TableHead className="text-start">{t('teacher_portal.col_points')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {quizzes.data.map((quiz) => (
                                            <TableRow key={quiz.id}>
                                                <TableCell className="font-medium">{quiz.title}</TableCell>
                                                <TableCell>{quiz.school_class_id ? (classNameMap.get(quiz.school_class_id) ?? '—') : '—'}</TableCell>
                                                <TableCell>{quiz.subject_id ? (subjectNameMap.get(quiz.subject_id) ?? '—') : '—'}</TableCell>
                                                <TableCell className="tabular-nums text-sm">
                                                    {quiz.due_at ? formatDate(quiz.due_at) : '—'}
                                                </TableCell>
                                                <TableCell className="tabular-nums">{quiz.max_score ?? '—'}</TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(quiz.status)}>{quiz.status}</Badge>
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <Button asChild size="sm" variant="outline">
                                                        <Link href="/learning/quizzes">{t('teacher_portal.open_quiz_builder')}</Link>
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={quizzes.current_page}
                                lastPage={quizzes.last_page}
                                total={quizzes.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
