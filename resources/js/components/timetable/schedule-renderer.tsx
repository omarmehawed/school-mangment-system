import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { useLocale } from '@/lib/i18n';
import { deliveryModeLabel } from '@/lib/timetable-labels';

export type SchedulePeriod = {
    id: number;
    period_number: number;
    period_name_en: string;
    period_name_ar: string;
    day_of_week: number | null;
    start_time: string;
    end_time: string;
    period_type: string;
};

export type MergedBlock = {
    id: number;
    start_period_id: number;
    start_period_index: number;
    span: number;
    period_ids: number[];
    period_numbers: number[];
    start_time: string;
    end_time: string;
    school_class_id: number;
    class_name_en: string;
    class_name_ar: string;
    grade_name_en: string;
    grade_name_ar: string;
    subject_name_en: string;
    subject_name_ar: string;
    subject_color: string;
    classroom_name: string;
    entry_type: string;
    delivery_mode: string;
    teachers: { teacher_profile_id: number; name_en: string; name_ar: string }[];
};

export type ScheduleProjection = {
    working_days: number[];
    periods: SchedulePeriod[];
    merged_by_day: Record<number, MergedBlock[]>;
    total_sessions: number;
};

export function ScheduleRenderer({
    schedule,
    perspective,
    todayDayOfWeek,
}: {
    schedule: ScheduleProjection;
    perspective: 'student' | 'teacher' | 'classroom';
    todayDayOfWeek?: number;
}) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const today = todayDayOfWeek ?? new Date().getDay();
    const defaultMobileDay = schedule.working_days.includes(today) ? today : (schedule.working_days[0] ?? 0);
    const [mobileDay, setMobileDay] = useState<number>(defaultMobileDay);

    const teachingAndAllPeriods = schedule.periods;

    return (
        <div className="timetable-print-root space-y-4">
            {/* Desktop Horizontal Matrix (Days as rows, Periods as columns, visually merged consecutive spans) */}
            <div className="hidden overflow-x-auto rounded-xl border bg-background md:block">
                <table data-no-mobile-cards="true" className="w-full border-collapse text-sm">
                    <thead>
                        <tr className="border-b bg-muted/40 text-xs text-muted-foreground">
                            <th className="min-w-[120px] border-e px-3 py-2.5 text-start font-semibold">
                                {isAr ? 'اليوم' : 'Day'}
                            </th>
                            {teachingAndAllPeriods.map((p) => (
                                <th key={p.id} className="min-w-[130px] border-e px-2.5 py-2 text-center last:border-e-0">
                                    <div className="font-bold text-foreground">
                                        {p.period_type === 'teaching' ? p.period_number : isAr ? p.period_name_ar : p.period_name_en}
                                    </div>
                                    <div className="font-mono text-[11px] text-muted-foreground">{p.start_time}</div>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {schedule.working_days.map((day) => {
                            const isToday = day === today;
                            const blocks = schedule.merged_by_day[day] ?? [];
                            const blockByStartPeriod = new Map<number, MergedBlock>();
                            const coveredPeriods = new Set<number>();

                            for (const b of blocks) {
                                blockByStartPeriod.set(b.start_period_id, b);
                                for (let k = 1; k < b.period_ids.length; k++) {
                                    coveredPeriods.add(b.period_ids[k]);
                                }
                            }

                            return (
                                <tr key={day} className={isToday ? 'bg-primary/[0.04]' : ''}>
                                    <td
                                        className={`border-e px-3 py-3 font-semibold ${
                                            isToday ? 'border-s-4 border-s-primary text-primary' : ''
                                        }`}
                                    >
                                        <div className="flex items-center gap-1.5">
                                            <span>{t(`tt.days.${day}` as 'tt.days.0')}</span>
                                            {isToday && (
                                                <Badge variant="default" className="px-1.5 py-0 text-[10px]">
                                                    {t('tt.today')}
                                                </Badge>
                                            )}
                                        </div>
                                    </td>
                                    {teachingAndAllPeriods.map((p) => {
                                        if (coveredPeriods.has(p.id)) {
                                            return null;
                                        }
                                        if (p.period_type !== 'teaching') {
                                            return (
                                                <td key={p.id} className="border-e bg-muted/25 p-2 text-center text-[11px] text-muted-foreground last:border-e-0">
                                                    {isAr ? p.period_name_ar : p.period_name_en}
                                                </td>
                                            );
                                        }
                                        const block = blockByStartPeriod.get(p.id);
                                        if (!block) {
                                            return <td key={p.id} className="border-e p-2 last:border-e-0" />;
                                        }

                                        const color = block.subject_color || '#0f766e';
                                        return (
                                            <td
                                                key={p.id}
                                                colSpan={block.span}
                                                className="border-e p-1.5 align-top last:border-e-0"
                                            >
                                                <div
                                                    className="h-full rounded-xl border p-2.5 text-start"
                                                    style={{
                                                        backgroundColor: `${color}12`,
                                                        borderColor: `${color}45`,
                                                    }}
                                                >
                                                    <div className="flex items-center justify-between gap-1">
                                                        <span
                                                            className="rounded px-1.5 py-0.5 text-[10px] font-semibold text-white"
                                                            style={{ backgroundColor: color }}
                                                        >
                                                            {block.span > 1
                                                                ? isAr
                                                                    ? `حصص ${block.period_numbers.join('–')}`
                                                                    : `P${block.period_numbers.join('–')}`
                                                                : deliveryModeLabel(block.delivery_mode, isAr)}
                                                        </span>
                                                        <span className="font-mono text-[10px] text-muted-foreground">
                                                            {block.start_time}–{block.end_time}
                                                        </span>
                                                    </div>
                                                    <div className="mt-1.5 text-xs font-bold leading-snug">
                                                        {isAr ? block.subject_name_ar : block.subject_name_en}
                                                    </div>
                                                    {perspective === 'teacher' && (
                                                        <div className="mt-0.5 text-[11px] font-medium text-foreground/80">
                                                            {isAr
                                                                ? `${block.grade_name_ar} — ${block.class_name_ar}`
                                                                : `${block.grade_name_en} — ${block.class_name_en}`}
                                                        </div>
                                                    )}
                                                    {perspective === 'classroom' && (
                                                        <div className="mt-0.5 text-[11px] font-medium text-foreground/80">
                                                            {isAr ? block.class_name_ar : block.class_name_en}
                                                        </div>
                                                    )}
                                                    {block.classroom_name && perspective !== 'classroom' && (
                                                        <div className="mt-0.5 text-[11px] text-muted-foreground">{block.classroom_name}</div>
                                                    )}
                                                    {perspective !== 'teacher' && block.teachers.length > 0 && (
                                                        <div className="mt-0.5 truncate text-[11px] text-muted-foreground">
                                                            {block.teachers.map((tp) => (isAr ? tp.name_ar : tp.name_en)).join(', ')}
                                                        </div>
                                                    )}
                                                </div>
                                            </td>
                                        );
                                    })}
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            {/* Mobile-First Day-Grouped Session Cards (Auto-focused on Today with merged consecutive blocks) */}
            <div className="space-y-3 md:hidden">
                <div className="flex gap-1.5 overflow-x-auto pb-1">
                    {schedule.working_days.map((day) => {
                        const isToday = day === today;
                        const active = mobileDay === day;
                        return (
                            <button
                                key={day}
                                type="button"
                                onClick={() => setMobileDay(day)}
                                className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition ${
                                    active
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : isToday
                                          ? 'border-primary/60 bg-primary/10 text-primary'
                                          : 'bg-background text-muted-foreground'
                                }`}
                            >
                                <span>{t(`tt.days.${day}` as 'tt.days.0')}</span>
                                {isToday && (
                                    <span className="rounded-full bg-background/20 px-1.5 py-0.5 text-[10px]">
                                        {t('tt.today')}
                                    </span>
                                )}
                            </button>
                        );
                    })}
                </div>

                <div className="rounded-xl border bg-background">
                    <div className="flex items-center justify-between border-b px-4 py-3">
                        <div className="flex items-center gap-2 font-semibold">
                            <span>{t(`tt.days.${mobileDay}` as 'tt.days.0')}</span>
                            {mobileDay === today && <Badge variant="default">{t('tt.today')}</Badge>}
                        </div>
                        <span className="text-xs text-muted-foreground">
                            {(schedule.merged_by_day[mobileDay] ?? []).length} {isAr ? 'حصص' : 'sessions'}
                        </span>
                    </div>
                    <div className="divide-y">
                        {(schedule.merged_by_day[mobileDay] ?? []).length === 0 ? (
                            <div className="px-4 py-8 text-center text-sm text-muted-foreground">
                                {isAr ? 'لا توجد حصص مجدولة في هذا اليوم.' : 'No sessions scheduled for this day.'}
                            </div>
                        ) : (
                            (schedule.merged_by_day[mobileDay] ?? []).map((b) => {
                                const color = b.subject_color || '#0f766e';
                                return (
                                    <div key={b.id} className="flex items-stretch gap-3 px-4 py-3.5">
                                        <div className="w-14 shrink-0 text-center font-mono">
                                            <div className="text-sm font-bold">{b.start_time}</div>
                                            <div className="text-xs text-muted-foreground">{b.end_time}</div>
                                        </div>
                                        <div className="w-1 shrink-0 rounded-full" style={{ backgroundColor: color }} />
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center gap-1.5">
                                                <span
                                                    className="rounded px-1.5 py-0.5 text-[10px] font-semibold text-white"
                                                    style={{ backgroundColor: color }}
                                                >
                                                    {b.span > 1
                                                        ? isAr
                                                            ? `الحصص ${b.period_numbers.join(' و ')}`
                                                            : `Periods ${b.period_numbers.join(' & ')}`
                                                        : isAr
                                                          ? `الحصة ${b.period_numbers[0]}`
                                                          : `Period ${b.period_numbers[0]}`}
                                                </span>
                                            </div>
                                            <div className="mt-1 font-bold">{isAr ? b.subject_name_ar : b.subject_name_en}</div>
                                            {perspective === 'teacher' && (
                                                <div className="text-xs font-medium text-foreground/80">
                                                    {isAr ? `${b.grade_name_ar} — ${b.class_name_ar}` : `${b.grade_name_en} — ${b.class_name_en}`}
                                                </div>
                                            )}
                                            {b.classroom_name && (
                                                <div className="text-xs text-muted-foreground">{b.classroom_name}</div>
                                            )}
                                            {perspective !== 'teacher' && b.teachers.length > 0 && (
                                                <div className="text-xs text-muted-foreground">
                                                    {b.teachers.map((tp) => (isAr ? tp.name_ar : tp.name_en)).join(', ')}
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
