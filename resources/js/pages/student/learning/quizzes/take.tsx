import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    Cloud,
    CloudOff,
    Loader2,
    Maximize2,
    Send,
    ShieldAlert,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type StudentQuizDetail = {
    id: number;
    title: string;
    description: string | null;
    subject_name_en: string;
    subject_name_ar: string;
    max_score: number;
    pass_mark: number;
    duration_minutes: number;
    fullscreen_required: boolean;
    copy_paste_restricted: boolean;
    warnings_enabled: boolean;
    max_warnings: number;
    warning_action: string;
};

type StudentQuizAttempt = {
    id: number;
    attempt_number: number;
    status: string;
    started_at: string | null;
    deadline_at: string | null;
    submitted_at: string | null;
    last_sequence_number: number;
    server_remaining_seconds: number;
    warning_count: number;
    flagged_for_review: boolean;
    earned_score: number | null;
    teacher_feedback: string | null;
};

type StudentQuestionOption = {
    id: number;
    text: string;
    display_order: number;
};

type StudentQuestion = {
    order: number;
    question_id: number;
    type: string;
    difficulty: string;
    text: string;
    points: number;
    options: StudentQuestionOption[];
};

type SavedQuizAnswer = {
    question_id: number;
    selected_option_id: number | null;
    text_answer: string | null;
    answer_payload: Record<string, unknown> | null;
    sequence_number: number;
    saved_at: string | null;
};

type Props = {
    quiz: StudentQuizDetail;
    attempt: StudentQuizAttempt;
    questions: StudentQuestion[];
    saved_answers: Record<string, SavedQuizAnswer>;
    server_time: string;
};

type LocalAnswer = {
    selected_option_id: number | null;
    text_answer: string;
};

type SyncState = 'saved' | 'saving' | 'offline' | 'error';

function formatCountdown(seconds: number): string {
    const safe = Math.max(0, Math.floor(seconds));
    const hrs = Math.floor(safe / 3600);
    const mins = Math.floor((safe % 3600) / 60);
    const secs = safe % 60;
    const pad = (n: number) => String(n).padStart(2, '0');
    return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
}

function getCsrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

