import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    Ban,
    ChevronDown,
    ChevronUp,
    Clock,
    CloudOff,
    Flag,
    PlusCircle,
    RefreshCw,
    RotateCcw,
    Search,
    ShieldAlert,
    WifiOff,
} from 'lucide-react';
import { Fragment, useCallback, useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type MonitorExam = {
    id: number;
    code: string;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    grade_level_name_en: string;
    grade_level_name_ar: string;
    branch_name_en: string;
    branch_name_ar: string;
    duration_minutes: number;
    window_start_at: string | null;
    window_end_at: string | null;
    status: string;
    delivery_mode: string;
    attempts_allowed: number;
};

type MonitorCounts = {
    total: number;
    not_started: number;
    active?: number;
    in_progress: number;
    disconnected: number;
    pending_sync?: number;
    expired?: number;
    submitted: number;
    auto_submitted: number;
    graded: number;
    invalidated: number;
    warnings_total?: number;
    flagged_count?: number;
};

type MonitorEventItem = {
    id: number;
    event_type: string;
    payload: Record<string, unknown> | null;
    created_at: string | null;
};

type MonitorStudentRow = {
    student_id: number;
    student_number: string;
    student_name_en: string;
    student_name_ar: string;
    attempt_id: number | null;
    attempt_number: number | null;
    status: string;
    is_disconnected: boolean;
    started_at: string | null;
    deadline_at: string | null;
    submitted_at: string | null;
    pending_sync_at?: string | null;
    local_finalized_at?: string | null;
    extra_time_minutes: number;
    remaining_seconds: number | null;
    answered_count: number;
    warning_count?: number;
    flagged_for_review?: boolean;
    last_event_type: string | null;
    last_event_at: string | null;
    event_timeline?: MonitorEventItem[];
    has_accommodation: boolean;
    accommodation_summary: string | null;
    invalidation_reason: string | null;
    reopen_reason: string | null;
};

type MonitorPayload = {
    exam_id: number;
    server_time: string;
    counts: MonitorCounts;
    students: MonitorStudentRow[];
};

type Props = {
    exam: MonitorExam;
    monitor: MonitorPayload;
    settings: {
        autosave_grace_seconds: number;
        focus_loss_logging_enabled: boolean;
    };
};

const SELECT_CLASS =
    'flex h-9 rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function formatRemaining(seconds: number | null): string {
    if (seconds === null) {
        return '—';
    }
    const safe = Math.max(0, Math.floor(seconds));
    const hrs = Math.floor(safe / 3600);
    const mins = Math.floor((safe % 3600) / 60);
    const secs = safe % 60;
    const pad = (n: number) => String(n).padStart(2, '0');
    return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
}

function statusPillClass(status: string): string {
    switch (status) {
        case 'in_progress':
            return 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300';
        case 'submitted':
        case 'graded':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'auto_submitted':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
        case 'invalidated':
            return 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300';
        default:
            return 'bg-muted text-muted-foreground';
    }
}

