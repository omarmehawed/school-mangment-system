import { Head, Link } from '@inertiajs/react';
import { BookOpen, Clock, FileQuestion, FileText, FolderOpen, GraduationCap } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { TeacherSubjectsProps } from './types';

export default function TeacherSubjects({ subjects, summary }: TeacherSubjectsProps) {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.nav_subjects'), href: '/teacher/subjects' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.nav_subjects')} />

            <PageHeader
                title={t('teacher_portal.subjects_title')}
                description={t('teacher_portal.subjects_desc')}
            />

            <div className="grid gap-3 sm:grid-cols-3">
                <StatCard label={t('teacher_portal.kpi_assigned_subjects')} value={summary.total_subjects} icon={BookOpen} />
                <StatCard label={t('teacher_portal.kpi_weekly_periods')} value={summary.total_weekly_periods} icon={Clock} />
                <StatCard label={t('teacher_portal.kpi_assigned_classes')} value={summary.total_classes} icon={GraduationCap} />
            </div>

            {subjects.length === 0 ? (
                <EmptyState
                    title={t('teacher_portal.subjects_empty_title')}
                    description={t('teacher_portal.subjects_empty_desc')}
                    icon={BookOpen}
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {subjects.map((sub) => (
                        <Card key={sub.subject_id}>
                            <CardHeader>
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <CardTitle className="text-base">{sub.subject_name}</CardTitle>
                                        <CardDescription>
                                            {[sub.subject_code, sub.department_name].filter(Boolean).join(' · ') || '—'}
                                        </CardDescription>
                                    </div>
                                    <Badge variant="secondary" className="tabular-nums">
                                        {sub.total_weekly_periods} {t('teacher_portal.periods_per_week')}
                                    </Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-4 gap-2 rounded-lg bg-muted/40 p-2.5 text-center">
                                    <div>
                                        <p className="text-sm font-semibold tabular-nums">{sub.lessons_count}</p>
                                        <p className="text-[11px] text-muted-foreground">{t('teacher_portal.nav_lessons')}</p>
                                    </div>
                                    <div>
                                        <p className="text-sm font-semibold tabular-nums">{sub.homework_count}</p>
                                        <p className="text-[11px] text-muted-foreground">{t('teacher_portal.homework_count')}</p>
                                    </div>
                                    <div>
                                        <p className="text-sm font-semibold tabular-nums">{sub.questions_count}</p>
                                        <p className="text-[11px] text-muted-foreground">{t('teacher_portal.questions_label')}</p>
                                    </div>
                                    <div>
                                        <p className="text-sm font-semibold tabular-nums">{sub.resources_count}</p>
                                        <p className="text-[11px] text-muted-foreground">{t('teacher_portal.nav_resources')}</p>
                                    </div>
                                </div>

                                <div className="space-y-1.5">
                                    <p className="text-xs font-medium text-muted-foreground">{t('teacher_portal.linked_classes_label')}</p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {sub.classes.map((cls) => (
                                            <Badge key={`${sub.subject_id}-${cls.school_class_id}`} variant="outline" className="text-xs">
                                                {cls.class_name} ({cls.grade_level_name})
                                            </Badge>
                                        ))}
                                    </div>
                                </div>

                                <div className="flex flex-wrap gap-2 border-t pt-3">
                                    <Button asChild size="sm" variant="outline">
                                        <Link href={`/teacher/lessons?subject_id=${sub.subject_id}`}>
                                            <BookOpen className="me-1.5 size-3.5" />
                                            {t('teacher_portal.nav_lessons')}
                                        </Link>
                                    </Button>
                                    <Button asChild size="sm" variant="outline">
                                        <Link href={`/teacher/homework?subject_id=${sub.subject_id}`}>
                                            <FileText className="me-1.5 size-3.5" />
                                            {t('teacher_portal.homework_count')}
                                        </Link>
                                    </Button>
                                    <Button asChild size="sm" variant="outline">
                                        <Link href={`/teacher/question-bank?subject_id=${sub.subject_id}`}>
                                            <FileQuestion className="me-1.5 size-3.5" />
                                            {t('teacher_portal.quick_link_question_bank')}
                                        </Link>
                                    </Button>
                                    <Button asChild size="sm" variant="outline">
                                        <Link href={`/teacher/resources?subject_id=${sub.subject_id}`}>
                                            <FolderOpen className="me-1.5 size-3.5" />
                                            {t('teacher_portal.nav_resources')}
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
