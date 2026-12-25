import { useLocale } from '@/lib/i18n';

export type CalendarRecord = {
    id: number;
    recorded_status: string;
    effective_status: string;
    arrival_time: string | null;
    delay_minutes: number | null;
    note: string | null;
    session?: { session_date: string } | null;
};

const STATUS_COLORS: Record<string, string> = {
    present: 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
    absent: 'bg-rose-100 text-rose-900 border-rose-300 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800',
    late: 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
    excused: 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
    left_early: 'bg-violet-100 text-violet-900 border-violet-300 dark:bg-violet-950/60 dark:text-violet-200 dark:border-violet-800',
};

export function AttendanceCalendarGrid({
    month,
    records,
    leftEarlyDates,
}: {
    month: string; // YYYY-MM
    records: CalendarRecord[];
    leftEarlyDates: string[];
}) {
    const { t } = useLocale();
    const [yearStr, monthStr] = month.split('-');
    const year = Number(yearStr);
    const monthIndex = Number(monthStr) - 1;

    const firstDay = new Date(year, monthIndex, 1);
    const daysInMonth = new Date(year, monthIndex + 1, 0).getDate();
    const startWeekday = firstDay.getDay();

    const byDate = new Map<string, CalendarRecord>();
    for (const r of records) {
        const d = r.session?.session_date?.slice(0, 10);
        if (d) byDate.set(d, r);
    }
    const leftEarlySet = new Set(leftEarlyDates);

    const cells: Array<{ day: number | null; dateStr?: string }> = [];
    for (let i = 0; i < startWeekday; i++) cells.push({ day: null });
    for (let d = 1; d <= daysInMonth; d++) {
        const ds = `${yearStr}-${monthStr}-${String(d).padStart(2, '0')}`;
        cells.push({ day: d, dateStr: ds });
    }

    return (
        <div className="space-y-3">
            {/* Legend */}
            <div className="flex flex-wrap gap-2 text-xs">
                {(['present', 'absent', 'late', 'excused', 'left_early'] as const).map((k) => (
                    <span key={k} className={`inline-flex items-center rounded-md border px-2 py-0.5 font-medium ${STATUS_COLORS[k]}`}>
                        {t(`attendance.status.${k}` as 'attendance.status.present')}
                    </span>
                ))}
            </div>

            <div className="grid grid-cols-7 gap-1.5 text-center text-xs">
                {[0, 1, 2, 3, 4, 5, 6].map((dow) => (
                    <div key={dow} className="py-1 font-semibold text-muted-foreground">
                        {t(`tt.days.${dow}` as 'tt.days.0')}
                    </div>
                ))}
                {cells.map((cell, idx) => {
                    if (cell.day === null || !cell.dateStr) {
                        return <div key={`empty-${idx}`} className="h-12 rounded-lg bg-muted/20" />;
                    }
                    const rec = byDate.get(cell.dateStr);
                    const isLeftEarly = leftEarlySet.has(cell.dateStr);
                    const statusKey = isLeftEarly ? 'left_early' : rec?.effective_status;
                    const colorCls = statusKey ? STATUS_COLORS[statusKey] : 'bg-background text-muted-foreground border-border';
                    const tooltip = statusKey
                        ? `${cell.dateStr}: ${t(`attendance.status.${statusKey}` as 'attendance.status.present')}${rec?.delay_minutes ? ` (+${rec.delay_minutes}m)` : ''}`
                        : cell.dateStr;

                    return (
                        <div
                            key={cell.dateStr}
                            title={tooltip}
                            className={`flex h-12 flex-col items-center justify-center rounded-lg border text-xs transition ${colorCls}`}
                        >
                            <span className="font-bold">{cell.day}</span>
                            {statusKey && (
                                <span className="truncate px-1 text-[10px]">
                                    {t(`attendance.status.${statusKey}` as 'attendance.status.present')}
                                </span>
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
