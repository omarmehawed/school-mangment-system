import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    ClipboardList,
    Clock,
    ExternalLink,
    FileText,
    User,
} from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentHomeworkItem, StudentProfile } from './types';
import { formatDateTime, pickLocale } from './types';

type LessonResource = {
    id: number;
    title: string;
    description: string | null;
    category: string | null;
    type: string | null;
    external_url: string | null;
    original_name: string | null;
    mime_type: string | null;
};

type WorkspaceLesson = {
    id: number;
    title: string;
    summary: string | null;
    body: string | null;
    objectives: string | null;
    estimated_minutes: number | null;
    display_order: number;
    published_at: string | null;
    completed: boolean;
    completed_at: string | null;
    resources: LessonResource[];
    homework: StudentHomeworkItem[];
};

type WorkspaceUnit = {
    id: number;
    title: string;
    description: string | null;
    objectives: string | null;
    display_order: number;
    lessons: WorkspaceLesson[];
    homework: StudentHomeworkItem[];
};

type Props = {
    student: StudentProfile;
    subject: {
        id: number;
        code: string | null;
        name_en: string;
        name_ar: string;
    };
    teacher: {
        name_en: string;
        name_ar: string;
        email: string | null;
    };
    units: WorkspaceUnit[];
    unassigned_lessons: WorkspaceLesson[];
    subject_homework: StudentHomeworkItem[];
};

