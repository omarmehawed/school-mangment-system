import { BookOpen, CheckCircle2, ClipboardList, School, Users } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import type { AssignedClassItem } from '../types';

type ClassesTabProps = {
    classes: AssignedClassItem[];
};

export function ClassesTab({ classes }: ClassesTabProps) {
    const { t } = useLocale();

    if (classes.length === 0) {
        return (
            <EmptyState
                title={t('teacher_portal.classes_empty_title')}
                description={t('teacher_portal.classes_empty_desc')}
                icon={School}
            />
        );
    }

    return (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {classes.map((cls) => (
                <Card key={cls.school_class_id} className="flex flex-col">
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">{cls.class_name}</CardTitle>
                        <CardDescription>
                            {[cls.grade_level_name, cls.branch_name].filter(Boolean).join(' · ')}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-1 flex-col gap-4">
                        <div className="grid grid-cols-2 gap-2 text-sm">
                            <div className="flex items-center gap-2 rounded-md border p-2">
                                <Users className="size-4 text-muted-foreground" />
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('teacher_portal.students_count')}</p>
                                    <p className="font-semibold tabular-nums">{cls.student_count}</p>
                                </div>
                            </div>
                            <div className="flex items-center gap-2 rounded-md border p-2">
                                <ClipboardList className="size-4 text-muted-foreground" />
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('teacher_portal.attendance_sessions')}</p>
                                    <p className="font-semibold tabular-nums">{cls.attendance_sessions_count}</p>
                                </div>
                            </div>
                            <div className="flex items-center gap-2 rounded-md border p-2">
                                <BookOpen className="size-4 text-muted-foreground" />
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('teacher_portal.homework_count')}</p>
                                    <p className="font-semibold tabular-nums">{cls.homework_count}</p>
                                </div>
                            </div>
                            <div className="flex items-center gap-2 rounded-md border p-2">
                                <CheckCircle2 className="size-4 text-muted-foreground" />
                                <div>
                                    <p className="text-xs text-muted-foreground">{t('teacher_portal.lesson_progress_count')}</p>
                                    <p className="font-semibold tabular-nums">{cls.lesson_progress_count}</p>
                                </div>
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <p className="text-xs font-medium text-muted-foreground">
                                {t('teacher_portal.assigned_subjects_label')}
                            </p>
                            <div className="flex flex-wrap gap-1.5">
                                {cls.subjects.map((subject) => (
                                    <Badge key={subject.id} variant="secondary">
                                        {subject.name}
                                        {subject.weekly_periods ? ` (${subject.weekly_periods})` : ''}
                                    </Badge>
                                ))}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}
