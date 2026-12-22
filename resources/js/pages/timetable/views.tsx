import { Head, router } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { useState } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { TimetableSectionTabs } from '@/components/timetable/timetable-section-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { TranslationKey } from '@/i18n/en';

type PeriodRow = { id: number; period_name_en: string; period_name_ar: string; start_time: string; end_time: string; period_type: string };
type EntryRow = {
    id: number;
    school_class_id: number;
    day_of_week: number;
    timetable_template_period_id: number;
    classroom_id: number | null;
    school_class?: { id: number; name_en: string; name_ar: string; code: string } | null;
    requirement?: { subject_offering?: { subject?: { name_en: string; name_ar: string } | null } | null } | null;
    classroom?: { id: number; name: string; code: string } | null;
    entry_teachers: Array<{
        teacher_profile_id: number;
        teacher_profile?: { staff_profile?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null } | null } | null;
    }>;
};

type Props = {
    versions: Array<{
        id: number;
        name: string;
        code: string;
        status: string;
        effective_from: string;
        effective_to: string;
        branch?: { name_en: string; name_ar: string } | null;
        academic_year?: { name_en: string; name_ar: string } | null;
    }>;
    selectedVersion: {
        id: number;
        name: string;
        code: string;
        status: string;
        effective_from: string;
        effective_to: string;
        branch?: { name_en: string; name_ar: string } | null;
        academic_year?: { name_en: string; name_ar: string } | null;
    } | null;
    viewMode: string;
    selectedDay: number;
    workingDays: number[];
    periods: PeriodRow[];
    entries: EntryRow[];
    classes: Array<{ id: number; name_en: string; name_ar: string; code: string }>;
    teachers: Array<{ id: number; staff_profile?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null } | null }>;
    classrooms: Array<{ id: number; name: string; code: string }>;
    schoolProfile: { name_en: string; name_ar: string; code: string } | null;
    branding: { main_logo_path: string | null } | null;
};

