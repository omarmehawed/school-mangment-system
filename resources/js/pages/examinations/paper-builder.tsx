import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, CheckCircle2, Lock, Plus, Printer, Save, Shuffle, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { QuestionRow, QuestionTagRow } from './types';
import { statusBadgeClass } from './types';

type PaperSectionItem = {
    question_id: number;
    text: string;
    type: string;
    difficulty: string;
    points: number;
    order?: number;
};

type PaperSection = {
    title: string;
    instructions: string;
    items: PaperSectionItem[];
};

type PaperVersion = {
    id: number;
    version_number: number;
    status: string;
    total_points: number;
    normalize_to_max_score: boolean;
    approved_at: string | null;
    approver?: { id: number; name: string } | null;
    frozen_snapshot?: {
        sections?: Array<{
            title?: string;
            instructions?: string;
            items?: Array<{
                question_id: number;
                text?: string;
                type?: string;
                difficulty?: string;
                points?: number;
            }>;
        }>;
    } | null;
};

type Props = {
    exam: {
        id: number;
        code: string;
        title: string;
        subject_id: number;
        subject_en: string;
        subject_ar: string;
        grade_en: string;
        grade_ar: string;
        max_score: number;
        pass_mark: number;
        duration_minutes: number;
        status: string;
    };
    paper: {
        id: number;
        title: string | null;
        instructions: string | null;
    };
    versions: PaperVersion[];
    activeVersion: PaperVersion | null;
    bankQuestions: QuestionRow[];
    tags: QuestionTagRow[];
    learningUnits: Array<{ id: number; title: string }>;
    lessons: Array<{ id: number; learning_unit_id: number; title: string }>;
    permissions: {
        can_manage_papers: boolean;
        can_approve_papers: boolean;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function ExamPaperBuilderPage({
    exam,
    paper,
    versions,
    activeVersion,
    bankQuestions,
    tags,
    learningUnits,
    lessons,
    permissions,
}: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('examinations.title'), href: '/examinations' },
        { title: `${exam.code} — ${t('examinations.paper.title')}`, href: `/examinations/exams/${exam.id}/paper-builder` },
    ]);

    const questionById = useMemo(() => {
        const map = new Map<number, QuestionRow>();
        for (const q of bankQuestions) {
            map.set(q.id, q);
        }
        return map;
    }, [bankQuestions]);

    const initialSections = (): PaperSection[] => {
        const snapSections = activeVersion?.frozen_snapshot?.sections;
        if (Array.isArray(snapSections) && snapSections.length > 0) {
            return snapSections.map((sec, idx) => ({
                title: sec.title || `Section ${idx + 1}`,
                instructions: sec.instructions || '',
                items: (sec.items ?? []).map((item) => {
                    const q = questionById.get(item.question_id);
                    return {
                        question_id: item.question_id,
                        text: item.text ?? q?.text ?? `#${item.question_id}`,
                        type: item.type ?? q?.type ?? 'mcq',
                        difficulty: item.difficulty ?? q?.difficulty ?? 'medium',
                        points: Number(item.points ?? q?.default_points ?? 1),
                    };
                }),
            }));
        }
        return [{ title: 'Section A', instructions: '', items: [] }];
    };

    const [paperTitle, setPaperTitle] = useState(paper.title ?? exam.title);
    const [paperInstructions, setPaperInstructions] = useState(paper.instructions ?? '');
    const [normalizeToMax, setNormalizeToMax] = useState(Boolean(activeVersion?.normalize_to_max_score ?? false));
    const [sections, setSections] = useState<PaperSection[]>(initialSections);
    const [activeSectionIdx, setActiveSectionIdx] = useState(0);
    const [saving, setSaving] = useState(false);

    // Question bank filters
    const [bankSearch, setBankSearch] = useState('');
    const [bankType, setBankType] = useState('');
    const [bankDifficulty, setBankDifficulty] = useState('');

    // Random pick modal
    const [randomOpen, setRandomOpen] = useState(false);
    const [randomCount, setRandomCount] = useState('5');
    const [randomDifficulty, setRandomDifficulty] = useState('');
    const [randomUnitId, setRandomUnitId] = useState('');
    const [randomLessonId, setRandomLessonId] = useState('');
    const [randomTagId, setRandomTagId] = useState('');
    const [picking, setPicking] = useState(false);

    // Approve confirm
    const [approveTarget, setApproveTarget] = useState<PaperVersion | null>(null);

    const addedIds = useMemo(() => {
        const set = new Set<number>();
        for (const sec of sections) {
            for (const item of sec.items) {
                set.add(item.question_id);
            }
        }
        return set;
    }, [sections]);

    const totalPoints = useMemo(
        () => sections.reduce((sum, sec) => sum + sec.items.reduce((s, it) => s + Number(it.points || 0), 0), 0),
        [sections],
    );

    const filteredBank = useMemo(() => {
        const qLower = bankSearch.trim().toLowerCase();
        return bankQuestions.filter((q) => {
            if (bankType && q.type !== bankType) return false;
            if (bankDifficulty && q.difficulty !== bankDifficulty) return false;
            if (qLower && !q.text.toLowerCase().includes(qLower)) return false;
            return true;
        });
    }, [bankQuestions, bankSearch, bankType, bankDifficulty]);

    const addQuestionToActiveSection = (q: QuestionRow) => {
        if (addedIds.has(q.id)) return;
        setSections((prev) =>
            prev.map((sec, idx) =>
                idx === activeSectionIdx
                    ? {
                          ...sec,
                          items: [
                              ...sec.items,
                              {
                                  question_id: q.id,
                                  text: q.text,
                                  type: q.type,
                                  difficulty: q.difficulty || 'medium',
                                  points: Number(q.default_points || 1),
                              },
                          ],
                      }
                    : sec,
            ),
        );
    };

    const removeItem = (secIdx: number, questionId: number) => {
        setSections((prev) =>
            prev.map((sec, idx) =>
                idx === secIdx ? { ...sec, items: sec.items.filter((it) => it.question_id !== questionId) } : sec,
            ),
        );
    };

    const updateItemPoints = (secIdx: number, questionId: number, points: number) => {
        setSections((prev) =>
            prev.map((sec, idx) =>
                idx === secIdx
                    ? {
                          ...sec,
                          items: sec.items.map((it) => (it.question_id === questionId ? { ...it, points } : it)),
                      }
                    : sec,
            ),
        );
    };

    const saveDraft = () => {
        setSaving(true);
        router.post(
            `/examinations/exams/${exam.id}/paper-builder/save`,
            {
                title: paperTitle,
                instructions: paperInstructions,
                normalize_to_max_score: normalizeToMax,
                sections: sections.map((sec) => ({
                    title: sec.title,
                    instructions: sec.instructions,
                    items: sec.items.map((it, orderIdx) => ({
                        question_id: it.question_id,
                        points: it.points,
                        order: orderIdx + 1,
                    })),
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const runRandomPick = async (e: FormEvent) => {
        e.preventDefault();
        setPicking(true);
        try {
            const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const payload: Record<string, unknown> = {
                count: Number(randomCount || 5),
                exclude_ids: Array.from(addedIds),
            };
            if (randomDifficulty) payload.difficulty = randomDifficulty;
            if (randomUnitId) payload.learning_unit_id = Number(randomUnitId);
            if (randomLessonId) payload.lesson_id = Number(randomLessonId);
            if (randomTagId) payload.tag_ids = [Number(randomTagId)];

            const res = await fetch(`/examinations/exams/${exam.id}/paper-builder/random-pick`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(payload),
            });
            const data = (await res.json()) as { questions?: QuestionRow[] };
            const picked = data.questions ?? [];
            if (picked.length > 0) {
                setSections((prev) =>
                    prev.map((sec, idx) =>
                        idx === activeSectionIdx
                            ? {
                                  ...sec,
                                  items: [
                                      ...sec.items,
                                      ...picked.map((q) => ({
                                          question_id: q.id,
                                          text: q.text,
                                          type: q.type,
                                          difficulty: q.difficulty || 'medium',
                                          points: Number(q.default_points || 1),
                                      })),
                                  ],
                              }
                            : sec,
                    ),
                );
            }
            setRandomOpen(false);
        } finally {
            setPicking(false);
        }
    };

    const confirmApprove = () => {
        if (!approveTarget) return;
        router.post(
            `/examinations/exams/${exam.id}/paper-builder/versions/${approveTarget.id}/approve`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => setApproveTarget(null),
            },
        );
    };

    const hasApprovedVersion = versions.some((v) => v.status === 'approved');
    const pointsMismatch = !normalizeToMax && Math.abs(totalPoints - exam.max_score) > 0.01;

    return (
        <div className="space-y-6">
            <Head title={`${exam.code} — ${t('examinations.paper.title')}`} />

            <PageHeader
                title={`${exam.title} (${exam.code})`}
                description={`${isAr ? exam.subject_ar || exam.subject_en : exam.subject_en} · ${isAr ? exam.grade_ar || exam.grade_en : exam.grade_en}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/examinations">
                                <ArrowLeft className="me-1.5 h-4 w-4 rtl:rotate-180" />
                                {t('examinations.actions.back_to_hub')}
                            </Link>
                        </Button>
                        {hasApprovedVersion && (
                            <Button variant="outline" size="sm" asChild>
                                <a href={`/examinations/exams/${exam.id}/print/paper`} target="_blank" rel="noreferrer">
                                    <Printer className="me-1.5 h-4 w-4" />
                                    {t('examinations.actions.print_paper')}
                                </a>
                            </Button>
                        )}
                        {permissions.can_manage_papers && (
                            <>
                                <Button variant="outline" size="sm" onClick={() => setRandomOpen(true)}>
                                    <Shuffle className="me-1.5 h-4 w-4" />
                                    {t('examinations.paper.random_pick')}
                                </Button>
                                <Button size="sm" disabled={saving} onClick={saveDraft}>
                                    <Save className="me-1.5 h-4 w-4" />
                                    {t('examinations.paper.save_draft')}
                                </Button>
                            </>
                        )}
                    </div>
                }
            />

            {/* Points Summary & Normalization */}
            <Card>
                <CardContent className="flex flex-wrap items-center justify-between gap-4 pt-4">
                    <div className="flex flex-wrap items-center gap-6 text-sm">
                        <div>
                            <span className="text-muted-foreground">{t('examinations.paper.total_points')}: </span>
                            <span className="font-bold">{formatNumber(totalPoints)}</span>
                        </div>
                        <div>
                            <span className="text-muted-foreground">{t('examinations.paper.exam_max')}: </span>
                            <span className="font-bold">{formatNumber(exam.max_score)}</span>
                        </div>
                        <label className="flex items-center gap-2 text-xs">
                            <input
                                type="checkbox"
                                checked={normalizeToMax}
                                onChange={(e) => setNormalizeToMax(e.target.checked)}
                            />
                            <span>{t('examinations.paper.normalize_toggle')}</span>
                        </label>
                    </div>
                    {pointsMismatch && (
                        <div className="flex items-center gap-1.5 text-xs text-amber-600">
                            <AlertTriangle className="h-4 w-4" />
                            <span>{t('examinations.paper.points_mismatch')}</span>
                        </div>
                    )}
                </CardContent>
            </Card>

            <div className="grid gap-6 lg:grid-cols-3">
                {/* Left 2 columns: Paper metadata & sections */}
                <div className="space-y-4 lg:col-span-2">
                    <Card>
                        <CardContent className="grid gap-4 pt-4 sm:grid-cols-2">
                            <FormField label={t('examinations.paper.paper_title')}>
                                <Input value={paperTitle} onChange={(e) => setPaperTitle(e.target.value)} />
                            </FormField>
                            <FormField label={t('examinations.paper.paper_instructions')}>
                                <Input value={paperInstructions} onChange={(e) => setPaperInstructions(e.target.value)} />
                            </FormField>
                        </CardContent>
                    </Card>

                    <div className="flex items-center justify-between">
                        <div className="flex flex-wrap gap-1.5">
                            {sections.map((sec, idx) => (
                                <Button
                                    key={idx}
                                    type="button"
                                    size="sm"
                                    variant={activeSectionIdx === idx ? 'default' : 'outline'}
                                    onClick={() => setActiveSectionIdx(idx)}
                                >
                                    {sec.title} ({formatNumber(sec.items.length)})
                                </Button>
                            ))}
                        </div>
                        {permissions.can_manage_papers && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => {
                                    setSections((prev) => [...prev, { title: `Section ${prev.length + 1}`, instructions: '', items: [] }]);
                                    setActiveSectionIdx(sections.length);
                                }}
                            >
                                <Plus className="me-1 h-3.5 w-3.5" />
                                {t('examinations.paper.add_section')}
                            </Button>
                        )}
                    </div>

                    {sections[activeSectionIdx] && (
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between gap-2 py-3">
                                <div className="grid flex-1 gap-2 sm:grid-cols-2">
                                    <Input
                                        value={sections[activeSectionIdx].title}
                                        placeholder={t('examinations.paper.section_title')}
                                        onChange={(e) =>
                                            setSections((prev) =>
                                                prev.map((s, i) => (i === activeSectionIdx ? { ...s, title: e.target.value } : s)),
                                            )
                                        }
                                    />
                                    <Input
                                        value={sections[activeSectionIdx].instructions}
                                        placeholder={t('examinations.paper.section_instructions')}
                                        onChange={(e) =>
                                            setSections((prev) =>
                                                prev.map((s, i) => (i === activeSectionIdx ? { ...s, instructions: e.target.value } : s)),
                                            )
                                        }
                                    />
                                </div>
                                {sections.length > 1 && permissions.can_manage_papers && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="text-destructive"
                                        onClick={() => {
                                            setSections((prev) => prev.filter((_, i) => i !== activeSectionIdx));
                                            setActiveSectionIdx(0);
                                        }}
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </Button>
                                )}
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {sections[activeSectionIdx].items.length === 0 ? (
                                    <div className="rounded-md border border-dashed p-6 text-center text-xs text-muted-foreground">
                                        {t('examinations.paper.no_items')}
                                    </div>
                                ) : (
                                    sections[activeSectionIdx].items.map((item, idx) => (
                                        <div key={item.question_id} className="flex items-start justify-between gap-3 rounded-md border p-3 text-sm">
                                            <div className="min-w-0 flex-1">
                                                <div className="mb-1 flex items-center gap-1.5 text-xs">
                                                    <span className="font-semibold">#{formatNumber(idx + 1)}</span>
                                                    <Badge variant="outline">{t(`examinations.qtype.${item.type}`)}</Badge>
                                                    <Badge variant="secondary">{t(`examinations.difficulty.${item.difficulty}`)}</Badge>
                                                </div>
                                                <p className="text-sm">{item.text}</p>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-2">
                                                <Input
                                                    type="number"
                                                    step="0.25"
                                                    min="0.25"
                                                    className="h-8 w-20 text-xs"
                                                    value={item.points}
                                                    onChange={(e) => updateItemPoints(activeSectionIdx, item.question_id, Number(e.target.value || 0))}
                                                />
                                                {permissions.can_manage_papers && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => removeItem(activeSectionIdx, item.question_id)}
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </Button>
                                                )}
                                            </div>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {/* Versions History */}
                    <Card>
                        <CardHeader className="py-3">
                            <CardTitle className="text-sm">{t('examinations.paper.versions')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {versions.map((v) => (
                                <div key={v.id} className="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-xs">
                                    <div className="flex items-center gap-2">
                                        <span className="font-semibold">
                                            {t('examinations.paper.version_label')} v{formatNumber(v.version_number)}
                                        </span>
                                        <span className={`rounded-full px-2 py-0.5 font-medium ${statusBadgeClass(v.status)}`}>
                                            {t(`examinations.status.${v.status}`)}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {t('examinations.paper.total_points')}: {formatNumber(v.total_points)}
                                        </span>
                                        {v.status === 'approved' && (
                                            <Badge variant="secondary">
                                                <Lock className="me-1 h-3 w-3" />
                                                {t('examinations.paper.frozen_badge')}
                                            </Badge>
                                        )}
                                    </div>
                                    {permissions.can_approve_papers && v.status !== 'approved' && (
                                        <Button size="sm" variant="default" onClick={() => setApproveTarget(v)}>
                                            <CheckCircle2 className="me-1.5 h-3.5 w-3.5" />
                                            {t('examinations.paper.approve_freeze')}
                                        </Button>
                                    )}
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>

                {/* Right column: Question Bank Picker */}
                <Card className="h-fit">
                    <CardHeader className="space-y-2 py-3">
                        <CardTitle className="text-sm">{t('examinations.paper.bank_picker')}</CardTitle>
                        <Input
                            placeholder={t('common.search_placeholder')}
                            value={bankSearch}
                            onChange={(e) => setBankSearch(e.target.value)}
                            className="h-8 text-xs"
                        />
                        <div className="grid grid-cols-2 gap-2">
                            <select className={SELECT_CLASS} value={bankType} onChange={(e) => setBankType(e.target.value)}>
                                <option value="">{t('examinations.filters.question_type')}</option>
                                {(['mcq', 'true_false', 'short_answer', 'essay', 'matching', 'fill_in_blank', 'numerical'] as const).map((qt) => (
                                    <option key={qt} value={qt}>
                                        {t(`examinations.qtype.${qt}`)}
                                    </option>
                                ))}
                            </select>
                            <select className={SELECT_CLASS} value={bankDifficulty} onChange={(e) => setBankDifficulty(e.target.value)}>
                                <option value="">{t('examinations.filters.difficulty')}</option>
                                {(['easy', 'medium', 'hard'] as const).map((d) => (
                                    <option key={d} value={d}>
                                        {t(`examinations.difficulty.${d}`)}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </CardHeader>
                    <CardContent className="max-h-[600px] space-y-2 overflow-y-auto">
                        {filteredBank.map((q) => {
                            const isAdded = addedIds.has(q.id);
                            return (
                                <div key={q.id} className="space-y-1.5 rounded-md border p-2.5 text-xs">
                                    <div className="flex items-center justify-between gap-1">
                                        <div className="flex gap-1">
                                            <Badge variant="outline">{t(`examinations.qtype.${q.type}`)}</Badge>
                                            <Badge variant="secondary">{t(`examinations.difficulty.${q.difficulty || 'medium'}`)}</Badge>
                                        </div>
                                        <span className="font-medium">{formatNumber(q.default_points)}</span>
                                    </div>
                                    <p className="line-clamp-3">{q.text}</p>
                                    {permissions.can_manage_papers && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={isAdded ? 'secondary' : 'outline'}
                                            disabled={isAdded}
                                            className="h-7 w-full text-xs"
                                            onClick={() => addQuestionToActiveSection(q)}
                                        >
                                            {isAdded ? t('examinations.paper.already_added') : t('examinations.paper.add_to_section')}
                                        </Button>
                                    )}
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            </div>

            {/* Random Pick Modal */}
            <FormDialog
                open={randomOpen}
                onOpenChange={setRandomOpen}
                title={t('examinations.paper.random_pick_title')}
                submitLabel={t('examinations.paper.pick_now')}
                processing={picking}
                onSubmit={(e) => void runRandomPick(e)}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.paper.random_count')} required>
                        <Input type="number" min={1} max={100} value={randomCount} onChange={(e) => setRandomCount(e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.difficulty')}>
                        <select className={SELECT_CLASS} value={randomDifficulty} onChange={(e) => setRandomDifficulty(e.target.value)}>
                            <option value="">{t('common.all')}</option>
                            <option value="easy">{t('examinations.difficulty.easy')}</option>
                            <option value="medium">{t('examinations.difficulty.medium')}</option>
                            <option value="hard">{t('examinations.difficulty.hard')}</option>
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.learning_unit')}>
                        <select className={SELECT_CLASS} value={randomUnitId} onChange={(e) => setRandomUnitId(e.target.value)}>
                            <option value="">{t('common.all')}</option>
                            {learningUnits.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.title}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.lesson')}>
                        <select className={SELECT_CLASS} value={randomLessonId} onChange={(e) => setRandomLessonId(e.target.value)}>
                            <option value="">{t('common.all')}</option>
                            {lessons.map((l) => (
                                <option key={l.id} value={l.id}>
                                    {l.title}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.tags')} className="sm:col-span-2">
                        <select className={SELECT_CLASS} value={randomTagId} onChange={(e) => setRandomTagId(e.target.value)}>
                            <option value="">{t('common.all')}</option>
                            {tags.map((tg) => (
                                <option key={tg.id} value={tg.id}>
                                    {tg.name}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            {/* Approve & Freeze Confirm */}
            <ConfirmDialog
                open={approveTarget !== null}
                onOpenChange={(open) => !open && setApproveTarget(null)}
                title={t('examinations.paper.approve_freeze')}
                description={t('examinations.paper.approve_confirm')}
                onConfirm={confirmApprove}
            />
        </div>
    );
}
