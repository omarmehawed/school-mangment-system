import { Head, router } from '@inertiajs/react';
import { Building2, Calendar, DoorOpen, Printer, User, Users } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { ScheduleRenderer } from '@/components/timetable/schedule-renderer';
import type { SchedulePeriod, ScheduleProjection } from '@/components/timetable/schedule-renderer';
import { TimetableWorkspaceNav } from '@/components/timetable/timetable-workspace-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type VersionRow = { id: number; version_number: number; name_en: string; name_ar: string; status: string };
type ClassOption = { id: number; name_en: string; name_ar: string; grade_level?: { name_en: string; name_ar: string } };
type TeacherOption = { id: number; name_en: string; name_ar: string; department_en: string; department_ar: string };
type ClassroomOption = { id: number; name: string; code: string; room_type: string; capacity: number };

type AvailabilityPayload = {
    day_of_week: number;
    working_days: number[];
    periods: SchedulePeriod[];
    rooms: {
        classroom_id: number;
        name: string;
        code: string;
        room_type: string;
        capacity: number;
        occupied_count: number;
        free_count: number;
        utilization_percent: number;
        slots: Record<number, { class_name_en: string; class_name_ar: string; subject_name_en: string; subject_name_ar: string } | null>;
    }[];
};

type DailyPayload = {
    day_of_week: number;
    periods: SchedulePeriod[];
    classes: {
        id: number;
        name_en: string;
        name_ar: string;
        grade_name_en: string;
        grade_name_ar: string;
        slots: Record<number, { subject_name_en: string; subject_name_ar: string; classroom_name: string } | undefined>;
    }[];
};

type Props = {
    mode: string;
    versions: VersionRow[];
    selectedVersion: VersionRow | null;
    classes: ClassOption[];
    teachers: TeacherOption[];
    classrooms: ClassroomOption[];
    workingDays: number[];
    filters: {
        version_id: number | null;
        school_class_id: number | null;
        teacher_profile_id: number | null;
        classroom_id: number | null;
        day_of_week: number;
    };
    schedule: ScheduleProjection | AvailabilityPayload | DailyPayload | null;
};