export default function StudentSubjectWorkspacePage({
    subject,
    teacher,
    units,
    unassigned_lessons,
    subject_homework,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [expandedUnits, setExpandedUnits] = useState<Record<number, boolean>>(() => {
        const init: Record<number, boolean> = {};
        units.forEach((u, idx) => {
            init[u.id] = idx === 0;
        });
        return init;
    });

    const subjectName = pickLocale(isAr, subject.name_en, subject.name_ar);
    const teacherName = pickLocale(isAr, teacher.name_en, teacher.name_ar);

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.subjects_title'), href: '/portal/student/subjects' },
        { title: subjectName, href: `/portal/student/subjects/${subject.id}` },
    ]);

    const toggleUnit = (unitId: number) => {
        setExpandedUnits((prev) => ({ ...prev, [unitId]: !prev[unitId] }));
    };

    const renderHomeworkList = (items: StudentHomeworkItem[]) => (
        <div className="space-y-2">
            {items.map((hw) => (
                <div key={hw.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border bg-muted/30 p-3">
                    <div className="min-w-0">
                        <p className="font-medium">{hw.title}</p>
                        {hw.due_at && (
                            <p className="text-xs text-muted-foreground">
                                {t('student_portal.due_label')}: {formatDateTime(hw.due_at, locale)}
                            </p>
                        )}
                    </div>
                    <div className="flex items-center gap-2">
                        <Badge variant={hw.bucket === 'submitted' ? 'default' : hw.bucket === 'closed' ? 'secondary' : 'outline'}>
                            {hw.bucket === 'submitted'
                                ? t('student_portal.filter_submitted')
                                : hw.bucket === 'closed'
                                  ? t('student_portal.filter_closed')
                                  : t('student_portal.filter_todo')}
                        </Badge>
                    </div>
                </div>
            ))}
        </div>
    );

    const renderLessonCard = (lesson: WorkspaceLesson) => (
        <div key={lesson.id} className="space-y-3 rounded-lg border bg-background p-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h4 className="font-semibold">{lesson.title}</h4>
                        {lesson.completed ? (
                            <Badge variant="default" className="gap-1">
                                <CheckCircle2 className="size-3" />
                                {t('student_portal.completed')}
                            </Badge>
                        ) : (
                            <Badge variant="secondary">{t('student_portal.in_progress')}</Badge>
                        )}
                    </div>
                    {lesson.summary && <p className="text-sm text-muted-foreground">{lesson.summary}</p>}
                </div>
                {lesson.estimated_minutes && (
                    <Badge variant="outline" className="shrink-0">
                        <Clock className="me-1 size-3" />
                        {lesson.estimated_minutes} {t('student_portal.minutes_short')}
                    </Badge>
                )}
            </div>

            {lesson.objectives && (
                <div className="rounded-md bg-muted/40 p-3 text-sm">
                    <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        {t('student_portal.objectives')}
                    </p>
                    <p className="whitespace-pre-line">{lesson.objectives}</p>
                </div>
            )}

            {lesson.body && <div className="whitespace-pre-line text-sm leading-relaxed">{lesson.body}</div>}

            {lesson.resources.length > 0 && (
                <div className="space-y-2 pt-1">
                    <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        {t('student_portal.lesson_resources')}
                    </p>
                    <div className="grid gap-2 sm:grid-cols-2">
                        {lesson.resources.map((res) => (
                            <div key={res.id} className="flex items-center justify-between gap-2 rounded-md border p-2.5">
                                <div className="flex min-w-0 items-center gap-2">
                                    <FileText className="size-4 shrink-0 text-primary" />
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">{res.title}</p>
                                        {res.description && (
                                            <p className="truncate text-xs text-muted-foreground">{res.description}</p>
                                        )}
                                    </div>
                                </div>
                                {res.external_url && (
                                    <Button size="sm" variant="ghost" asChild className="shrink-0">
                                        <a href={res.external_url} target="_blank" rel="noopener noreferrer">
                                            <ExternalLink className="me-1 size-3.5" />
                                            {t('student_portal.open_link')}
                                        </a>
                                    </Button>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {lesson.homework.length > 0 && (
                <div className="space-y-2 pt-1">
                    <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        {t('student_portal.lesson_homework')}
                    </p>
                    {renderHomeworkList(lesson.homework)}
                </div>
            )}
        </div>
    );

    const hasContent = units.length > 0 || unassigned_lessons.length > 0 || subject_homework.length > 0;

    return (
        <div className="space-y-6">
            <Head title={subjectName} />

            <PageHeader
                title={subjectName}
                description={t('student_portal.workspace_subtitle')}
                badge={
                    subject.code ? (
                        <Badge variant="outline" className="font-mono">
                            {subject.code}
                        </Badge>
                    ) : undefined
                }
                actions={
                    <Button variant="outline" asChild>
                        <Link href="/portal/student/subjects">
                            <ArrowLeft className="me-1.5 size-4 rtl:rotate-180" />
                            {t('student_portal.back_to_subjects')}
                        </Link>
                    </Button>
                }
            />

            {/* Teacher Info Strip */}
            <Card>
                <CardContent className="flex flex-wrap items-center gap-3 p-4 text-sm">
                    <div className="flex items-center gap-2 font-medium">
                        <User className="size-4 text-primary" />
                        <span>{t('student_portal.teacher_label')}:</span>
                        <span>{teacherName || t('student_portal.unassigned_teacher')}</span>
                    </div>
                    {teacher.email && <span className="text-muted-foreground">• {teacher.email}</span>}
                </CardContent>
            </Card>

            {!hasContent ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {t('student_portal.no_units_or_lessons')}
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-6">
                    {/* Expandable Units */}
                    {units.length > 0 && (
                        <div className="space-y-3">
                            <h2 className="flex items-center gap-2 text-lg font-semibold">
                                <BookOpen className="size-5 text-primary" />
                                {t('student_portal.units_section')}
                            </h2>
                            {units.map((unit) => {
                                const isOpen = Boolean(expandedUnits[unit.id]);
                                return (
                                    <Card key={unit.id}>
                                        <CardHeader
                                            className="cursor-pointer select-none py-4"
                                            onClick={() => toggleUnit(unit.id)}
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <div className="space-y-1">
                                                    <CardTitle className="text-base">{unit.title}</CardTitle>
                                                    {unit.description && (
                                                        <p className="text-xs text-muted-foreground">{unit.description}</p>
                                                    )}
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <Badge variant="secondary">
                                                        {unit.lessons.length} {t('student_portal.lessons_count')}
                                                    </Badge>
                                                    {isOpen ? (
                                                        <ChevronUp className="size-4 text-muted-foreground" />
                                                    ) : (
                                                        <ChevronDown className="size-4 text-muted-foreground" />
                                                    )}
                                                </div>
                                            </div>
                                        </CardHeader>
                                        {isOpen && (
                                            <CardContent className="space-y-4 border-t pt-4">
                                                {unit.lessons.length === 0 ? (
                                                    <p className="text-sm text-muted-foreground">
                                                        {t('student_portal.no_lessons_in_unit')}
                                                    </p>
                                                ) : (
                                                    <div className="space-y-3">
                                                        {unit.lessons.map((lesson) => renderLessonCard(lesson))}
                                                    </div>
                                                )}

                                                {unit.homework.length > 0 && (
                                                    <div className="space-y-2 pt-2">
                                                        <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                                            {t('student_portal.unit_homework')}
                                                        </p>
                                                        {renderHomeworkList(unit.homework)}
                                                    </div>
                                                )}
                                            </CardContent>
                                        )}
                                    </Card>
                                );
                            })}
                        </div>
                    )}

                    {/* Unassigned Lessons */}
                    {unassigned_lessons.length > 0 && (
                        <div className="space-y-3">
                            <h2 className="text-lg font-semibold">{t('student_portal.additional_lessons')}</h2>
                            <div className="space-y-3">
                                {unassigned_lessons.map((lesson) => renderLessonCard(lesson))}
                            </div>
                        </div>
                    )}

                    {/* Subject-level Homework */}
                    {subject_homework.length > 0 && (
                        <div className="space-y-3">
                            <h2 className="flex items-center gap-2 text-lg font-semibold">
                                <ClipboardList className="size-5 text-primary" />
                                {t('student_portal.subject_homework_section')}
                            </h2>
                            {renderHomeworkList(subject_homework)}
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
