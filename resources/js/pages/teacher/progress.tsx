import { Head, router } from '@inertiajs/react';
import { BookOpen, CheckCircle2, FileText, Search, TrendingUp, Users } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { TeacherProgressProps } from './types';

function percentBadgeClass(value: number | null): string {
    if (value === null) {
        return 'border-transparent bg-slate-100 text-slate-700';
    }
    if (value >= 80) {
        return 'border-transparent bg-emerald-100 text-emerald-800';
    }
    if (value >= 60) {
        return 'border-transparent bg-amber-100 text-amber-800';
    }
    return 'border-transparent bg-red-100 text-red-700';
}

export default function TeacherProgress({ filters, students, summary, options }: TeacherProgressProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.nav_progress'), href: '/teacher/progress' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [classId, setClassId] = useState(filters.school_class_id ? String(filters.school_class_id) : '');
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');

    useInstantSearch('/teacher/progress', {
        search: search || undefined,
        school_class_id: classId || undefined,
        subject_id: subjectId || undefined,
    });

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/progress',
            {
                search: search || undefined,
                school_class_id: classId || undefined,
                subject_id: subjectId || undefined,
                page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.nav_progress')} />

            <PageHeader
                title={t('teacher_portal.progress_title')}
                description={t('teacher_portal.progress_desc')}
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('teacher_portal.kpi_assigned_students')} value={summary.total_students} icon={Users} />
                <StatCard
                    label={t('teacher_portal.kpi_avg_assessment')}
                    value={summary.avg_assessment_percent !== null ? `${summary.avg_assessment_percent}%` : '—'}
                    icon={TrendingUp}
                />
                <StatCard label={t('teacher_portal.kpi_lessons_completed')} value={summary.total_lessons_completed} icon={BookOpen} />
                <StatCard label={t('teacher_portal.kpi_homework_submitted')} value={summary.total_homework_submitted} icon={FileText} />
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="grid gap-3 sm:grid-cols-3">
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
                    </div>

                    {students.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.students_empty_title')}
                            description={t('teacher_portal.students_empty_desc')}
                            icon={CheckCircle2}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_student_name')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_class')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_lessons_completed')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_homework_submitted')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_homework_avg')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_assessment_avg')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_attendance_rate')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {students.data.map((student) => (
                                            <TableRow key={student.student_id}>
                                                <TableCell>
                                                    <p className="font-medium">{student.full_name}</p>
                                                    {student.student_number && (
                                                        <p className="font-mono text-xs text-muted-foreground">{student.student_number}</p>
                                                    )}
                                                </TableCell>
                                                <TableCell>{student.class_name}</TableCell>
                                                <TableCell className="tabular-nums">{student.lessons_completed_count}</TableCell>
                                                <TableCell className="tabular-nums">{student.homework_submitted_count}</TableCell>
                                                <TableCell>
                                                    <Badge className={percentBadgeClass(student.homework_avg_percent)}>
                                                        {student.homework_avg_percent !== null ? `${student.homework_avg_percent}%` : '—'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={percentBadgeClass(student.assessment_avg_percent)}>
                                                        {student.assessment_avg_percent !== null ? `${student.assessment_avg_percent}%` : '—'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={percentBadgeClass(student.attendance_rate_percent)}>
                                                        {student.attendance_rate_percent !== null ? `${student.attendance_rate_percent}%` : '—'}
                                                    </Badge>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={students.current_page}
                                lastPage={students.last_page}
                                total={students.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