export default function StudentLearningQuizTakePage({ quiz, attempt, questions, saved_answers }: Props) {
    const { t, locale, formatNumber, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('learning.student_title'), href: '/student/learning' },
        { title: t('learning_quizzes.student_title'), href: '/student/learning/quizzes' },
        { title: quiz.title, href: `/student/learning/quizzes/attempts/${attempt.id}` },
    ]);

    const isInProgress = attempt.status === 'in_progress';

    const [answers, setAnswers] = useState<Record<number, LocalAnswer>>(() => {
        const init: Record<number, LocalAnswer> = {};
        for (const entry of Object.values(saved_answers)) {
            init[entry.question_id] = {
                selected_option_id: entry.selected_option_id,
                text_answer: entry.text_answer ?? '',
            };
        }
        return init;
    });

    const [currentIndex, setCurrentIndex] = useState(0);
    const [remainingSeconds, setRemainingSeconds] = useState(attempt.server_remaining_seconds);
    const [syncState, setSyncState] = useState<SyncState>('saved');
    const [warningCount, setWarningCount] = useState(attempt.warning_count);
    const [latestWarning, setLatestWarning] = useState<string | null>(null);
    const [isFullscreen, setIsFullscreen] = useState<boolean>(() =>
        typeof document !== 'undefined' ? Boolean(document.fullscreenElement) : false,
    );
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const sequenceRef = useRef<number>(attempt.last_sequence_number ?? 0);
    const debounceTimersRef = useRef<Map<number, ReturnType<typeof setTimeout>>>(new Map());
    const enteredFullscreenRef = useRef(false);
    const lastBlurRef = useRef(0);

    const sendMonitoringEvent = useCallback(
        async (
            eventType:
                | 'fullscreen_exit'
                | 'visibility_change'
                | 'page_blur'
                | 'copy_attempt'
                | 'paste_attempt'
                | 'disconnected'
                | 'reconnected',
        ) => {
            if (!isInProgress) {
                return;
            }
            try {
                const res = await fetch(`/student/learning/quizzes/attempts/${attempt.id}/events`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ event_type: eventType }),
                });
                if (!res.ok) {
                    return;
                }
                const data = (await res.json()) as {
                    warning_count?: number;
                    max_warnings?: number;
                    warning_issued?: boolean;
                    auto_submitted?: boolean;
                };
                if (typeof data.warning_count === 'number') {
                    setWarningCount(data.warning_count);
                }
                if (data.warning_issued) {
                    setLatestWarning(
                        t('examinations.monitoring.warning_recorded', {
                            count: formatNumber(data.warning_count ?? warningCount + 1),
                            max: formatNumber(data.max_warnings ?? quiz.max_warnings),
                        }),
                    );
                }
                if (data.auto_submitted) {
                    router.reload({ only: ['attempt'] });
                }
            } catch {
                // Network errors never count as cheating
            }
        },
        [attempt.id, formatNumber, isInProgress, quiz.max_warnings, t, warningCount],
    );

    const persistAnswer = useCallback(
        async (questionId: number, value: LocalAnswer) => {
            if (!isInProgress) {
                return;
            }
            if (typeof navigator !== 'undefined' && !navigator.onLine) {
                setSyncState('offline');
                return;
            }
            const nextSeq = sequenceRef.current + 1;
            sequenceRef.current = nextSeq;
            setSyncState('saving');
            try {
                const res = await fetch(`/student/learning/quizzes/attempts/${attempt.id}/autosave`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        question_id: questionId,
                        selected_option_id: value.selected_option_id,
                        text_answer: value.text_answer || null,
                        sequence_number: nextSeq,
                    }),
                });
                if (!res.ok) {
                    setSyncState('error');
                    return;
                }
                const data = (await res.json()) as {
                    server_remaining_seconds?: number;
                    current_sequence?: number;
                };
                if (typeof data.server_remaining_seconds === 'number') {
                    setRemainingSeconds(data.server_remaining_seconds);
                }
                if (typeof data.current_sequence === 'number' && data.current_sequence > sequenceRef.current) {
                    sequenceRef.current = data.current_sequence;
                }
                setSyncState('saved');
            } catch {
                setSyncState(typeof navigator !== 'undefined' && !navigator.onLine ? 'offline' : 'error');
            }
        },
        [attempt.id, isInProgress],
    );

    const updateAnswer = (questionId: number, value: LocalAnswer, debounceMs = 0) => {
        setAnswers((prev) => ({ ...prev, [questionId]: value }));
        const existing = debounceTimersRef.current.get(questionId);
        if (existing) {
            clearTimeout(existing);
            debounceTimersRef.current.delete(questionId);
        }
        if (debounceMs > 0) {
            setSyncState('saving');
            const timer = setTimeout(() => {
                debounceTimersRef.current.delete(questionId);
                void persistAnswer(questionId, value);
            }, debounceMs);
            debounceTimersRef.current.set(questionId, timer);
        } else {
            void persistAnswer(questionId, value);
        }
    };

    // Countdown timer
    useEffect(() => {
        if (!isInProgress) {
            return;
        }
        const timer = setInterval(() => {
            setRemainingSeconds((prev) => (prev > 0 ? prev - 1 : 0));
        }, 1000);
        return () => clearInterval(timer);
    }, [isInProgress]);

    // Configurable Monitoring Listeners (technically observable browser events only)
    useEffect(() => {
        if (!isInProgress) {
            return;
        }
        const handleVisibility = () => {
            if (document.hidden && quiz.warnings_enabled) {
                void sendMonitoringEvent('visibility_change');
            }
        };
        const handleBlur = () => {
            if (!quiz.warnings_enabled) {
                return;
            }
            const now = Date.now();
            if (now - lastBlurRef.current < 3000) {
                return;
            }
            lastBlurRef.current = now;
            void sendMonitoringEvent('page_blur');
        };
        const handleFullscreen = () => {
            const active = Boolean(document.fullscreenElement);
            setIsFullscreen(active);
            if (active) {
                enteredFullscreenRef.current = true;
            } else if (quiz.fullscreen_required && enteredFullscreenRef.current) {
                void sendMonitoringEvent('fullscreen_exit');
            }
        };
        const handleCopy = (e: ClipboardEvent) => {
            if (quiz.copy_paste_restricted) {
                e.preventDefault();
                void sendMonitoringEvent('copy_attempt');
            }
        };
        const handlePaste = (e: ClipboardEvent) => {
            if (quiz.copy_paste_restricted) {
                e.preventDefault();
                void sendMonitoringEvent('paste_attempt');
            }
        };
        const handleOffline = () => {
            setSyncState('offline');
            void sendMonitoringEvent('disconnected');
        };
        const handleOnline = () => {
            void sendMonitoringEvent('reconnected');
        };

        document.addEventListener('visibilitychange', handleVisibility);
        window.addEventListener('blur', handleBlur);
        document.addEventListener('fullscreenchange', handleFullscreen);
        document.addEventListener('copy', handleCopy);
        document.addEventListener('paste', handlePaste);
        window.addEventListener('offline', handleOffline);
        window.addEventListener('online', handleOnline);

        return () => {
            document.removeEventListener('visibilitychange', handleVisibility);
            window.removeEventListener('blur', handleBlur);
            document.removeEventListener('fullscreenchange', handleFullscreen);
            document.removeEventListener('copy', handleCopy);
            document.removeEventListener('paste', handlePaste);
            window.removeEventListener('offline', handleOffline);
            window.removeEventListener('online', handleOnline);
        };
    }, [
        isInProgress,
        quiz.copy_paste_restricted,
        quiz.fullscreen_required,
        quiz.warnings_enabled,
        sendMonitoringEvent,
    ]);

    // Cleanup timers on unmount
    useEffect(() => {
        const timers = debounceTimersRef.current;
        return () => {
            for (const timer of timers.values()) {
                clearTimeout(timer);
            }
            timers.clear();
        };
    }, []);

    const handleSubmitQuiz = async () => {
        if (submitting) {
            return;
        }
        setSubmitting(true);
        setConfirmOpen(false);
        for (const [qId, timer] of debounceTimersRef.current.entries()) {
            clearTimeout(timer);
            debounceTimersRef.current.delete(qId);
            const val = answers[qId];
            if (val) {
                await persistAnswer(qId, val);
            }
        }
        router.post(
            `/student/learning/quizzes/attempts/${attempt.id}/submit`,
            {},
            {
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const requestFullscreen = async () => {
        try {
            if (document.documentElement.requestFullscreen) {
                await document.documentElement.requestFullscreen();
                enteredFullscreenRef.current = true;
                setIsFullscreen(true);
            }
        } catch {
            // Ignore blocked fullscreen request
        }
    };

    const subjectLabel = isAr ? quiz.subject_name_ar || quiz.subject_name_en : quiz.subject_name_en;

    // Receipt / Post-submit view
    if (!isInProgress) {
        return (
            <div className="space-y-6">
                <Head title={`${quiz.title} — ${t('learning_quizzes.receipt_title')}`} />

                <PageHeader
                    title={t('learning_quizzes.receipt_title')}
                    description={`${quiz.title} · ${subjectLabel}`}
                    actions={
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/student/learning/quizzes">
                                <ArrowLeft className="me-1.5 h-4 w-4" />
                                {t('learning_quizzes.back_to_quizzes')}
                            </Link>
                        </Button>
                    }
                />

                <Card className="mx-auto max-w-2xl">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-emerald-700">
                            <CheckCircle2 className="h-5 w-5" />
                            {t('learning_quizzes.receipt_title')}
                        </CardTitle>
                        <CardDescription>{t('learning_quizzes.receipt_subtitle')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4 text-sm">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="rounded-lg bg-muted/40 p-3">
                                <div className="text-xs text-muted-foreground">{t('learning_quizzes.col_status')}</div>
                                <div className="mt-1">
                                    <Badge variant="secondary">
                                        {t(`learning_quizzes.attempt_status.${attempt.status}`)}
                                    </Badge>
                                </div>
                            </div>
                            <div className="rounded-lg bg-muted/40 p-3">
                                <div className="text-xs text-muted-foreground">
                                    {t('learning_quizzes.col_submitted_at')}
                                </div>
                                <div className="mt-1 font-medium">
                                    {attempt.submitted_at ? formatDateTime(attempt.submitted_at) : '—'}
                                </div>
                            </div>
                        </div>

                        <div className="rounded-lg border p-4">
                            <div className="text-xs text-muted-foreground">{t('learning_quizzes.col_score')}</div>
                            {attempt.earned_score !== null ? (
                                <div className="mt-1 text-2xl font-bold">
                                    {formatNumber(attempt.earned_score)} / {formatNumber(quiz.max_score)}
                                </div>
                            ) : (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {t('learning_quizzes.score_pending')}
                                </p>
                            )}
                            {attempt.teacher_feedback && (
                                <div className="mt-3 rounded bg-muted/40 p-2.5 text-xs">
                                    <span className="font-semibold">{t('learning_quizzes.overall_feedback')}: </span>
                                    {attempt.teacher_feedback}
                                </div>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        );
    }

    const currentQuestion = questions[currentIndex] ?? null;
    const answeredCount = questions.filter((q) => {
        const a = answers[q.question_id];
        return a && (a.selected_option_id !== null || a.text_answer.trim().length > 0);
    }).length;

    return (
        <div className="space-y-4">
            <Head title={`${quiz.title} — ${t('learning_quizzes.student_title')}`} />

            {/* Sticky Top Bar */}
            <div className="sticky top-0 z-20 rounded-lg border bg-background/95 p-3 shadow-xs backdrop-blur">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="min-w-0">
                        <h1 className="truncate text-base font-semibold">{quiz.title}</h1>
                        <div className="text-xs text-muted-foreground">
                            {subjectLabel} · #{formatNumber(attempt.attempt_number)}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div className="flex items-center gap-1.5 rounded-md border bg-muted/40 px-3 py-1.5 font-mono text-sm font-semibold">
                            <Clock className="h-4 w-4" />
                            <span>{formatCountdown(remainingSeconds)}</span>
                        </div>

                        {syncState === 'saved' && (
                            <Badge variant="secondary" className="gap-1 bg-emerald-100 text-emerald-800">
                                <Cloud className="h-3.5 w-3.5" />
                                {t('examinations.take.status_saved')}
                            </Badge>
                        )}
                        {syncState === 'saving' && (
                            <Badge variant="secondary" className="gap-1">
                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                {t('examinations.take.status_saving')}
                            </Badge>
                        )}
                        {syncState === 'offline' && (
                            <Badge variant="destructive" className="gap-1">
                                <CloudOff className="h-3.5 w-3.5" />
                                {t('examinations.take.status_offline_pending')}
                            </Badge>
                        )}
                        {syncState === 'error' && (
                            <Badge variant="destructive" className="gap-1">
                                <AlertTriangle className="h-3.5 w-3.5" />
                                {t('examinations.take.status_sync_error')}
                            </Badge>
                        )}

                        {(quiz.warnings_enabled || warningCount > 0) && (
                            <Badge variant={warningCount > 0 ? 'destructive' : 'outline'} className="gap-1">
                                <ShieldAlert className="h-3.5 w-3.5" />
                                {t('examinations.monitoring.warnings_badge', {
                                    count: formatNumber(warningCount),
                                    max: formatNumber(quiz.max_warnings),
                                })}
                            </Badge>
                        )}

                        {quiz.fullscreen_required && !isFullscreen && (
                            <Button type="button" variant="outline" size="sm" onClick={() => void requestFullscreen()}>
                                <Maximize2 className="me-1 h-3.5 w-3.5" />
                                {t('examinations.monitoring.enter_fullscreen')}
                            </Button>
                        )}

                        <Button
                            type="button"
                            size="sm"
                            disabled={submitting}
                            onClick={() => setConfirmOpen(true)}
                        >
                            <Send className="me-1.5 h-3.5 w-3.5" />
                            {t('learning_quizzes.submit_quiz')}
                        </Button>
                    </div>
                </div>

                {(quiz.fullscreen_required || quiz.copy_paste_restricted || quiz.warnings_enabled) && (
                    <div className="mt-2 border-t pt-1.5 text-[11px] text-muted-foreground">
                        {t('examinations.monitoring.active_banner')}
                    </div>
                )}
            </div>

            {latestWarning && (
                <div className="flex items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <div className="flex items-center gap-2">
                        <ShieldAlert className="h-4 w-4 shrink-0 text-amber-700" />
                        <span>{latestWarning}</span>
                    </div>
                    <Button type="button" variant="ghost" size="sm" onClick={() => setLatestWarning(null)}>
                        {t('common.close')}
                    </Button>
                </div>
            )}

            {questions.length === 0 || !currentQuestion ? (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {t('learning_quizzes.no_questions_selected')}
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-4 lg:grid-cols-[1fr_260px]">
                    <Card>
                        <CardHeader className="border-b pb-3">
                            <div className="flex items-center justify-between gap-2">
                                <CardTitle className="text-base">
                                    {t('examinations.take.question_of')} {formatNumber(currentIndex + 1)} /{' '}
                                    {formatNumber(questions.length)}
                                </CardTitle>
                                <Badge variant="outline">
                                    {formatNumber(currentQuestion.points)} {t('learning_quizzes.points_unit')}
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-5 pt-5">
                            <div className="whitespace-pre-wrap text-base font-medium leading-relaxed">
                                {currentQuestion.text}
                            </div>

                            {(currentQuestion.type === 'mcq' || currentQuestion.type === 'true_false') && (
                                <div className="space-y-2.5">
                                    {currentQuestion.options.map((opt) => {
                                        const selected =
                                            answers[currentQuestion.question_id]?.selected_option_id === opt.id;
                                        return (
                                            <button
                                                key={opt.id}
                                                type="button"
                                                onClick={() =>
                                                    updateAnswer(currentQuestion.question_id, {
                                                        selected_option_id: opt.id,
                                                        text_answer: '',
                                                    })
                                                }
                                                className={`flex w-full items-center gap-3 rounded-lg border p-3.5 text-start text-sm transition ${
                                                    selected
                                                        ? 'border-primary bg-primary/10 font-medium ring-1 ring-primary'
                                                        : 'border-input hover:bg-muted/50'
                                                }`}
                                            >
                                                <span
                                                    className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full border ${
                                                        selected
                                                            ? 'border-primary bg-primary text-primary-foreground'
                                                            : 'border-muted-foreground/40'
                                                    }`}
                                                >
                                                    {selected && <span className="h-2 w-2 rounded-full bg-current" />}
                                                </span>
                                                <span>{opt.text}</span>
                                            </button>
                                        );
                                    })}
                                </div>
                            )}

                            {(currentQuestion.type === 'fill_in_blank' || currentQuestion.type === 'short_answer') && (
                                <Input
                                    value={answers[currentQuestion.question_id]?.text_answer ?? ''}
                                    placeholder={t('learning_quizzes.text_answer_placeholder')}
                                    onChange={(e) =>
                                        updateAnswer(
                                            currentQuestion.question_id,
                                            { selected_option_id: null, text_answer: e.target.value },
                                            600,
                                        )
                                    }
                                />
                            )}

                            {currentQuestion.type === 'essay' && (
                                <textarea
                                    rows={6}
                                    className="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                                    value={answers[currentQuestion.question_id]?.text_answer ?? ''}
                                    placeholder={t('learning_quizzes.essay_answer_placeholder')}
                                    onChange={(e) =>
                                        updateAnswer(
                                            currentQuestion.question_id,
                                            { selected_option_id: null, text_answer: e.target.value },
                                            600,
                                        )
                                    }
                                />
                            )}

                            <div className="flex items-center justify-between border-t pt-4">
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={currentIndex === 0}
                                    onClick={() => setCurrentIndex((i) => Math.max(0, i - 1))}
                                >
                                    <ChevronLeft className="me-1 h-4 w-4" />
                                    {t('examinations.take.previous')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={currentIndex >= questions.length - 1}
                                    onClick={() => setCurrentIndex((i) => Math.min(questions.length - 1, i + 1))}
                                >
                                    {t('examinations.take.next')}
                                    <ChevronRight className="ms-1 h-4 w-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Question Navigator */}
                    <Card className="h-fit">
                        <CardHeader className="pb-3">
                            <CardTitle className="text-sm">{t('examinations.take.question_navigator')}</CardTitle>
                            <div className="text-xs text-muted-foreground">
                                {t('examinations.take.answered')}: {formatNumber(answeredCount)} /{' '}
                                {formatNumber(questions.length)}
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div className="grid grid-cols-5 gap-2">
                                {questions.map((q, idx) => {
                                    const a = answers[q.question_id];
                                    const filled =
                                        Boolean(a) && (a.selected_option_id !== null || a.text_answer.trim().length > 0);
                                    const isCurrent = idx === currentIndex;
                                    return (
                                        <button
                                            key={q.question_id}
                                            type="button"
                                            onClick={() => setCurrentIndex(idx)}
                                            className={`flex h-9 items-center justify-center rounded-md border text-xs font-semibold transition ${
                                                filled
                                                    ? 'border-emerald-400 bg-emerald-100 text-emerald-900'
                                                    : 'border-input bg-background text-foreground hover:bg-muted'
                                            } ${isCurrent ? 'ring-2 ring-primary ring-offset-1' : ''}`}
                                        >
                                            {formatNumber(idx + 1)}
                                        </button>
                                    );
                                })}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            )}

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title={t('learning_quizzes.submit_confirm_title')}
                description={t('learning_quizzes.submit_confirm_desc', {
                    answered: formatNumber(answeredCount),
                    total: formatNumber(questions.length),
                })}
                confirmLabel={t('learning_quizzes.submit_quiz')}
                loading={submitting}
                onConfirm={() => void handleSubmitQuiz()}
            />
        </div>
    );
}
