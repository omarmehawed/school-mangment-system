import { Head, useForm } from '@inertiajs/react';
import { Eye, Save } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { RichTextEditor } from '@/components/learning/rich-text-editor';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    spaceId: number | null;
    contentSet: {
        id: number;
        title: string;
        subject_id: number;
        units: Array<{ id: number; title: string }>;
    };
    lesson: {
        id: number;
        learning_unit_id: number | null;
        title: string;
        summary: string;
        body: string;
        objectives: string;
        estimated_minutes: number | null;
        resource_ids: number[];
    } | null;
    resources: Array<{ id: number; title: string; type: string; category: string }>;
};

export default function LessonEditorPage({ spaceId, contentSet, lesson, resources }: Props) {
    const { t, locale, direction } = useLocale();
    const isAr = locale === 'ar';
    const [preview, setPreview] = useState(false);

    useBreadcrumbs([
        { title: t('learning.title'), href: '/learning' },
        { title: t('learning.lesson_editor'), href: '/learning/lessons/editor' },
    ]);

    const form = useForm({
        learning_content_set_id: contentSet.id,
        space_id: spaceId ?? '',
        learning_unit_id: lesson?.learning_unit_id ? String(lesson.learning_unit_id) : '',
        title: lesson?.title ?? '',
        summary: lesson?.summary ?? '',
        body: lesson?.body ?? '',
        objectives: lesson?.objectives ?? '',
        estimated_minutes: lesson?.estimated_minutes ? String(lesson.estimated_minutes) : '45',
        resource_ids: lesson?.resource_ids ?? ([] as number[]),
    });

    const toggleResource = (id: number) => {
        const list = form.data.resource_ids;
        form.setData('resource_ids', list.includes(id) ? list.filter((x) => x !== id) : [...list, id]);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (lesson) {
            form.patch(`/learning/lessons/${lesson.id}`);
        } else {
            form.post('/learning/lessons');
        }
    };

    return (
        <div className="space-y-6">
            <Head title={t('learning.lesson_editor')} />

            <PageHeader
                title={t('learning.lesson_editor')}
                description={contentSet.title}
                actions={
                    <Button type="button" variant="outline" size="sm" onClick={() => setPreview(!preview)}>
                        <Eye className="me-1.5 h-4 w-4" />
                        {preview ? (t('learning.ui.back_to_editor')) : (t('learning.ui.preview_as_student'))}
                    </Button>
                }
            />

            {preview ? (
                <Card>
                    <CardContent className="space-y-4 pt-6">
                        <h2 className="text-2xl font-bold">{form.data.title}</h2>
                        {form.data.summary && <p className="text-muted-foreground">{form.data.summary}</p>}
                        <div className="prose prose-sm dark:prose-invert max-w-none" dangerouslySetInnerHTML={{ __html: form.data.body }} />
                    </CardContent>
                </Card>
            ) : (
                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardContent className="space-y-4 pt-6">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormField label={t('learning.ui.lesson_title')} required error={form.errors.title}>
                                    <Input value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                                </FormField>
                                <FormField label={t('learning.ui.unit')}>
                                    <select
                                        className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                                        value={form.data.learning_unit_id}
                                        onChange={(e) => form.setData('learning_unit_id', e.target.value)}
                                    >
                                        <option value="">—</option>
                                        {contentSet.units.map((u) => (
                                            <option key={u.id} value={u.id}>{u.title}</option>
                                        ))}
                                    </select>
                                </FormField>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormField label={t('learning.ui.summary')}>
                                    <Input value={form.data.summary} onChange={(e) => form.setData('summary', e.target.value)} />
                                </FormField>
                                <FormField label={t('learning.ui.estimated_minutes')}>
                                    <Input type="number" value={form.data.estimated_minutes} onChange={(e) => form.setData('estimated_minutes', e.target.value)} />
                                </FormField>
                            </div>

                            <FormField label={t('learning.ui.lesson_body')}>
                                <RichTextEditor value={form.data.body} onChange={(html) => form.setData('body', html)} dir={direction} />
                            </FormField>

                            {resources.length > 0 && (
                                <FormField label={t('learning.ui.attached_resources')}>
                                    <div className="grid max-h-36 gap-1.5 overflow-y-auto rounded-md border p-2 sm:grid-cols-2">
                                        {resources.map((r) => (
                                            <label key={r.id} className="flex items-center gap-2 text-sm">
                                                <input type="checkbox" checked={form.data.resource_ids.includes(r.id)} onChange={() => toggleResource(r.id)} />
                                                <span className="truncate">{r.title}</span>
                                            </label>
                                        ))}
                                    </div>
                                </FormField>
                            )}

                            <div className="flex justify-end">
                                <Button type="submit" disabled={form.processing}>
                                    <Save className="me-1.5 h-4 w-4" />
                                    {t('common.save')}
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </form>
            )}
        </div>
    );
}