export default function TimetableViewsPage({
    versions,
    selectedVersion,
    viewMode,
    selectedDay,
    workingDays,
    periods,
    entries,
    classes,
    teachers,
    classrooms,
    schoolProfile,
    branding,
}: Props) {
    const { locale, t, enumLabel, formatDate } = useLocale();
    const [tab, setTab] = useState<'class' | 'teacher' | 'classroom' | 'branch' | 'daily'>(
        (['class', 'teacher', 'classroom', 'branch', 'daily'].includes(viewMode) ? viewMode : 'class') as 'class' | 'teacher' | 'classroom' | 'branch' | 'daily',
    );
    const [classId, setClassId] = useState<number>(classes[0]?.id ?? 0);
    const [teacherId, setTeacherId] = useState<number>(teachers[0]?.id ?? 0);
    const [classroomId, setClassroomId] = useState<number>(classrooms[0]?.id ?? 0);
    const [dayFilter, setDayFilter] = useState<number>(selectedDay);

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('tt.tabs.views'), href: '/timetable/views' },
    ]);

    const dayLabel = (day: number): string => t(`tt.days.${day}` as TranslationKey);

    const staffName = (s?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null } | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const filteredEntries = entries.filter((e) => {
        if (tab === 'class') return e.school_class_id === classId;
        if (tab === 'teacher') return e.entry_teachers.some((et) => et.teacher_profile_id === teacherId);
        if (tab === 'classroom') return e.classroom_id === classroomId;
        if (tab === 'daily') return e.day_of_week === dayFilter;
        return true;
    });

    const visibleDays = tab === 'daily' ? [dayFilter] : workingDays;

    return (
        <>
            <Head title={t('tt.views.title')} />
            <div className="no-print">
                <TimetableSectionTabs section="timetables" />
                <PageHeader
                    title={t('tt.views.title')}
                    description={t('tt.views.print_note')}
                    actions={
                        <Button type="button" onClick={() => window.print()}>
                            <Printer className="me-1.5 h-4 w-4" />
                            {t('tt.views.print')}
                        </Button>
                    }
                />
                <TimetableSubNav group="views" />

                <div className="mb-4 flex flex-wrap items-center gap-2">
                    {(['class', 'teacher', 'classroom', 'branch', 'daily'] as const).map((mode) => (
                        <Button key={mode} type="button" size="sm" variant={tab === mode ? 'default' : 'outline'} onClick={() => setTab(mode)}>
                            {t(`tt.views.tab_${mode}` as TranslationKey)}
                        </Button>
                    ))}
                </div>

                <div className="mb-4 flex flex-wrap items-center gap-3">
                    <select
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        value={selectedVersion?.id ?? ''}
                        onChange={(e) => router.get('/timetable/views', { version_id: e.target.value, view: tab })}
                    >
                        {versions.map((v) => (
                            <option key={v.id} value={v.id}>
                                {v.name} ({enumLabel('timetable_version_status', v.status)})
                            </option>
                        ))}
                    </select>
                    {tab === 'class' && (
                        <select className="h-9 rounded-md border bg-background px-3 text-sm" value={classId} onChange={(e) => setClassId(Number(e.target.value))}>
                            {classes.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {locale === 'ar' ? c.name_ar : c.name_en}
                                </option>
                            ))}
                        </select>
                    )}
                    {tab === 'teacher' && (
                        <select className="h-9 rounded-md border bg-background px-3 text-sm" value={teacherId} onChange={(e) => setTeacherId(Number(e.target.value))}>
                            {teachers.map((tp) => (
                                <option key={tp.id} value={tp.id}>
                                    {staffName(tp.staff_profile)}
                                </option>
                            ))}
                        </select>
                    )}
                    {tab === 'classroom' && (
                        <select className="h-9 rounded-md border bg-background px-3 text-sm" value={classroomId} onChange={(e) => setClassroomId(Number(e.target.value))}>
                            {classrooms.map((rm) => (
                                <option key={rm.id} value={rm.id}>
                                    {rm.name} ({rm.code})
                                </option>
                            ))}
                        </select>
                    )}
                    {tab === 'daily' && (
                        <select className="h-9 rounded-md border bg-background px-3 text-sm" value={dayFilter} onChange={(e) => setDayFilter(Number(e.target.value))}>
                            {workingDays.map((d) => (
                                <option key={d} value={d}>
                                    {dayLabel(d)}
                                </option>
                            ))}
                        </select>
                    )}
                </div>
            </div>

            <div className="timetable-print-root">
                <Card>
                    <CardContent className="space-y-4 pt-5">
                        {/* Printable School Branding & Version Metadata Header */}
                        <div className="flex flex-wrap items-center justify-between gap-4 border-b pb-3">
                            <div className="flex items-center gap-3">
                                {branding?.main_logo_path && (
                                    <img
                                        src={`/storage/${branding.main_logo_path}`}
                                        alt={schoolProfile ? (locale === 'ar' ? schoolProfile.name_ar : schoolProfile.name_en) : ''}
                                        className="h-12 w-12 object-contain"
                                    />
                                )}
                                <div>
                                    <div className="text-base font-bold">
                                        {schoolProfile ? (locale === 'ar' ? schoolProfile.name_ar : schoolProfile.name_en) : '—'}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {selectedVersion?.branch ? (locale === 'ar' ? selectedVersion.branch.name_ar : selectedVersion.branch.name_en) : '—'} ·{' '}
                                        {selectedVersion?.academic_year ? (locale === 'ar' ? selectedVersion.academic_year.name_ar : selectedVersion.academic_year.name_en) : '—'}
                                    </div>
                                </div>
                            </div>
                            {selectedVersion && (
                                <div className="text-end text-xs">
                                    <div className="flex items-center justify-end gap-2 font-medium">
                                        <span>{selectedVersion.name}</span>
                                        <Badge variant="outline">{enumLabel('timetable_version_status', selectedVersion.status)}</Badge>
                                    </div>
                                    <div className="text-muted-foreground">
                                        {formatDate(selectedVersion.effective_from)} → {formatDate(selectedVersion.effective_to)}
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-xs">
                                <thead>
                                    <tr className="border-b bg-muted/40">
                                        <th className="p-2 text-start">{t('navigation.tt_templates')}</th>
                                        {visibleDays.map((day) => (
                                            <th key={day} className="p-2 text-start">
                                                {dayLabel(day)}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {periods.map((period) => (
                                        <tr key={period.id} className="border-b">
                                            <td className="p-2 font-medium whitespace-nowrap">
                                                <div>{locale === 'ar' ? period.period_name_ar : period.period_name_en}</div>
                                                <LtrText className="text-[11px] text-muted-foreground">
                                                    {period.start_time.slice(0, 5)} – {period.end_time.slice(0, 5)}
                                                </LtrText>
                                            </td>
                                            {visibleDays.map((day) => {
                                                if (period.period_type !== 'teaching') {
                                                    return (
                                                        <td key={day} className="bg-muted/20 p-2 text-center text-muted-foreground">
                                                            {enumLabel('period_type', period.period_type)}
                                                        </td>
                                                    );
                                                }
                                                const cell = filteredEntries.filter(
                                                    (e) => e.day_of_week === day && e.timetable_template_period_id === period.id,
                                                );
                                                return (
                                                    <td key={day} className="p-2 align-top">
                                                        {cell.map((entry) => (
                                                            <div key={entry.id} className="mb-1 rounded border p-1.5">
                                                                <div className="font-medium">
                                                                    {entry.requirement?.subject_offering?.subject
                                                                        ? locale === 'ar'
                                                                            ? entry.requirement.subject_offering.subject.name_ar
                                                                            : entry.requirement.subject_offering.subject.name_en
                                                                        : '—'}
                                                                </div>
                                                                <div className="text-[11px] text-muted-foreground">
                                                                    {entry.school_class ? (locale === 'ar' ? entry.school_class.name_ar : entry.school_class.name_en) : ''}
                                                                    {entry.classroom ? ` · ${entry.classroom.name}` : ''}
                                                                </div>
                                                                <div className="text-[11px] text-muted-foreground">
                                                                    {entry.entry_teachers.map((et) => staffName(et.teacher_profile?.staff_profile)).join(', ')}
                                                                </div>
                                                            </div>
                                                        ))}
                                                    </td>
                                                );
                                            })}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
