import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    BookmarkPlus,
    CheckCircle2,
    Download,
    Flag,
    Lock,
    Plus,
    Save,
    Send,
    ShieldAlert,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type QuizDetail = {
    id: number;
    title: string;
    description: string | null;
    subject_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    academic_year_id: number;
    branch_id: number;
    target_class_ids: number[];
    max_score: number;
    pass_mark: number;
    duration_minutes: number;
    available_from: string | null;
    available_until: string | null;
    max_attempts: number;
    status: string;
    shuffle_questions: boolean;
    shuffle_options: boolean;
    fullscreen_required: boolean;
    copy_paste_restricted: boolean;
    warnings_enabled: boolean;
    max_warnings: number;
    warning_action: string;
    manual_review_flag: boolean;
    grades_published_at: string | null;
};

type QuestionOption = {
    id: number;
    text: string;
    is_correct: boolean;
    display_order: number;
};

type QuizQuestionItem = {
    id: number;
    question_id: number;
    display_order: number;
    points: number;
    type: string;
    difficulty: string;
    text: string;
    exact_match_answer: string | null;
    explanation: string | null;
    options: QuestionOption[];
};

type AvailableQuestion = {
    id: number;
    type: string;
    difficulty: string;
    text: string;
    default_points: number;
    exact_match_answer: string | null;
    options: QuestionOption[];
};

type AttemptAnswer = {
    id: number;
    question_id: number;
    selected_option_id: number | null;
    text_answer: string | null;
    answer_payload: Record<string, unknown> | null;
    is_correct: boolean | null;
    earned_points: number | null;
    teacher_feedback: string | null;
};

type QuizAttemptRow = {
    id: number;
    student_id: number;
    student_number: string;
    student_name_en: string;
    student_name_ar: string;
    attempt_number: number;
    status: string;
    started_at: string | null;
    submitted_at: string | null;
    auto_score: number | null;
    earned_score: number | null;
    warning_count: number;
    flagged_for_review: boolean;
    teacher_feedback: string | null;
    graded_at: string | null;
    published_at: string | null;
    answers: AttemptAnswer[];
};

type Props = {
    quiz: QuizDetail;
    quiz_questions: QuizQuestionItem[];
    available_questions: AvailableQuestion[];
    attempts: QuizAttemptRow[];
};

type SelectedQuestionDraft = {
    question_id: number;
    points: number;
    type: string;
    difficulty: string;
    text: string;
};

