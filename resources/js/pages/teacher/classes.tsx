import { Head, Link } from '@inertiajs/react';
import { BookOpen, ClipboardCheck, FileText, GraduationCap, Users } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { TeacherClassesProps } from './types';

export default function TeacherClasses({ classes, summary }: TeacherClassesProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.tab_classes'), href: '/teacher/classes' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.tab_classes')} />

            <PageHeader
                title={t('teacher_portal.tab_classes')}
                description={t('teacher_portal.classes_page_desc')}
            />

            <div className="grid gap-3 sm:grid-cols-3">
                <StatCard label={t('teacher_portal.kpi_assigned_classes')} value={summary.total_classes} icon={GraduationCap} />
                <StatCard label={t('teacher_portal.kpi_assigned_students')} value={summary.total_students} icon={Users} />
                <StatCard label={t('teacher_portal.kpi_assigned_subjects')} value={summary.total_subjects} icon={BookOpen} />
            </div>

            {classes.length === 0 ? (
                <EmptyState
                    title={t('teacher_portal.classes_empty_title')}
                    description={t('teacher_portal.classes_empty_desc')}
                    icon={GraduationCap}
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {classes.map((cls) => (
                        <Card key={cls.school_class_id} className="flex flex-col justify-between">
                            <CardHeader>
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <CardTitle className="text-base">{cls.class_name}</CardTitle>
                                        <CardDescription>
                                            {cls.grade_level_name}
                                            {cls.branch_name ? ` · ${cls.branch_name}` : ''}
                                        </CardDescription>
                                    </div>
                                    <Badge variant="secondary" className="tabular-nums">
                                        {cls.student_count} {t('teacher_portal.students_count')}
                                    </Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="space-y-1.5">
                                    <p className="text-xs font-medium text-muted-foreground">
                                        {t('teacher_portal.assigned_subjects_label')}
                                    </p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {cls.subjects.map((sub) => (
                                            <Badge key={sub.id} variant="outline" className="text-xs">
                                                {sub.name}
                                                {sub.weekly_periods ? ` (${sub.weekly_periods})` : ''}
                                            </Badge>
                                        ))}
                                    </div>
                                </div>

                                <div className="grid grid-cols-3 gap-2 rounded-lg bg-muted/40 p-2.5 text-center">
                                    <div>
                                        <p className="text-sm font-semibold tabular-nums">{cls.attendance_sessions_count}</p>
                                        <p className="text-[11px] text-muted-foreground">{t('teacher_portal.attendance_sessions')}</p>
                                    </div>
                                    <div>
                                        <p className="text-sm font-semibold tabular-nums">{cls.homework_count}</p>
                                        <p className="text-[11px] text-muted-foreground">{t('teacher_portal.homework_count')}</p>
                                    </div>
                                    <div>
                                        <p className="text-sm font-semibold tabular-nums">{cls.lesson_progress_count}</p>
                                        <p className="text-[11px] text-muted-foreground">{t('teacher_portal.lesson_progress_count')}</p>
                                    </div>
                                </div>

                                <div className="flex flex-wrap gap-2 border-t pt-3">
                                    <Button asChild size="sm" variant="outline" className="flex-1">
                                        <Link href={`/teacher/students?school_class_id=${cls.school_class_id}`}>
                                            <Users className="me-1.5 size-3.5" />
                                            {t('teacher_portal.students_count')}
                                        </Link>
                                    </Button>
                                    <Button asChild size="sm" variant="outline" className="flex-1">
                                        <Link href={`/teacher/attendance?school_class_id=${cls.school_class_id}`}>
                                            <ClipboardCheck className="me-1.5 size-3.5" />
                                            {t('teacher_portal.quick_link_attendance')}
                                        </Link>
                                    </Button>
                                    <Button asChild size="sm" variant="outline" className="flex-1">
                                        <Link href={`/teacher/homework?school_class_id=${cls.school_class_id}`}>
                                            <FileText className="me-1.5 size-3.5" />
                                            {t('teacher_portal.homework_count')}
                                        </Link>
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </div>
    );
}
