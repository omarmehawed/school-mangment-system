import { CalendarClock, CheckCircle2, Clock, MapPin, Radio } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';

export type ExamTimetableItem = {
    id: number;
    academic_year_id: number;
    academic_term_id: number | null;
    branch_id: number;
    grade_level_id: number;
    subject_id: number;
    exam_date: string;
    start_time: string;
    end_time: string;
    start_at: string;
    end_at: string;
    room_or_committee: string | null;
    notes: string | null;
    status: string;
    subject_name_en: string;
    subject_name_ar: string;
    grade_name_en: string;
    grade_name_ar: string;
    branch_name_en: string;
    branch_name_ar: string;
    term_name_en: string | null;
    term_name_ar: string | null;
    year_name_en: string;
    year_name_ar: string;
    child_id?: number;
    child_name_en?: string;
    child_name_ar?: string;
};

type Props = {
    entries: ExamTimetableItem[];
    serverTime?: string;
    compact?: boolean;
    showGrade?: boolean;
    showChild?: boolean;
};

function splitDuration(ms: number) {
    const safe = Math.max(0, Math.floor(ms / 1000));
    const days = Math.floor(safe / 86400);
    const hours = Math.floor((safe % 86400) / 3600);
    const minutes = Math.floor((safe % 3600) / 60);
    const seconds = safe % 60;
    return { days, hours, minutes, seconds };
}

/**
 * Live ticking Exam Countdown Banner with:
 * - Server-clock offset compensation using ISO-8601 start_at / end_at
 * - "In Progress" state between start_at and end_at
 * - Automatic chronological rollover once end_at passes (no reload needed)
 * - Simultaneous exam grouping (e.g. Teacher teaching multiple grades at the same slot)
 */