export default function LearningQuizShowPage({ quiz, quiz_questions, available_questions, attempts }: Props) {
    const { t, locale, formatNumber, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('learning.title'), href: '/learning' },
        { title: t('learning_quizzes.title'), href: '/learning/quizzes' },
        { title: quiz.title, href: `/learning/quizzes/${quiz.id}` },
    ]);

    const [activeTab, setActiveTab] = useState<'questions' | 'attempts'>('questions');
    const [bankSearch, setBankSearch] = useState('');
    const [selectedItems, setSelectedItems] = useState<SelectedQuestionDraft[]>(() =>
        quiz_questions.map((qq) => ({
            question_id: qq.question_id,
            points: qq.points,
            type: qq.type,
            difficulty: qq.difficulty,
            text: qq.text,
        })),
    );
    const [savingQuestions, setSavingQuestions] = useState(false);

    const [templateDialogOpen, setTemplateDialogOpen] = useState(false);
    const templateForm = useForm({
        title: `${quiz.title}`,
        is_shared: true,
    });

    const [gradingAttempt, setGradingAttempt] = useState<QuizAttemptRow | null>(null);
    const [gradeInputs, setGradeInputs] = useState<Record<number, { points: string; feedback: string }>>({});
    const [attemptFeedback, setAttemptFeedback] = useState('');
    const [publishOnGrade, setPublishOnGrade] = useState(false);
    const [submittingGrade, setSubmittingGrade] = useState(false);

    const selectedIds = useMemo(() => new Set(selectedItems.map((i) => i.question_id)), [selectedItems]);

    const filteredBank = useMemo(() => {
        const q = bankSearch.trim().toLowerCase();
        return available_questions.filter((item) => {
            if (selectedIds.has(item.id)) {
                return false;
            }
            if (!q) {
                return true;
            }
            return item.text.toLowerCase().includes(q) || item.type.toLowerCase().includes(q);
        });
    }, [available_questions, bankSearch, selectedIds]);

    const totalDraftPoints = useMemo(
        () => selectedItems.reduce((sum, item) => sum + (Number.isFinite(item.points) ? item.points : 0), 0),
        [selectedItems],
    );

    const addQuestionFromBank = (q: AvailableQuestion) => {
        setSelectedItems((prev) => [
            ...prev,
            {
                question_id: q.id,
                points: q.default_points || 1,
                type: q.type,
                difficulty: q.difficulty,
                text: q.text,
            },
        ]);
    };

    const removeQuestion = (questionId: number) => {
        setSelectedItems((prev) => prev.filter((item) => item.question_id !== questionId));
    };

    const moveQuestion = (index: number, direction: -1 | 1) => {
        setSelectedItems((prev) => {
            const targetIndex = index + direction;
            if (targetIndex < 0 || targetIndex >= prev.length) {
                return prev;
            }
            const next = [...prev];
            const [moved] = next.splice(index, 1);
            next.splice(targetIndex, 0, moved);
            return next;
        });
    };

    const updateQuestionPoints = (questionId: number, value: string) => {
        const parsed = parseFloat(value);
        setSelectedItems((prev) =>
            prev.map((item) =>
                item.question_id === questionId ? { ...item, points: Number.isFinite(parsed) ? parsed : 0 } : item,
            ),
        );
    };

    const handleSaveQuestions = () => {
        setSavingQuestions(true);
        router.post(
            `/learning/quizzes/${quiz.id}/questions`,
            {
                items: selectedItems.map((item, idx) => ({
                    question_id: item.question_id,
                    points: item.points,
                    display_order: idx + 1,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingQuestions(false),
            },
        );
    };

    const handlePublishQuiz = () => {
        router.post(`/learning/quizzes/${quiz.id}/publish`, {}, { preserveScroll: true });
    };

    const handleCloseQuiz = () => {
        router.post(`/learning/quizzes/${quiz.id}/close`, {}, { preserveScroll: true });
    };

    const handlePublishGrades = () => {
        router.post(`/learning/quizzes/${quiz.id}/publish-grades`, {}, { preserveScroll: true });
    };

    const handleSaveAsTemplate = (e: FormEvent) => {
        e.preventDefault();
        templateForm.post(`/learning/quizzes/${quiz.id}/save-template`, {
            preserveScroll: true,
            onSuccess: () => setTemplateDialogOpen(false),
        });
    };

    const openGradingModal = (attempt: QuizAttemptRow) => {
        const initial: Record<number, { points: string; feedback: string }> = {};
        for (const qq of quiz_questions) {
            const ans = attempt.answers.find((a) => a.question_id === qq.question_id);
            initial[qq.question_id] = {
                points: ans?.earned_points !== null && ans?.earned_points !== undefined ? String(ans.earned_points) : '0',
                feedback: ans?.teacher_feedback ?? '',
            };
        }
        setGradeInputs(initial);
        setAttemptFeedback(attempt.teacher_feedback ?? '');
        setPublishOnGrade(false);
        setGradingAttempt(attempt);
    };

    const handleSubmitGrade = (e: FormEvent) => {
        e.preventDefault();
        if (!gradingAttempt) {
            return;
        }
        setSubmittingGrade(true);
        const grades = Object.entries(gradeInputs).map(([qId, val]) => ({
            question_id: Number(qId),
            earned_points: parseFloat(val.points) || 0,
            teacher_feedback: val.feedback.trim() || null,
        }));

        router.post(
            `/learning/quizzes/attempts/${gradingAttempt.id}/grade`,
            {
                grades,
                teacher_feedback: attemptFeedback.trim() || null,
                publish: publishOnGrade,
            },
            {
                preserveScroll: true,
                onSuccess: () => setGradingAttempt(null),
                onFinish: () => setSubmittingGrade(false),
            },
        );
    };

    const subjectLabel = isAr ? quiz.subject_name_ar || quiz.subject_name_en : quiz.subject_name_en;

    return (
        <div className="space-y-6">
            <Head title={`${quiz.title} — ${t('learning_quizzes.title')}`} />

            <PageHeader
                title={quiz.title}
                description={`${subjectLabel} · ${formatNumber(quiz.duration_minutes)} ${t('learning_quizzes.minutes_unit')} · ${t('learning_quizzes.max_score_short')}: ${formatNumber(quiz.max_score)}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {quiz.status === 'draft' && (
                            <Button type="button" size="sm" onClick={handlePublishQuiz}>
                                <Send className="me-1.5 h-3.5 w-3.5" />
                                {t('learning_quizzes.publish_quiz')}
                            </Button>
                        )}
                        {quiz.status === 'published' && (
                            <Button type="button" variant="outline" size="sm" onClick={handleCloseQuiz}>
                                <Lock className="me-1.5 h-3.5 w-3.5" />
                                {t('learning_quizzes.close_quiz')}
                            </Button>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setTemplateDialogOpen(true)}
                        >
                            <BookmarkPlus className="me-1.5 h-3.5 w-3.5" />
                            {t('learning_quizzes.save_as_template')}
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <a href={`/learning/quizzes/${quiz.id}/export-xlsx`}>
                                <Download className="me-1.5 h-3.5 w-3.5" />
                                {t('learning_quizzes.export_xlsx')}
                            </a>
                        </Button>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/learning/quizzes">
                                <ArrowLeft className="me-1.5 h-4 w-4" />
                                {t('common.back')}
                            </Link>
                        </Button>
                    </div>
                }
            />

            {/* Summary Strip */}
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent className="p-4">
                        <div className="text-xs text-muted-foreground">{t('learning_quizzes.col_status')}</div>
                        <div className="mt-1">
                            <Badge variant="secondary">{t(`learning_quizzes.status.${quiz.status}`)}</Badge>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="p-4">
                        <div className="text-xs text-muted-foreground">{t('learning_quizzes.col_questions')}</div>
                        <div className="mt-1 text-xl font-bold">
                            {formatNumber(selectedItems.length)} ({formatNumber(totalDraftPoints)}{' '}
                            {t('learning_quizzes.points_unit')})
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="p-4">
                        <div className="text-xs text-muted-foreground">{t('learning_quizzes.col_attempts')}</div>
                        <div className="mt-1 text-xl font-bold">{formatNumber(attempts.length)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="p-4">
                        <div className="text-xs text-muted-foreground">{t('learning_quizzes.grades_status')}</div>
                        <div className="mt-1 text-sm font-semibold">
                            {quiz.grades_published_at
                                ? t('learning_quizzes.grades_published')
                                : t('learning_quizzes.grades_unpublished')}
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Tabs */}
            <div className="flex items-center gap-2 border-b">
                <button
                    type="button"
                    onClick={() => setActiveTab('questions')}
                    className={`border-b-2 px-4 py-2 text-sm font-medium transition ${
                        activeTab === 'questions'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:text-foreground'
                    }`}
                >
                    {t('learning_quizzes.tab_questions')} ({formatNumber(selectedItems.length)})
                </button>
                <button
                    type="button"
                    onClick={() => setActiveTab('attempts')}
                    className={`border-b-2 px-4 py-2 text-sm font-medium transition ${
                        activeTab === 'attempts'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:text-foreground'
                    }`}
                >
                    {t('learning_quizzes.tab_attempts')} ({formatNumber(attempts.length)})
                </button>
            </div>

            {activeTab === 'questions' ? (
                <div className="grid gap-6 lg:grid-cols-2">
                    {/* Ordered Quiz Questions */}
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                            <div>
                                <CardTitle className="text-base">{t('learning_quizzes.selected_questions')}</CardTitle>
                                <CardDescription className="text-xs">
                                    {t('learning_quizzes.selected_questions_desc')}
                                </CardDescription>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                disabled={savingQuestions}
                                onClick={handleSaveQuestions}
                            >
                                <Save className="me-1.5 h-3.5 w-3.5" />
                                {savingQuestions ? t('common.saving') : t('learning_quizzes.save_questions')}
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {selectedItems.length === 0 ? (
                                <div className="rounded-md border border-dashed p-8 text-center text-xs text-muted-foreground">
                                    {t('learning_quizzes.no_questions_selected')}
                                </div>
                            ) : (
                                selectedItems.map((item, idx) => (
                                    <div
                                        key={item.question_id}
                                        className="flex items-start justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <div className="min-w-0 flex-1 space-y-1">
                                            <div className="flex flex-wrap items-center gap-1.5 text-xs">
                                                <Badge variant="outline">#{formatNumber(idx + 1)}</Badge>
                                                <Badge variant="secondary">{item.type}</Badge>
                                                <Badge variant="outline">{item.difficulty}</Badge>
                                            </div>
                                            <div className="line-clamp-2 text-sm">{item.text}</div>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-1.5">
                                            <Input
                                                type="number"
                                                min={0.5}
                                                step={0.5}
                                                className="h-8 w-20 text-xs"
                                                value={String(item.points)}
                                                onChange={(e) => updateQuestionPoints(item.question_id, e.target.value)}
                                            />
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="h-8 w-8"
                                                disabled={idx === 0}
                                                onClick={() => moveQuestion(idx, -1)}
                                            >
                                                <ArrowUp className="h-3.5 w-3.5" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="h-8 w-8"
                                                disabled={idx === selectedItems.length - 1}
                                                onClick={() => moveQuestion(idx, 1)}
                                            >
                                                <ArrowDown className="h-3.5 w-3.5" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="h-8 w-8 text-destructive"
                                                onClick={() => removeQuestion(item.question_id)}
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </Button>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {/* Question Bank Picker */}
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">{t('learning_quizzes.question_bank_picker')}</CardTitle>
                            <CardDescription className="text-xs">
                                {t('learning_quizzes.question_bank_picker_desc')}
                            </CardDescription>
                            <Input
                                className="mt-2"
                                value={bankSearch}
                                placeholder={t('learning_quizzes.search_bank_placeholder')}
                                onChange={(e) => setBankSearch(e.target.value)}
                            />
                        </CardHeader>
                        <CardContent className="max-h-[540px] space-y-2 overflow-y-auto">
                            {filteredBank.length === 0 ? (
                                <div className="rounded-md border border-dashed p-8 text-center text-xs text-muted-foreground">
                                    {t('learning_quizzes.no_bank_questions')}
                                </div>
                            ) : (
                                filteredBank.map((q) => (
                                    <div
                                        key={q.id}
                                        className="flex items-start justify-between gap-3 rounded-lg border p-3 hover:bg-muted/20"
                                    >
                                        <div className="min-w-0 flex-1 space-y-1">
                                            <div className="flex flex-wrap items-center gap-1.5 text-xs">
                                                <Badge variant="secondary">{q.type}</Badge>
                                                <Badge variant="outline">{q.difficulty}</Badge>
                                                <span className="text-muted-foreground">
                                                    {formatNumber(q.default_points)} {t('learning_quizzes.points_unit')}
                                                </span>
                                            </div>
                                            <div className="line-clamp-2 text-sm">{q.text}</div>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => addQuestionFromBank(q)}
                                        >
                                            <Plus className="me-1 h-3.5 w-3.5" />
                                            {t('learning_quizzes.add_question')}
                                        </Button>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            ) : (
                /* Attempts & Grading Tab */
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-3">
                        <div>
                            <CardTitle className="text-base">{t('learning_quizzes.attempts_title')}</CardTitle>
                            <CardDescription className="text-xs">
                                {t('learning_quizzes.attempts_desc')}
                            </CardDescription>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            disabled={attempts.length === 0}
                            onClick={handlePublishGrades}
                        >
                            <CheckCircle2 className="me-1.5 h-3.5 w-3.5" />
                            {t('learning_quizzes.publish_grades')}
                        </Button>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_student')}</th>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_status')}</th>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_score')}</th>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_warnings')}</th>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_submitted_at')}</th>
                                        <th className="px-4 py-3 text-end">{t('learning_quizzes.col_actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {attempts.length === 0 ? (
                                        <tr>
                                            <td colSpan={6} className="px-4 py-10 text-center text-muted-foreground">
                                                {t('learning_quizzes.no_attempts')}
                                            </td>
                                        </tr>
                                    ) : (
                                        attempts.map((att) => (
                                            <tr key={att.id} className="hover:bg-muted/20">
                                                <td className="px-4 py-3">
                                                    <div className="font-medium">
                                                        {isAr ? att.student_name_ar || att.student_name_en : att.student_name_en}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {att.student_number} · #{formatNumber(att.attempt_number)}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge variant="secondary">
                                                        {t(`learning_quizzes.attempt_status.${att.status}`)}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-3 font-medium">
                                                    {att.earned_score !== null
                                                        ? `${formatNumber(att.earned_score)} / ${formatNumber(quiz.max_score)}`
                                                        : att.auto_score !== null
                                                          ? `${formatNumber(att.auto_score)} (${t('learning_quizzes.auto_score_label')})`
                                                          : '—'}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center gap-1.5">
                                                        {att.warning_count > 0 && (
                                                            <Badge variant="secondary" className="gap-1 bg-orange-100 text-orange-900">
                                                                <ShieldAlert className="h-3 w-3" />
                                                                {formatNumber(att.warning_count)}
                                                            </Badge>
                                                        )}
                                                        {att.flagged_for_review && (
                                                            <Badge variant="destructive" className="gap-1 text-[10px]">
                                                                <Flag className="h-2.5 w-2.5" />
                                                                {t('examinations.monitoring.flagged_badge')}
                                                            </Badge>
                                                        )}
                                                        {att.warning_count === 0 && !att.flagged_for_review && (
                                                            <span className="text-xs text-muted-foreground">—</span>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-muted-foreground">
                                                    {att.submitted_at ? formatDateTime(att.submitted_at) : '—'}
                                                </td>
                                                <td className="px-4 py-3 text-end">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => openGradingModal(att)}
                                                    >
                                                        {t('learning_quizzes.grade_attempt')}
                                                    </Button>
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

            {/* Save as Template Dialog */}
            <FormDialog
                open={templateDialogOpen}
                onOpenChange={setTemplateDialogOpen}
                title={t('learning_quizzes.save_as_template')}
                description={t('learning_quizzes.save_as_template_desc')}
                processing={templateForm.processing}
                onSubmit={handleSaveAsTemplate}
            >
                <div className="space-y-4">
                    <FormField label={t('learning_quizzes.field_title')} required error={templateForm.errors.title}>
                        <Input
                            required
                            value={templateForm.data.title}
                            onChange={(e) => templateForm.setData('title', e.target.value)}
                        />
                    </FormField>
                    <label className="flex cursor-pointer items-center gap-2 text-sm">
                        <Checkbox
                            checked={templateForm.data.is_shared}
                            onCheckedChange={(v) => templateForm.setData('is_shared', v === true)}
                        />
                        <span>{t('learning_quizzes.field_is_shared')}</span>
                    </label>
                </div>
            </FormDialog>

            {/* Grade Attempt Modal */}
            <FormDialog
                open={gradingAttempt !== null}
                onOpenChange={(open) => !open && setGradingAttempt(null)}
                title={t('learning_quizzes.grade_attempt')}
                description={
                    gradingAttempt
                        ? isAr
                            ? gradingAttempt.student_name_ar || gradingAttempt.student_name_en
                            : gradingAttempt.student_name_en
                        : undefined
                }
                processing={submittingGrade}
                onSubmit={handleSubmitGrade}
            >
                <div className="max-h-[65vh] space-y-4 overflow-y-auto pe-1">
                    {quiz_questions.map((qq, idx) => {
                        const ans = gradingAttempt?.answers.find((a) => a.question_id === qq.question_id);
                        const selectedOpt = qq.options.find((o) => o.id === ans?.selected_option_id);
                        const inputState = gradeInputs[qq.question_id] ?? { points: '0', feedback: '' };

                        return (
                            <div key={qq.question_id} className="space-y-2 rounded-lg border p-3">
                                <div className="flex items-center justify-between gap-2 text-xs">
                                    <span className="font-semibold">
                                        #{formatNumber(idx + 1)} · {qq.type}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {t('learning_quizzes.max_score_short')}: {formatNumber(qq.points)}
                                    </span>
                                </div>
                                <div className="text-sm">{qq.text}</div>
                                <div className="rounded bg-muted/40 p-2 text-xs">
                                    <span className="font-medium text-muted-foreground">
                                        {t('learning_quizzes.student_answer')}:{' '}
                                    </span>
                                    <span>
                                        {selectedOpt
                                            ? selectedOpt.text
                                            : ans?.text_answer || t('learning_quizzes.no_answer_submitted')}
                                    </span>
                                </div>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    <FormField label={t('learning_quizzes.earned_points')}>
                                        <Input
                                            type="number"
                                            min={0}
                                            max={qq.points}
                                            step={0.5}
                                            value={inputState.points}
                                            onChange={(e) =>
                                                setGradeInputs((prev) => ({
                                                    ...prev,
                                                    [qq.question_id]: { ...inputState, points: e.target.value },
                                                }))
                                            }
                                        />
                                    </FormField>
                                    <FormField label={t('learning_quizzes.question_feedback')}>
                                        <Input
                                            value={inputState.feedback}
                                            onChange={(e) =>
                                                setGradeInputs((prev) => ({
                                                    ...prev,
                                                    [qq.question_id]: { ...inputState, feedback: e.target.value },
                                                }))
                                            }
                                        />
                                    </FormField>
                                </div>
                            </div>
                        );
                    })}

                    <FormField label={t('learning_quizzes.overall_feedback')}>
                        <textarea
                            rows={2}
                            className="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            value={attemptFeedback}
                            onChange={(e) => setAttemptFeedback(e.target.value)}
                        />
                    </FormField>

                    <label className="flex cursor-pointer items-center gap-2 text-sm">
                        <Checkbox
                            checked={publishOnGrade}
                            onCheckedChange={(v) => setPublishOnGrade(v === true)}
                        />
                        <span>{t('learning_quizzes.publish_immediately')}</span>
                    </label>
                </div>
            </FormDialog>
        </div>
    );
}
