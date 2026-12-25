import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    EyeOff,
    KeyRound,
    Send,
    ShieldCheck,
    Sparkles,
    Undo2,
    Upload,
} from 'lucide-react';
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
import { useLocale } from '@/lib/i18n';
import { statusBadgeClass } from './types';

type GradingQuestion = {
    question_id: number;
    section_title: string;
    type: string;
    difficulty: string;
    text: string;
    points: number;
};

type QuestionScoreItem = {
    question_id: number;
    points_awarded: number | null;
    max_points: number;
    status: string;
    note: string | null;
};

type RosterRow = {
    student_id: number;
    student_number: string | null;
    student_name_en: string;
    student_name_ar: string;
    anonymous_code: string | null;
    participation_status: string;
    exam_score_id: number | null;
    raw_score: number | null;
    normalized_score: number | null;
    score_status: string;
    question_scores: QuestionScoreItem[];
    recent_logs: Array<{
        id: number;
        question_id: number | null;
        action: string;
        old_score: number | null;
        new_score: number | null;
        reason: string | null;
        actor: string;
        created_at: string | null;
    }>;
};

type Props = {
    exam: {
        id: number;
        code: string;
        title: string;
        subject_en: string;
        subject_ar: string;
        grade_en: string;
        grade_ar: string;
        max_score: number;
        pass_mark: number;
        attempts_allowed: number;
        scoring_rule: string;
        status: string;
        grading_status: string;
        published_at: string | null;
    };
    anonymousMode: boolean;
    questions: GradingQuestion[];
    roster: RosterRow[];
    permissions: {
        can_grade: boolean;
        can_moderate: boolean;
        can_publish: boolean;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function ExamGradingPage({ exam, anonymousMode, questions, roster, permissions }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('examinations.title'), href: '/examinations' },
        { title: `${exam.code} — ${t('examinations.grading.title')}`, href: `/examinations/exams/${exam.id}/grading` },
    ]);

    const [viewMode, setViewMode] = useState<'by_student' | 'by_question'>('by_student');
    const [activeQuestionId, setActiveQuestionId] = useState<number>(questions[0]?.question_id ?? 0);
    const [scoreDrafts, setScoreDrafts] = useState<Record<string, string>>({});

    // Modals
    const [autoGradeOpen, setAutoGradeOpen] = useState(false);
    const [offlineOpen, setOfflineOpen] = useState(false);
    const [importOpen, setImportOpen] = useState(false);
    const [moderateTarget, setModerateTarget] = useState<RosterRow | null>(null);
    const [cancelQuestionOpen, setCancelQuestionOpen] = useState(false);
    const [withdrawOpen, setWithdrawOpen] = useState(false);

    // Import state
    const [importFile, setImportFile] = useState<File | null>(null);
    const [importResult, setImportResult] = useState<Record<string, unknown> | null>(null);
    const [importing, setImporting] = useState(false);

    const autoGradeForm = useForm({
        student_id: roster[0]?.student_id ? String(roster[0].student_id) : '',
        attempt_number: '1',
        answers_json: '{}',
    });

    const offlineForm = useForm({
        student_id: roster[0]?.student_id ? String(roster[0].student_id) : '',
        raw_score: '',
        reason: '',
        attempt_number: '1',
    });

    const moderateForm = useForm({
        raw_score: '',
        reason: '',
    });

    const cancelQuestionForm = useForm({
        question_id: questions[0]?.question_id ? String(questions[0].question_id) : '',
        mode: 'cancel_exclude',
        reason: '',
        override_points: '',
    });

    const withdrawForm = useForm({
        reason: '',
    });

    const toggleAnonymousMode = () => {
        router.get(
            `/examinations/exams/${exam.id}/grading`,
            { anonymous: anonymousMode ? 0 : 1 },
            { preserveState: false },
        );
    };

    const getCellScore = (row: RosterRow, qId: number): string => {
        const key = `${row.student_id}:${qId}`;
        if (scoreDrafts[key] !== undefined) {
            return scoreDrafts[key];
        }
        const found = row.question_scores.find((qs) => qs.question_id === qId);
        return found?.points_awarded !== null && found?.points_awarded !== undefined ? String(found.points_awarded) : '';
    };

    const saveQuestionScore = (studentId: number, question: GradingQuestion) => {
        const key = `${studentId}:${question.question_id}`;
        const val = scoreDrafts[key];
        if (val === undefined || val === '') return;
        router.post(
            `/examinations/exams/${exam.id}/grading/question`,
            {
                student_id: studentId,
                question_id: question.question_id,
                points_awarded: Number(val),
                max_points: question.points,
            },
            { preserveScroll: true },
        );
    };

    const submitAutoGrade = (e: FormEvent) => {
        e.preventDefault();
        let parsed: Record<string, string | number | boolean | null> = {};
        try {
            parsed = JSON.parse(autoGradeForm.data.answers_json || '{}') as Record<string, string | number | boolean | null>;
        } catch {
            parsed = {};
        }
        router.post(
            `/examinations/exams/${exam.id}/grading/auto-grade`,
            {
                student_id: Number(autoGradeForm.data.student_id),
                attempt_number: Number(autoGradeForm.data.attempt_number || 1),
                answers: parsed,
            },
            {
                preserveScroll: true,
                onSuccess: () => setAutoGradeOpen(false),
            },
        );
    };

    const submitOfflineScore = (e: FormEvent) => {
        e.preventDefault();
        offlineForm.post(`/examinations/exams/${exam.id}/grading/offline-score`, {
            preserveScroll: true,
            onSuccess: () => {
                setOfflineOpen(false);
                offlineForm.reset('raw_score', 'reason');
            },
        });
    };

    const runImport = async (commit: boolean) => {
        if (!importFile) return;
        setImporting(true);
        try {
            const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const fd = new FormData();
            fd.append('file', importFile);
            fd.append('commit', commit ? '1' : '0');
            const res = await fetch(`/examinations/exams/${exam.id}/grading/import-scores`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: fd,
            });
            const data = (await res.json()) as Record<string, unknown>;
            setImportResult(data);
            if (commit) {
                router.reload({ only: ['roster', 'exam'] });
            }
        } finally {
            setImporting(false);
        }
    };

    const submitModerate = (e: FormEvent) => {
        e.preventDefault();
        if (!moderateTarget?.exam_score_id) return;
        moderateForm.post(`/examinations/scores/${moderateTarget.exam_score_id}/moderate`, {
            preserveScroll: true,
            onSuccess: () => {
                setModerateTarget(null);
                moderateForm.reset();
            },
        });
    };

    const submitCancelQuestion = (e: FormEvent) => {
        e.preventDefault();
        cancelQuestionForm.post(`/examinations/exams/${exam.id}/grading/cancel-question`, {
            preserveScroll: true,
            onSuccess: () => {
                setCancelQuestionOpen(false);
                cancelQuestionForm.reset('reason', 'override_points');
            },
        });
    };

    const submitWithdraw = (e: FormEvent) => {
        e.preventDefault();
        withdrawForm.post(`/examinations/exams/${exam.id}/grading/withdraw`, {
            preserveScroll: true,
            onSuccess: () => {
                setWithdrawOpen(false);
                withdrawForm.reset();
            },
        });
    };

    const activeQuestion = questions.find((q) => q.question_id === activeQuestionId) ?? questions[0] ?? null;

    return (
        <div className="space-y-6">
            <Head title={`${exam.code} — ${t('examinations.grading.title')}`} />

            <PageHeader
                title={`${exam.title} (${exam.code})`}
                description={`${isAr ? exam.subject_ar || exam.subject_en : exam.subject_en} · ${t(`examinations.grading_status.${exam.grading_status}`)}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/examinations?tab=grading">
                                <ArrowLeft className="me-1.5 h-4 w-4 rtl:rotate-180" />
                                {t('examinations.actions.back_to_hub')}
                            </Link>
                        </Button>
                        <Button variant={anonymousMode ? 'default' : 'outline'} size="sm" onClick={toggleAnonymousMode}>
                            <EyeOff className="me-1.5 h-3.5 w-3.5" />
                            {t('examinations.grading.anonymous_mode')}
                        </Button>
                        {permissions.can_grade && (
                            <>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.post(`/examinations/exams/${exam.id}/grading/anonymous-codes`, {}, { preserveScroll: true })
                                    }
                                >
                                    <KeyRound className="me-1.5 h-3.5 w-3.5" />
                                    {t('examinations.grading.generate_codes')}
                                </Button>
                                <Button variant="outline" size="sm" onClick={() => setAutoGradeOpen(true)} disabled={roster.length === 0}>
                                    <Sparkles className="me-1.5 h-3.5 w-3.5" />
                                    {t('examinations.grading.auto_grade')}
                                </Button>
                                <Button variant="outline" size="sm" onClick={() => setOfflineOpen(true)} disabled={roster.length === 0}>
                                    {t('examinations.grading.offline_score')}
                                </Button>
                                <Button variant="outline" size="sm" onClick={() => setImportOpen(true)}>
                                    <Upload className="me-1.5 h-3.5 w-3.5" />
                                    {t('examinations.grading.import_scores')}
                                </Button>
                            </>
                        )}
                    </div>
                }
            />

            {/* Workflow Controls Bar */}
            <Card>
                <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            size="sm"
                            variant={viewMode === 'by_student' ? 'default' : 'outline'}
                            onClick={() => setViewMode('by_student')}
                        >
                            {t('examinations.grading.view_by_student')}
                        </Button>
                        <Button
                            size="sm"
                            variant={viewMode === 'by_question' ? 'default' : 'outline'}
                            onClick={() => setViewMode('by_question')}
                            disabled={questions.length === 0}
                        >
                            {t('examinations.grading.view_by_question')}
                        </Button>
                        <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${statusBadgeClass(exam.grading_status)}`}>
                            {t(`examinations.grading_status.${exam.grading_status}`)}
                        </span>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {permissions.can_grade && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    router.post(`/examinations/exams/${exam.id}/grading/submit-moderation`, {}, { preserveScroll: true })
                                }
                            >
                                <Send className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.grading.submit_moderation')}
                            </Button>
                        )}
                        {permissions.can_moderate && questions.length > 0 && (
                            <Button variant="outline" size="sm" onClick={() => setCancelQuestionOpen(true)}>
                                <AlertTriangle className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.grading.cancel_question')}
                            </Button>
                        )}
                        {permissions.can_moderate && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    router.post(`/examinations/exams/${exam.id}/grading/approve`, {}, { preserveScroll: true })
                                }
                            >
                                <ShieldCheck className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.grading.approve')}
                            </Button>
                        )}
                        {permissions.can_publish && exam.grading_status !== 'published' && (
                            <Button
                                size="sm"
                                onClick={() =>
                                    router.post(`/examinations/exams/${exam.id}/grading/publish`, {}, { preserveScroll: true })
                                }
                            >
                                <CheckCircle2 className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.grading.publish')}
                            </Button>
                        )}
                        {permissions.can_publish && exam.grading_status === 'published' && (
                            <Button variant="destructive" size="sm" onClick={() => setWithdrawOpen(true)}>
                                <Undo2 className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.grading.withdraw')}
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>

            {/* By Student Grid */}
            {viewMode === 'by_student' && (
                <Card>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-2.5 text-start">{t('examinations.fields.student')}</th>
                                        <th className="px-4 py-2.5 text-start">{t('examinations.fields.status')}</th>
                                        {questions.map((q, idx) => (
                                            <th key={q.question_id} className="px-3 py-2.5 text-center">
                                                Q{formatNumber(idx + 1)} ({formatNumber(q.points)})
                                            </th>
                                        ))}
                                        <th className="px-4 py-2.5 text-start">{t('examinations.grading.raw_score')}</th>
                                        <th className="px-4 py-2.5 text-start">{t('examinations.grading.normalized_score')}</th>
                                        <th className="px-4 py-2.5 text-end">{t('examinations.cols.actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {roster.length === 0 ? (
                                        <tr>
                                            <td colSpan={questions.length + 5} className="px-4 py-8 text-center text-muted-foreground">
                                                {t('examinations.grading.no_students')}
                                            </td>
                                        </tr>
                                    ) : (
                                        roster.map((row) => (
                                            <tr key={row.student_id} className="hover:bg-muted/20">
                                                <td className="px-4 py-2.5">
                                                    <div className="font-medium">
                                                        {isAr ? row.student_name_ar || row.student_name_en : row.student_name_en}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {row.anonymous_code ?? row.student_number ?? `#${row.student_id}`}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-2.5">
                                                    <span className={`inline-flex rounded-full px-2 py-0.5 text-xs ${statusBadgeClass(row.participation_status)}`}>
                                                        {t(`examinations.participation.${row.participation_status}`)}
                                                    </span>
                                                </td>
                                                {questions.map((q) => (
                                                    <td key={q.question_id} className="px-2 py-2 text-center">
                                                        <div className="flex items-center justify-center gap-1">
                                                            <Input
                                                                type="number"
                                                                step="0.25"
                                                                min="0"
                                                                max={q.points}
                                                                className="h-7 w-16 text-center text-xs"
                                                                value={getCellScore(row, q.question_id)}
                                                                disabled={!permissions.can_grade}
                                                                onChange={(e) =>
                                                                    setScoreDrafts((prev) => ({
                                                                        ...prev,
                                                                        [`${row.student_id}:${q.question_id}`]: e.target.value,
                                                                    }))
                                                                }
                                                                onBlur={() => saveQuestionScore(row.student_id, q)}
                                                            />
                                                        </div>
                                                    </td>
                                                ))}
                                                <td className="px-4 py-2.5 font-medium">
                                                    {row.raw_score !== null ? formatNumber(row.raw_score) : '—'}
                                                </td>
                                                <td className="px-4 py-2.5">
                                                    <div className="font-semibold">
                                                        {row.normalized_score !== null ? formatNumber(row.normalized_score) : '—'} / {formatNumber(exam.max_score)}
                                                    </div>
                                                    <Badge variant="outline" className="mt-0.5 text-[10px]">
                                                        {t(`examinations.score_status.${row.score_status}`)}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-2.5 text-end">
                                                    {permissions.can_moderate && row.exam_score_id && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => {
                                                                setModerateTarget(row);
                                                                moderateForm.setData({
                                                                    raw_score: row.raw_score !== null ? String(row.raw_score) : '0',
                                                                    reason: '',
                                                                });
                                                            }}
                                                        >
                                                            {t('examinations.grading.moderate_score')}
                                                        </Button>
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            )}

            {/* By Question View */}
            {viewMode === 'by_question' && (
                <div className="space-y-4">
                    {questions.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                {t('examinations.grading.no_questions')}
                            </CardContent>
                        </Card>
                    ) : (
                        <>
                            <div className="flex flex-wrap gap-1.5">
                                {questions.map((q, idx) => (
                                    <Button
                                        key={q.question_id}
                                        size="sm"
                                        variant={activeQuestion?.question_id === q.question_id ? 'default' : 'outline'}
                                        onClick={() => setActiveQuestionId(q.question_id)}
                                    >
                                        Q{formatNumber(idx + 1)} ({formatNumber(q.points)})
                                    </Button>
                                ))}
                            </div>
                            {activeQuestion && (
                                <Card>
                                    <CardHeader className="py-3">
                                        <CardTitle className="text-sm">{activeQuestion.text}</CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-2">
                                        {roster.map((row) => (
                                            <div key={row.student_id} className="flex items-center justify-between gap-3 rounded-md border p-3 text-sm">
                                                <div>
                                                    <div className="font-medium">
                                                        {isAr ? row.student_name_ar || row.student_name_en : row.student_name_en}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {row.anonymous_code ?? row.student_number ?? `#${row.student_id}`}
                                                    </div>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <Input
                                                        type="number"
                                                        step="0.25"
                                                        min="0"
                                                        max={activeQuestion.points}
                                                        className="h-8 w-24 text-sm"
                                                        value={getCellScore(row, activeQuestion.question_id)}
                                                        disabled={!permissions.can_grade}
                                                        onChange={(e) =>
                                                            setScoreDrafts((prev) => ({
                                                                ...prev,
                                                                [`${row.student_id}:${activeQuestion.question_id}`]: e.target.value,
                                                            }))
                                                        }
                                                    />
                                                    {permissions.can_grade && (
                                                        <Button size="sm" onClick={() => saveQuestionScore(row.student_id, activeQuestion)}>
                                                            {t('examinations.grading.save_score')}
                                                        </Button>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </CardContent>
                                </Card>
                            )}
                        </>
                    )}
                </div>
            )}

            {/* Auto-Grade Modal */}
            <FormDialog
                open={autoGradeOpen}
                onOpenChange={setAutoGradeOpen}
                title={t('examinations.grading.auto_grade')}
                onSubmit={submitAutoGrade}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.student')} required>
                        <select
                            className={SELECT_CLASS}
                            value={autoGradeForm.data.student_id}
                            onChange={(e) => autoGradeForm.setData('student_id', e.target.value)}
                        >
                            {roster.map((r) => (
                                <option key={r.student_id} value={r.student_id}>
                                    {isAr ? r.student_name_ar || r.student_name_en : r.student_name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.grading.attempt_number')}>
                        <Input
                            type="number"
                            min={1}
                            value={autoGradeForm.data.attempt_number}
                            onChange={(e) => autoGradeForm.setData('attempt_number', e.target.value)}
                        />
                    </FormField>
                    <FormField label={t('examinations.grading.answers_json')} required>
                        <textarea
                            className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-xs"
                            value={autoGradeForm.data.answers_json}
                            onChange={(e) => autoGradeForm.setData('answers_json', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Offline Score Modal */}
            <FormDialog
                open={offlineOpen}
                onOpenChange={setOfflineOpen}
                title={t('examinations.grading.offline_score')}
                processing={offlineForm.processing}
                onSubmit={submitOfflineScore}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.student')} required>
                        <select
                            className={SELECT_CLASS}
                            value={offlineForm.data.student_id}
                            onChange={(e) => offlineForm.setData('student_id', e.target.value)}
                        >
                            {roster.map((r) => (
                                <option key={r.student_id} value={r.student_id}>
                                    {isAr ? r.student_name_ar || r.student_name_en : r.student_name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.grading.raw_score')} required error={offlineForm.errors.raw_score}>
                        <Input
                            type="number"
                            step="0.25"
                            min="0"
                            value={offlineForm.data.raw_score}
                            onChange={(e) => offlineForm.setData('raw_score', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('examinations.fields.reason')}>
                        <Input value={offlineForm.data.reason} onChange={(e) => offlineForm.setData('reason', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            {/* Import Scores Modal */}
            <FormDialog
                open={importOpen}
                onOpenChange={setImportOpen}
                title={t('examinations.grading.import_scores')}
                submitLabel={t('examinations.grading.commit_import')}
                processing={importing}
                onSubmit={(e) => {
                    e.preventDefault();
                    void runImport(true);
                }}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.file')} required>
                        <Input type="file" accept=".csv,.txt,.xlsx" onChange={(e) => setImportFile(e.target.files?.[0] ?? null)} required />
                    </FormField>
                    <Button type="button" variant="outline" size="sm" disabled={!importFile || importing} onClick={() => void runImport(false)}>
                        {t('examinations.grading.preview_import')}
                    </Button>
                    {importResult && (
                        <pre className="max-h-48 overflow-auto rounded-md bg-muted p-2 text-xs">
                            {JSON.stringify(importResult, null, 2)}
                        </pre>
                    )}
                </div>
            </FormDialog>

            {/* Moderate Score Modal */}
            <FormDialog
                open={moderateTarget !== null}
                onOpenChange={(open) => !open && setModerateTarget(null)}
                title={t('examinations.grading.moderate_score')}
                processing={moderateForm.processing}
                onSubmit={submitModerate}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.grading.raw_score')} required error={moderateForm.errors.raw_score}>
                        <Input
                            type="number"
                            step="0.25"
                            min="0"
                            value={moderateForm.data.raw_score}
                            onChange={(e) => moderateForm.setData('raw_score', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('examinations.fields.reason')} required error={moderateForm.errors.reason}>
                        <Input value={moderateForm.data.reason} onChange={(e) => moderateForm.setData('reason', e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            {/* Cancel / Correct Question Modal */}
            <FormDialog
                open={cancelQuestionOpen}
                onOpenChange={setCancelQuestionOpen}
                title={t('examinations.grading.cancel_question')}
                processing={cancelQuestionForm.processing}
                onSubmit={submitCancelQuestion}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.question_text')} required>
                        <select
                            className={SELECT_CLASS}
                            value={cancelQuestionForm.data.question_id}
                            onChange={(e) => cancelQuestionForm.setData('question_id', e.target.value)}
                        >
                            {questions.map((q, idx) => (
                                <option key={q.question_id} value={q.question_id}>
                                    Q{idx + 1}: {q.text.slice(0, 80)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.grading.cancel_mode')} required>
                        <select
                            className={SELECT_CLASS}
                            value={cancelQuestionForm.data.mode}
                            onChange={(e) => cancelQuestionForm.setData('mode', e.target.value)}
                        >
                            <option value="cancel_exclude">{t('examinations.grading.cancel_exclude')}</option>
                            <option value="cancel_full_credit">{t('examinations.grading.cancel_full_credit')}</option>
                            <option value="correct_key">{t('examinations.grading.correct_key')}</option>
                        </select>
                    </FormField>
                    {cancelQuestionForm.data.mode === 'correct_key' && (
                        <FormField label={t('examinations.grading.override_points')}>
                            <Input
                                type="number"
                                step="0.25"
                                min="0"
                                value={cancelQuestionForm.data.override_points}
                                onChange={(e) => cancelQuestionForm.setData('override_points', e.target.value)}
                            />
                        </FormField>
                    )}
                    <FormField label={t('examinations.fields.reason')} required error={cancelQuestionForm.errors.reason}>
                        <Input
                            value={cancelQuestionForm.data.reason}
                            onChange={(e) => cancelQuestionForm.setData('reason', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Withdraw Published Results Modal (mandatory reason) */}
            <FormDialog
                open={withdrawOpen}
                onOpenChange={setWithdrawOpen}
                title={t('examinations.grading.withdraw')}
                description={t('examinations.grading.withdraw_confirm')}
                submitLabel={t('examinations.grading.withdraw')}
                processing={withdrawForm.processing}
                onSubmit={submitWithdraw}
            >
                <FormField label={t('examinations.fields.reason')} required error={withdrawForm.errors.reason}>
                    <textarea
                        className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        value={withdrawForm.data.reason}
                        onChange={(e) => withdrawForm.setData('reason', e.target.value)}
                        required
                        minLength={3}
                    />
                </FormField>
            </FormDialog>
        </div>
    );
}