export default function OnlineExamLiveMonitorPage({ exam, monitor: initialMonitor }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('examinations.title'), href: '/examinations' },
        { title: t('examinations.monitor.title'), href: `/examinations/exams/${exam.id}/live-monitor` },
    ]);

    const [monitor, setMonitor] = useState<MonitorPayload>(initialMonitor);
    const [polling, setPolling] = useState(false);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState<string>('all');
    const [expandedStudentId, setExpandedStudentId] = useState<number | null>(null);

    const [extendTarget, setExtendTarget] = useState<MonitorStudentRow | null>(null);
    const [invalidateTarget, setInvalidateTarget] = useState<MonitorStudentRow | null>(null);
    const [reopenTarget, setReopenTarget] = useState<MonitorStudentRow | null>(null);

    const extendForm = useForm({ minutes: '15', reason: '' });
    const invalidateForm = useForm({ reason: '' });
    const reopenForm = useForm({ reason: '' });

    const fetchMonitor = useCallback(async () => {
        setPolling(true);
        try {
            const res = await fetch(`/examinations/exams/${exam.id}/live-monitor/poll`, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (res.ok) {
                const data = (await res.json()) as MonitorPayload;
                setMonitor(data);
            }
        } catch {
            // Keep existing snapshot on transient error
        } finally {
            setPolling(false);
        }
    }, [exam.id]);

    useEffect(() => {
        setMonitor(initialMonitor);
    }, [initialMonitor]);

    useEffect(() => {
        const interval = setInterval(() => {
            void fetchMonitor();
        }, 10000);
        return () => clearInterval(interval);
    }, [fetchMonitor]);

    const filteredStudents = useMemo(() => {
        const query = search.trim().toLowerCase();
        return monitor.students.filter((row) => {
            if (statusFilter === 'disconnected' && !row.is_disconnected) {
                return false;
            }
            if (statusFilter === 'pending_sync' && !row.pending_sync_at) {
                return false;
            }
            if (statusFilter === 'flagged' && !row.flagged_for_review) {
                return false;
            }
            if (
                statusFilter !== 'all' &&
                statusFilter !== 'disconnected' &&
                statusFilter !== 'pending_sync' &&
                statusFilter !== 'flagged' &&
                row.status !== statusFilter
            ) {
                return false;
            }
            if (query !== '') {
                const haystack = `${row.student_name_en} ${row.student_name_ar} ${row.student_number}`.toLowerCase();
                if (!haystack.includes(query)) {
                    return false;
                }
            }
            return true;
        });
    }, [monitor.students, search, statusFilter]);

    const submitExtend = (e: FormEvent) => {
        e.preventDefault();
        if (!extendTarget?.attempt_id) {
            return;
        }
        extendForm.post(`/examinations/attempts/${extendTarget.attempt_id}/extend`, {
            preserveScroll: true,
            onSuccess: () => {
                setExtendTarget(null);
                extendForm.reset();
                void fetchMonitor();
            },
        });
    };

    const submitInvalidate = (e: FormEvent) => {
        e.preventDefault();
        if (!invalidateTarget?.attempt_id) {
            return;
        }
        invalidateForm.post(`/examinations/attempts/${invalidateTarget.attempt_id}/invalidate`, {
            preserveScroll: true,
            onSuccess: () => {
                setInvalidateTarget(null);
                invalidateForm.reset();
                void fetchMonitor();
            },
        });
    };

    const submitReopen = (e: FormEvent) => {
        e.preventDefault();
        if (!reopenTarget?.attempt_id) {
            return;
        }
        reopenForm.post(`/examinations/attempts/${reopenTarget.attempt_id}/reopen`, {
            preserveScroll: true,
            onSuccess: () => {
                setReopenTarget(null);
                reopenForm.reset();
                void fetchMonitor();
            },
        });
    };

    const subjectLabel = isAr ? exam.subject_name_ar || exam.subject_name_en : exam.subject_name_en;
    const gradeLabel = isAr ? exam.grade_level_name_ar || exam.grade_level_name_en : exam.grade_level_name_en;

    const kpis = [
        { key: 'total', label: t('examinations.monitor.kpi_total'), value: monitor.counts.total, accent: '' },
        {
            key: 'active',
            label: t('examinations.monitor.kpi_in_progress'),
            value: monitor.counts.active ?? monitor.counts.in_progress,
            accent: 'text-sky-600',
        },
        {
            key: 'disconnected',
            label: t('examinations.monitor.kpi_disconnected'),
            value: monitor.counts.disconnected,
            accent: 'text-rose-600',
        },
        {
            key: 'pending_sync',
            label: t('examinations.monitoring.kpi_pending_sync'),
            value: monitor.counts.pending_sync ?? 0,
            accent: 'text-amber-600',
        },
        {
            key: 'expired',
            label: t('examinations.monitoring.kpi_expired'),
            value: monitor.counts.expired ?? 0,
            accent: 'text-orange-600',
        },
        {
            key: 'submitted',
            label: t('examinations.monitor.kpi_submitted'),
            value: monitor.counts.submitted + monitor.counts.graded,
            accent: 'text-emerald-600',
        },
        {
            key: 'warnings_total',
            label: t('examinations.monitoring.kpi_warnings_total'),
            value: monitor.counts.warnings_total ?? 0,
            accent: 'text-amber-700',
        },
        {
            key: 'flagged_count',
            label: t('examinations.monitoring.kpi_flagged_count'),
            value: monitor.counts.flagged_count ?? 0,
            accent: 'text-rose-700',
        },
    ];

    return (
        <div className="space-y-6">
            <Head title={`${t('examinations.monitor.title')} — ${exam.title}`} />

            <PageHeader
                title={`${t('examinations.monitor.title')} — ${exam.title}`}
                description={`${exam.code} · ${subjectLabel}${gradeLabel ? ` · ${gradeLabel}` : ''} · ${t('examinations.monitor.auto_polling')}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={polling}
                            onClick={() => void fetchMonitor()}
                        >
                            <RefreshCw className={`me-1.5 h-3.5 w-3.5 ${polling ? 'animate-spin' : ''}`} />
                            {t('examinations.monitor.refresh')}
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/examinations">
                                <ArrowLeft className="me-1.5 h-4 w-4" />
                                {t('examinations.monitor.back_to_hub')}
                            </Link>
                        </Button>
                    </div>
                }
            />

            {/* KPI Summary Cards */}
            <div className="grid gap-3 sm:grid-cols-2 md:grid-cols-4 xl:grid-cols-8">
                {kpis.map((kpi) => (
                    <Card key={kpi.key}>
                        <CardContent className="p-4">
                            <div className="text-xs text-muted-foreground">{kpi.label}</div>
                            <div className={`mt-1 text-2xl font-bold ${kpi.accent}`}>{formatNumber(kpi.value)}</div>
                        </CardContent>
                    </Card>
                ))}
            </div>

            {/* Search & Filter Bar */}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-1 flex-wrap items-center gap-2">
                    <div className="relative min-w-[220px] flex-1 sm:max-w-xs">
                        <Search className="pointer-events-none absolute start-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                        <Input
                            className="ps-8"
                            value={search}
                            placeholder={t('examinations.monitor.search_placeholder')}
                            onChange={(e) => setSearch(e.target.value)}
                        />
                    </div>
                    <select
                        className={SELECT_CLASS}
                        value={statusFilter}
                        onChange={(e) => setStatusFilter(e.target.value)}
                    >
                        <option value="all">{t('examinations.monitor.filter_all')}</option>
                        <option value="in_progress">{t('examinations.attempt_status.in_progress')}</option>
                        <option value="disconnected">{t('examinations.monitor.filter_disconnected')}</option>
                        <option value="pending_sync">{t('examinations.monitoring.filter_pending_sync')}</option>
                        <option value="flagged">{t('examinations.monitoring.filter_flagged')}</option>
                        <option value="not_started">{t('examinations.attempt_status.not_started')}</option>
                        <option value="submitted">{t('examinations.attempt_status.submitted')}</option>
                        <option value="auto_submitted">{t('examinations.attempt_status.auto_submitted')}</option>
                        <option value="graded">{t('examinations.attempt_status.graded')}</option>
                        <option value="invalidated">{t('examinations.attempt_status.invalidated')}</option>
                    </select>
                </div>
                <div className="text-xs text-muted-foreground">
                    {t('examinations.monitor.last_updated')}:{' '}
                    {monitor.server_time ? new Date(monitor.server_time).toLocaleTimeString() : '—'}
                </div>
            </div>

            {/* Student Status Table */}
            <Card>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 text-start">{t('examinations.monitor.col_student')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.monitor.col_status')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.monitor.col_progress')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.monitor.col_remaining')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.monitor.col_activity')}</th>
                                    <th className="px-4 py-3 text-end">{t('examinations.monitor.col_actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {filteredStudents.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-8 text-center text-muted-foreground">
                                            {t('examinations.monitor.no_students')}
                                        </td>
                                    </tr>
                                ) : (
                                    filteredStudents.map((row) => {
                                        const studentName = isAr
                                            ? row.student_name_ar || row.student_name_en
                                            : row.student_name_en;
                                        const canExtend = row.attempt_id !== null && row.status === 'in_progress';
                                        const canInvalidate = row.attempt_id !== null && row.status !== 'invalidated';
                                        const canReopen =
                                            row.attempt_id !== null &&
                                            ['submitted', 'auto_submitted', 'graded', 'invalidated'].includes(row.status);
                                        const timeline = row.event_timeline ?? [];
                                        const isExpanded = expandedStudentId === row.student_id;

                                        return (
                                            <Fragment key={row.student_id}>
                                            <tr className="hover:bg-muted/20">
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center gap-1.5 font-medium">
                                                        <span>{studentName}</span>
                                                        {row.flagged_for_review && (
                                                            <Badge variant="destructive" className="gap-1 text-[10px]">
                                                                <Flag className="h-2.5 w-2.5" />
                                                                {t('examinations.monitoring.flagged_badge')}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                    <div className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                                        <span>{row.student_number || `#${row.student_id}`}</span>
                                                        {row.attempt_number !== null && (
                                                            <span>· #{formatNumber(row.attempt_number)}</span>
                                                        )}
                                                        {row.has_accommodation && (
                                                            <Badge
                                                                variant="secondary"
                                                                className="bg-amber-100 text-[10px] text-amber-800"
                                                            >
                                                                {t('examinations.monitor.accommodation_badge')}
                                                                {row.accommodation_summary ? `: ${row.accommodation_summary}` : ''}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span
                                                            className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusPillClass(row.status)}`}
                                                        >
                                                            {t(
                                                                `examinations.attempt_status.${row.status}` as Parameters<
                                                                    typeof t
                                                                >[0],
                                                            )}
                                                        </span>
                                                        {row.is_disconnected && (
                                                            <Badge variant="destructive" className="gap-1 text-[10px]">
                                                                <WifiOff className="h-3 w-3" />
                                                                {t('examinations.monitor.disconnected_badge')}
                                                            </Badge>
                                                        )}
                                                        {row.pending_sync_at && (
                                                            <Badge
                                                                variant="secondary"
                                                                className="gap-1 bg-amber-100 text-[10px] text-amber-900"
                                                            >
                                                                <CloudOff className="h-3 w-3" />
                                                                {t('examinations.monitoring.pending_sync_badge')}
                                                            </Badge>
                                                        )}
                                                        {(row.warning_count ?? 0) > 0 && (
                                                            <Badge
                                                                variant="secondary"
                                                                className="gap-1 bg-orange-100 text-[10px] text-orange-900"
                                                            >
                                                                <ShieldAlert className="h-3 w-3" />
                                                                {formatNumber(row.warning_count ?? 0)}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 font-medium">
                                                    {formatNumber(row.answered_count)}
                                                </td>
                                                <td className="px-4 py-3 font-mono text-xs">
                                                    <div className="flex items-center gap-1">
                                                        <Clock className="h-3.5 w-3.5 text-muted-foreground" />
                                                        <span>{formatRemaining(row.remaining_seconds)}</span>
                                                    </div>
                                                    {row.extra_time_minutes > 0 && (
                                                        <div className="text-[11px] text-amber-700">
                                                            +{formatNumber(row.extra_time_minutes)}{' '}
                                                            {t('examinations.online.minutes_unit')}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-muted-foreground">
                                                    <div className="flex items-center gap-2">
                                                        <div>
                                                            <div>{row.last_event_type ?? '—'}</div>
                                                            {row.last_event_at && (
                                                                <div>{new Date(row.last_event_at).toLocaleTimeString()}</div>
                                                            )}
                                                        </div>
                                                        {timeline.length > 0 && (
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                className="h-7 px-2 text-[11px]"
                                                                onClick={() =>
                                                                    setExpandedStudentId(isExpanded ? null : row.student_id)
                                                                }
                                                            >
                                                                {isExpanded ? (
                                                                    <ChevronUp className="me-1 h-3.5 w-3.5" />
                                                                ) : (
                                                                    <ChevronDown className="me-1 h-3.5 w-3.5" />
                                                                )}
                                                                {t('examinations.monitoring.timeline_btn', {
                                                                    count: formatNumber(timeline.length),
                                                                })}
                                                            </Button>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-end">
                                                    <div className="flex flex-wrap justify-end gap-1.5">
                                                        {canExtend && (
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() => {
                                                                    extendForm.setData({ minutes: '15', reason: '' });
                                                                    extendForm.clearErrors();
                                                                    setExtendTarget(row);
                                                                }}
                                                            >
                                                                <PlusCircle className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.monitor.extend_time')}
                                                            </Button>
                                                        )}
                                                        {canReopen && (
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() => {
                                                                    reopenForm.setData({ reason: '' });
                                                                    reopenForm.clearErrors();
                                                                    setReopenTarget(row);
                                                                }}
                                                            >
                                                                <RotateCcw className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.monitor.reopen')}
                                                            </Button>
                                                        )}
                                                        {canInvalidate && (
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                className="text-destructive"
                                                                onClick={() => {
                                                                    invalidateForm.setData({ reason: '' });
                                                                    invalidateForm.clearErrors();
                                                                    setInvalidateTarget(row);
                                                                }}
                                                            >
                                                                <Ban className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.monitor.invalidate')}
                                                            </Button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                            {isExpanded && timeline.length > 0 && (
                                                <tr className="bg-muted/30">
                                                    <td colSpan={6} className="px-6 py-3">
                                                        <div className="space-y-2">
                                                            <div className="flex items-center gap-1.5 text-xs font-semibold text-foreground">
                                                                <AlertTriangle className="h-3.5 w-3.5 text-amber-600" />
                                                                <span>{t('examinations.monitoring.event_timeline_title')}</span>
                                                            </div>
                                                            <div className="flex flex-wrap gap-2">
                                                                {timeline.map((evt) => (
                                                                    <div
                                                                        key={evt.id}
                                                                        className="flex items-center gap-1.5 rounded-md border bg-background px-2.5 py-1 text-xs"
                                                                    >
                                                                        <span className="font-medium">{evt.event_type}</span>
                                                                        {evt.created_at && (
                                                                            <span className="text-muted-foreground">
                                                                                · {new Date(evt.created_at).toLocaleTimeString()}
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                ))}
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            )}
                                            </Fragment>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            {/* Extend Time Modal */}
            <FormDialog
                open={extendTarget !== null}
                onOpenChange={(open) => !open && setExtendTarget(null)}
                title={t('examinations.monitor.extend_time')}
                description={
                    extendTarget
                        ? isAr
                            ? extendTarget.student_name_ar || extendTarget.student_name_en
                            : extendTarget.student_name_en
                        : undefined
                }
                processing={extendForm.processing}
                onSubmit={submitExtend}
            >
                <div className="space-y-4">
                    <FormField
                        label={t('examinations.monitor.extend_minutes')}
                        required
                        error={extendForm.errors.minutes}
                    >
                        <Input
                            type="number"
                            min={1}
                            max={240}
                            required
                            value={extendForm.data.minutes}
                            onChange={(e) => extendForm.setData('minutes', e.target.value)}
                        />
                    </FormField>
                    <FormField
                        label={t('examinations.monitor.reason_label')}
                        required
                        error={extendForm.errors.reason}
                    >
                        <Input
                            required
                            minLength={3}
                            maxLength={500}
                            placeholder={t('examinations.monitor.reason_placeholder')}
                            value={extendForm.data.reason}
                            onChange={(e) => extendForm.setData('reason', e.target.value)}
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Invalidate Attempt Modal */}
            <FormDialog
                open={invalidateTarget !== null}
                onOpenChange={(open) => !open && setInvalidateTarget(null)}
                title={t('examinations.monitor.invalidate_title')}
                description={
                    invalidateTarget
                        ? isAr
                            ? invalidateTarget.student_name_ar || invalidateTarget.student_name_en
                            : invalidateTarget.student_name_en
                        : undefined
                }
                processing={invalidateForm.processing}
                onSubmit={submitInvalidate}
            >
                <FormField
                    label={t('examinations.monitor.reason_label')}
                    required
                    error={invalidateForm.errors.reason}
                >
                    <Input
                        required
                        minLength={3}
                        maxLength={500}
                        placeholder={t('examinations.monitor.reason_placeholder')}
                        value={invalidateForm.data.reason}
                        onChange={(e) => invalidateForm.setData('reason', e.target.value)}
                    />
                </FormField>
            </FormDialog>

            {/* Reopen Attempt Modal */}
            <FormDialog
                open={reopenTarget !== null}
                onOpenChange={(open) => !open && setReopenTarget(null)}
                title={t('examinations.monitor.reopen_title')}
                description={
                    reopenTarget
                        ? isAr
                            ? reopenTarget.student_name_ar || reopenTarget.student_name_en
                            : reopenTarget.student_name_en
                        : undefined
                }
                processing={reopenForm.processing}
                onSubmit={submitReopen}
            >
                <FormField
                    label={t('examinations.monitor.reason_label')}
                    required
                    error={reopenForm.errors.reason}
                >
                    <Input
                        required
                        minLength={3}
                        maxLength={500}
                        placeholder={t('examinations.monitor.reason_placeholder')}
                        value={reopenForm.data.reason}
                        onChange={(e) => reopenForm.setData('reason', e.target.value)}
                    />
                </FormField>
            </FormDialog>
        </div>
    );
}
