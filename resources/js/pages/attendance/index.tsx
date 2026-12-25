import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    Download,
    Inbox,
    Lock,
    Printer,
    Send,
    ShieldAlert,
    Unlock,
    UserCheck,
    Users,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';

type BranchOpt = { id: number; name_en: string; name_ar: string };
type ClassOpt = {
    id: number;
    name_en: string;
    name_ar: string;
    grade_level?: { id: number; name_en: string; name_ar: string };
    classroom?: { id: number; name: string; floor: string | null } | null;
};
type RosterRow = {
    student_id: number;
    enrollment_id: number;
    student_number: string;
    full_name: string;
    photo_path: string | null;
    record_id: number | null;
    recorded_status: 'present' | 'absent' | 'late' | null;
    effective_status: string | null;
    arrival_time: string | null;
    delay_minutes: number | null;
    absent_from_period_flag: boolean;
    daily_absent_conflict_flag: boolean;
    note: string;
};
type PeriodCard = {
    id: number;
    school_class_id: number;
    class_name_en: string;
    class_name_ar: string;
    grade_name_en: string;
    grade_name_ar: string;
    subject_id: number | null;
    subject_name_en: string;
    subject_name_ar: string;
    period_number: number;
    start_time: string;
    end_time: string;
    classroom_name: string;
    floor: string;
    teachers: string[];
    teacher_absent_hint: boolean;
};
type ClassStatusRow = {
    school_class_id: number;
    name_en: string;
    name_ar: string;
    grade_name_en: string;
    grade_name_ar: string;
    floor: string;
    room_name: string;
    session_id: number | null;
    session_status: string;
    handover_status: string | null;
    expected: number;
    present: number;
    absent: number;
    late: number;
    excused: number;
    not_recorded: number;
    left_early: number;
    is_day_closed: boolean;
};

type Props = {
    tab: string;
    date: string;
    today: string;
    branches: BranchOpt[];
    classes: ClassOpt[];
    policy: {
        mode: string;
        register_default_mode: 'prefill_present' | 'blank';
        grace_period_minutes: number;
        approval_required: boolean;
        auto_mark_missing_as_absent: boolean;
        floor_supervisor_handover_required: boolean;
    };
    calendarCheck: { is_blocked: boolean; reason: string | null };
    filters: {
        branch_id: number | null;
        school_class_id: number | null;
        session_type: string;
        timetable_entry_id: number | null;
        search: string;
        inbox_filter: string;
        report_type: string;
    };
    kpis: {
        expected: number;
        present: number;
        absent: number;
        late: number;
        excused: number;
        left_early: number;
        attendance_rate: number;
        submitted_registers: number;
        total_classes: number;
        missing_registers: number;
        pending_excuses: number;
        pending_departures: number;
        pending_handovers: number;
        pending_corrections: number;
        active_supervisions: number;
    };
    todayPeriods: PeriodCard[];
    classStatusesToday: ClassStatusRow[];
    registerSession: { id: number; status: string; reopen_count: number } | null;
    registerRoster: RosterRow[];
    supervisionSessions: any[];
    excuses: { data: any[]; links: any[] };
    earlyDepartures: { data: any[]; links: any[] };
    handovers: { data: any[]; links: any[] };
    corrections: { data: any[]; links: any[] };
    reportRows: { data: any[]; links: any[] };
    excusableRecords?: any[];
    branchStudents?: Array<{ id: number; student_number: string; full_name: string }>;
};

