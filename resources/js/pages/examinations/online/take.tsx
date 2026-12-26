import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    Cloud,
    CloudOff,
    Flag,
    Loader2,
    Lock,
    Maximize2,
    RefreshCw,
    Send,
    ShieldAlert,
    XCircle,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import {
    clearAttemptQueue,
    getPendingSubmission,
    getQueuedAnswers,
    markPendingOfflineSubmission,
    requestPersistentStorage,
    saveQueuedAnswer,
    syncAttemptToServer,
} from '@/lib/exam-indexeddb';
import { useLocale } from '@/lib/i18n';

type TakeExam = {
    id: number;
    code: string;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    duration_minutes: number;
    max_score: number;
    pass_mark: number;
    instructions: string | null;
    shuffle_questions?: boolean;
    shuffle_options?: boolean;
    fullscreen_required?: boolean;
    copy_paste_restricted?: boolean;
    warnings_enabled?: boolean;
    max_warnings?: number;
    warning_action?: string;
    published: boolean;
};

type TakeAttempt = {
    id: number;
    exam_id: number;
    attempt_number: number;
    status: string;
    started_at: string | null;
    deadline_at: string | null;
    submitted_at: string | null;
    pending_sync_at?: string | null;
    local_finalized_at?: string | null;
    extra_time_minutes: number;
    last_sequence_number: number;
    warning_count?: number;
    flagged_for_review?: boolean;
    server_remaining_seconds: number;
    is_submitted: boolean;
    is_invalidated: boolean;
    invalidation_reason: string | null;
};

type PaperOption = {
    id: number;
    text: string;
    display_order: number;
};

type PaperItem = {
    order: number;
    question_id: number;
    type: string;
    difficulty: string;
    text: string;
    points: number;
    options: PaperOption[];
    matching: { lefts: string[]; rights: string[] } | null;
    tags: Array<{ id: number; name: string }>;
};

type PaperSection = {
    order: number;
    title: string;
    instructions: string | null;
    items: PaperItem[];
};

type ShuffledPaper = {
    exam_id: number;
    version_number: number;
    total_points: number;
    sections: PaperSection[];
};

type SavedAnswerEntry = {
    question_id: number;
    answer_payload: Record<string, unknown> | null;
    sequence_number: number;
    flagged_for_review: boolean;
    saved_at: string | null;
};

type ReceiptInfo = {
    attempt_number: number;
    status: string;
    submitted_at: string | null;
    answered_count: number;
    total_questions: number;
    score_published: boolean;
    normalized_score: number | null;
    max_score: number;
};

type Props = {
    exam: TakeExam;
    attempt: TakeAttempt;
    paper: ShuffledPaper | null;
    saved_answers: Record<string, SavedAnswerEntry>;
    receipt: ReceiptInfo | null;
    settings: {
        autosave_grace_seconds: number;
        offline_sync_grace_seconds?: number;
        focus_loss_logging_enabled: boolean;
    };
    server_time: string;
};

type FlattenedItem = PaperItem & {
    sectionTitle: string;
    sectionInstructions: string | null;
    globalIndex: number;
};

type LocalAnswerState = {
    payload: Record<string, unknown> | null;
    flagged: boolean;
};

type SyncStatus = 'saved' | 'saving' | 'offline_pending' | 'sync_error';

type QueuedSave = {
    questionId: number;
    payload: Record<string, unknown> | null;
    flagged: boolean;
};

const SELECT_CLASS =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function formatCountdown(totalSeconds: number): string {
    const safe = Math.max(0, Math.floor(totalSeconds));
    const hrs = Math.floor(safe / 3600);
    const mins = Math.floor((safe % 3600) / 60);
    const secs = safe % 60;
    const pad = (n: number) => String(n).padStart(2, '0');
    return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
}

function isAnswerFilled(type: string, payload: Record<string, unknown> | null): boolean {
    if (!payload) {
        return false;
    }
    switch (type) {
        case 'mcq':
            return typeof payload.selected_option_id === 'number';
        case 'true_false':
            return typeof payload.selected_option_id === 'number' || typeof payload.value === 'string';
        case 'short_answer':
        case 'essay':
        case 'fill_in_blank':
            return typeof payload.text === 'string' && payload.text.trim().length > 0;
        case 'numerical':
            return payload.value !== undefined && payload.value !== null && String(payload.value).trim() !== '';
        case 'matching': {
            const pairs = payload.pairs as Record<string, string> | undefined;
            return !!pairs && Object.values(pairs).some((v) => typeof v === 'string' && v.trim() !== '');
        }
        default:
            return Object.keys(payload).length > 0;
    }
}

function getCsrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

