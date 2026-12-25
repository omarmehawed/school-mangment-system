import { Head, Link, router, useForm } from '@inertiajs/react';
import { Copy, Edit, Plus, Send } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';

type Props = {
    space: {
        id: number;
        learning_content_set_id: number;
        class_name_en: string;
        class_name_ar: string;
        grade_name_en: string;
        grade_name_ar: string;
        subject_name_en: string;
        subject_name_ar: string;
        academic_year_id: number;
        academic_year_en: string;
        status: string;
    };
    units: Array<{ id: number; title: string; description: string | null; display_order: number; status: string }>;
    lessons: Array<{
        id: number;
        learning_unit_id: number | null;
        title: string;
        summary: string | null;
        estimated_minutes: number | null;
        display_order: number;
        updated_by_name: string | null;
        publication_status: string;
        publish_at: string | null;
        resources_count: number;
    }>;
    siblingSpaces: Array<{ id: number; class_name_en: string; class_name_ar: string }>;
    homeworks: Array<{
        id: number;
        title: string;
        submission_type: string;
        due_at: string | null;
        max_score: string | null;
        status: string;
        submissions_count: number;
        completion_marks_count: number;
    }>;
    studentsProgress: Array<{
        student_id: number;
        student_number: string;
        student_name: string;
        progress: {
            published_lessons: number;
            viewed_lessons: number;
            completed_lessons: number;
            homework_assigned: number;
            homework_submitted: number;
            homework_graded: number;
        } | null;
    }>;
    academicYears: Array<{ id: number; name_en: string; name_ar: string }>;
    can: {
        authorContent: boolean;
        publishLessons: boolean;
        createHomework: boolean;
        copyYear: boolean;
    };
};

