import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    Info,
    Laptop,
    Play,
    RefreshCw,
    RotateCcw,
    ShieldAlert,
    Wifi,
    WifiOff,
} from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ReadinessExam = {
    id: number;
    code: string;
    title: string;
    subject_name_en: string;
    subject_name_ar: string;
    grade_level_name_en: string;
    grade_level_name_ar: string;
    duration_minutes: number;
    extra_time_minutes: number;
    effective_duration_minutes: number;
    max_score: number;
    pass_mark: number;
    attempts_allowed: number;
    scoring_rule: string;
    window_start_at: string | null;
    window_end_at: string | null;
    instructions: string | null;
    shuffle_questions?: boolean;
    shuffle_options?: boolean;
    fullscreen_required?: boolean;
    copy_paste_restricted?: boolean;
    warnings_enabled?: boolean;
    max_warnings?: number;
    warning_action?: string;
    status: string;
};

type EligibilityInfo = {
    eligible: boolean;
    reason: string | null;
    attempts_used: number;
    attempts_remaining: number;
    active_attempt_id: number | null;
    has_approved_paper: boolean;
};

type AccommodationInfo = {
    extra_time_multiplier: number | null;
    extra_time_minutes: number | null;
    computed_extra_minutes: number;
    reason: string | null;
};

type Props = {
    exam: ReadinessExam;
    eligibility: EligibilityInfo;
    accommodation: AccommodationInfo | null;
    settings: {
        autosave_grace_seconds: number;
        offline_sync_grace_seconds?: number;
        focus_loss_logging_enabled: boolean;
    };
    server_time: string;
};

type PingState = {
    status: 'idle' | 'checking' | 'passed' | 'failed';
    latencyMs: number | null;
};