export default function OnlineExamTakePage({ exam, attempt, paper, saved_answers, receipt, settings }: Props) {
    const { t, locale, formatNumber, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const page = usePage<{ auth?: { user?: { id?: number | string } } }>();
    const userId = page.props.auth?.user?.id ?? 'student';

    useBreadcrumbs([
        { title: t('examinations.online.title'), href: '/examinations/online' },
        { title: exam.title, href: `/examinations/online/attempts/${attempt.id}` },
    ]);

    const flatItems = useMemo<FlattenedItem[]>(() => {
        if (!paper) {
            return [];
        }
        const result: FlattenedItem[] = [];
        for (const section of paper.sections) {
            for (const item of section.items) {
                result.push({
                    ...item,
                    sectionTitle: section.title,
                    sectionInstructions: section.instructions,
                    globalIndex: result.length,
                });
            }
        }
        return result;
    }, [paper]);

    const [answers, setAnswers] = useState<Record<number, LocalAnswerState>>(() => {
        const initial: Record<number, LocalAnswerState> = {};
        for (const entry of Object.values(saved_answers)) {
            initial[entry.question_id] = {
                payload: entry.answer_payload,
                flagged: entry.flagged_for_review,
            };
        }
        return initial;
    });

    const [currentIndex, setCurrentIndex] = useState(0);
    const [remainingSeconds, setRemainingSeconds] = useState<number>(attempt.server_remaining_seconds);
    const [isOnline, setIsOnline] = useState<boolean>(() =>
        typeof navigator !== 'undefined' ? navigator.onLine : true,
    );
    const [syncStatus, setSyncStatus] = useState<SyncStatus>('saved');
    const [pendingCount, setPendingCount] = useState(0);
    const [confirmSubmitOpen, setConfirmSubmitOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [pendingOfflineAt, setPendingOfflineAt] = useState<string | null>(attempt.local_finalized_at ?? null);
    const [syncingOfflineSubmission, setSyncingOfflineSubmission] = useState(false);
    const [warningCount, setWarningCount] = useState<number>(attempt.warning_count ?? 0);
    const [flaggedForReview, setFlaggedForReview] = useState<boolean>(Boolean(attempt.flagged_for_review));
    const [latestWarningMessage, setLatestWarningMessage] = useState<string | null>(null);
    const [isFullscreen, setIsFullscreen] = useState<boolean>(() =>
        typeof document !== 'undefined' ? Boolean(document.fullscreenElement) : false,
    );

    const sequenceRef = useRef<number>(attempt.last_sequence_number ?? 0);
    const pendingQueueRef = useRef<Map<number, QueuedSave>>(new Map());
    const flushingRef = useRef<boolean>(false);
    const debounceTimersRef = useRef<Map<number, ReturnType<typeof setTimeout>>>(new Map());
    const enteredFullscreenRef = useRef<boolean>(false);
    const lastBlurEventAtRef = useRef<number>(0);

    const isActiveAttempt = !attempt.is_submitted && !attempt.is_invalidated;
    const isLockedOffline = pendingOfflineAt !== null;

    const sendActivityEvent = useCallback(
        async (
            eventType:
                | 'fullscreen_exit'
                | 'visibility_change'
                | 'tab_switch'
                | 'page_blur'
                | 'copy_attempt'
                | 'paste_attempt'
                | 'external_link_attempt'
                | 'disconnected'
                | 'reconnected'
                | 'focus_lost',
        ) => {
            if (!isActiveAttempt || isLockedOffline) {
                return;
            }
            try {
                const res = await fetch(`/examinations/online/attempts/${attempt.id}/events`, {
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
                    flagged_for_review?: boolean;
                    auto_submitted?: boolean;
                };
                if (typeof data.warning_count === 'number') {
                    setWarningCount(data.warning_count);
                }
                if (typeof data.flagged_for_review === 'boolean') {
                    setFlaggedForReview(data.flagged_for_review);
                }
                if (data.warning_issued) {
                    setLatestWarningMessage(
                        t('examinations.monitoring.warning_recorded', {
                            count: formatNumber(data.warning_count ?? warningCount + 1),
                            max: formatNumber(data.max_warnings ?? exam.max_warnings ?? 3),
                        }),
                    );
                }
                if (data.auto_submitted) {
                    void clearAttemptQueue(userId, attempt.id);
                    router.reload({ only: ['attempt', 'receipt'] });
                }
            } catch {
                // Best-effort light event logging — network errors never penalize the student
            }
        },
        [attempt.id, exam.max_warnings, formatNumber, isActiveAttempt, isLockedOffline, t, userId, warningCount],
    );

    const flushOfflineSyncToServer = useCallback(
        async (finalize = false) => {
            if (!isActiveAttempt || syncingOfflineSubmission) {
                return false;
            }
            if (typeof navigator !== 'undefined' && !navigator.onLine) {
                setIsOnline(false);
                setSyncStatus('offline_pending');
                return false;
            }

            setSyncingOfflineSubmission(true);
            setSyncStatus('saving');
            try {
                const result = await syncAttemptToServer(userId, attempt.id, getCsrfToken(), { finalize });
                if (result.ok) {
                    if (
                        finalize ||
                        result.data?.status === 'submitted' ||
                        result.data?.status === 'auto_submitted' ||
                        result.data?.status === 'graded'
                    ) {
                        setPendingOfflineAt(null);
                        setPendingCount(0);
                        setSyncStatus('saved');
                        router.reload({ only: ['attempt', 'receipt', 'saved_answers'] });
                    } else {
                        if (result.data && result.data.last_sequence_number > sequenceRef.current) {
                            sequenceRef.current = result.data.last_sequence_number;
                        }
                        setSyncStatus('saved');
                    }
                    return true;
                }
                setSyncStatus('sync_error');
                return false;
            } catch {
                setSyncStatus(typeof navigator !== 'undefined' && !navigator.onLine ? 'offline_pending' : 'sync_error');
                return false;
            } finally {
                setSyncingOfflineSubmission(false);
            }
        },
        [attempt.id, isActiveAttempt, syncingOfflineSubmission, userId],
    );

    // Hydrate queued answers & pending offline submission snapshot from IndexedDB on mount
    useEffect(() => {
        if (!isActiveAttempt) {
            void clearAttemptQueue(userId, attempt.id);
            return;
        }
        let cancelled = false;

        const hydrateFromIndexedDb = async () => {
            await requestPersistentStorage();
            const [queuedAnswers, pendingSnapshot] = await Promise.all([
                getQueuedAnswers(userId, attempt.id),
                getPendingSubmission(userId, attempt.id),
            ]);

            if (cancelled) {
                return;
            }

            if (queuedAnswers.length > 0) {
                let maxSeq = sequenceRef.current;
                setAnswers((prev) => {
                    const merged = { ...prev };
                    for (const item of queuedAnswers) {
                        const serverEntry = saved_answers[String(item.question_id)];
                        const serverSeq = serverEntry?.sequence_number ?? 0;
                        if (item.sequence_number > serverSeq) {
                            merged[item.question_id] = {
                                payload: item.answer_payload,
                                flagged: item.flagged_for_review,
                            };
                        }
                        if (item.sequence_number > maxSeq) {
                            maxSeq = item.sequence_number;
                        }
                    }
                    return merged;
                });
                sequenceRef.current = maxSeq;
                setPendingCount(queuedAnswers.length);
            }

            if (pendingSnapshot && pendingSnapshot.pending_submission) {
                setPendingOfflineAt(pendingSnapshot.local_finalized_at ?? new Date().toISOString());
                setSyncStatus('offline_pending');
                if (typeof navigator !== 'undefined' && navigator.onLine) {
                    void flushOfflineSyncToServer(true);
                }
            } else if (queuedAnswers.length > 0 && typeof navigator !== 'undefined' && navigator.onLine) {
                void flushOfflineSyncToServer(false);
            }
        };

        void hydrateFromIndexedDb();
        return () => {
            cancelled = true;
        };
    }, [attempt.id, flushOfflineSyncToServer, isActiveAttempt, saved_answers, userId]);

    const flushPendingQueue = useCallback(async () => {
        if (!isActiveAttempt || flushingRef.current) {
            return;
        }
        if (pendingQueueRef.current.size === 0) {
            setPendingCount(0);
            setSyncStatus('saved');
            return;
        }
        if (typeof navigator !== 'undefined' && !navigator.onLine) {
            setIsOnline(false);
            setSyncStatus('offline_pending');
            setPendingCount(pendingQueueRef.current.size);
            return;
        }

        flushingRef.current = true;
        setSyncStatus('saving');

        try {
            while (pendingQueueRef.current.size > 0) {
                const firstKey = pendingQueueRef.current.keys().next().value;
                if (firstKey === undefined) {
                    break;
                }
                const entry = pendingQueueRef.current.get(firstKey);
                if (!entry) {
                    pendingQueueRef.current.delete(firstKey);
                    continue;
                }

                const nextSeq = sequenceRef.current + 1;
                sequenceRef.current = nextSeq;

                const res = await fetch(`/examinations/online/attempts/${attempt.id}/autosave`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        question_id: entry.questionId,
                        answer_payload: entry.payload,
                        sequence_number: nextSeq,
                        flagged_for_review: entry.flagged,
                    }),
                });

                if (!res.ok) {
                    if (res.status === 422) {
                        // Server rejected (e.g. deadline exceeded) — reload attempt state
                        pendingQueueRef.current.delete(firstKey);
                        setPendingCount(pendingQueueRef.current.size);
                        router.reload({ only: ['attempt', 'receipt'] });
                        break;
                    }
                    throw new Error(`Autosave failed (${res.status})`);
                }

                const data = (await res.json()) as {
                    accepted?: boolean;
                    server_remaining_seconds?: number;
                    current_sequence?: number;
                };

                if (typeof data.server_remaining_seconds === 'number') {
                    setRemainingSeconds(data.server_remaining_seconds);
                }
                if (typeof data.current_sequence === 'number' && data.current_sequence > sequenceRef.current) {
                    sequenceRef.current = data.current_sequence;
                }

                // Only remove from queue if no newer edit overwrote this question while request was in-flight
                const latest = pendingQueueRef.current.get(firstKey);
                if (latest === entry) {
                    pendingQueueRef.current.delete(firstKey);
                }
                setPendingCount(pendingQueueRef.current.size);
            }

            if (pendingQueueRef.current.size === 0) {
                setSyncStatus('saved');
            }
        } catch {
            setPendingCount(pendingQueueRef.current.size);
            setSyncStatus(typeof navigator !== 'undefined' && !navigator.onLine ? 'offline_pending' : 'sync_error');
        } finally {
            flushingRef.current = false;
        }
    }, [attempt.id, isActiveAttempt]);

    const enqueueSave = useCallback(
        (questionId: number, payload: Record<string, unknown> | null, flagged: boolean, debounceMs = 0) => {
            if (!isActiveAttempt || isLockedOffline) {
                return;
            }

            // Persist immediately in IndexedDB with a monotonic sequence number
            const localSeq = sequenceRef.current + 1;
            sequenceRef.current = localSeq;
            void saveQueuedAnswer(userId, attempt.id, {
                question_id: questionId,
                answer_payload: payload,
                sequence_number: localSeq,
                flagged_for_review: flagged,
            });

            const existingTimer = debounceTimersRef.current.get(questionId);
            if (existingTimer) {
                clearTimeout(existingTimer);
                debounceTimersRef.current.delete(questionId);
            }

            const queueAndFlush = () => {
                pendingQueueRef.current.set(questionId, { questionId, payload, flagged });
                setPendingCount(pendingQueueRef.current.size);

                if (typeof navigator !== 'undefined' && !navigator.onLine) {
                    setIsOnline(false);
                    setSyncStatus('offline_pending');
                    return;
                }
                void flushPendingQueue();
            };

            if (debounceMs > 0) {
                setSyncStatus(isOnline ? 'saving' : 'offline_pending');
                const timer = setTimeout(() => {
                    debounceTimersRef.current.delete(questionId);
                    queueAndFlush();
                }, debounceMs);
                debounceTimersRef.current.set(questionId, timer);
            } else {
                queueAndFlush();
            }
        },
        [attempt.id, flushPendingQueue, isActiveAttempt, isLockedOffline, isOnline, userId],
    );

    // Server-synced countdown timer
    useEffect(() => {
        if (!isActiveAttempt) {
            return;
        }
        const interval = setInterval(() => {
            setRemainingSeconds((prev) => (prev > 0 ? prev - 1 : 0));
        }, 1000);
        return () => clearInterval(interval);
    }, [isActiveAttempt]);

    // Online / offline listeners + automatic queue flush on reconnect
    useEffect(() => {
        if (!isActiveAttempt) {
            return;
        }
        const handleOffline = () => {
            setIsOnline(false);
            if (pendingQueueRef.current.size > 0) {
                setSyncStatus('offline_pending');
            }
            void sendActivityEvent('disconnected');
        };
        const handleOnline = () => {
            setIsOnline(true);
            void sendActivityEvent('reconnected');
            if (isLockedOffline) {
                void flushOfflineSyncToServer(true);
            } else {
                void flushPendingQueue();
                void flushOfflineSyncToServer(false);
            }
        };

        window.addEventListener('offline', handleOffline);
        window.addEventListener('online', handleOnline);
        return () => {
            window.removeEventListener('offline', handleOffline);
            window.removeEventListener('online', handleOnline);
        };
    }, [flushOfflineSyncToServer, flushPendingQueue, isActiveAttempt, isLockedOffline, sendActivityEvent]);

    // Periodic retry while pending offline submission is waiting for server confirmation
    useEffect(() => {
        if (!isActiveAttempt || !isLockedOffline) {
            return;
        }
        const retryInterval = setInterval(() => {
            if (typeof navigator !== 'undefined' && navigator.onLine) {
                void flushOfflineSyncToServer(true);
            }
        }, 15000);
        return () => clearInterval(retryInterval);
    }, [flushOfflineSyncToServer, isActiveAttempt, isLockedOffline]);

    // Configurable Anti-Cheating Browser Monitoring Listeners (technically observable browser events only)
    useEffect(() => {
        if (!isActiveAttempt || isLockedOffline) {
            return;
        }

        const handleVisibility = () => {
            if (document.hidden && (exam.warnings_enabled || settings.focus_loss_logging_enabled)) {
                void sendActivityEvent('visibility_change');
            }
        };

        const handleBlur = () => {
            if (!exam.warnings_enabled) {
                return;
            }
            const now = Date.now();
            if (now - lastBlurEventAtRef.current < 3000) {
                return;
            }
            lastBlurEventAtRef.current = now;
            void sendActivityEvent('page_blur');
        };

        const handleFullscreenChange = () => {
            const active = Boolean(document.fullscreenElement);
            setIsFullscreen(active);
            if (active) {
                enteredFullscreenRef.current = true;
            } else if (exam.fullscreen_required && enteredFullscreenRef.current) {
                void sendActivityEvent('fullscreen_exit');
            }
        };

        const handleCopy = (e: ClipboardEvent) => {
            if (exam.copy_paste_restricted) {
                e.preventDefault();
                void sendActivityEvent('copy_attempt');
            }
        };

        const handlePaste = (e: ClipboardEvent) => {
            if (exam.copy_paste_restricted) {
                e.preventDefault();
                void sendActivityEvent('paste_attempt');
            }
        };

        document.addEventListener('visibilitychange', handleVisibility);
        window.addEventListener('blur', handleBlur);
        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('copy', handleCopy);
        document.addEventListener('paste', handlePaste);

        return () => {
            document.removeEventListener('visibilitychange', handleVisibility);
            window.removeEventListener('blur', handleBlur);
            document.removeEventListener('fullscreenchange', handleFullscreenChange);
            document.removeEventListener('copy', handleCopy);
            document.removeEventListener('paste', handlePaste);
        };
    }, [
        exam.copy_paste_restricted,
        exam.fullscreen_required,
        exam.warnings_enabled,
        isActiveAttempt,
        isLockedOffline,
        sendActivityEvent,
        settings.focus_loss_logging_enabled,
    ]);

    const requestFullscreenMode = async () => {
        try {
            if (typeof document !== 'undefined' && document.documentElement.requestFullscreen) {
                await document.documentElement.requestFullscreen();
                enteredFullscreenRef.current = true;
                setIsFullscreen(true);
            }
        } catch {
            // Browser blocked fullscreen request
        }
    };

    // Clear debounce timers on unmount
    useEffect(() => {
        const timers = debounceTimersRef.current;
        return () => {
            for (const timer of timers.values()) {
                clearTimeout(timer);
            }
            timers.clear();
        };
    }, []);

    const updateAnswer = (
        questionId: number,
        payload: Record<string, unknown> | null,
        debounceMs = 0,
    ) => {
        const currentFlagged = answers[questionId]?.flagged ?? false;
        setAnswers((prev) => ({
            ...prev,
            [questionId]: { payload, flagged: currentFlagged },
        }));
        enqueueSave(questionId, payload, currentFlagged, debounceMs);
    };

    const toggleFlag = (questionId: number) => {
        const current = answers[questionId] ?? { payload: null, flagged: false };
        const nextFlagged = !current.flagged;
        setAnswers((prev) => ({
            ...prev,
            [questionId]: { payload: current.payload, flagged: nextFlagged },
        }));
        enqueueSave(questionId, current.payload, nextFlagged, 0);
    };

    const handleConfirmSubmit = async () => {
        if (submitting || isLockedOffline) {
            return;
        }
        setSubmitting(true);
        setConfirmSubmitOpen(false);

        // Flush any pending debounced timers immediately
        for (const [qId, timer] of debounceTimersRef.current.entries()) {
            clearTimeout(timer);
            debounceTimersRef.current.delete(qId);
            const cur = answers[qId];
            if (cur) {
                pendingQueueRef.current.set(qId, {
                    questionId: qId,
                    payload: cur.payload,
                    flagged: cur.flagged,
                });
            }
        }

        const buildAllSnapshot = () => {
            const nowIso = new Date().toISOString();
            return Object.entries(answers).map(([qIdStr, state]) => {
                sequenceRef.current += 1;
                return {
                    question_id: Number(qIdStr),
                    answer_payload: state.payload,
                    sequence_number: sequenceRef.current,
                    flagged_for_review: state.flagged,
                    saved_at: nowIso,
                };
            });
        };

        // Offline Submission: lock locally in IndexedDB and wait for reconnect
        if (typeof navigator !== 'undefined' && !navigator.onLine) {
            const snapshot = await markPendingOfflineSubmission(userId, attempt.id, buildAllSnapshot());
            setPendingOfflineAt(snapshot.local_finalized_at ?? new Date().toISOString());
            setSyncStatus('offline_pending');
            setSubmitting(false);
            return;
        }

        if (pendingQueueRef.current.size > 0) {
            await flushPendingQueue();
        }

        // If network dropped during flush, fall back to offline submission lock
        if (typeof navigator !== 'undefined' && !navigator.onLine) {
            const snapshot = await markPendingOfflineSubmission(userId, attempt.id, buildAllSnapshot());
            setPendingOfflineAt(snapshot.local_finalized_at ?? new Date().toISOString());
            setSyncStatus('offline_pending');
            setSubmitting(false);
            return;
        }

        router.post(
            `/examinations/online/attempts/${attempt.id}/submit`,
            {},
            {
                onSuccess: () => {
                    void clearAttemptQueue(userId, attempt.id);
                },
                onError: async () => {
                    if (typeof navigator !== 'undefined' && !navigator.onLine) {
                        const snapshot = await markPendingOfflineSubmission(userId, attempt.id, buildAllSnapshot());
                        setPendingOfflineAt(snapshot.local_finalized_at ?? new Date().toISOString());
                        setSyncStatus('offline_pending');
                    }
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const subjectLabel = isAr ? exam.subject_name_ar || exam.subject_name_en : exam.subject_name_en;

    // 1. Invalidated Attempt View
    if (attempt.is_invalidated) {
        return (
            <div className="space-y-6">
                <Head title={`${t('examinations.take.invalidated_title')} — ${exam.title}`} />
                <PageHeader
                    title={exam.title}
                    description={`${exam.code} · ${subjectLabel}`}
                    actions={
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/examinations/online">
                                <ArrowLeft className="me-1.5 h-4 w-4" />
                                {t('examinations.readiness.back_to_list')}
                            </Link>
                        </Button>
                    }
                />
                <Card className="mx-auto max-w-2xl border-rose-200 dark:border-rose-900">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-rose-700 dark:text-rose-300">
                            <XCircle className="h-5 w-5" />
                            {t('examinations.take.invalidated_title')}
                        </CardTitle>
                        <CardDescription>{t('examinations.take.invalidated_subtitle')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <div className="flex items-center justify-between rounded-md bg-muted/40 p-3">
                            <span className="text-muted-foreground">{t('examinations.online.attempt_col')}</span>
                            <span className="font-semibold">#{formatNumber(attempt.attempt_number)}</span>
                        </div>
                        {attempt.invalidation_reason && (
                            <div className="rounded-md border border-rose-200 bg-rose-50 p-3 text-rose-800 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-200">
                                <div className="text-xs font-semibold">{t('examinations.take.invalidation_reason')}</div>
                                <div className="mt-1">{attempt.invalidation_reason}</div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        );
    }

    // 2. Post-Submit Receipt View
    if (attempt.is_submitted) {
        return (
            <div className="space-y-6">
                <Head title={`${t('examinations.take.receipt_title')} — ${exam.title}`} />
                <PageHeader
                    title={t('examinations.take.receipt_title')}
                    description={`${exam.title} (${exam.code}) · ${subjectLabel}`}
                    actions={
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/examinations/online">
                                <ArrowLeft className="me-1.5 h-4 w-4" />
                                {t('examinations.readiness.back_to_list')}
                            </Link>
                        </Button>
                    }
                />
                <Card className="mx-auto max-w-2xl">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-emerald-700 dark:text-emerald-300">
                            <CheckCircle2 className="h-5 w-5" />
                            {t('examinations.take.receipt_title')}
                        </CardTitle>
                        <CardDescription>{t('examinations.take.receipt_subtitle')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4 text-sm">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="rounded-lg bg-muted/40 p-3">
                                <div className="text-xs text-muted-foreground">{t('examinations.online.attempt_col')}</div>
                                <div className="mt-1 font-semibold">
                                    #{formatNumber(receipt?.attempt_number ?? attempt.attempt_number)}
                                </div>
                            </div>
                            <div className="rounded-lg bg-muted/40 p-3">
                                <div className="text-xs text-muted-foreground">{t('examinations.cols.status')}</div>
                                <div className="mt-1">
                                    <Badge variant="secondary">
                                        {t(
                                            `examinations.attempt_status.${receipt?.status ?? attempt.status}` as Parameters<
                                                typeof t
                                            >[0],
                                        )}
                                    </Badge>
                                </div>
                            </div>
                            <div className="rounded-lg bg-muted/40 p-3">
                                <div className="text-xs text-muted-foreground">{t('examinations.online.submitted_at')}</div>
                                <div className="mt-1 font-medium">
                                    {receipt?.submitted_at || attempt.submitted_at
                                        ? new Date(receipt?.submitted_at ?? attempt.submitted_at ?? '').toLocaleString()
                                        : '—'}
                                </div>
                            </div>
                            <div className="rounded-lg bg-muted/40 p-3">
                                <div className="text-xs text-muted-foreground">{t('examinations.take.answered_summary')}</div>
                                <div className="mt-1 font-semibold">
                                    {formatNumber(receipt?.answered_count ?? Object.keys(saved_answers).length)} /{' '}
                                    {formatNumber(receipt?.total_questions ?? 0)}
                                </div>
                            </div>
                        </div>

                        <div className="rounded-lg border p-4">
                            <div className="text-xs text-muted-foreground">{t('examinations.take.published_score')}</div>
                            {receipt?.score_published && receipt.normalized_score !== null ? (
                                <div className="mt-1 text-2xl font-bold">
                                    {formatNumber(receipt.normalized_score)} / {formatNumber(receipt.max_score)}
                                </div>
                            ) : (
                                <p className="mt-1 text-xs text-muted-foreground">{t('examinations.take.score_pending')}</p>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        );
    }

    // 3. Active Online Exam Taking Screen
    const currentItem = flatItems[currentIndex] ?? null;
    const answeredCount = flatItems.filter((item) => isAnswerFilled(item.type, answers[item.question_id]?.payload ?? null)).length;
    const flaggedCount = flatItems.filter((item) => answers[item.question_id]?.flagged).length;
    const isLowTime = remainingSeconds > 0 && remainingSeconds <= 300;

    return (
        <div className="space-y-4">
            <Head title={`${exam.title} — ${t('examinations.take.title')}`} />

            {/* Sticky Top Bar: Timer, Sync Status, Submit */}
            <div className="sticky top-0 z-20 rounded-lg border bg-background/95 p-3 shadow-xs backdrop-blur">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="min-w-0">
                        <h1 className="truncate text-base font-semibold">{exam.title}</h1>
                        <div className="text-xs text-muted-foreground">
                            {exam.code} · {subjectLabel} · #{formatNumber(attempt.attempt_number)}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {/* Authoritative Server-Synced Countdown */}
                        <div
                            className={`flex items-center gap-1.5 rounded-md border px-3 py-1.5 font-mono text-sm font-semibold ${
                                remainingSeconds === 0
                                    ? 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300'
                                    : isLowTime
                                      ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300'
                                      : 'bg-muted/40'
                            }`}
                        >
                            <Clock className="h-4 w-4" />
                            <span>
                                {remainingSeconds === 0
                                    ? t('examinations.take.time_expired')
                                    : formatCountdown(remainingSeconds)}
                            </span>
                        </div>

                        {/* Autosave & Offline Status Indicator */}
                        <div className="flex items-center gap-1.5">
                            {syncStatus === 'saved' && isOnline && (
                                <Badge variant="secondary" className="gap-1 bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <Cloud className="h-3.5 w-3.5" />
                                    {t('examinations.take.status_saved')}
                                </Badge>
                            )}
                            {syncStatus === 'saving' && (
                                <Badge variant="secondary" className="gap-1">
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                    {t('examinations.take.status_saving')}
                                </Badge>
                            )}
                            {(syncStatus === 'offline_pending' || !isOnline) && (
                                <Badge variant="destructive" className="gap-1">
                                    <CloudOff className="h-3.5 w-3.5" />
                                    {t('examinations.take.status_offline_pending')}
                                    {pendingCount > 0 ? ` (${formatNumber(pendingCount)})` : ''}
                                </Badge>
                            )}
                            {syncStatus === 'sync_error' && isOnline && (
                                <Badge variant="destructive" className="gap-1">
                                    <AlertTriangle className="h-3.5 w-3.5" />
                                    {t('examinations.take.status_sync_error')}
                                </Badge>
                            )}
                            {pendingCount > 0 && isOnline && syncStatus !== 'saving' && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => void flushPendingQueue()}
                                >
                                    <RefreshCw className="me-1 h-3.5 w-3.5" />
                                    {t('examinations.take.sync_now')}
                                </Button>
                            )}
                        </div>

                        {/* Configurable Anti-Cheating Warning Badge */}
                        {(exam.warnings_enabled || warningCount > 0) && (
                            <Badge
                                variant={warningCount > 0 || flaggedForReview ? 'destructive' : 'outline'}
                                className="gap-1"
                            >
                                <ShieldAlert className="h-3.5 w-3.5" />
                                {t('examinations.monitoring.warnings_badge', {
                                    count: formatNumber(warningCount),
                                    max: formatNumber(exam.max_warnings ?? 3),
                                })}
                            </Badge>
                        )}

                        {exam.fullscreen_required && !isFullscreen && !isLockedOffline && (
                            <Button type="button" variant="outline" size="sm" onClick={() => void requestFullscreenMode()}>
                                <Maximize2 className="me-1 h-3.5 w-3.5" />
                                {t('examinations.monitoring.enter_fullscreen')}
                            </Button>
                        )}

                        <Button
                            type="button"
                            size="sm"
                            disabled={submitting || isLockedOffline}
                            onClick={() => setConfirmSubmitOpen(true)}
                        >
                            <Send className="me-1.5 h-3.5 w-3.5" />
                            {submitting ? t('examinations.take.submitting') : t('examinations.take.submit_exam')}
                        </Button>
                    </div>
                </div>

                {(settings.focus_loss_logging_enabled ||
                    exam.fullscreen_required ||
                    exam.copy_paste_restricted ||
                    exam.warnings_enabled) && (
                    <div className="mt-2 border-t pt-1.5 text-[11px] text-muted-foreground">
                        {t('examinations.monitoring.active_banner')}
                    </div>
                )}
            </div>

            {/* Latest Warning Notification Banner */}
            {latestWarningMessage && (
                <div className="flex items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <div className="flex items-center gap-2">
                        <ShieldAlert className="h-4 w-4 shrink-0 text-amber-700" />
                        <span>{latestWarningMessage}</span>
                    </div>
                    <Button type="button" variant="ghost" size="sm" onClick={() => setLatestWarningMessage(null)}>
                        {t('common.close')}
                    </Button>
                </div>
            )}

            {/* Pending Offline Synchronization Lock Banner */}
            {isLockedOffline && (
                <Card className="border-amber-300 bg-amber-50/80">
                    <CardContent className="flex flex-wrap items-center justify-between gap-4 p-4">
                        <div className="flex items-start gap-3">
                            <Lock className="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
                            <div className="space-y-1 text-sm text-amber-950">
                                <div className="font-semibold">
                                    {t('examinations.monitoring.pending_sync_title')}
                                </div>
                                <p className="text-xs text-amber-900/90">
                                    {t('examinations.monitoring.pending_sync_desc')}
                                </p>
                                {pendingOfflineAt && (
                                    <div className="text-xs font-medium text-amber-800">
                                        {t('examinations.monitoring.local_finalized_at')}:{' '}
                                        {formatDateTime(pendingOfflineAt)}
                                    </div>
                                )}
                            </div>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            disabled={!isOnline || syncingOfflineSubmission}
                            onClick={() => void flushOfflineSyncToServer(true)}
                        >
                            <RefreshCw className={`me-1.5 h-3.5 w-3.5 ${syncingOfflineSubmission ? 'animate-spin' : ''}`} />
                            {t('examinations.monitoring.retry_sync_now')}
                        </Button>
                    </CardContent>
                </Card>
            )}

            {flatItems.length === 0 || !currentItem ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {t('examinations.take.no_paper')}
                    </CardContent>
                </Card>
            ) : (
                <div className={`grid gap-4 lg:grid-cols-[1fr_280px] ${isLockedOffline ? 'pointer-events-none opacity-60' : ''}`}>
                    {/* Active Question Card */}
                    <Card>
                        <CardHeader className="border-b pb-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="space-y-0.5">
                                    <div className="text-xs font-medium text-muted-foreground">
                                        {currentItem.sectionTitle}
                                    </div>
                                    <CardTitle className="text-base">
                                        {t('examinations.take.question_of')} {formatNumber(currentIndex + 1)} /{' '}
                                        {formatNumber(flatItems.length)}
                                    </CardTitle>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Badge variant="outline">
                                        {formatNumber(currentItem.points)} {t('examinations.take.points')}
                                    </Badge>
                                    <Button
                                        type="button"
                                        variant={answers[currentItem.question_id]?.flagged ? 'default' : 'outline'}
                                        size="sm"
                                        onClick={() => toggleFlag(currentItem.question_id)}
                                    >
                                        <Flag className="me-1 h-3.5 w-3.5" />
                                        {answers[currentItem.question_id]?.flagged
                                            ? t('examinations.take.unflag')
                                            : t('examinations.take.flag_for_review')}
                                    </Button>
                                </div>
                            </div>
                            {currentItem.sectionInstructions && (
                                <CardDescription className="pt-1 text-xs">{currentItem.sectionInstructions}</CardDescription>
                            )}
                        </CardHeader>

                        <CardContent className="space-y-5 pt-5">
                            <div className="whitespace-pre-wrap text-base leading-relaxed font-medium">
                                {currentItem.text}
                            </div>

                            {/* Question Input by Type */}
                            {currentItem.type === 'mcq' && (
                                <div className="space-y-2.5">
                                    {currentItem.options.map((opt) => {
                                        const selected =
                                            answers[currentItem.question_id]?.payload?.selected_option_id === opt.id;
                                        return (
                                            <button
                                                key={opt.id}
                                                type="button"
                                                onClick={() =>
                                                    updateAnswer(currentItem.question_id, { selected_option_id: opt.id })
                                                }
                                                className={`flex w-full items-center gap-3 rounded-lg border p-3.5 text-start text-sm transition ${
                                                    selected
                                                        ? 'border-primary bg-primary/10 font-medium ring-1 ring-primary'
                                                        : 'border-input hover:bg-muted/50'
                                                }`}
                                            >
                                                <span
                                                    className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full border ${
                                                        selected ? 'border-primary bg-primary text-primary-foreground' : 'border-muted-foreground/40'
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

                            {currentItem.type === 'true_false' && (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {currentItem.options.length > 0
                                        ? currentItem.options.map((opt) => {
                                              const selected =
                                                  answers[currentItem.question_id]?.payload?.selected_option_id === opt.id;
                                              return (
                                                  <button
                                                      key={opt.id}
                                                      type="button"
                                                      onClick={() =>
                                                          updateAnswer(currentItem.question_id, {
                                                              selected_option_id: opt.id,
                                                          })
                                                      }
                                                      className={`rounded-lg border p-4 text-center text-sm font-medium transition ${
                                                          selected
                                                              ? 'border-primary bg-primary/10 ring-1 ring-primary'
                                                              : 'border-input hover:bg-muted/50'
                                                      }`}
                                                  >
                                                      {opt.text}
                                                  </button>
                                              );
                                          })
                                        : (['true', 'false'] as const).map((val) => {
                                              const selected =
                                                  answers[currentItem.question_id]?.payload?.value === val;
                                              return (
                                                  <button
                                                      key={val}
                                                      type="button"
                                                      onClick={() =>
                                                          updateAnswer(currentItem.question_id, { value: val })
                                                      }
                                                      className={`rounded-lg border p-4 text-center text-sm font-medium transition ${
                                                          selected
                                                              ? 'border-primary bg-primary/10 ring-1 ring-primary'
                                                              : 'border-input hover:bg-muted/50'
                                                      }`}
                                                  >
                                                      {val === 'true'
                                                          ? t('examinations.take.true_label')
                                                          : t('examinations.take.false_label')}
                                                  </button>
                                              );
                                          })}
                                </div>
                            )}

                            {currentItem.type === 'short_answer' && (
                                <Input
                                    value={String(answers[currentItem.question_id]?.payload?.text ?? '')}
                                    placeholder={t('examinations.take.short_answer_placeholder')}
                                    onChange={(e) =>
                                        updateAnswer(currentItem.question_id, { text: e.target.value }, 600)
                                    }
                                />
                            )}

                            {currentItem.type === 'essay' && (
                                <textarea
                                    rows={6}
                                    className="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                                    value={String(answers[currentItem.question_id]?.payload?.text ?? '')}
                                    placeholder={t('examinations.take.essay_placeholder')}
                                    onChange={(e) =>
                                        updateAnswer(currentItem.question_id, { text: e.target.value }, 600)
                                    }
                                />
                            )}

                            {currentItem.type === 'fill_in_blank' && (
                                <Input
                                    value={String(answers[currentItem.question_id]?.payload?.text ?? '')}
                                    placeholder={t('examinations.take.fill_blank_placeholder')}
                                    onChange={(e) =>
                                        updateAnswer(currentItem.question_id, { text: e.target.value }, 600)
                                    }
                                />
                            )}

                            {currentItem.type === 'numerical' && (
                                <Input
                                    type="number"
                                    step="any"
                                    value={String(answers[currentItem.question_id]?.payload?.value ?? '')}
                                    placeholder={t('examinations.take.numerical_placeholder')}
                                    onChange={(e) =>
                                        updateAnswer(currentItem.question_id, { value: e.target.value }, 600)
                                    }
                                />
                            )}

                            {currentItem.type === 'matching' && currentItem.matching && (
                                <div className="space-y-3">
                                    {currentItem.matching.lefts.map((leftText) => {
                                        const currentPairs =
                                            (answers[currentItem.question_id]?.payload?.pairs as
                                                | Record<string, string>
                                                | undefined) ?? {};
                                        return (
                                            <div
                                                key={leftText}
                                                className="grid items-center gap-2 rounded-lg border p-3 sm:grid-cols-2"
                                            >
                                                <div className="text-sm font-medium">{leftText}</div>
                                                <select
                                                    className={SELECT_CLASS}
                                                    value={currentPairs[leftText] ?? ''}
                                                    onChange={(e) => {
                                                        const nextPairs = {
                                                            ...currentPairs,
                                                            [leftText]: e.target.value,
                                                        };
                                                        updateAnswer(currentItem.question_id, { pairs: nextPairs });
                                                    }}
                                                >
                                                    <option value="">{t('examinations.take.matching_select')}</option>
                                                    {currentItem.matching?.rights.map((rightText) => (
                                                        <option key={rightText} value={rightText}>
                                                            {rightText}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}

                            {/* Prev / Next Navigation */}
                            <div className="flex items-center justify-between border-t pt-4">
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={currentIndex === 0}
                                    onClick={() => setCurrentIndex((idx) => Math.max(0, idx - 1))}
                                >
                                    <ChevronLeft className="me-1 h-4 w-4" />
                                    {t('examinations.take.previous')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={currentIndex >= flatItems.length - 1}
                                    onClick={() => setCurrentIndex((idx) => Math.min(flatItems.length - 1, idx + 1))}
                                >
                                    {t('examinations.take.next')}
                                    <ChevronRight className="ms-1 h-4 w-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Question Navigator Panel */}
                    <Card className="h-fit">
                        <CardHeader className="pb-3">
                            <CardTitle className="text-sm">{t('examinations.take.question_navigator')}</CardTitle>
                            <div className="flex flex-wrap gap-2 text-[11px] text-muted-foreground">
                                <span>
                                    {t('examinations.take.answered')}: {formatNumber(answeredCount)}
                                </span>
                                <span>·</span>
                                <span>
                                    {t('examinations.take.unanswered')}: {formatNumber(flatItems.length - answeredCount)}
                                </span>
                                <span>·</span>
                                <span>
                                    {t('examinations.take.flagged')}: {formatNumber(flaggedCount)}
                                </span>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div className="grid grid-cols-5 gap-2">
                                {flatItems.map((item, idx) => {
                                    const state = answers[item.question_id];
                                    const filled = isAnswerFilled(item.type, state?.payload ?? null);
                                    const flagged = state?.flagged ?? false;
                                    const isCurrent = idx === currentIndex;

                                    let btnStyle = 'border-input bg-background text-foreground hover:bg-muted';
                                    if (flagged) {
                                        btnStyle =
                                            'border-amber-400 bg-amber-100 text-amber-900 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200';
                                    } else if (filled) {
                                        btnStyle =
                                            'border-emerald-400 bg-emerald-100 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200';
                                    }

                                    return (
                                        <button
                                            key={item.question_id}
                                            type="button"
                                            onClick={() => setCurrentIndex(idx)}
                                            className={`relative flex h-9 items-center justify-center rounded-md border text-xs font-semibold transition ${btnStyle} ${
                                                isCurrent ? 'ring-2 ring-primary ring-offset-1' : ''
                                            }`}
                                        >
                                            {formatNumber(idx + 1)}
                                            {flagged && (
                                                <Flag className="absolute -end-1 -top-1 h-3 w-3 fill-amber-500 text-amber-600" />
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            )}

            <ConfirmDialog
                open={confirmSubmitOpen}
                onOpenChange={setConfirmSubmitOpen}
                title={t('examinations.take.submit_confirm_title')}
                description={`${t('examinations.take.submit_confirm_desc')} (${t('examinations.take.answered')}: ${formatNumber(answeredCount)}/${formatNumber(flatItems.length)}, ${t('examinations.take.flagged')}: ${formatNumber(flaggedCount)})`}
                confirmLabel={t('examinations.take.submit_exam')}
                loading={submitting}
                onConfirm={() => void handleConfirmSubmit()}
            />
        </div>
    );
}
