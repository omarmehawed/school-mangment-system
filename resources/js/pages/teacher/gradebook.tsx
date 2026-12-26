import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, Award, CheckCircle2, Clock, FileCheck, Info, Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import type { TeacherGradebookProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherGradebook({
    filters,
    scores,
    readiness,
    summary,
    options,
}: TeacherGradebookProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.quick_link_gradebook'), href: '/teacher/gradebook' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [classId, setClassId] = useState(filters.school_class_id ? String(filters.school_class_id) : '');
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [status, setStatus] = useState(filters.status ?? '');

    useInstantSearch('/teacher/gradebook', {
        search: search || undefined,
        school_class_id: classId || undefined,
        subject_id: subjectId || undefined,
        status: status || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/gradebook',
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
            <Head title={t('teacher_portal.quick_link_gradebook')} />

            <PageHeader
                title={t('teacher_portal.gradebook_title')}
                description={t('teacher_portal.gradebook_desc')}
                actions={
                    <Button asChild size="sm" variant="outline">
                        <Link href="/results">
                            {t('teacher_portal.open_results_workspace')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            {/* Governance Policy Banner: Final official result publication is Administration-only */}
            <Alert className="border-blue-200 bg-blue-50 text-blue-900">
                <Info className="size-4 text-blue-700" />
                <AlertTitle>{t('teacher_portal.gradebook_policy_title')}</AlertTitle>
                <AlertDescription>{t('teacher_portal.gradebook_policy_desc')}</AlertDescription>
            </Alert>

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('teacher_portal.kpi_total_scores')} value={summary.total_scores} icon={Award} />
                <StatCard label={t('teacher_portal.kpi_draft_scores')} value={summary.draft_count} icon={Clock} />
                <StatCard label={t('teacher_portal.kpi_submitted_scores')} value={summary.submitted_count} icon={FileCheck} />
                <StatCard label={t('teacher_portal.kpi_approved_scores')} value={summary.approved_count} icon={CheckCircle2} />
            </div>

            {/* Readiness Matrix */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('teacher_portal.gradebook_readiness_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.gradebook_readiness_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {readiness.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('teacher_portal.no_records')}</p>
                    ) : (
                        <div className="overflow-x-auto rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="text-start">{t('teacher_portal.col_class')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.students_count')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.status_draft')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.status_submitted')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.status_approved')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {readiness.map((row) => (
                                        <TableRow key={`${row.school_class_id}-${row.subject_id}`}>
                                            <TableCell className="font-medium">{row.class_name}</TableCell>
                                            <TableCell>{row.subject_name}</TableCell>
                                            <TableCell className="tabular-nums">{row.total_students}</TableCell>
                                            <TableCell className="tabular-nums text-amber-700">{row.draft_count}</TableCell>
                                            <TableCell className="tabular-nums text-blue-700">{row.submitted_count}</TableCell>
                                            <TableCell className="tabular-nums text-emerald-700">{row.approved_count}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Paginated Assessment Scores */}
            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_students_placeholder')}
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
                                <SelectItem value="submitted">{t('teacher_portal.status_submitted')}</SelectItem>
                                <SelectItem value="approved">{t('teacher_portal.status_approved')}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    {scores.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.gradebook_empty_title')}
                            description={t('teacher_portal.gradebook_empty_desc')}
                            icon={Award}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_student_name')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_class')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_component')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_score')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {scores.data.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <p className="font-medium">{row.student_name}</p>
                                                    {row.student_number && (
                                                        <p className="font-mono text-xs text-muted-foreground">{row.student_number}</p>
                                                    )}
                                                </TableCell>
                                                <TableCell>{row.class_name}</TableCell>
                                                <TableCell>{row.subject_name}</TableCell>
                                                <TableCell>
                                                    <p className="text-sm">{row.component_name ?? row.source_type}</p>
                                                    {row.term_name && (
                                                        <p className="text-xs text-muted-foreground">{row.term_name}</p>
                                                    )}
                                                </TableCell>
                                                <TableCell className="font-semibold tabular-nums">
                                                    {row.score ?? '—'} / {row.max_score ?? '—'}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(row.status)}>{row.status}</Badge>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={scores.current_page}
                                lastPage={scores.last_page}
                                total={scores.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
