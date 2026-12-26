import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpRight, BookOpen, CheckCircle2, Layers, Search } from 'lucide-react';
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
import type { TeacherLessonsProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherLessons({
    filters,
    spaces,
    units,
    lessons,
    summary,
    options,
}: TeacherLessonsProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.nav_lessons'), href: '/teacher/lessons' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [classId, setClassId] = useState(filters.school_class_id ? String(filters.school_class_id) : '');

    useInstantSearch('/teacher/lessons', {
        search: search || undefined,
        subject_id: subjectId || undefined,
        school_class_id: classId || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/lessons',
            {
                search: search || undefined,
                subject_id: subjectId || undefined,
                school_class_id: classId || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.nav_lessons')} />

            <PageHeader
                title={t('teacher_portal.lessons_title')}
                description={t('teacher_portal.lessons_desc')}
                actions={
                    <Button asChild size="sm">
                        <Link href="/learning">
                            {t('teacher_portal.open_learning_workspace')}
                            <ArrowUpRight className="ms-1.5 size-4" />
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('teacher_portal.kpi_learning_spaces')} value={summary.total_spaces} icon={Layers} />
                <StatCard label={t('teacher_portal.kpi_learning_units')} value={summary.total_units} icon={BookOpen} />
                <StatCard label={t('teacher_portal.kpi_total_lessons')} value={summary.total_lessons} icon={BookOpen} />
                <StatCard label={t('teacher_portal.kpi_published_lessons')} value={summary.published_count} icon={CheckCircle2} />
            </div>

            {/* Learning Spaces & Units Overview */}
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('teacher_portal.learning_spaces_overview')}</CardTitle>
                        <CardDescription>{t('teacher_portal.learning_spaces_overview_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {spaces.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('teacher_portal.no_records')}</p>
                        ) : (
                            <div className="space-y-2">
                                {spaces.slice(0, 6).map((space) => (
                                    <div key={space.id} className="flex items-center justify-between gap-2 rounded-lg border p-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">
                                                {space.subject_name} · {space.class_name}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {space.content_set_title ?? space.grade_level_name}
                                            </p>
                                        </div>
                                        <Badge className={statusBadgeClass(space.status)}>{space.status}</Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('teacher_portal.learning_units_overview')}</CardTitle>
                        <CardDescription>{t('teacher_portal.learning_units_overview_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {units.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('teacher_portal.no_records')}</p>
                        ) : (
                            <div className="space-y-2">
                                {units.slice(0, 6).map((unit) => (
                                    <div key={unit.id} className="flex items-center justify-between gap-2 rounded-lg border p-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">{unit.title}</p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {unit.subject_name ?? '—'}
                                            </p>
                                        </div>
                                        <Badge variant="secondary" className="tabular-nums">
                                            {unit.lessons_count} {t('teacher_portal.nav_lessons')}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Lessons Table */}
            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_lessons_placeholder')}
                                className="ps-9"
                            />
                        </div>
                        <Select value={subjectId || 'all'} onValueChange={(v) => setSubjectId(v === 'all' ? '' : v)}>
                            <SelectTrigger className="w-full sm:w-52">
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
                        <Select value={classId || 'all'} onValueChange={(v) => setClassId(v === 'all' ? '' : v)}>
                            <SelectTrigger className="w-full sm:w-52">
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
                    </div>

                    {lessons.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.lessons_empty_title')}
                            description={t('teacher_portal.lessons_empty_desc')}
                            icon={BookOpen}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_title')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_unit')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_publications')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {lessons.data.map((lesson) => (
                                            <TableRow key={lesson.id}>
                                                <TableCell>
                                                    <p className="font-medium">{lesson.title}</p>
                                                    {lesson.summary && (
                                                        <p className="line-clamp-1 text-xs text-muted-foreground">{lesson.summary}</p>
                                                    )}
                                                </TableCell>
                                                <TableCell>{lesson.unit_title ?? '—'}</TableCell>
                                                <TableCell>{lesson.subject_name ?? '—'}</TableCell>
                                                <TableCell>
                                                    <div className="flex flex-wrap gap-1">
                                                        {lesson.publications.length === 0 ? (
                                                            <Badge variant="outline">{t('teacher_portal.status_draft')}</Badge>
                                                        ) : (
                                                            lesson.publications.map((pub) => (
                                                                <Badge key={pub.id} className={statusBadgeClass(pub.status)}>
                                                                    {pub.class_name}: {pub.status}
                                                                </Badge>
                                                            ))
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <Button asChild size="sm" variant="outline">
                                                        <Link href="/learning">
                                                            {t('teacher_portal.manage_in_lms')}
                                                        </Link>
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={lessons.current_page}
                                lastPage={lessons.last_page}
                                total={lessons.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
