import { router, useForm } from '@inertiajs/react';
import { Archive, Eye, Pencil, Plus, Tag, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';
import type { ExamLookups, ExamPermissions, Paginated, QuestionOptionRow, QuestionRow } from '../types';
import { statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type Props = {
    questions: Paginated<QuestionRow>;
    lookups: ExamLookups;
    permissions: ExamPermissions;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

const QUESTION_TYPES = ['mcq', 'true_false', 'short_answer', 'essay', 'matching', 'fill_in_blank', 'numerical'] as const;
const DIFFICULTIES = ['easy', 'medium', 'hard'] as const;

type MatchingPair = { left: string; right: string };

export function QuestionBankTab({ questions, lookups, permissions }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [modalOpen, setModalOpen] = useState(false);
    const [editingQuestion, setEditingQuestion] = useState<QuestionRow | null>(null);
    const [tagModalOpen, setTagModalOpen] = useState(false);
    const [previewQuestion, setPreviewQuestion] = useState<QuestionRow | null>(null);
    const [archiveTarget, setArchiveTarget] = useState<QuestionRow | null>(null);
    const [matchingPairs, setMatchingPairs] = useState<MatchingPair[]>([
        { left: '', right: '' },
        { left: '', right: '' },
    ]);
    const [tolerance, setTolerance] = useState('0');

    const questionForm = useForm<{
        subject_id: string;
        learning_unit_id: string;
        lesson_id: string;
        type: string;
        difficulty: string;
        text: string;
        default_points: string;
        exact_match_answer: string;
        explanation: string;
        extensible_meta: { pairs?: MatchingPair[]; tolerance?: number };
        options: Array<{ text: string; is_correct: boolean }>;
        tag_ids: number[];
    }>({
        subject_id: lookups.subjects[0]?.id ? String(lookups.subjects[0].id) : '',
        learning_unit_id: '',
        lesson_id: '',
        type: 'mcq',
        difficulty: 'medium',
        text: '',
        default_points: '2',
        exact_match_answer: '',
        explanation: '',
        extensible_meta: {},
        options: [
            { text: '', is_correct: true },
            { text: '', is_correct: false },
        ],
        tag_ids: [],
    });

    const tagForm = useForm({ name: '' });

    const openCreate = () => {
        setEditingQuestion(null);
        questionForm.reset();
        setMatchingPairs([
            { left: '', right: '' },
            { left: '', right: '' },
        ]);
        setTolerance('0');
        setModalOpen(true);
    };

    const openEdit = (q: QuestionRow) => {
        setEditingQuestion(q);
        const meta = (q.extensible_meta ?? {}) as Record<string, unknown>;
        if (Array.isArray(meta.pairs)) {
            setMatchingPairs(
                meta.pairs.map((p: unknown) => {
                    const obj = p as Record<string, unknown>;
                    return { left: String(obj.left ?? ''), right: String(obj.right ?? '') };
                }),
            );
        } else {
            setMatchingPairs([
                { left: '', right: '' },
                { left: '', right: '' },
            ]);
        }
        setTolerance(meta.tolerance !== undefined ? String(meta.tolerance) : '0');

        questionForm.setData({
            subject_id: String(q.subject_id),
            learning_unit_id: q.learning_unit_id ? String(q.learning_unit_id) : '',
            lesson_id: q.lesson_id ? String(q.lesson_id) : '',
            type: q.type,
            difficulty: q.difficulty || 'medium',
            text: q.text,
            default_points: String(q.default_points),
            exact_match_answer: q.exact_match_answer ?? '',
            explanation: q.explanation ?? '',
            extensible_meta: {
                pairs: Array.isArray(meta.pairs)
                    ? meta.pairs.map((p: unknown) => {
                          const obj = p as Record<string, unknown>;
                          return { left: String(obj.left ?? ''), right: String(obj.right ?? '') };
                      })
                    : undefined,
                tolerance: meta.tolerance !== undefined ? Number(meta.tolerance) : undefined,
            },
            options:
                q.options && q.options.length > 0
                    ? q.options.map((o) => ({ text: o.text, is_correct: Boolean(o.is_correct) }))
                    : [
                          { text: '', is_correct: true },
                          { text: '', is_correct: false },
                      ],
            tag_ids: (q.tags ?? []).map((tg) => tg.id),
        });
        setModalOpen(true);
    };

    const submitQuestion = (e: FormEvent) => {
        e.preventDefault();
        const meta: { pairs?: MatchingPair[]; tolerance?: number } = {};
        if (questionForm.data.type === 'matching') {
            meta.pairs = matchingPairs.filter((p) => p.left.trim() !== '' && p.right.trim() !== '');
        }
        if (questionForm.data.type === 'numerical') {
            meta.tolerance = Number(tolerance || 0);
        }

        const payloadOptions =
            questionForm.data.type === 'mcq' || questionForm.data.type === 'true_false'
                ? questionForm.data.options.filter((o) => o.text.trim() !== '')
                : [];

        questionForm.transform((data) => ({
            ...data,
            extensible_meta: {
                pairs: Array.isArray(meta.pairs)
                    ? meta.pairs.map((p: unknown) => {
                          const obj = p as Record<string, unknown>;
                          return { left: String(obj.left ?? ''), right: String(obj.right ?? '') };
                      })
                    : undefined,
                tolerance: meta.tolerance !== undefined ? Number(meta.tolerance) : undefined,
            },
            options: payloadOptions,
        }));

        const done = () => {
            setModalOpen(false);
            setEditingQuestion(null);
            questionForm.reset();
        };

        if (editingQuestion) {
            questionForm.patch(`/examinations/question-bank/${editingQuestion.id}`, {
                preserveScroll: true,
                onSuccess: done,
            });
        } else {
            questionForm.post('/examinations/question-bank', {
                preserveScroll: true,
                onSuccess: done,
            });
        }
    };

    const submitTag = (e: FormEvent) => {
        e.preventDefault();
        tagForm.post('/examinations/question-bank/tags', {
            preserveScroll: true,
            onSuccess: () => {
                setTagModalOpen(false);
                tagForm.reset();
            },
        });
    };

    const openPreview = async (q: QuestionRow) => {
        try {
            const res = await fetch(`/examinations/question-bank/${q.id}/preview`, {
                headers: { Accept: 'application/json' },
            });
            const data = (await res.json()) as { question?: QuestionRow };
            setPreviewQuestion(data.question ?? q);
        } catch {
            setPreviewQuestion(q);
        }
    };

    const confirmArchive = () => {
        if (!archiveTarget) {
            return;
        }
        router.post(
            `/examinations/question-bank/${archiveTarget.id}/archive`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => setArchiveTarget(null),
            },
        );
    };

    const toggleTag = (tagId: number) => {
        const current = questionForm.data.tag_ids;
        questionForm.setData('tag_ids', current.includes(tagId) ? current.filter((x) => x !== tagId) : [...current, tagId]);
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-row items-center justify-between py-4">
                    <CardTitle className="text-base">{t('examinations.tabs.question_bank')}</CardTitle>
                    {permissions.can_manage_bank && (
                        <div className="flex items-center gap-2">
                            <Button variant="outline" size="sm" onClick={() => setTagModalOpen(true)}>
                                <Tag className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.new_tag')}
                            </Button>
                            <Button size="sm" onClick={openCreate}>
                                <Plus className="me-1.5 h-4 w-4" />
                                {t('examinations.new_question')}
                            </Button>
                        </div>
                    )}
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.question_text')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.subject')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.question_type')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.difficulty')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.default_points')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.status')}</th>
                                    <th className="px-4 py-2.5 text-end">{t('examinations.cols.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {questions.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-8 text-center text-muted-foreground">
                                            {t('examinations.no_questions')}
                                        </td>
                                    </tr>
                                ) : (
                                    questions.data.map((q) => (
                                        <tr key={q.id} className="hover:bg-muted/20">
                                            <td className="max-w-md px-4 py-2.5">
                                                <div className="line-clamp-2 font-medium">{q.text}</div>
                                                {q.tags && q.tags.length > 0 && (
                                                    <div className="mt-1 flex flex-wrap gap-1">
                                                        {q.tags.map((tg) => (
                                                            <Badge key={tg.id} variant="secondary" className="text-[10px]">
                                                                {tg.name}
                                                            </Badge>
                                                        ))}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-2.5 text-xs">
                                                {q.subject ? (isAr ? q.subject.name_ar || q.subject.name_en : q.subject.name_en) : '—'}
                                            </td>
                                            <td className="px-4 py-2.5 text-xs">
                                                <Badge variant="outline">{t(`examinations.qtype.${q.type}`)}</Badge>
                                            </td>
                                            <td className="px-4 py-2.5 text-xs">
                                                {t(`examinations.difficulty.${q.difficulty || 'medium'}`)}
                                            </td>
                                            <td className="px-4 py-2.5 text-xs font-medium">{formatNumber(q.default_points)}</td>
                                            <td className="px-4 py-2.5">
                                                <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(q.status)}`}>
                                                    {t(`examinations.status.${q.status}`)}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-end">
                                                <div className="flex justify-end gap-1">
                                                    <Button variant="ghost" size="sm" onClick={() => void openPreview(q)} title={t('examinations.actions.preview')}>
                                                        <Eye className="h-3.5 w-3.5" />
                                                    </Button>
                                                    {permissions.can_manage_bank && (
                                                        <>
                                                            <Button variant="ghost" size="sm" onClick={() => openEdit(q)}>
                                                                <Pencil className="h-3.5 w-3.5" />
                                                            </Button>
                                                            <Button
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() => setArchiveTarget(q)}
                                                                title={q.status === 'archived' ? t('examinations.actions.restore') : t('examinations.actions.archive')}
                                                            >
                                                                <Archive className="h-3.5 w-3.5" />
                                                            </Button>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <PaginationBar paginator={questions} />
                </CardContent>
            </Card>

            {/* Create / Edit Question Modal */}
            <FormDialog
                open={modalOpen}
                onOpenChange={setModalOpen}
                title={editingQuestion ? t('examinations.edit_question') : t('examinations.new_question')}
                size="xl"
                processing={questionForm.processing}
                isDirty={questionForm.isDirty}
                onSubmit={submitQuestion}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.fields.subject')} required error={questionForm.errors.subject_id}>
                        <select
                            className={SELECT_CLASS}
                            value={questionForm.data.subject_id}
                            onChange={(e) => questionForm.setData('subject_id', e.target.value)}
                            required
                        >
                            {lookups.subjects.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {isAr ? s.name_ar || s.name_en : s.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.question_type')} required error={questionForm.errors.type}>
                        <select
                            className={SELECT_CLASS}
                            value={questionForm.data.type}
                            onChange={(e) => questionForm.setData('type', e.target.value)}
                        >
                            {QUESTION_TYPES.map((qt) => (
                                <option key={qt} value={qt}>
                                    {t(`examinations.qtype.${qt}`)}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.difficulty')} required error={questionForm.errors.difficulty}>
                        <select
                            className={SELECT_CLASS}
                            value={questionForm.data.difficulty}
                            onChange={(e) => questionForm.setData('difficulty', e.target.value)}
                        >
                            {DIFFICULTIES.map((d) => (
                                <option key={d} value={d}>
                                    {t(`examinations.difficulty.${d}`)}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.default_points')} required error={questionForm.errors.default_points}>
                        <Input
                            type="number"
                            step="0.25"
                            min="0.25"
                            value={questionForm.data.default_points}
                            onChange={(e) => questionForm.setData('default_points', e.target.value)}
                            required
                        />
                    </FormField>

                    <FormField label={t('examinations.fields.learning_unit')}>
                        <select
                            className={SELECT_CLASS}
                            value={questionForm.data.learning_unit_id}
                            onChange={(e) => questionForm.setData('learning_unit_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.learning_units.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.title}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.lesson')}>
                        <select
                            className={SELECT_CLASS}
                            value={questionForm.data.lesson_id}
                            onChange={(e) => questionForm.setData('lesson_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.lessons.map((l) => (
                                <option key={l.id} value={l.id}>
                                    {l.title}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.question_text')} required error={questionForm.errors.text} className="sm:col-span-2">
                        <textarea
                            className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            value={questionForm.data.text}
                            onChange={(e) => questionForm.setData('text', e.target.value)}
                            required
                        />
                    </FormField>

                    {(questionForm.data.type === 'mcq' || questionForm.data.type === 'true_false') && (
                        <div className="space-y-2 sm:col-span-2">
                            <div className="flex items-center justify-between">
                                <span className="text-sm font-medium">{t('examinations.fields.options')}</span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        questionForm.setData('options', [...questionForm.data.options, { text: '', is_correct: false }])
                                    }
                                >
                                    <Plus className="me-1 h-3.5 w-3.5" />
                                    {t('examinations.fields.add_option')}
                                </Button>
                            </div>
                            {questionForm.data.options.map((opt, idx) => (
                                <div key={idx} className="flex items-center gap-2">
                                    <Input
                                        placeholder={t('examinations.fields.option_text')}
                                        value={opt.text}
                                        onChange={(e) => {
                                            const next = [...questionForm.data.options];
                                            next[idx] = { ...next[idx], text: e.target.value };
                                            questionForm.setData('options', next);
                                        }}
                                    />
                                    <label className="flex shrink-0 items-center gap-1.5 text-xs">
                                        <input
                                            type="checkbox"
                                            checked={opt.is_correct}
                                            onChange={(e) => {
                                                const next = [...questionForm.data.options];
                                                next[idx] = { ...next[idx], is_correct: e.target.checked };
                                                questionForm.setData('options', next);
                                            }}
                                        />
                                        {t('examinations.fields.is_correct')}
                                    </label>
                                    {questionForm.data.options.length > 2 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                questionForm.setData(
                                                    'options',
                                                    questionForm.data.options.filter((_, i) => i !== idx),
                                                )
                                            }
                                        >
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </Button>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}

                    {questionForm.data.type === 'matching' && (
                        <div className="space-y-2 sm:col-span-2">
                            <div className="flex items-center justify-between">
                                <span className="text-sm font-medium">{t('examinations.fields.matching_pairs')}</span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setMatchingPairs([...matchingPairs, { left: '', right: '' }])}
                                >
                                    <Plus className="me-1 h-3.5 w-3.5" />
                                    {t('examinations.fields.add_pair')}
                                </Button>
                            </div>
                            {matchingPairs.map((pair, idx) => (
                                <div key={idx} className="grid grid-cols-2 gap-2">
                                    <Input
                                        placeholder={t('examinations.fields.pair_left')}
                                        value={pair.left}
                                        onChange={(e) => {
                                            const next = [...matchingPairs];
                                            next[idx] = { ...next[idx], left: e.target.value };
                                            setMatchingPairs(next);
                                        }}
                                    />
                                    <Input
                                        placeholder={t('examinations.fields.pair_right')}
                                        value={pair.right}
                                        onChange={(e) => {
                                            const next = [...matchingPairs];
                                            next[idx] = { ...next[idx], right: e.target.value };
                                            setMatchingPairs(next);
                                        }}
                                    />
                                </div>
                            ))}
                        </div>
                    )}

                    {(questionForm.data.type === 'fill_in_blank' ||
                        questionForm.data.type === 'numerical' ||
                        questionForm.data.type === 'short_answer') && (
                        <FormField label={t('examinations.fields.exact_match_answer')}>
                            <Input
                                value={questionForm.data.exact_match_answer}
                                onChange={(e) => questionForm.setData('exact_match_answer', e.target.value)}
                            />
                        </FormField>
                    )}

                    {questionForm.data.type === 'numerical' && (
                        <FormField label={t('examinations.fields.numeric_tolerance')}>
                            <Input type="number" step="0.01" value={tolerance} onChange={(e) => setTolerance(e.target.value)} />
                        </FormField>
                    )}

                    <FormField label={t('examinations.fields.explanation')} className="sm:col-span-2">
                        <Input value={questionForm.data.explanation} onChange={(e) => questionForm.setData('explanation', e.target.value)} />
                    </FormField>

                    <FormField label={t('examinations.fields.tags')} className="sm:col-span-2">
                        <div className="flex flex-wrap gap-1.5 rounded-md border p-2">
                            {lookups.question_tags.map((tg) => {
                                const selected = questionForm.data.tag_ids.includes(tg.id);
                                return (
                                    <button
                                        key={tg.id}
                                        type="button"
                                        onClick={() => toggleTag(tg.id)}
                                        className={`rounded-md border px-2 py-0.5 text-xs ${
                                            selected ? 'border-primary bg-primary text-primary-foreground' : 'border-input bg-background'
                                        }`}
                                    >
                                        {tg.name}
                                    </button>
                                );
                            })}
                        </div>
                    </FormField>
                </div>
            </FormDialog>

            {/* Create Tag Modal */}
            <FormDialog
                open={tagModalOpen}
                onOpenChange={setTagModalOpen}
                title={t('examinations.new_tag')}
                size="sm"
                processing={tagForm.processing}
                onSubmit={submitTag}
            >
                <FormField label={t('examinations.fields.tag_name')} required error={tagForm.errors.name}>
                    <Input value={tagForm.data.name} onChange={(e) => tagForm.setData('name', e.target.value)} required />
                </FormField>
            </FormDialog>

            {/* Preview Dialog */}
            <Dialog open={previewQuestion !== null} onOpenChange={(open) => !open && setPreviewQuestion(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('examinations.actions.preview')}</DialogTitle>
                    </DialogHeader>
                    {previewQuestion && (
                        <div className="space-y-3 text-sm">
                            <div className="flex flex-wrap gap-2">
                                <Badge variant="outline">{t(`examinations.qtype.${previewQuestion.type}`)}</Badge>
                                <Badge variant="secondary">{t(`examinations.difficulty.${previewQuestion.difficulty || 'medium'}`)}</Badge>
                                <Badge variant="outline">{formatNumber(previewQuestion.default_points)}</Badge>
                            </div>
                            <p className="font-medium whitespace-pre-wrap">{previewQuestion.text}</p>
                            {previewQuestion.options && previewQuestion.options.length > 0 && (
                                <ul className="space-y-1 ps-4 text-xs">
                                    {previewQuestion.options.map((o, idx) => (
                                        <li key={idx} className={o.is_correct ? 'font-semibold text-emerald-700' : ''}>
                                            • {o.text}
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {previewQuestion.exact_match_answer && (
                                <div className="rounded-md bg-muted p-2 text-xs">
                                    <strong>{t('examinations.fields.exact_match_answer')}:</strong> {previewQuestion.exact_match_answer}
                                </div>
                            )}
                            {previewQuestion.explanation && (
                                <div className="text-xs text-muted-foreground">{previewQuestion.explanation}</div>
                            )}
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            {/* Archive / Restore Confirm */}
            <ConfirmDialog
                open={archiveTarget !== null}
                onOpenChange={(open) => !open && setArchiveTarget(null)}
                title={archiveTarget?.status === 'archived' ? t('examinations.actions.restore') : t('examinations.actions.archive')}
                description={t('examinations.archive_question_confirm')}
                onConfirm={confirmArchive}
            />
        </div>
    );
}