export function ExamCountdownBanner({
    entries,
    serverTime,
    compact = false,
    showGrade = false,
    showChild = false,
}: Props) {
    const { locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    // Compensate for client clock drift relative to server timezone-aware ISO timestamp
    const [clockOffsetMs] = useState<number>(() => {
        if (!serverTime) return 0;
        const parsed = Date.parse(serverTime);
        return Number.isNaN(parsed) ? 0 : parsed - Date.now();
    });

    const [nowMs, setNowMs] = useState<number>(() => Date.now() + clockOffsetMs);

    useEffect(() => {
        const timer = window.setInterval(() => {
            setNowMs(Date.now() + clockOffsetMs);
        }, 1000);
        return () => window.clearInterval(timer);
    }, [clockOffsetMs]);

    const sorted = useMemo(
        () =>
            [...entries]
                .filter((e) => e.status === 'published' && e.start_at && e.end_at)
                .sort((a, b) => Date.parse(a.start_at) - Date.parse(b.start_at)),
        [entries],
    );

    // Find active ("in progress") or next upcoming exam; auto-rollover once end_at passes
    const activeState = useMemo(() => {
        if (sorted.length === 0) return null;

        const inProgress = sorted.filter((e) => {
            const s = Date.parse(e.start_at);
            const end = Date.parse(e.end_at);
            return nowMs >= s && nowMs < end;
        });

        if (inProgress.length > 0) {
            const firstEnd = Math.min(...inProgress.map((e) => Date.parse(e.end_at)));
            return { mode: 'in_progress' as const, items: inProgress, targetMs: firstEnd };
        }

        const upcoming = sorted.filter((e) => Date.parse(e.start_at) > nowMs);
        if (upcoming.length > 0) {
            const nextStart = Date.parse(upcoming[0].start_at);
            // Group simultaneous exams sharing the exact same start_at
            const simultaneous = upcoming.filter((e) => Date.parse(e.start_at) === nextStart);
            return { mode: 'upcoming' as const, items: simultaneous, targetMs: nextStart };
        }

        return { mode: 'completed' as const, items: [], targetMs: nowMs };
    }, [sorted, nowMs]);

    if (!activeState) {
        return null;
    }

    if (activeState.mode === 'completed') {
        return (
            <Card className="border-emerald-200 bg-emerald-50/60">
                <CardContent className="flex items-center gap-3 py-4">
                    <CheckCircle2 className="h-5 w-5 shrink-0 text-emerald-600" />
                    <div className="text-sm font-medium text-emerald-900">
                        {isAr ? 'تم الانتهاء من جميع الامتحانات المجدولة.' : 'All scheduled exams have concluded.'}
                    </div>
                </CardContent>
            </Card>
        );
    }

    const { days, hours, minutes, seconds } = splitDuration(activeState.targetMs - nowMs);
    const primary = activeState.items[0];
    const isLive = activeState.mode === 'in_progress';

    const pad = (n: number) => String(n).padStart(2, '0');
    const units = [
        { val: days, label: isAr ? 'يوم' : 'Days' },
        { val: hours, label: isAr ? 'ساعة' : 'Hours' },
        { val: minutes, label: isAr ? 'دقيقة' : 'Mins' },
        { val: seconds, label: isAr ? 'ثانية' : 'Secs' },
    ];

    return (
        <Card
            className={`overflow-hidden border ${
                isLive
                    ? 'border-amber-300 bg-gradient-to-r from-amber-50 via-amber-50/70 to-white'
                    : 'border-primary/25 bg-gradient-to-r from-primary/10 via-primary/5 to-white'
            }`}
            data-test="exam-countdown-banner"
        >
            <CardContent className={compact ? 'p-4' : 'p-5 md:p-6'}>
                <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div className="space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            {isLive ? (
                                <Badge className="gap-1.5 bg-amber-600 text-white hover:bg-amber-600">
                                    <Radio className="h-3.5 w-3.5 animate-pulse" />
                                    {isAr ? 'الامتحان جارٍ الآن' : 'Exam In Progress'}
                                </Badge>
                            ) : (
                                <Badge className="gap-1.5 bg-primary text-primary-foreground">
                                    <CalendarClock className="h-3.5 w-3.5" />
                                    {isAr ? 'الامتحان القادم' : 'Next Upcoming Exam'}
                                </Badge>
                            )}
                            <span className="text-xs font-medium text-muted-foreground" dir="ltr">
                                {primary.exam_date} · {primary.start_time} – {primary.end_time}
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <h2 className={compact ? 'text-lg font-bold' : 'text-xl font-bold text-foreground'}>
                                {Array.from(
                                    new Set(
                                        activeState.items.map((i) =>
                                            isAr ? i.subject_name_ar || i.subject_name_en : i.subject_name_en,
                                        ),
                                    ),
                                ).join(' / ')}
                            </h2>

                            {showGrade &&
                                activeState.items.map((item) => (
                                    <Badge key={`g-${item.id}`} variant="outline" className="bg-white text-xs">
                                        {isAr ? item.grade_name_ar || item.grade_name_en : item.grade_name_en}
                                    </Badge>
                                ))}

                            {showChild &&
                                activeState.items.map((item) =>
                                    item.child_name_en ? (
                                        <Badge key={`c-${item.id}-${item.child_id}`} variant="secondary" className="text-xs">
                                            {isAr ? item.child_name_ar || item.child_name_en : item.child_name_en}
                                        </Badge>
                                    ) : null,
                                )}
                        </div>

                        {primary.room_or_committee && (
                            <p className="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                                <MapPin className="h-3.5 w-3.5" />
                                {primary.room_or_committee}
                            </p>
                        )}
                    </div>

                    {/* Ticking Countdown Tiles */}
                    <div className="flex flex-col items-start gap-1.5 lg:items-end">
                        <span className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground">
                            <Clock className="h-3.5 w-3.5" />
                            {isLive
                                ? isAr
                                    ? 'الوقت المتبقي للانتهاء'
                                    : 'Time Remaining Until End'
                                : isAr
                                  ? 'الوقت المتبقي للبدء'
                                  : 'Starts In'}
                        </span>
                        <div className="flex items-center gap-2" dir="ltr">
                            {units.map((u) => (
                                <div
                                    key={u.label}
                                    className="flex min-w-[58px] flex-col items-center rounded-xl border border-border/80 bg-white px-2.5 py-2 shadow-xs"
                                >
                                    <span className="font-mono text-xl font-bold leading-none text-foreground">
                                        {isAr ? formatNumber(u.val) : pad(u.val)}
                                    </span>
                                    <span className="mt-1 text-[10px] font-medium uppercase text-muted-foreground">
                                        {u.label}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}