export default function AttendanceHub({
    tab,
    date,
    branches,
    classes,
    policy,
    calendarCheck,
    filters,
    kpis,
    todayPeriods,
    classStatusesToday,
    registerSession,
    registerRoster,
    supervisionSessions,
    excuses,
    earlyDepartures,
    handovers,
    corrections,
    reportRows,
    excusableRecords = [],
    branchStudents = [],
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('attendance.title'), href: '/attendance' }]);

    const [activeTab, setActiveTab] = useState<'today' | 'register' | 'supervision' | 'inbox' | 'reports'>(
        (['today', 'register', 'supervision', 'inbox', 'reports'].includes(tab) ? tab : 'today') as any,
    );
    const [search, setSearch] = useState(filters.search);
    const [inboxFilter, setInboxFilter] = useState(filters.inbox_filter || 'all');

    useInstantSearch('/attendance', {
        tab: activeTab,
        date,
        branch_id: filters.branch_id ?? undefined,
        school_class_id: filters.school_class_id ?? undefined,
        search,
        inbox_filter: inboxFilter,
        report_type: filters.report_type,
    });

    // Fast Register local state (session-only, NEVER persisted to localStorage)
    const [draftMap, setDraftMap] = useState<Record<number, { status: 'present' | 'absent' | 'late' | null; arrival_time: string; note: string }>>(() => {
        const init: Record<number, { status: 'present' | 'absent' | 'late' | null; arrival_time: string; note: string }> = {};
        for (const r of registerRoster) {
            const defaultStatus = r.recorded_status ?? (policy.register_default_mode === 'prefill_present' ? 'present' : null);
            init[r.student_id] = {
                status: defaultStatus,
                arrival_time: r.arrival_time ?? '',
                note: r.note ?? '',
            };
        }
        return init;
    });
    const [isDirty, setIsDirty] = useState(false);
    const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved' | 'error'>('idle');
    const [submitting, setSubmitting] = useState(false);
    const retryTimerRef = useRef<number | null>(null);

    // Sync draftMap when roster changes (class/date switch)
    useEffect(() => {
        const next: Record<number, { status: 'present' | 'absent' | 'late' | null; arrival_time: string; note: string }> = {};
        for (const r of registerRoster) {
            const defaultStatus = r.recorded_status ?? (policy.register_default_mode === 'prefill_present' ? 'present' : null);
            next[r.student_id] = {
                status: defaultStatus,
                arrival_time: r.arrival_time ?? '',
                note: r.note ?? '',
            };
        }
        setDraftMap(next);
        setIsDirty(false);
        setSaveState('idle');
    }, [registerRoster, policy.register_default_mode]);

    // Autosave draft to server every 4s when dirty (with automatic retry on network failure)
    const persistDraft = async (isSubmit: boolean) => {
        if (!filters.school_class_id) return;
        const records = Object.entries(draftMap)
            .filter(([, v]) => v.status !== null)
            .map(([sid, v]) => ({
                student_id: Number(sid),
                recorded_status: v.status as 'present' | 'absent' | 'late',
                arrival_time: v.status === 'late' && v.arrival_time ? v.arrival_time : null,
                note: v.note || null,
            }));
        if (records.length === 0) return;

        if (isSubmit) {
            setSubmitting(true);
            router.post(
                '/attendance/register/save',
                {
                    school_class_id: filters.school_class_id,
                    session_date: date,
                    session_type: filters.session_type || 'daily',
                    timetable_entry_id: filters.timetable_entry_id,
                    submit: true,
                    records,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setIsDirty(false);
                        setSaveState('saved');
                    },
                    onFinish: () => setSubmitting(false),
                },
            );
            return;
        }

        setSaveState('saving');
        try {
            const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
            const res = await fetch('/attendance/register/save', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    school_class_id: filters.school_class_id,
                    session_date: date,
                    session_type: filters.session_type || 'daily',
                    timetable_entry_id: filters.timetable_entry_id,
                    submit: false,
                    records,
                }),
            });
            if (res.ok) {
                setSaveState('saved');
                setIsDirty(false);
            } else {
                setSaveState('error');
            }
        } catch {
            setSaveState('error');
            if (retryTimerRef.current) window.clearTimeout(retryTimerRef.current);
            retryTimerRef.current = window.setTimeout(() => void persistDraft(false), 5000);
        }
    };

    useEffect(() => {
        if (!isDirty || activeTab !== 'register' || registerSession?.status === 'locked') return;
        const tmr = window.setTimeout(() => void persistDraft(false), 3500);
        return () => window.clearTimeout(tmr);
    }, [draftMap, isDirty, activeTab]);

    // Unsaved changes browser warning
    useEffect(() => {
        const handler = (e: BeforeUnloadEvent) => {
            if (isDirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        };
        window.addEventListener('beforeunload', handler);
        return () => window.removeEventListener('beforeunload', handler);
    }, [isDirty]);

    // Modals state
    const [closeDayConfirmOpen, setCloseDayConfirmOpen] = useState(false);
    const [reopenOpen, setReopenOpen] = useState(false);
    const [correctionOpen, setCorrectionOpen] = useState(false);
    const [supervisionOpen, setSupervisionOpen] = useState(false);
    const [submitExcuseOpen, setSubmitExcuseOpen] = useState(false);
    const [requestDepOpen, setRequestDepOpen] = useState(false);
    const [returnHandoverTarget, setReturnHandoverTarget] = useState<any | null>(null);
    const [exitDialogReq, setExitDialogReq] = useState<any | null>(null);
    const [reviewExcuseTarget, setReviewExcuseTarget] = useState<any | null>(null);

    const reopenForm = useForm({ reason: '' });
    const correctionForm = useForm({
        student_id: String(registerRoster[0]?.student_id ?? ''),
        recorded_status: 'present',
        reason: '',
    });
    const staffExcuseForm = useForm({
        attendance_record_id: String(excusableRecords[0]?.id ?? ''),
        reason: '',
    });
    const staffDepForm = useForm({
        student_id: String(branchStudents[0]?.id ?? ''),
        request_date: date,
        expected_exit_time: '12:00',
        reason: '',
    });
    const returnHandoverForm = useForm({
        action: 'return',
        return_note: '',
    });
    const supervisionForm = useForm({
        school_class_id: String(classes[0]?.id ?? ''),
        session_date: date,
        timetable_entry_id: '',
        reason: 'teacher_absent',
        reason_note: '',
    });
    const exitForm = useForm({
        receiver_name: '',
        id_verified: true,
        verification_note: '',
        override_reason: '',
    });
    const excuseReviewForm = useForm({
        status: 'approved',
        review_note: '',
    });

    const navigateParams = (patch: Record<string, string | number | null | undefined>) => {
        router.get(
            '/attendance',
            {
                tab: activeTab,
                date,
                branch_id: filters.branch_id ?? undefined,
                school_class_id: filters.school_class_id ?? undefined,
                session_type: filters.session_type,
                report_type: filters.report_type,
                ...patch,
            },
            { preserveState: false },
        );
    };

    const setStudentStatus = (studentId: number, status: 'present' | 'absent' | 'late') => {
        if (registerSession?.status === 'locked') return;
        setDraftMap((prev) => ({
            ...prev,
            [studentId]: {
                ...(prev[studentId] ?? { arrival_time: '', note: '' }),
                status,
                arrival_time: status === 'late' ? prev[studentId]?.arrival_time || new Date().toTimeString().slice(0, 5) : '',
            },
        }));
        setIsDirty(true);
    };

    const bulkMarkAll = (status: 'present' | 'absent') => {
        if (registerSession?.status === 'locked') return;
        setDraftMap((prev) => {
            const next = { ...prev };
            for (const r of registerRoster) {
                next[r.student_id] = { ...(next[r.student_id] ?? { arrival_time: '', note: '' }), status, arrival_time: '' };
            }
            return next;
        });
        setIsDirty(true);
    };

    const submitReopen = (e: FormEvent) => {
        e.preventDefault();
        if (!registerSession) return;
        reopenForm.post(`/attendance/sessions/${registerSession.id}/reopen`, {
            onSuccess: () => {
                reopenForm.reset();
                setReopenOpen(false);
            },
        });
    };

    const submitSupervision = (e: FormEvent) => {
        e.preventDefault();
        supervisionForm.post('/attendance/supervision/start', {
            onSuccess: () => {
                supervisionForm.reset('reason_note');
                setSupervisionOpen(false);
            },
        });
    };

    const submitExit = (e: FormEvent) => {
        e.preventDefault();
        if (!exitDialogReq) return;
        exitForm.post(`/attendance/early-departures/${exitDialogReq.id}/exit`, {
            onSuccess: () => {
                exitForm.reset();
                setExitDialogReq(null);
            },
        });
    };

    const submitExcuseReview = (e: FormEvent) => {
        e.preventDefault();
        if (!reviewExcuseTarget) return;
        excuseReviewForm.patch(`/attendance/excuses/${reviewExcuseTarget.id}/review`, {
            onSuccess: () => {
                excuseReviewForm.reset();
                setReviewExcuseTarget(null);
            },
        });
    };

    const totalInboxPending = kpis.pending_excuses + kpis.pending_departures + kpis.pending_handovers + kpis.pending_corrections;

    return (
        <>
            <Head title={t('attendance.title')} />
            <PageHeader
                title={t('attendance.title')}
                description={t('attendance.subtitle')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Input
                            type="date"
                            value={date}
                            onChange={(e) => navigateParams({ date: e.target.value })}
                            className="h-9 w-40"
                        />
                        {branches.length > 1 && (
                            <select
                                className="h-9 rounded-md border bg-background px-2.5 text-sm"
                                value={filters.branch_id ?? ''}
                                onChange={(e) => navigateParams({ branch_id: e.target.value })}
                            >
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {isAr ? b.name_ar : b.name_en}
                                    </option>
                                ))}
                            </select>
                        )}
                        <Button size="sm" variant="outline" onClick={() => setCloseDayConfirmOpen(true)}>
                            <Lock className="size-4" />
                            {t('attendance.close_day')}
                        </Button>
                    </div>
                }
            />

            {/* Mini Dashboard KPIs (Materialized attendance_daily_summaries) */}
            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{t('attendance.ui.attendance_rate')}</div>
                        <div className="mt-1 text-2xl font-bold text-emerald-600">{kpis.attendance_rate}%</div>
                        <div className="text-xs text-muted-foreground">
                            {kpis.present} {t('attendance.status.present')} · {kpis.late} {t('attendance.status.late')}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{t('attendance.ui.absent_excused')}</div>
                        <div className="mt-1 text-2xl font-bold text-rose-600">
                            {kpis.absent} <span className="text-sm font-normal text-sky-600">/ {kpis.excused}</span>
                        </div>
                        <div className="text-xs text-muted-foreground">
                            {kpis.left_early} {t('attendance.status.left_early')}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{t('attendance.ui.submitted_registers')}</div>
                        <div className="mt-1 text-2xl font-bold">
                            {kpis.submitted_registers} <span className="text-sm font-normal text-muted-foreground">/ {kpis.total_classes}</span>
                        </div>
                        <div className="text-xs text-muted-foreground">
                            {kpis.missing_registers} {t('attendance.ui.missing')}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{t('attendance.ui.needs_action')}</div>
                        <div className="mt-1 text-2xl font-bold text-amber-600">{totalInboxPending}</div>
                        <div className="text-xs text-muted-foreground">
                            {kpis.pending_excuses} {t('attendance.ui.excuses')} · {kpis.pending_departures} {t('attendance.ui.exits')}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{t('attendance.ui.active_supervision')}</div>
                        <div className="mt-1 text-2xl font-bold">{kpis.active_supervisions}</div>
                        <div className="text-xs text-muted-foreground">
                            {kpis.pending_handovers} {t('attendance.ui.pending_handovers')}
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Internal Workspace Tabs */}
            <div className="no-print mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex flex-wrap gap-1 rounded-xl border bg-muted/40 p-1">
                    {([
                        ['today', t('attendance.tab.today'), Calendar],
                        ['register', t('attendance.tab.register'), UserCheck],
                        ['supervision', t('attendance.tab.supervision'), ShieldAlert],
                        ['inbox', `${t('attendance.tab.inbox')} (${totalInboxPending})`, Inbox],
                        ['reports', t('attendance.tab.reports'), Printer],
                    ] as const).map(([key, label, Icon]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => {
                                setActiveTab(key);
                                navigateParams({ tab: key });
                            }}
                            className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                                activeTab === key ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'
                            }`}
                        >
                            <Icon className="size-4" />
                            <span>{label}</span>
                        </button>
                    ))}
                </div>
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={t('attendance.ui.live_search_by_student_name_or_id')}
                    className="max-w-xs"
                />
            </div>

            {calendarCheck.is_blocked && (
                <div className="mb-4 flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                    <AlertTriangle className="size-4 shrink-0" />
                    <span>{calendarCheck.reason}</span>
                </div>
            )}

            {/* TAB 1: TODAY (Action-First Home & Day Closing Board) */}
            {activeTab === 'today' && (
                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>{t('attendance.ui.today_s_classes_day_closing_board')}</CardTitle>
                            <CardDescription>
                                {t('attendance.ui.click_any_class_to_open_its_fast_attendance_regi')}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="grid gap-2.5 sm:grid-cols-2">
                                {classStatusesToday.map((c) => (
                                    <button
                                        key={c.school_class_id}
                                        type="button"
                                        onClick={() => navigateParams({ tab: 'register', school_class_id: c.school_class_id, session_type: 'daily' })}
                                        className="flex items-center justify-between rounded-xl border p-3 text-start transition hover:border-primary/60 hover:bg-muted/30"
                                    >
                                        <div>
                                            <div className="font-semibold">{isAr ? c.name_ar : c.name_en}</div>
                                            <div className="text-xs text-muted-foreground">
                                                {isAr ? c.grade_name_ar : c.grade_name_en}
                                                {c.room_name ? ` · ${c.room_name}` : ''}
                                            </div>
                                            <div className="mt-1 flex gap-2 text-[11px]">
                                                <span className="text-emerald-600">✓ {c.present}</span>
                                                <span className="text-rose-600">✗ {c.absent}</span>
                                                <span className="text-amber-600">◷ {c.late}</span>
                                                {c.not_recorded > 0 && <span className="text-muted-foreground">? {c.not_recorded}</span>}
                                            </div>
                                        </div>
                                        <div className="flex flex-col items-end gap-1">
                                            <StatusBadge status={c.session_status} />
                                            {c.is_day_closed && <Badge variant="secondary">{t('attendance.ui.closed')}</Badge>}
                                        </div>
                                    </button>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>{t('attendance.ui.today_s_scheduled_periods')}</CardTitle>
                            <CardDescription>{t('attendance.ui.tap_a_period_to_take_period_attendance')}</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {todayPeriods.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('attendance.ui.no_published_timetable_periods_for_this_day')}</p>
                            ) : (
                                todayPeriods.slice(0, 10).map((p) => (
                                    <div
                                        key={p.id}
                                        className={`rounded-xl border p-2.5 text-xs ${
                                            p.teacher_absent_hint ? 'border-amber-400 bg-amber-50/60 dark:bg-amber-950/30' : ''
                                        }`}
                                    >
                                        <div className="flex items-center justify-between font-semibold">
                                            <span>{isAr ? p.subject_name_ar : p.subject_name_en}</span>
                                            <span className="font-mono text-muted-foreground">{p.start_time}–{p.end_time}</span>
                                        </div>
                                        <div className="mt-0.5 text-muted-foreground">
                                            {isAr ? p.class_name_ar : p.class_name_en} · {p.classroom_name}
                                        </div>
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            {policy.mode !== 'daily' && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="h-7 px-2 text-xs"
                                                    onClick={() =>
                                                        navigateParams({
                                                            tab: 'register',
                                                            school_class_id: p.school_class_id,
                                                            session_type: 'period',
                                                            timetable_entry_id: p.id,
                                                        })
                                                    }
                                                >
                                                    {t('attendance.ui.take_attendance')}
                                                </Button>
                                            )}
                                            {p.teacher_absent_hint && (
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    className="h-7 px-2 text-xs"
                                                    onClick={() => {
                                                        supervisionForm.setData({
                                                            school_class_id: String(p.school_class_id),
                                                            session_date: date,
                                                            timetable_entry_id: String(p.id),
                                                            reason: 'teacher_absent',
                                                            reason_note: '',
                                                        });
                                                        setSupervisionOpen(true);
                                                    }}
                                                >
                                                    {t('attendance.start_supervision')}
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* TAB 2: FAST REGISTER (Prefill-Present / Blank + Autosave + Sticky Submit Bar) */}
            {activeTab === 'register' && (
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2.5">
                            <select
                                className="h-9 rounded-md border bg-background px-3 text-sm font-medium"
                                value={filters.school_class_id ?? ''}
                                onChange={(e) => navigateParams({ tab: 'register', school_class_id: e.target.value })}
                            >
                                {classes.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.grade_level ? `${isAr ? c.grade_level.name_ar : c.grade_level.name_en} — ` : ''}
                                        {isAr ? c.name_ar : c.name_en}
                                    </option>
                                ))}
                            </select>
                            {registerSession ? (
                                <StatusBadge status={registerSession.status} />
                            ) : (
                                <Badge variant="outline">{t('attendance.status.not_recorded')}</Badge>
                            )}
                            {saveState === 'saving' && <span className="text-xs text-muted-foreground">{t('attendance.autosave.saving')}</span>}
                            {saveState === 'saved' && <span className="text-xs text-emerald-600">{t('attendance.autosave.saved')}</span>}
                            {saveState === 'error' && <span className="text-xs font-semibold text-destructive">{t('attendance.autosave.unsaved')}</span>}
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" variant="outline" disabled={registerSession?.status === 'locked'} onClick={() => bulkMarkAll('present')}>
                                <Check className="size-3.5" />
                                {t('attendance.ui.all_present')}
                            </Button>
                            {registerSession && registerSession.status === 'submitted' && (
                                <>
                                    <Button size="sm" variant="outline" onClick={() => router.post(`/attendance/sessions/${registerSession.id}/handover`)}>
                                        <Send className="size-3.5" />
                                        {t('attendance.handover_register')}
                                    </Button>
                                    <Button size="sm" variant="secondary" onClick={() => router.post(`/attendance/sessions/${registerSession.id}/lock`)}>
                                        <Lock className="size-3.5" />
                                        {t('attendance.ui.lock')}
                                    </Button>
                                </>
                            )}
                            {registerSession && registerSession.status === 'locked' && (
                                <>
                                    <Button size="sm" variant="outline" onClick={() => setCorrectionOpen(true)}>
                                        {t('attendance.ui.request_correction')}
                                    </Button>
                                    <Button size="sm" variant="outline" onClick={() => setReopenOpen(true)}>
                                        <Unlock className="size-3.5" />
                                        {t('attendance.ui.reopen')}
                                    </Button>
                                </>
                            )}
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-3">
                        {registerRoster.length === 0 ? (
                            <p className="py-10 text-center text-sm text-muted-foreground">
                                {t('attendance.ui.no_actively_enrolled_students_in_this_class')}
                            </p>
                        ) : (
                            <div className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                {registerRoster.map((st) => {
                                    const current = draftMap[st.student_id] ?? { status: null, arrival_time: '', note: '' };
                                    return (
                                        <div key={st.student_id} className="rounded-xl border p-3">
                                            <div className="flex items-center gap-2.5">
                                                <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-bold text-primary">
                                                    {st.full_name.slice(0, 1)}
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <div className="truncate font-semibold text-sm">{st.full_name}</div>
                                                    <div className="font-mono text-xs text-muted-foreground">{st.student_number}</div>
                                                </div>
                                                {st.effective_status === 'excused' && (
                                                    <Badge variant="secondary">{t('attendance.status.excused')}</Badge>
                                                )}
                                                {current.status === null && (
                                                    <Badge variant="outline">{t('attendance.status.not_recorded')}</Badge>
                                                )}
                                            </div>

                                            {/* Large mobile-friendly tap targets */}
                                            <div className="mt-3 grid grid-cols-3 gap-1.5">
                                                {(['present', 'absent', 'late'] as const).map((stKey) => {
                                                    const selected = current.status === stKey;
                                                    const activeCls =
                                                        stKey === 'present'
                                                            ? 'border-emerald-600 bg-emerald-600 text-white'
                                                            : stKey === 'absent'
                                                              ? 'border-rose-600 bg-rose-600 text-white'
                                                              : 'border-amber-500 bg-amber-500 text-white';
                                                    return (
                                                        <button
                                                            key={stKey}
                                                            type="button"
                                                            disabled={registerSession?.status === 'locked'}
                                                            onClick={() => setStudentStatus(st.student_id, stKey)}
                                                            className={`h-10 rounded-lg border text-xs font-semibold transition ${
                                                                selected ? activeCls : 'bg-background hover:bg-muted'
                                                            }`}
                                                        >
                                                            {t(`attendance.status.${stKey}` as 'attendance.status.present')}
                                                        </button>
                                                    );
                                                })}
                                            </div>

                                            {current.status === 'late' && (
                                                <div className="mt-2 flex items-center gap-2">
                                                    <Clock className="size-3.5 text-muted-foreground" />
                                                    <Input
                                                        type="time"
                                                        className="h-8 text-xs"
                                                        value={current.arrival_time}
                                                        onChange={(e) => {
                                                            setDraftMap((prev) => ({
                                                                ...prev,
                                                                [st.student_id]: { ...current, arrival_time: e.target.value },
                                                            }));
                                                            setIsDirty(true);
                                                        }}
                                                    />
                                                </div>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        {/* Sticky Submit Bar */}
                        {registerRoster.length > 0 && registerSession?.status !== 'locked' && (
                            <div className="sticky bottom-3 flex items-center justify-between gap-3 rounded-xl border bg-background/95 p-3 shadow-md backdrop-blur">
                                <div className="text-xs text-muted-foreground">
                                    {registerRoster.length} {t('attendance.ui.students')} ·{' '}
                                    {Object.values(draftMap).filter((v) => v.status === 'present').length} {t('attendance.status.present')} ·{' '}
                                    {Object.values(draftMap).filter((v) => v.status === 'absent').length} {t('attendance.status.absent')} ·{' '}
                                    {Object.values(draftMap).filter((v) => v.status === 'late').length} {t('attendance.status.late')}
                                </div>
                                <div className="flex gap-2">
                                    <Button variant="outline" size="sm" onClick={() => void persistDraft(false)}>
                                        {t('attendance.ui.save_draft')}
                                    </Button>
                                    <Button size="sm" disabled={submitting} onClick={() => void persistDraft(true)}>
                                        <CheckCircle2 className="size-4" />
                                        {t('attendance.ui.submit_register')}
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {/* TAB 3: FLOOR SUPERVISION LIVE "NOW" BOARD */}
            {activeTab === 'supervision' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <div>
                            <CardTitle>{t('attendance.ui.live_floor_supervision_board_now')}</CardTitle>
                            <CardDescription>{t('attendance.ui.monitor_floor_classes_start_supervision_and_hand')}</CardDescription>
                        </div>
                        <Button size="sm" onClick={() => setSupervisionOpen(true)}>
                            <ShieldAlert className="size-4" />
                            {t('attendance.start_supervision')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {supervisionSessions.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                {t('attendance.ui.no_supervision_sessions_recorded_for_this_date')}
                            </p>
                        ) : (
                            supervisionSessions.map((s) => (
                                <div key={s.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3.5 text-sm">
                                    <div>
                                        <div className="flex items-center gap-2 font-semibold">
                                            <Users className="size-4 text-primary" />
                                            <span>{s.school_class ? (isAr ? s.school_class.name_ar : s.school_class.name_en) : ''}</span>
                                            <StatusBadge status={s.status} />
                                            <Badge variant="outline">{s.reason}</Badge>
                                        </div>
                                        <div className="mt-1 text-xs text-muted-foreground">
                                            {s.supervisor?.name} · {new Date(s.started_at).toLocaleTimeString()}
                                            {s.reason_note ? ` · ${s.reason_note}` : ''}
                                        </div>
                                    </div>
                                    {s.status === 'active' && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => router.patch(`/attendance/supervision/${s.id}/handover`, {})}
                                        >
                                            {t('attendance.ui.end_hand_over')}
                                        </Button>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {/* TAB 4: UNIFIED "NEEDS ACTION" INBOX (Addendum v2 §1.1) */}
            {activeTab === 'inbox' && (
                <div className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex flex-wrap gap-1.5">
                            {([
                                ['all', t('attendance.ui.all')],
                                ['excuses', `${t('attendance.ui.excuses_2')} (${kpis.pending_excuses})`],
                                ['departures', `${t('attendance.ui.early_departures')} (${kpis.pending_departures})`],
                                ['handovers', `${t('attendance.ui.handovers')} (${kpis.pending_handovers})`],
                                ['corrections', `${t('attendance.ui.corrections')} (${kpis.pending_corrections})`],
                            ] as const).map(([key, label]) => (
                                <Button
                                    key={key}
                                    size="sm"
                                    variant={inboxFilter === key ? 'default' : 'outline'}
                                    onClick={() => setInboxFilter(key)}
                                >
                                    {label}
                                </Button>
                            ))}
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {excusableRecords.length > 0 && (
                                <Button size="sm" variant="outline" onClick={() => setSubmitExcuseOpen(true)}>
                                    {t('attendance.submit_excuse')}
                                </Button>
                            )}
                            {branchStudents.length > 0 && (
                                <Button size="sm" onClick={() => setRequestDepOpen(true)}>
                                    {t('attendance.request_early_departure')}
                                </Button>
                            )}
                        </div>
                    </div>

                    {(inboxFilter === 'all' || inboxFilter === 'excuses') && (
                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">{t('attendance.ui.attendance_excuses')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {excuses.data.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">{t('attendance.ui.no_excuses')}</p>
                                ) : (
                                    excuses.data.map((ex) => (
                                        <div key={ex.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm">
                                            <div>
                                                <div className="flex items-center gap-2 font-medium">
                                                    <span>{ex.student?.first_name} {ex.student?.father_full_name}</span>
                                                    <StatusBadge status={ex.status} />
                                                </div>
                                                <p className="text-xs text-muted-foreground">{ex.reason}</p>
                                            </div>
                                            {ex.status === 'submitted' && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setReviewExcuseTarget(ex);
                                                        excuseReviewForm.setData({ status: 'approved', review_note: '' });
                                                    }}
                                                >
                                                    {t('attendance.ui.review')}
                                                </Button>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {(inboxFilter === 'all' || inboxFilter === 'departures') && (
                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">{t('attendance.ui.early_departure_requests')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {earlyDepartures.data.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">{t('attendance.ui.no_early_departure_requests')}</p>
                                ) : (
                                    earlyDepartures.data.map((ed) => (
                                        <div key={ed.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm">
                                            <div>
                                                <div className="flex items-center gap-2 font-medium">
                                                    <span>{ed.student?.first_name} {ed.student?.father_full_name}</span>
                                                    <StatusBadge status={ed.status} />
                                                    <span className="font-mono text-xs text-muted-foreground">{ed.expected_exit_time?.slice(0, 5)}</span>
                                                </div>
                                                <p className="text-xs text-muted-foreground">{ed.reason}</p>
                                            </div>
                                            <div className="flex gap-1.5">
                                                {ed.status === 'requested' && (
                                                    <>
                                                        <Button size="sm" onClick={() => router.patch(`/attendance/early-departures/${ed.id}/decide`, { status: 'approved' })}>
                                                            {t('attendance.ui.approve')}
                                                        </Button>
                                                        <Button size="sm" variant="outline" onClick={() => router.patch(`/attendance/early-departures/${ed.id}/decide`, { status: 'rejected' })}>
                                                            {t('attendance.ui.reject')}
                                                        </Button>
                                                    </>
                                                )}
                                                {ed.status === 'approved' && (
                                                    <Button size="sm" onClick={() => setExitDialogReq(ed)}>
                                                        {t('attendance.record_exit')}
                                                    </Button>
                                                )}
                                            </div>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {(inboxFilter === 'all' || inboxFilter === 'handovers') && (
                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">{t('attendance.ui.attendance_register_handovers')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {handovers.data.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">{t('attendance.ui.no_handovers')}</p>
                                ) : (
                                    handovers.data.map((ho) => (
                                        <div key={ho.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm">
                                            <div className="flex items-center gap-2">
                                                <span className="font-medium">
                                                    {ho.session?.school_class ? (isAr ? ho.session.school_class.name_ar : ho.session.school_class.name_en) : ''}
                                                </span>
                                                <StatusBadge status={ho.status} />
                                                <span className="text-xs text-muted-foreground">{ho.sender?.name}</span>
                                            </div>
                                            {ho.status === 'pending' && (
                                                <div className="flex gap-1.5">
                                                    <Button size="sm" onClick={() => router.patch(`/attendance/handovers/${ho.id}/resolve`, { action: 'receive' })}>
                                                        {t('attendance.ui.confirm_receipt')}
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            setReturnHandoverTarget(ho);
                                                            returnHandoverForm.setData({ action: 'return', return_note: '' });
                                                        }}
                                                    >
                                                        {t('attendance.ui.return')}
                                                    </Button>
                                                </div>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {(inboxFilter === 'all' || inboxFilter === 'corrections') && (
                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">{t('attendance.ui.attendance_corrections')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {corrections.data.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">{t('attendance.ui.no_correction_requests')}</p>
                                ) : (
                                    corrections.data.map((cr) => (
                                        <div key={cr.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm">
                                            <div>
                                                <div className="flex items-center gap-2 font-medium">
                                                    <span>{cr.student?.first_name} {cr.student?.father_full_name}</span>
                                                    <StatusBadge status={cr.status} />
                                                </div>
                                                <p className="text-xs text-muted-foreground">{cr.reason}</p>
                                            </div>
                                            {cr.status === 'pending' && (
                                                <div className="flex gap-1.5">
                                                    <Button size="sm" onClick={() => router.patch(`/attendance/corrections/${cr.id}/review`, { status: 'approved' })}>
                                                        {t('attendance.ui.approve')}
                                                    </Button>
                                                    <Button size="sm" variant="outline" onClick={() => router.patch(`/attendance/corrections/${cr.id}/review`, { status: 'rejected', review_note: 'Rejected' })}>
                                                        {t('attendance.ui.reject')}
                                                    </Button>
                                                </div>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}

            {/* TAB 5: 6 P1 REPORTS */}
            {activeTab === 'reports' && (
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap gap-1.5">
                            {([
                                ['daily', t('attendance.ui.daily')],
                                ['monthly', t('attendance.ui.monthly')],
                                ['student_history', t('attendance.ui.student_history')],
                                ['late_repeated', t('attendance.ui.late_repeated_absence')],
                                ['excuses_departures', t('attendance.ui.excuses_early_departures')],
                                ['corrections', t('attendance.ui.corrections_audit')],
                            ] as const).map(([key, label]) => (
                                <Button
                                    key={key}
                                    size="sm"
                                    variant={filters.report_type === key ? 'default' : 'outline'}
                                    onClick={() => navigateParams({ tab: 'reports', report_type: key })}
                                >
                                    {label}
                                </Button>
                            ))}
                        </div>
                        <div className="flex gap-2">
                            <Button size="sm" variant="outline" asChild>
                                <a href={`/attendance/reports/export?date=${date}&branch_id=${filters.branch_id ?? ''}&report_type=${filters.report_type}`}>
                                    <Download className="size-4" />
                                    Excel (.xlsx)
                                </a>
                            </Button>
                            {filters.report_type === 'daily' || filters.report_type === 'student_history' ? (
                                <Button size="sm" variant="outline" asChild>
                                    <a
                                        href={`/attendance/reports/pdf?date=${date}&branch_id=${filters.branch_id ?? ''}&report_type=${filters.report_type}`}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <Printer className="size-4" />
                                        PDF
                                    </a>
                                </Button>
                            ) : (
                                <Button size="sm" variant="outline" onClick={() => window.print()}>
                                    <Printer className="size-4" />
                                    PDF
                                </Button>
                            )}
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-start">#</th>
                                        <th className="px-3 py-2 text-start">{t('attendance.ui.item')}</th>
                                        <th className="px-3 py-2 text-center">{t('attendance.ui.details')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {reportRows.data.length === 0 ? (
                                        <tr>
                                            <td colSpan={3} className="px-3 py-8 text-center text-muted-foreground">
                                                {t('attendance.ui.no_records_for_this_report')}
                                            </td>
                                        </tr>
                                    ) : (
                                        reportRows.data.map((row: any) => (
                                            <tr key={row.id}>
                                                <td className="px-3 py-2 font-mono text-xs">{row.summary_date?.slice(0, 10) ?? row.created_at?.slice(0, 10)}</td>
                                                <td className="px-3 py-2 font-medium">
                                                    {row.school_class
                                                        ? isAr
                                                            ? row.school_class.name_ar
                                                            : row.school_class.name_en
                                                        : row.student
                                                          ? `${row.student.first_name ?? ''} ${row.student.father_full_name ?? ''}`
                                                          : `#${row.id}`}
                                                </td>
                                                <td className="px-3 py-2 text-center text-xs">
                                                    {row.present !== undefined
                                                        ? `${t('attendance.status.present')}: ${row.present} · ${t('attendance.status.absent')}: ${row.absent} · ${t('attendance.status.late')}: ${row.late} · ${t('attendance.status.excused')}: ${row.excused}`
                                                        : row.effective_status ?? row.status}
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

            {/* Close Day Confirmation Dialog */}
            <ConfirmDialog
                open={closeDayConfirmOpen}
                onOpenChange={setCloseDayConfirmOpen}
                title={t('attendance.close_day')}
                description={
                    t('attendance.ui.close_the_attendance_day_for_this_branch_missing')
                }
                onConfirm={() => {
                    if (filters.branch_id) {
                        router.post('/attendance/close-day', { branch_id: filters.branch_id, date }, { onSuccess: () => setCloseDayConfirmOpen(false) });
                    }
                }}
            />

            {/* Request Correction Dialog (Locked Session) */}
            <FormDialog
                open={correctionOpen}
                onOpenChange={setCorrectionOpen}
                title={t('attendance.ui.request_attendance_correction')}
                processing={correctionForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!registerSession) return;
                    correctionForm.post(`/attendance/sessions/${registerSession.id}/corrections`, {
                        onSuccess: () => {
                            correctionForm.reset('reason');
                            setCorrectionOpen(false);
                        },
                    });
                }}
            >
                <FormField label={t('attendance.ui.student')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={correctionForm.data.student_id}
                        onChange={(e) => correctionForm.setData('student_id', e.target.value)}
                    >
                        {registerRoster.map((r) => (
                            <option key={r.student_id} value={r.student_id}>
                                {r.full_name} ({r.student_number})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('attendance.ui.requested_status')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={correctionForm.data.recorded_status}
                        onChange={(e) => correctionForm.setData('recorded_status', e.target.value)}
                    >
                        <option value="present">{t('attendance.status.present')}</option>
                        <option value="absent">{t('attendance.status.absent')}</option>
                        <option value="late">{t('attendance.status.late')}</option>
                    </select>
                </FormField>
                <FormField label={t('attendance.ui.reason_required')} error={correctionForm.errors.reason} required>
                    <Input value={correctionForm.data.reason} onChange={(e) => correctionForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            {/* Staff Submit Excuse Dialog */}
            <FormDialog
                open={submitExcuseOpen}
                onOpenChange={setSubmitExcuseOpen}
                title={t('attendance.submit_excuse')}
                processing={staffExcuseForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    staffExcuseForm.post('/attendance/excuses', {
                        onSuccess: () => {
                            staffExcuseForm.reset('reason');
                            setSubmitExcuseOpen(false);
                        },
                    });
                }}
            >
                <FormField label={t('attendance.ui.absence_late_record')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={staffExcuseForm.data.attendance_record_id}
                        onChange={(e) => staffExcuseForm.setData('attendance_record_id', e.target.value)}
                    >
                        {excusableRecords.map((r: any) => (
                            <option key={r.id} value={r.id}>
                                {r.student?.first_name} {r.student?.father_full_name} — {r.session?.session_date?.slice(0, 10)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('attendance.ui.reason')} error={staffExcuseForm.errors.reason} required>
                    <Input value={staffExcuseForm.data.reason} onChange={(e) => staffExcuseForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            {/* Staff Request Early Departure Dialog */}
            <FormDialog
                open={requestDepOpen}
                onOpenChange={setRequestDepOpen}
                title={t('attendance.request_early_departure')}
                processing={staffDepForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    staffDepForm.post('/attendance/early-departures', {
                        onSuccess: () => {
                            staffDepForm.reset('reason');
                            setRequestDepOpen(false);
                        },
                    });
                }}
            >
                <FormField label={t('attendance.ui.student')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={staffDepForm.data.student_id}
                        onChange={(e) => staffDepForm.setData('student_id', e.target.value)}
                    >
                        {branchStudents.map((st) => (
                            <option key={st.id} value={st.id}>
                                {st.full_name} ({st.student_number})
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('attendance.ui.date')} required>
                        <Input type="date" value={staffDepForm.data.request_date} onChange={(e) => staffDepForm.setData('request_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('attendance.ui.expected_exit_time')} required>
                        <Input type="time" value={staffDepForm.data.expected_exit_time} onChange={(e) => staffDepForm.setData('expected_exit_time', e.target.value)} required />
                    </FormField>
                </div>
                <FormField label={t('attendance.ui.reason')} error={staffDepForm.errors.reason} required>
                    <Input value={staffDepForm.data.reason} onChange={(e) => staffDepForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            {/* Return Handover Dialog */}
            <FormDialog
                open={returnHandoverTarget !== null}
                onOpenChange={(v) => !v && setReturnHandoverTarget(null)}
                title={t('attendance.ui.return_attendance_handover')}
                processing={returnHandoverForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!returnHandoverTarget) return;
                    returnHandoverForm.patch(`/attendance/handovers/${returnHandoverTarget.id}/resolve`, {
                        onSuccess: () => {
                            returnHandoverForm.reset('return_note');
                            setReturnHandoverTarget(null);
                        },
                    });
                }}
            >
                <FormField label={t('attendance.ui.return_note_required')} error={returnHandoverForm.errors.return_note} required>
                    <Input value={returnHandoverForm.data.return_note} onChange={(e) => returnHandoverForm.setData('return_note', e.target.value)} required />
                </FormField>
            </FormDialog>

            {/* Reopen Locked Session Dialog */}
            <FormDialog
                open={reopenOpen}
                onOpenChange={setReopenOpen}
                title={t('attendance.ui.reopen_locked_attendance_session')}
                onSubmit={submitReopen}
                processing={reopenForm.processing}
            >
                <FormField label={t('attendance.ui.reason_for_reopening_required')} error={reopenForm.errors.reason} required>
                    <Input value={reopenForm.data.reason} onChange={(e) => reopenForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            {/* Start Floor Supervision Dialog */}
            <FormDialog
                open={supervisionOpen}
                onOpenChange={setSupervisionOpen}
                title={t('attendance.start_supervision')}
                onSubmit={submitSupervision}
                processing={supervisionForm.processing}
            >
                <FormField label={t('attendance.ui.class')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={supervisionForm.data.school_class_id}
                        onChange={(e) => supervisionForm.setData('school_class_id', e.target.value)}
                    >
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {isAr ? c.name_ar : c.name_en}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('attendance.ui.reason')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={supervisionForm.data.reason}
                        onChange={(e) => supervisionForm.setData('reason', e.target.value)}
                    >
                        <option value="teacher_absent">{t('attendance.ui.teacher_absent')}</option>
                        <option value="teacher_late">{t('attendance.ui.teacher_late')}</option>
                        <option value="no_teacher_assigned">{t('attendance.ui.no_teacher_assigned')}</option>
                        <option value="other">{t('attendance.ui.other')}</option>
                    </select>
                </FormField>
                <FormField label={t('attendance.ui.notes')}>
                    <Input value={supervisionForm.data.reason_note} onChange={(e) => supervisionForm.setData('reason_note', e.target.value)} />
                </FormField>
            </FormDialog>

            {/* Record Physical Exit Dialog (Step 3 of Early Departure) */}
            <FormDialog
                open={exitDialogReq !== null}
                onOpenChange={(v) => !v && setExitDialogReq(null)}
                title={t('attendance.record_exit')}
                onSubmit={submitExit}
                processing={exitForm.processing}
            >
                <FormField label={t('attendance.ui.receiver_full_name')} error={exitForm.errors.receiver_name} required>
                    <Input value={exitForm.data.receiver_name} onChange={(e) => exitForm.setData('receiver_name', e.target.value)} required />
                </FormField>
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={exitForm.data.id_verified} onChange={(e) => exitForm.setData('id_verified', e.target.checked)} />
                    {t('attendance.ui.receiver_id_verified')}
                </label>
                <FormField label={t('attendance.ui.override_reason_only_if_not_pre_authorized')}>
                    <Input value={exitForm.data.override_reason} onChange={(e) => exitForm.setData('override_reason', e.target.value)} />
                </FormField>
            </FormDialog>

            {/* Review Excuse Dialog */}
            <FormDialog
                open={reviewExcuseTarget !== null}
                onOpenChange={(v) => !v && setReviewExcuseTarget(null)}
                title={t('attendance.ui.review_attendance_excuse')}
                onSubmit={submitExcuseReview}
                processing={excuseReviewForm.processing}
            >
                <FormField label={t('attendance.ui.decision')} required>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                        value={excuseReviewForm.data.status}
                        onChange={(e) => excuseReviewForm.setData('status', e.target.value)}
                    >
                        <option value="approved">{t('attendance.ui.approve_excuse')}</option>
                        <option value="rejected">{t('attendance.ui.reject_excuse')}</option>
                    </select>
                </FormField>
                <FormField
                    label={t('attendance.ui.review_note_required_on_rejection')}
                    error={excuseReviewForm.errors.review_note}
                    required={excuseReviewForm.data.status === 'rejected'}
                >
                    <Input value={excuseReviewForm.data.review_note} onChange={(e) => excuseReviewForm.setData('review_note', e.target.value)} />
                </FormField>
            </FormDialog>
        </>
    );
}