export default function TimetableViews({
    mode,
    versions,
    selectedVersion,
    classes,
    teachers,
    classrooms,
    workingDays,
    filters,
    schedule,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('tt.workspace.title'), href: '/timetable' },
        { title: t('tt.nav.views'), href: '/timetable/views' },
    ]);

    const go = (patch: Record<string, string | number | null | undefined>) => {
        router.get('/timetable/views', { ...filters, mode, ...patch }, { preserveState: false });
    };

    const modes = [
        { key: 'class', label: t('tt.views.class'), icon: Users },
        { key: 'teacher', label: t('tt.views.teacher'), icon: User },
        { key: 'classroom', label: t('tt.views.classroom'), icon: DoorOpen },
        { key: 'availability', label: t('tt.views.availability'), icon: Building2 },
        { key: 'daily', label: t('tt.views.daily'), icon: Calendar },
    ];

    return (
        <>
            <Head title={t('tt.nav.views')} />
            <PageHeader
                title={t('tt.nav.views')}
                description={
                    isAr
                        ? 'عروض متعددة مشتقة من جدول واحد: جدول الفصل، جدول المعلم، جدول القاعة، توافر القاعات، والجدول اليومي'
                        : 'Multiple views derived from one single timetable: Class, Teacher, Classroom, Room Availability, and Daily'
                }
                actions={
                    <Button variant="outline" className="no-print" onClick={() => window.print()}>
                        <Printer className="size-4" />
                        {t('tt.views.print')}
                    </Button>
                }
            />

            <TimetableWorkspaceNav active="views" />

            {/* View Mode Tabs + Selectors */}
            <div className="no-print mb-5 space-y-3">
                <div className="inline-flex flex-wrap gap-1 rounded-xl border bg-muted/40 p-1">
                    {modes.map((m) => {
                        const Icon = m.icon;
                        const active = mode === m.key;
                        return (
                            <button
                                key={m.key}
                                type="button"
                                onClick={() => go({ mode: m.key })}
                                className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                                    active ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                <Icon className="size-4" />
                                {m.label}
                            </button>
                        );
                    })}
                </div>

                <div className="flex flex-wrap items-center gap-2.5">
                    <select
                        className="h-9 rounded-md border bg-background px-3 text-sm font-medium"
                        value={filters.version_id ?? ''}
                        onChange={(e) => go({ version_id: e.target.value })}
                    >
                        {versions.map((v) => (
                            <option key={v.id} value={v.id}>
                                v{v.version_number} — {isAr ? v.name_ar : v.name_en} ({v.status})
                            </option>
                        ))}
                    </select>

                    {selectedVersion && <StatusBadge status={selectedVersion.status} />}

                    {mode === 'class' && (
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={filters.school_class_id ?? ''}
                            onChange={(e) => go({ school_class_id: e.target.value })}
                        >
                            {classes.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.grade_level ? `${isAr ? c.grade_level.name_ar : c.grade_level.name_en} — ` : ''}
                                    {isAr ? c.name_ar : c.name_en}
                                </option>
                            ))}
                        </select>
                    )}

                    {mode === 'teacher' && (
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={filters.teacher_profile_id ?? ''}
                            onChange={(e) => go({ teacher_profile_id: e.target.value })}
                        >
                            {teachers.map((tp) => (
                                <option key={tp.id} value={tp.id}>
                                    {isAr ? tp.name_ar : tp.name_en}
                                </option>
                            ))}
                        </select>
                    )}

                    {mode === 'classroom' && (
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={filters.classroom_id ?? ''}
                            onChange={(e) => go({ classroom_id: e.target.value })}
                        >
                            {classrooms.map((r) => (
                                <option key={r.id} value={r.id}>
                                    {r.name} ({r.code})
                                </option>
                            ))}
                        </select>
                    )}

                    {(mode === 'availability' || mode === 'daily') && (
                        <select
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            value={filters.day_of_week}
                            onChange={(e) => go({ day_of_week: e.target.value })}
                        >
                            {workingDays.map((d) => (
                                <option key={d} value={d}>
                                    {t(`tt.days.${d}` as 'tt.days.0')}
                                </option>
                            ))}
                        </select>
                    )}
                </div>
            </div>

            {!schedule ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {isAr ? 'لا توجد بيانات جدول للعرض.' : 'No timetable data available for this selection.'}
                    </CardContent>
                </Card>
            ) : mode === 'availability' ? (
                <div className="timetable-print-root overflow-x-auto rounded-xl border bg-background">
                    <table className="w-full border-collapse text-sm">
                        <thead>
                            <tr className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <th className="min-w-[160px] border-e px-3 py-2.5 text-start">{isAr ? 'القاعة' : 'Classroom'}</th>
                                <th className="border-e px-2 py-2.5 text-center">{isAr ? 'الإشغال' : 'Usage'}</th>
                                {(schedule as AvailabilityPayload).periods.map((p) => (
                                    <th key={p.id} className="min-w-[120px] border-e px-2 py-2 text-center last:border-e-0">
                                        <div>{p.period_number}</div>
                                        <div className="font-mono text-[10px]">{p.start_time}</div>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {(schedule as AvailabilityPayload).rooms.map((r) => (
                                <tr key={r.classroom_id}>
                                    <td className="border-e px-3 py-2 font-medium">
                                        <div>{r.name}</div>
                                        <div className="text-xs text-muted-foreground">
                                            {r.code} · {r.capacity}
                                        </div>
                                    </td>
                                    <td className="border-e px-2 py-2 text-center">
                                        <Badge variant={r.utilization_percent >= 80 ? 'destructive' : 'secondary'}>
                                            {r.utilization_percent}%
                                        </Badge>
                                    </td>
                                    {(schedule as AvailabilityPayload).periods.map((p) => {
                                        const booking = r.slots[p.id];
                                        return (
                                            <td key={p.id} className="border-e p-1.5 text-center text-xs last:border-e-0">
                                                {booking ? (
                                                    <div className="rounded-lg bg-amber-100 px-2 py-1.5 text-amber-900 dark:bg-amber-950/60 dark:text-amber-200">
                                                        <div className="font-semibold">{isAr ? booking.class_name_ar : booking.class_name_en}</div>
                                                        <div className="truncate text-[11px]">{isAr ? booking.subject_name_ar : booking.subject_name_en}</div>
                                                    </div>
                                                ) : (
                                                    <span className="inline-block rounded-lg bg-emerald-50 px-2 py-1 text-[11px] font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                        {isAr ? 'متاحة' : 'Free'}
                                                    </span>
                                                )}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : mode === 'daily' ? (
                <div className="timetable-print-root overflow-x-auto rounded-xl border bg-background">
                    <table className="w-full border-collapse text-sm">
                        <thead>
                            <tr className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <th className="min-w-[150px] border-e px-3 py-2.5 text-start">{isAr ? 'الفصل' : 'Class'}</th>
                                {(schedule as DailyPayload).periods.map((p) => (
                                    <th key={p.id} className="min-w-[120px] border-e px-2 py-2 text-center last:border-e-0">
                                        <div>{p.period_type === 'teaching' ? p.period_number : isAr ? p.period_name_ar : p.period_name_en}</div>
                                        <div className="font-mono text-[10px]">{p.start_time}</div>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {(schedule as DailyPayload).classes.map((cls) => (
                                <tr key={cls.id}>
                                    <td className="border-e px-3 py-2 font-medium">
                                        <div>{isAr ? cls.name_ar : cls.name_en}</div>
                                        <div className="text-xs text-muted-foreground">{isAr ? cls.grade_name_ar : cls.grade_name_en}</div>
                                    </td>
                                    {(schedule as DailyPayload).periods.map((p) => {
                                        const cell = cls.slots[p.id];
                                        return (
                                            <td key={p.id} className="border-e p-1.5 text-center text-xs last:border-e-0">
                                                {cell ? (
                                                    <div className="rounded-lg border bg-primary/5 px-2 py-1">
                                                        <div className="font-semibold">{isAr ? cell.subject_name_ar : cell.subject_name_en}</div>
                                                        {cell.classroom_name && <div className="text-[10px] text-muted-foreground">{cell.classroom_name}</div>}
                                                    </div>
                                                ) : (
                                                    <span className="text-muted-foreground">—</span>
                                                )}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <ScheduleRenderer
                    schedule={schedule as ScheduleProjection}
                    perspective={mode === 'teacher' ? 'teacher' : mode === 'classroom' ? 'classroom' : 'student'}
                />
            )}
        </>
    );
}