export default function LearningSpaceShowPage({ space, units, lessons, siblingSpaces, homeworks, studentsProgress, academicYears, can }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const title = isAr ? `${space.subject_name_ar} — ${space.class_name_ar}` : `${space.subject_name_en} — ${space.class_name_en}`;
    useBreadcrumbs([
        { title: t('learning.title'), href: '/learning' },
        { title, href: `/learning/spaces/${space.id}` },
    ]);

    const [unitOpen, setUnitOpen] = useState(false);
    const [copyOpen, setCopyOpen] = useState(false);
    const [publishLessonTarget, setPublishLessonTarget] = useState<number | null>(null);
    const [pubRows, setPubRows] = useState<Array<{ learning_space_id: number; status: string; publish_at: string }>>([]);

    const unitForm = useForm({
        learning_content_set_id: space.learning_content_set_id,
        title: '',
        description: '',
    });

    const copyForm = useForm({
        target_academic_year_id: academicYears[0]?.id ? String(academicYears[0].id) : '',
    });

    const openPublishModal = (lessonId: number) => {
        setPublishLessonTarget(lessonId);
        setPubRows(
            siblingSpaces.map((sp) => ({
                learning_space_id: sp.id,
                status: 'published',
                publish_at: '',
            })),
        );
    };

    const submitUnit = (e: FormEvent) => {
        e.preventDefault();
        unitForm.post('/learning/units', {
            preserveScroll: true,
            onSuccess: () => {
                setUnitOpen(false);
                unitForm.reset('title', 'description');
            },
        });
    };

    const submitCopy = (e: FormEvent) => {
        e.preventDefault();
        copyForm.post(`/learning/content-sets/${space.learning_content_set_id}/copy-year`, {
            preserveScroll: true,
            onSuccess: () => setCopyOpen(false),
        });
    };

    const submitPublish = (e: FormEvent) => {
        e.preventDefault();
        if (!publishLessonTarget) return;
        router.post(`/learning/lessons/${publishLessonTarget}/publish`, { publications: pubRows }, {
            preserveScroll: true,
            onSuccess: () => setPublishLessonTarget(null),
        });
    };

    return (
        <div className="space-y-6">
            <Head title={title} />

            <PageHeader
                title={title}
                description={`${isAr ? space.grade_name_ar : space.grade_name_en} • ${space.academic_year_en}`}
                actions={
                    <div className="flex flex-wrap gap-2">
                        {can.authorContent && (
                            <>
                                <Button size="sm" variant="outline" onClick={() => setUnitOpen(true)}>
                                    <Plus className="me-1.5 h-4 w-4" />
                                    {t('learning.new_unit')}
                                </Button>
                                <Button size="sm" asChild>
                                    <Link href={`/learning/lessons/editor?content_set_id=${space.learning_content_set_id}&space_id=${space.id}`}>
                                        <Plus className="me-1.5 h-4 w-4" />
                                        {t('learning.new_lesson')}
                                    </Link>
                                </Button>
                            </>
                        )}
                        {can.copyYear && (
                            <Button size="sm" variant="outline" onClick={() => setCopyOpen(true)}>
                                <Copy className="me-1.5 h-4 w-4" />
                                {t('learning.copy_to_new_year')}
                            </Button>
                        )}
                    </div>
                }
            />

            {/* Units & Lessons */}
            <Card>
                <CardHeader>
                    <CardTitle>{t('learning.ui.units_lessons_shared_content_per_class_publishin')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    {units.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            {units.map((u) => (
                                <Badge key={u.id} variant="secondary">
                                    {u.display_order}. {u.title}
                                </Badge>
                            ))}
                        </div>
                    )}

                    <div className="divide-y rounded-lg border">
                        {lessons.map((l) => (
                            <div key={l.id} className="flex flex-wrap items-center justify-between gap-2 p-3">
                                <div>
                                    <p className="font-medium">{l.title}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {l.summary ?? ''}
                                        {l.updated_by_name ? ` • ${t('learning.ui.edited_by')} ${l.updated_by_name}` : ''}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Badge variant={l.publication_status === 'published' ? 'default' : 'outline'}>
                                        {t(`learning.status.${l.publication_status}` as TranslationKey)}
                                    </Badge>
                                    {can.publishLessons && (
                                        <Button size="sm" variant="outline" onClick={() => openPublishModal(l.id)}>
                                            <Send className="me-1 h-3.5 w-3.5" />
                                            {t('learning.publish_to_classes')}
                                        </Button>
                                    )}
                                    {can.authorContent && (
                                        <Button size="sm" variant="ghost" asChild>
                                            <Link href={`/learning/lessons/editor?lesson_id=${l.id}&space_id=${space.id}`}>
                                                <Edit className="h-3.5 w-3.5" />
                                            </Link>
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                        {lessons.length === 0 && <p className="p-6 text-center text-sm text-muted-foreground">{t('common.no_records')}</p>}
                    </div>
                </CardContent>
            </Card>

            {/* Homework in this space */}
            <Card>
                <CardHeader className="flex flex-row items-center justify-between">
                    <CardTitle>{t('learning.tabs.homework')}</CardTitle>
                    {can.createHomework && (
                        <Button size="sm" variant="outline" asChild>
                            <Link href={`/learning/homework/editor?space_id=${space.id}`}>{t('learning.full_homework_editor')}</Link>
                        </Button>
                    )}
                </CardHeader>
                <CardContent className="divide-y">
                    {homeworks.map((hw) => (
                        <div key={hw.id} className="flex items-center justify-between py-2.5 text-sm">
                            <div>
                                <p className="font-medium">{hw.title}</p>
                                <p className="text-xs text-muted-foreground">{hw.due_at ?? '—'}</p>
                            </div>
                            <Badge variant="outline">{t(`learning.status.${hw.status}` as TranslationKey)}</Badge>
                        </div>
                    ))}
                    {homeworks.length === 0 && <p className="py-4 text-center text-sm text-muted-foreground">{t('common.no_records')}</p>}
                </CardContent>
            </Card>

            {/* Student Progress */}
            <Card>
                <CardHeader>
                    <CardTitle>{t('learning.tabs.progress')}</CardTitle>
                </CardHeader>
                <CardContent className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-xs text-muted-foreground">
                                <th className="py-2 text-start">{t('learning.ui.student')}</th>
                                <th className="py-2 text-start">{t('learning.ui.viewed')}</th>
                                <th className="py-2 text-start">{t('learning.ui.completed')}</th>
                                <th className="py-2 text-start">{t('learning.ui.submitted')}</th>
                                <th className="py-2 text-start">{t('learning.ui.graded')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {studentsProgress.map((st) => (
                                <tr key={st.student_id}>
                                    <td className="py-2 font-medium">{st.student_name}</td>
                                    <td className="py-2">{formatNumber(st.progress?.viewed_lessons ?? 0)} / {formatNumber(st.progress?.published_lessons ?? 0)}</td>
                                    <td className="py-2">{formatNumber(st.progress?.completed_lessons ?? 0)} / {formatNumber(st.progress?.published_lessons ?? 0)}</td>
                                    <td className="py-2">{formatNumber(st.progress?.homework_submitted ?? 0)} / {formatNumber(st.progress?.homework_assigned ?? 0)}</td>
                                    <td className="py-2">{formatNumber(st.progress?.homework_graded ?? 0)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            {/* New Unit Modal */}
            <FormDialog open={unitOpen} onOpenChange={setUnitOpen} title={t('learning.new_unit')} onSubmit={submitUnit} processing={unitForm.processing}>
                <div className="space-y-3">
                    <FormField label={t('learning.ui.unit_title')} required>
                        <Input value={unitForm.data.title} onChange={(e) => unitForm.setData('title', e.target.value)} required />
                    </FormField>
                    <FormField label={t('learning.ui.description')}>
                        <Input value={unitForm.data.description} onChange={(e) => unitForm.setData('description', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            {/* Publish to All My Classes Modal */}
            <FormDialog
                open={publishLessonTarget !== null}
                onOpenChange={(open) => !open && setPublishLessonTarget(null)}
                title={t('learning.publish_to_classes')}
                onSubmit={submitPublish}
                processing={false}
            >
                <div className="space-y-3">
                    {pubRows.map((row, idx) => {
                        const sp = siblingSpaces.find((s) => s.id === row.learning_space_id);
                        return (
                            <div key={row.learning_space_id} className="grid items-center gap-2 rounded border p-2 sm:grid-cols-3">
                                <span className="text-sm font-medium">{sp ? (isAr ? sp.class_name_ar : sp.class_name_en) : row.learning_space_id}</span>
                                <select
                                    className="h-8 rounded border bg-background px-2 text-xs"
                                    value={row.status}
                                    onChange={(e) => {
                                        const next = [...pubRows];
                                        next[idx] = { ...next[idx], status: e.target.value };
                                        setPubRows(next);
                                    }}
                                >
                                    <option value="published">{t('learning.status.published')}</option>
                                    <option value="scheduled">{t('learning.status.scheduled')}</option>
                                    <option value="draft">{t('learning.status.draft')}</option>
                                    <option value="hidden">{t('learning.status.hidden')}</option>
                                </select>
                                <Input
                                    type="datetime-local"
                                    className="h-8 text-xs"
                                    value={row.publish_at}
                                    onChange={(e) => {
                                        const next = [...pubRows];
                                        next[idx] = { ...next[idx], publish_at: e.target.value };
                                        setPubRows(next);
                                    }}
                                />
                            </div>
                        );
                    })}
                </div>
            </FormDialog>

            {/* Copy Content to New Academic Year Modal */}
            <FormDialog open={copyOpen} onOpenChange={setCopyOpen} title={t('learning.copy_to_new_year')} onSubmit={submitCopy} processing={copyForm.processing}>
                <FormField label={t('learning.ui.target_academic_year')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                        value={copyForm.data.target_academic_year_id}
                        onChange={(e) => copyForm.setData('target_academic_year_id', e.target.value)}
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>{isAr ? y.name_ar : y.name_en}</option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>
        </div>
    );
}