export default function OnlineExamReadinessPage({ exam, eligibility, accommodation, settings }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('examinations.online.title'), href: '/examinations/online' },
        { title: exam.title, href: `/examinations/online/${exam.id}/readiness` },
    ]);

    const [ping, setPing] = useState<PingState>({ status: 'idle', latencyMs: null });
    const [consent, setConsent] = useState(false);
    const [starting, setStarting] = useState(false);
    const [browserChecks, setBrowserChecks] = useState({
        js: true,
        cookies: true,
        viewport: true,
    });

    const runConnectionCheck = useCallback(async () => {
        setPing({ status: 'checking', latencyMs: null });
        const started = performance.now();
        try {
            const res = await fetch('/examinations/online/ping', {
                method: 'GET',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            const elapsed = Math.max(1, Math.round(performance.now() - started));
            if (res.ok) {
                const payload = (await res.json()) as { ok?: boolean };
                if (payload.ok) {
                    setPing({ status: 'passed', latencyMs: elapsed });
                    return;
                }
            }
            setPing({ status: 'failed', latencyMs: null });
        } catch {
            setPing({ status: 'failed', latencyMs: null });
        }
    }, []);

    useEffect(() => {
        setBrowserChecks({
            js: true,
            cookies: typeof navigator !== 'undefined' ? navigator.cookieEnabled : true,
            viewport: typeof window !== 'undefined' ? window.innerWidth >= 320 : true,
        });
        void runConnectionCheck();
    }, [runConnectionCheck]);

    const handleStart = (e: FormEvent) => {
        e.preventDefault();
        if (starting) {
            return;
        }
        if (eligibility.active_attempt_id !== null) {
            setStarting(true);
            router.visit(`/examinations/online/attempts/${eligibility.active_attempt_id}`, {
                onFinish: () => setStarting(false),
            });
            return;
        }
        if (!eligibility.eligible || !consent) {
            return;
        }
        setStarting(true);
        router.post(
            `/examinations/online/${exam.id}/start`,
            {},
            {
                onFinish: () => setStarting(false),
            },
        );
    };

    const subjectLabel = isAr ? exam.subject_name_ar || exam.subject_name_en : exam.subject_name_en;
    const gradeLabel = isAr ? exam.grade_level_name_ar || exam.grade_level_name_en : exam.grade_level_name_en;
    const canProceed =
        eligibility.active_attempt_id !== null || (eligibility.eligible && eligibility.has_approved_paper && consent);

    return (
        <div className="space-y-6">
            <Head title={`${t('examinations.readiness.title')} — ${exam.title}`} />

            <PageHeader
                title={t('examinations.readiness.title')}
                description={`${exam.title} (${exam.code}) · ${subjectLabel}${gradeLabel ? ` · ${gradeLabel}` : ''}`}
                actions={
                    <Button variant="outline" size="sm" asChild>
                        <Link href="/examinations/online">
                            <ArrowLeft className="me-1.5 h-4 w-4" />
                            {t('examinations.readiness.back_to_list')}
                        </Link>
                    </Button>
                }
            />

            {!eligibility.eligible && eligibility.active_attempt_id === null && (
                <div className="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
                    <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0" />
                    <div>
                        <div className="font-semibold">{t('examinations.readiness.not_eligible')}</div>
                        {eligibility.reason && <div className="mt-1 text-xs opacity-90">{eligibility.reason}</div>}
                    </div>
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                {/* System & Connection Readiness */}
                <div className="space-y-4">
                    <Card>
                        <CardHeader className="pb-3">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    {ping.status === 'failed' ? (
                                        <WifiOff className="h-5 w-5 text-rose-600" />
                                    ) : (
                                        <Wifi className="h-5 w-5 text-primary" />
                                    )}
                                    <CardTitle className="text-base">{t('examinations.readiness.connection_check')}</CardTitle>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={ping.status === 'checking'}
                                    onClick={() => void runConnectionCheck()}
                                >
                                    <RefreshCw
                                        className={`me-1.5 h-3.5 w-3.5 ${ping.status === 'checking' ? 'animate-spin' : ''}`}
                                    />
                                    {ping.status === 'checking'
                                        ? t('examinations.readiness.checking')
                                        : t('examinations.readiness.run_check')}
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-muted/40 p-3 text-sm">
                                <div className="flex items-center gap-2">
                                    {ping.status === 'passed' && (
                                        <Badge className="bg-emerald-600 text-white hover:bg-emerald-600">
                                            <CheckCircle2 className="me-1 h-3.5 w-3.5" />
                                            {t('examinations.readiness.connection_passed')}
                                        </Badge>
                                    )}
                                    {ping.status === 'failed' && (
                                        <Badge variant="destructive">{t('examinations.readiness.connection_failed')}</Badge>
                                    )}
                                    {(ping.status === 'idle' || ping.status === 'checking') && (
                                        <Badge variant="secondary">{t('examinations.readiness.checking')}</Badge>
                                    )}
                                </div>
                                {ping.latencyMs !== null && (
                                    <span className="text-xs font-medium text-muted-foreground">
                                        {t('examinations.readiness.latency_ms')}: {formatNumber(ping.latencyMs)} ms
                                    </span>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-3">
                            <div className="flex items-center gap-2">
                                <Laptop className="h-5 w-5 text-primary" />
                                <CardTitle className="text-base">{t('examinations.readiness.browser_check')}</CardTitle>
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {[
                                { key: 'js', label: t('examinations.readiness.check_js'), ok: browserChecks.js },
                                { key: 'cookies', label: t('examinations.readiness.check_cookies'), ok: browserChecks.cookies },
                                { key: 'viewport', label: t('examinations.readiness.check_viewport'), ok: browserChecks.viewport },
                            ].map((item) => (
                                <div
                                    key={item.key}
                                    className="flex items-center justify-between rounded-md border px-3 py-2 text-xs"
                                >
                                    <span>{item.label}</span>
                                    <Badge
                                        variant={item.ok ? 'secondary' : 'destructive'}
                                        className={
                                            item.ok
                                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : undefined
                                        }
                                    >
                                        {item.ok ? t('examinations.readiness.pass') : t('examinations.readiness.warn')}
                                    </Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    {(accommodation !== null || exam.extra_time_minutes > 0) && (
                        <Card className="border-amber-200 bg-amber-50/50 dark:border-amber-900 dark:bg-amber-950/20">
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center gap-2 text-base text-amber-900 dark:text-amber-200">
                                    <Clock className="h-4 w-4" />
                                    {t('examinations.readiness.accommodation_title')}
                                </CardTitle>
                                <CardDescription className="text-xs text-amber-800/90 dark:text-amber-300/90">
                                    {t('examinations.readiness.accommodation_summary')}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-1 text-xs text-amber-900 dark:text-amber-200">
                                <div className="font-semibold">
                                    +{formatNumber(accommodation?.computed_extra_minutes ?? exam.extra_time_minutes)}{' '}
                                    {t('examinations.online.minutes_unit')} ({t('examinations.online.duration')}:{' '}
                                    {formatNumber(exam.effective_duration_minutes)} {t('examinations.online.minutes_unit')})
                                </div>
                                {accommodation?.reason && <div className="opacity-90">{accommodation.reason}</div>}
                            </CardContent>
                        </Card>
                    )}
                </div>

                {/* Exam Rules, Instructions & Start Form */}
                <Card className="flex flex-col justify-between">
                    <div>
                        <CardHeader>
                            <CardTitle className="text-base">{t('examinations.readiness.exam_details')}</CardTitle>
                            <CardDescription className="text-xs">{t('examinations.readiness.subtitle')}</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 text-sm">
                            <div className="grid grid-cols-2 gap-3 rounded-lg bg-muted/40 p-3 text-xs sm:grid-cols-3">
                                <div>
                                    <div className="text-muted-foreground">{t('examinations.online.duration')}</div>
                                    <div className="font-semibold">
                                        {formatNumber(exam.effective_duration_minutes)} {t('examinations.online.minutes_unit')}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-muted-foreground">{t('examinations.online.attempts_remaining')}</div>
                                    <div className="font-semibold">
                                        {formatNumber(eligibility.attempts_remaining)} / {formatNumber(exam.attempts_allowed)}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-muted-foreground">{t('examinations.online.max_score')}</div>
                                    <div className="font-semibold">
                                        {formatNumber(exam.max_score)} ({t('examinations.online.pass_mark')}:{' '}
                                        {formatNumber(exam.pass_mark)})
                                    </div>
                                </div>
                            </div>

                            {exam.instructions && (
                                <div className="space-y-1 rounded-md border p-3">
                                    <div className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                        {t('examinations.readiness.instructions')}
                                    </div>
                                    <p className="whitespace-pre-wrap text-sm">{exam.instructions}</p>
                                </div>
                            )}

                            <ul className="space-y-2 text-xs text-muted-foreground">
                                <li className="flex items-start gap-2">
                                    <Info className="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" />
                                    <span>{t('examinations.readiness.default_rules_1')}</span>
                                </li>
                                <li className="flex items-start gap-2">
                                    <Info className="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" />
                                    <span>{t('examinations.readiness.default_rules_2')}</span>
                                </li>
                                <li className="flex items-start gap-2">
                                    <Info className="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" />
                                    <span>{t('examinations.readiness.default_rules_3')}</span>
                                </li>
                                {settings.focus_loss_logging_enabled && (
                                    <li className="flex items-start gap-2 rounded-md bg-muted/50 p-2 text-foreground">
                                        <Info className="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-600" />
                                        <span>{t('examinations.readiness.focus_logging_notice')}</span>
                                    </li>
                                )}
                            </ul>

                            {/* Honest, Accurate Monitoring & Offline Disclosure */}
                            {(exam.fullscreen_required ||
                                exam.copy_paste_restricted ||
                                exam.warnings_enabled) && (
                                <div className="space-y-2 rounded-lg border border-amber-200 bg-amber-50/70 p-3 text-xs text-amber-950">
                                    <div className="flex items-center gap-1.5 font-semibold">
                                        <ShieldAlert className="h-4 w-4 shrink-0 text-amber-700" />
                                        <span>{t('examinations.monitoring.disclosure_title')}</span>
                                    </div>
                                    <p className="text-amber-900/90">
                                        {t('examinations.monitoring.disclosure_body')}
                                    </p>
                                    <ul className="list-disc space-y-1 ps-4 text-amber-900/90">
                                        {exam.fullscreen_required && (
                                            <li>{t('examinations.monitoring.rule_fullscreen')}</li>
                                        )}
                                        {exam.copy_paste_restricted && (
                                            <li>{t('examinations.monitoring.rule_copy_paste')}</li>
                                        )}
                                        {exam.warnings_enabled && (
                                            <li>
                                                {t('examinations.monitoring.rule_warnings', {
                                                    max: formatNumber(exam.max_warnings ?? 3),
                                                    action:
                                                        exam.warning_action === 'auto_submit'
                                                            ? t('examinations.monitoring.action_auto_submit')
                                                            : t('examinations.monitoring.action_flag_only'),
                                                })}
                                            </li>
                                        )}
                                        <li className="font-medium text-emerald-900">
                                            {t('examinations.monitoring.network_never_cheating')}
                                        </li>
                                    </ul>
                                </div>
                            )}

                            <div className="rounded-md border border-sky-200 bg-sky-50/60 p-2.5 text-xs text-sky-900">
                                {t('examinations.monitoring.offline_persistence_notice')}
                            </div>
                        </CardContent>
                    </div>

                    <CardContent className="border-t pt-4">
                        <form onSubmit={handleStart} className="space-y-4">
                            {eligibility.active_attempt_id === null && (
                                <label className="flex cursor-pointer items-start gap-2.5 text-sm">
                                    <Checkbox
                                        checked={consent}
                                        onCheckedChange={(checked) => setConsent(checked === true)}
                                        className="mt-0.5"
                                    />
                                    <span className="leading-snug">{t('examinations.readiness.consent_label')}</span>
                                </label>
                            )}

                            <Button type="submit" className="w-full" size="lg" disabled={!canProceed || starting}>
                                {eligibility.active_attempt_id !== null ? (
                                    <>
                                        <RotateCcw className="me-2 h-4 w-4" />
                                        {starting
                                            ? t('examinations.readiness.starting')
                                            : t('examinations.readiness.resume_now')}
                                    </>
                                ) : (
                                    <>
                                        <Play className="me-2 h-4 w-4" />
                                        {starting
                                            ? t('examinations.readiness.starting')
                                            : t('examinations.readiness.start_now')}
                                    </>
                                )}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
