import { Head, useForm } from '@inertiajs/react';
import { Plus, Save } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { RichTextEditor } from '@/components/learning/rich-text-editor';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    spaces: Array<{ id: number; subject_id: number; label_en: string; label_ar: string }>;
    defaultSpaceId: number | null;
    homework: {
        id: number;
        learning_space_id: number;
        title: string;
        instructions: string;
        due_at: string;
        max_score: string | null;
        submission_type: string;
        allow_late: boolean;
        max_attempts: number;
        status: string;
        show_answers_after: string;
        question_ids: number[];
        attachment_ids: number[];
    } | null;
    questions: Array<{ id: number; subject_id: number; type: string; text: string; default_points: string; options_count: number }>;
    resources: Array<{ id: number; title: string; type: string }>;
    canAssignMultiple: boolean;
};

export default function HomeworkEditorPage({ spaces, defaultSpaceId, homework, questions, resources, canAssignMultiple }: Props) {
    const { t, locale, direction } = useLocale();
    const isAr = locale === 'ar';
    const [qModalOpen, setQModalOpen] = useState(false);

    useBreadcrumbs([
        { title: t('learning.title'), href: '/learning' },
        { title: t('learning.full_homework_editor'), href: '/learning/homework/editor' },
    ]);

    const form = useForm({
        learning_space_ids: defaultSpaceId ? [defaultSpaceId] : ([] as number[]),
        title: homework?.title ?? '',
        instructions: homework?.instructions ?? '',
        due_at: homework?.due_at ?? '',
        max_score: homework?.max_score ?? '10',
        submission_type: homework?.submission_type ?? 'mixed',
        allow_late: homework?.allow_late ?? false,
        max_attempts: homework?.max_attempts ?? 1,
        status: homework?.status ?? 'published',
        show_answers_after: homework?.show_answers_after ?? 'after_grading_release',
        questions: (homework?.question_ids ?? []).map((id) => ({ question_id: id, points: 1 })),
        attachment_ids: homework?.attachment_ids ?? ([] as number[]),
    });

    const firstSpace = spaces.find((s) => s.id === (form.data.learning_space_ids[0] ?? defaultSpaceId)) ?? spaces[0];
    const qForm = useForm({
        subject_id: firstSpace?.subject_id ? String(firstSpace.subject_id) : '',
        type: 'mcq',
        text: '',
        default_points: '1',
        exact_match_answer: '',
        explanation: '',
        options: [
            { text: '', is_correct: true },
            { text: '', is_correct: false },
        ],
    });

    const toggleSpace = (id: number) => {
        if (!canAssignMultiple) {
            form.setData('learning_space_ids', [id]);
            return;
        }
        const cur = form.data.learning_space_ids;
        form.setData('learning_space_ids', cur.includes(id) ? cur.filter((x) => x !== id) : [...cur, id]);
    };

    const toggleQuestion = (qId: number, defaultPts: string) => {
        const exists = form.data.questions.some((q) => q.question_id === qId);
        form.setData(
            'questions',
            exists ? form.data.questions.filter((q) => q.question_id !== qId) : [...form.data.questions, { question_id: qId, points: Number(defaultPts) || 1 }],
        );
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (homework) {
            form.patch(`/learning/homework/${homework.id}`);
        } else {
            form.post('/learning/homework');
        }
    };

    const submitQuestion = (e: FormEvent) => {
        e.preventDefault();
        qForm.post('/learning/questions', {
            preserveScroll: true,
            onSuccess: () => {
                setQModalOpen(false);
                qForm.reset('text', 'explanation', 'exact_match_answer');
            },
        });
    };

    return (
        <div className="space-y-6">
            <Head title={t('learning.full_homework_editor')} />

            <PageHeader
                title={t('learning.full_homework_editor')}
                actions={
                    <Button type="button" variant="outline" size="sm" onClick={() => setQModalOpen(true)}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('learning.ui.new_shared_question')}
                    </Button>
                }
            />

            <form onSubmit={submit} className="space-y-4">
                <Card>
                    <CardContent className="space-y-4 pt-6">
                        <FormField label={t('learning.ui.homework_title')} required error={form.errors.title}>
                            <Input value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                        </FormField>

                        {!homework && (
                            <FormField label={t('learning.ui.target_classes')} required>
                                <div className="grid max-h-36 gap-1.5 overflow-y-auto rounded-md border p-2 sm:grid-cols-2">
                                    {spaces.map((sp) => (
                                        <label key={sp.id} className="flex items-center gap-2 text-sm">
                                            <input type="checkbox" checked={form.data.learning_space_ids.includes(sp.id)} onChange={() => toggleSpace(sp.id)} />
                                            <span>{isAr ? sp.label_ar : sp.label_en}</span>
                                        </label>
                                    ))}
                                </div>
                            </FormField>
                        )}

                        <div className="grid gap-4 sm:grid-cols-3">
                            <FormField label={t('learning.ui.submission_type')}>
                                <select className="h-9 w-full rounded-md border bg-background px-2 text-sm" value={form.data.submission_type} onChange={(e) => form.setData('submission_type', e.target.value)}>
                                    <option value="mixed">{t('learning.type.mixed')}</option>
                                    <option value="text">{t('learning.type.text')}</option>
                                    <option value="file">{t('learning.type.file')}</option>
                                    <option value="objective">{t('learning.type.objective')}</option>
                                    <option value="no_submission">{t('learning.type.no_submission')}</option>
                                </select>
                            </FormField>
                            <FormField label={t('learning.ui.due_at')}>
                                <Input type="datetime-local" value={form.data.due_at} onChange={(e) => form.setData('due_at', e.target.value)} />
                            </FormField>
                            <FormField label={t('learning.ui.max_score_blank_for_ungraded_book_hw')}>
                                <Input type="number" step="0.5" value={form.data.max_score} onChange={(e) => form.setData('max_score', e.target.value)} />
                            </FormField>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <FormField label={t('learning.ui.max_attempts')}>
                                <Input type="number" min={1} max={20} value={form.data.max_attempts} onChange={(e) => form.setData('max_attempts', Number(e.target.value))} />
                            </FormField>
                            <FormField label={t('learning.ui.status')}>
                                <select className="h-9 w-full rounded-md border bg-background px-2 text-sm" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)}>
                                    <option value="published">{t('learning.status.published')}</option>
                                    <option value="draft">{t('learning.status.draft')}</option>
                                    <option value="scheduled">{t('learning.status.scheduled')}</option>
                                </select>
                            </FormField>
                            <div className="flex items-end pb-2">
                                <label className="flex items-center gap-2 text-sm">
                                    <input type="checkbox" checked={form.data.allow_late} onChange={(e) => form.setData('allow_late', e.target.checked)} />
                                    <span>{t('learning.ui.allow_late_submissions')}</span>
                                </label>
                            </div>
                        </div>

                        <FormField label={t('learning.ui.instructions')}>
                            <RichTextEditor value={form.data.instructions} onChange={(html) => form.setData('instructions', html)} dir={direction} />
                        </FormField>

                        {questions.length > 0 && (
                            <FormField label={t('learning.ui.attach_shared_questions')}>
                                <div className="grid max-h-40 gap-1.5 overflow-y-auto rounded-md border p-2">
                                    {questions.map((q) => (
                                        <label key={q.id} className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={form.data.questions.some((x) => x.question_id === q.id)}
                                                onChange={() => toggleQuestion(q.id, q.default_points)}
                                            />
                                            <span className="truncate">[{q.type}] {q.text}</span>
                                        </label>
                                    ))}
                                </div>
                            </FormField>
                        )}

                        {resources.length > 0 && (
                            <FormField label={t('learning.ui.attachments')}>
                                <div className="grid max-h-32 gap-1.5 overflow-y-auto rounded-md border p-2 sm:grid-cols-2">
                                    {resources.map((r) => (
                                        <label key={r.id} className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={form.data.attachment_ids.includes(r.id)}
                                                onChange={() => {
                                                    const cur = form.data.attachment_ids;
                                                    form.setData('attachment_ids', cur.includes(r.id) ? cur.filter((x) => x !== r.id) : [...cur, r.id]);
                                                }}
                                            />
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

            {/* Inline Shared Question Modal (no bank UI in 12A) */}
            <FormDialog open={qModalOpen} onOpenChange={setQModalOpen} title={t('learning.ui.create_shared_question')} onSubmit={submitQuestion} processing={qForm.processing}>
                <div className="space-y-3">
                    <FormField label={t('learning.ui.type')}>
                        <select className="h-9 w-full rounded-md border bg-background px-2 text-sm" value={qForm.data.type} onChange={(e) => qForm.setData('type', e.target.value)}>
                            <option value="mcq">MCQ</option>
                            <option value="true_false">True / False</option>
                            <option value="short_answer">Short Answer</option>
                            <option value="essay">Essay</option>
                        </select>
                    </FormField>
                    <FormField label={t('learning.ui.question_text')} required>
                        <Input value={qForm.data.text} onChange={(e) => qForm.setData('text', e.target.value)} required />
                    </FormField>
                    {(qForm.data.type === 'mcq' || qForm.data.type === 'true_false') && (
                        <div className="space-y-2">
                            {qForm.data.options.map((opt, idx) => (
                                <div key={idx} className="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={opt.is_correct}
                                        onChange={(e) => {
                                            const next = [...qForm.data.options];
                                            next[idx] = { ...next[idx], is_correct: e.target.checked };
                                            qForm.setData('options', next);
                                        }}
                                    />
                                    <Input
                                        placeholder={`Option ${idx + 1}`}
                                        value={opt.text}
                                        onChange={(e) => {
                                            const next = [...qForm.data.options];
                                            next[idx] = { ...next[idx], text: e.target.value };
                                            qForm.setData('options', next);
                                        }}
                                    />
                                </div>
                            ))}
                            <Button type="button" size="sm" variant="outline" onClick={() => qForm.setData('options', [...qForm.data.options, { text: '', is_correct: false }])}>
                                + Option
                            </Button>
                        </div>
                    )}
                    {qForm.data.type === 'short_answer' && (
                        <FormField label={t('learning.ui.exact_match_answer_optional')}>
                            <Input value={qForm.data.exact_match_answer} onChange={(e) => qForm.setData('exact_match_answer', e.target.value)} />
                        </FormField>
                    )}
                </div>
            </FormDialog>
        </div>
    );
}
