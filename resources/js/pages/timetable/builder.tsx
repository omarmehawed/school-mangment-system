import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';

type PeriodRow = { id: number; period_name_en: string; period_name_ar: string; start_time: string; end_time: string; period_type: string };
type EntryRow = {
    id: number;
    day_of_week: number;
    timetable_template_period_id: number;
    requirement?: { subject_offering?: { subject?: { name_en: string; name_ar: string } | null } | null } | null;
    classroom?: { name: string; code: string } | null;
    entry_teachers: Array<{
        teacher_profile?: { staff_profile?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null } | null } | null;
    }>;
};

type ProgressRow = {
    requirement_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    required: number;
    scheduled: number;
    remaining: number;
};

type SlotAvailabilityPayload = {
    requirements: Array<{
        requirement_id: number;
        subject_name_en: string;
        subject_name_ar: string;
        required_periods: number;
        scheduled_periods: number;
        remaining_periods: number;
        requires_physical_classroom: boolean;
        teachers: Array<{
            teaching_assignment_id: number;
            teacher_profile_id: number;
            name_en: string;
            name_ar: string;
            available: boolean;
            conflict_message: string | null;
        }>;
    }>;
    classrooms: Array<{
        id: number;
        name: string;
        code: string;
        room_type: string;
        capacity: number;
        available: boolean;
    }>;
};

type Props = {
    versions: Array<{ id: number; name: string; code: string; status: string }>;
    selectedVersion: { id: number; name: string; code: string; status: string } | null;
    classes: Array<{ id: number; name_en: string; name_ar: string; code: string }>;
    selectedClassId: number | null;
    workingDays: number[];
    periods: PeriodRow[];
    entries: EntryRow[];
    requirements: Array<{ id: number; subject_offering?: { subject?: { name_en: string; name_ar: string } | null } | null }>;
    requirementProgress: ProgressRow[];
    assignments: Array<{ id: number; teacher_profile?: { staff_profile?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null } | null } | null }>;
    classrooms: Array<{ id: number; name: string; code: string }>;
};

export default function ManualTimetableBuilderPage({
    versions,
    selectedVersion,
    classes,
    selectedClassId,
    workingDays,
    periods,
    entries,
    requirements,
    requirementProgress,
    assignments,
    classrooms,
}: Props) {
    const { locale, t, enumLabel, formatNumber } = useLocale();
    const addDialog = useResourceDialog<EntryRow>();
    const isEditable = selectedVersion !== null && (selectedVersion.status === 'draft' || selectedVersion.status === 'validated');
    const [slotAvail, setSlotAvail] = useState<SlotAvailabilityPayload | null>(null);
    const [loadingAvail, setLoadingAvail] = useState(false);

    const form = useForm({
        school_class_id: String(selectedClassId ?? ''),
        class_subject_requirement_id: String(requirements[0]?.id ?? ''),
        timetable_template_period_id: String(periods.find((p) => p.period_type === 'teaching')?.id ?? ''),
        day_of_week: String(workingDays[0] ?? 0),
        classroom_id: String(classrooms[0]?.id ?? ''),
        teaching_assignment_ids: assignments[0] ? [String(assignments[0].id)] : ([] as string[]),
    });

    useBreadcrumbs([
        { title: t('navigation.groups.timetable'), href: '/timetable/views' },
        { title: t('navigation.tt_builder'), href: '/timetable/builder' },
    ]);

    const dayLabel = (day: number): string => t(`tt.days.${day}` as TranslationKey);

    const fetchSlotAvailability = async (day: number, periodId: number) => {
        if (!selectedVersion || !selectedClassId) return;
        setLoadingAvail(true);
        try {
            const url = `/timetable/versions/${selectedVersion.id}/slot-availability?school_class_id=${selectedClassId}&day_of_week=${day}&timetable_template_period_id=${periodId}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (res.ok) {
                const payload = (await res.json()) as SlotAvailabilityPayload;
                setSlotAvail(payload);
                const firstReq = payload.requirements.find((r) => r.remaining_periods > 0) ?? payload.requirements[0];
                const firstFreeTeacher = firstReq?.teachers.find((tr) => tr.available) ?? firstReq?.teachers[0];
                const firstFreeRoom = payload.classrooms.find((rm) => rm.available);
                if (firstReq) {
                    form.setData('class_subject_requirement_id', String(firstReq.requirement_id));
                }
                if (firstFreeTeacher) {
                    form.setData('teaching_assignment_ids', [String(firstFreeTeacher.teaching_assignment_id)]);
                }
                if (firstFreeRoom) {
                    form.setData('classroom_id', String(firstFreeRoom.id));
                }
            }
        } finally {
            setLoadingAvail(false);
        }
    };

    const openCellModal = (day: number, periodId: number) => {
        form.setData({
            ...form.data,
            school_class_id: String(selectedClassId ?? ''),
            day_of_week: String(day),
            timetable_template_period_id: String(periodId),
        });
        addDialog.openCreate();
        void fetchSlotAvailability(day, periodId);
    };

    const submitAdd = (e: FormEvent) => {
        e.preventDefault();
        if (!selectedVersion) return;
        form.post(`/timetable/versions/${selectedVersion.id}/entries`, {
            onSuccess: () => addDialog.close(),
        });
    };

    const staffName = (s?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null } | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const selectedAvailReq = slotAvail?.requirements.find((r) => String(r.requirement_id) === form.data.class_subject_requirement_id);

    return (
        <>
            <Head title={t('navigation.tt_builder')} />
            <PageHeader
                title={t('navigation.tt_builder')}
                actions={
                    isEditable ? (
                        <Button
                            type="button"
                            onClick={() => {
                                const firstTeaching = periods.find((p) => p.period_type === 'teaching');
                                openCellModal(workingDays[0] ?? 0, firstTeaching?.id ?? 0);
                            }}
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('tt.builder.add_session')}
                        </Button>
                    ) : undefined
                }
            />
            <TimetableSubNav group="builder" />

            <div className="mb-4 flex flex-wrap items-center gap-3">
                <select
                    aria-label={t('tt.builder.select_version')}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                    value={selectedVersion?.id ?? ''}
                    onChange={(e) => router.get('/timetable/builder', { version_id: e.target.value, class_id: selectedClassId ?? '' })}
                >
                    {versions.map((v) => (
                        <option key={v.id} value={v.id}>
                            {v.name} ({enumLabel('timetable_version_status', v.status)})
                        </option>
                    ))}
                </select>
                <select
                    aria-label={t('tt.builder.select_class')}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                    value={selectedClassId ?? ''}
                    onChange={(e) => router.get('/timetable/builder', { version_id: selectedVersion?.id ?? '', class_id: e.target.value })}
                >
                    {classes.map((c) => (
                        <option key={c.id} value={c.id}>
                            {locale === 'ar' ? c.name_ar : c.name_en} ({c.code})
                        </option>
                    ))}
                </select>
            </div>

            {/* Live Remaining Period Counters */}
            {requirementProgress.length > 0 && (
                <div className="mb-4 flex flex-wrap items-center gap-2">
                    {requirementProgress.map((rp) => (
                        <Badge key={rp.requirement_id} variant={rp.remaining === 0 ? 'secondary' : 'outline'} className="gap-1.5 py-1">
                            <span>{locale === 'ar' ? rp.subject_name_ar : rp.subject_name_en}</span>
                            <span className="font-mono text-[11px]">
                                {formatNumber(rp.scheduled)}/{formatNumber(rp.required)}
                            </span>
                            {rp.remaining > 0 && (
                                <span className="text-primary">
                                    ({t('tt.builder.remaining')}: {formatNumber(rp.remaining)})
                                </span>
                            )}
                        </Badge>
                    ))}
                </div>
            )}

            {selectedVersion && !isEditable && (
                <div className="mb-4 rounded-md border border-amber-500/40 bg-amber-500/10 p-3 text-xs">
                    {t('tt.builder.readonly_notice')}
                </div>
            )}

            <Card>
                <CardContent className="overflow-x-auto pt-4">
                    <table className="w-full border-collapse text-xs">
                        <thead>
                            <tr className="border-b bg-muted/40">
                                <th className="p-2 text-start">{t('navigation.tt_templates')}</th>
                                {workingDays.map((day) => (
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
                                    {workingDays.map((day) => {
                                        if (period.period_type !== 'teaching') {
                                            return (
                                                <td key={day} className="bg-muted/20 p-2 text-center text-muted-foreground">
                                                    <Badge variant="secondary">{enumLabel('period_type', period.period_type)}</Badge>
                                                </td>
                                            );
                                        }
                                        const cellEntries = entries.filter(
                                            (e) => e.day_of_week === day && e.timetable_template_period_id === period.id,
                                        );
                                        return (
                                            <td key={day} className="min-w-[140px] p-2 align-top">
                                                {cellEntries.length === 0 && isEditable ? (
                                                    <button
                                                        type="button"
                                                        onClick={() => openCellModal(day, period.id)}
                                                        className="flex h-14 w-full items-center justify-center gap-1 rounded border border-dashed text-[11px] text-muted-foreground transition-colors hover:border-primary hover:text-primary"
                                                    >
                                                        <Plus className="h-3.5 w-3.5" />
                                                        <span>{t('tt.builder.click_to_assign')}</span>
                                                    </button>
                                                ) : (
                                                    cellEntries.map((entry) => (
                                                        <div key={entry.id} className="rounded border bg-card p-2 shadow-2xs">
                                                            <div className="flex items-start justify-between gap-1 font-medium">
                                                                <span>
                                                                    {entry.requirement?.subject_offering?.subject
                                                                        ? locale === 'ar'
                                                                            ? entry.requirement.subject_offering.subject.name_ar
                                                                            : entry.requirement.subject_offering.subject.name_en
                                                                        : '—'}
                                                                </span>
                                                                {isEditable && (
                                                                    <button
                                                                        type="button"
                                                                        className="text-muted-foreground hover:text-destructive"
                                                                        onClick={() => router.delete(`/timetable/entries/${entry.id}`)}
                                                                        aria-label={t('tt.builder.remove_session')}
                                                                    >
                                                                        <Trash2 className="h-3.5 w-3.5" />
                                                                    </button>
                                                                )}
                                                            </div>
                                                            <div className="mt-1 text-[11px] text-muted-foreground">
                                                                {entry.entry_teachers.map((et) => staffName(et.teacher_profile?.staff_profile)).join(', ')}
                                                            </div>
                                                            {entry.classroom && (
                                                                <div className="text-[11px] text-muted-foreground">{entry.classroom.name}</div>
                                                            )}
                                                        </div>
                                                    ))
                                                )}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <FormDialog
                open={addDialog.isOpen}
                onOpenChange={addDialog.setOpen}
                title={t('tt.builder.add_session')}
                submitLabel={t('actions.save')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submitAdd}
            >
                {loadingAvail && <div className="text-xs text-muted-foreground">{t('tt.builder.checking_availability')}</div>}
                {(form.errors as Record<string, string>).conflict && (
                    <div className="rounded border border-destructive/40 bg-destructive/10 p-2 text-xs text-destructive">
                        {(form.errors as Record<string, string>).conflict}
                    </div>
                )}
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.date')} required error={form.errors.day_of_week}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={form.data.day_of_week}
                            onChange={(e) => {
                                form.setData('day_of_week', e.target.value);
                                void fetchSlotAvailability(Number(e.target.value), Number(form.data.timetable_template_period_id));
                            }}
                        >
                            {workingDays.map((d) => (
                                <option key={d} value={d}>
                                    {dayLabel(d)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('tt.templates.period_type')} required error={form.errors.timetable_template_period_id}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={form.data.timetable_template_period_id}
                            onChange={(e) => {
                                form.setData('timetable_template_period_id', e.target.value);
                                void fetchSlotAvailability(Number(form.data.day_of_week), Number(e.target.value));
                            }}
                        >
                            {periods
                                .filter((p) => p.period_type === 'teaching')
                                .map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {locale === 'ar' ? p.period_name_ar : p.period_name_en} ({p.start_time.slice(0, 5)})
                                    </option>
                                ))}
                        </select>
                    </FormField>
                </div>
                <FormField label={t('navigation.tt_requirements')} required error={form.errors.class_subject_requirement_id}>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={form.data.class_subject_requirement_id}
                        onChange={(e) => {
                            form.setData('class_subject_requirement_id', e.target.value);
                            const nextReq = slotAvail?.requirements.find((r) => String(r.requirement_id) === e.target.value);
                            if (nextReq?.teachers[0]) {
                                form.setData('teaching_assignment_ids', [String(nextReq.teachers[0].teaching_assignment_id)]);
                            }
                        }}
                    >
                        {slotAvail
                            ? slotAvail.requirements.map((r) => (
                                  <option key={r.requirement_id} value={r.requirement_id}>
                                      {locale === 'ar' ? r.subject_name_ar : r.subject_name_en} ({t('tt.builder.remaining')}: {r.remaining_periods})
                                  </option>
                              ))
                            : requirements.map((r) => (
                                  <option key={r.id} value={r.id}>
                                      {r.subject_offering?.subject ? (locale === 'ar' ? r.subject_offering.subject.name_ar : r.subject_offering.subject.name_en) : `#${r.id}`}
                                  </option>
                              ))}
                    </select>
                </FormField>
                <FormField label={t('tt.builder.teachers')} required error={form.errors.teaching_assignment_ids}>
                    <select
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        value={form.data.teaching_assignment_ids[0] ?? ''}
                        onChange={(e) => form.setData('teaching_assignment_ids', e.target.value ? [e.target.value] : [])}
                    >
                        {selectedAvailReq
                            ? selectedAvailReq.teachers.map((tr) => (
                                  <option key={tr.teaching_assignment_id} value={tr.teaching_assignment_id}>
                                      {(locale === 'ar' ? tr.name_ar : tr.name_en) || `#${tr.teacher_profile_id}`} —{' '}
                                      {tr.available ? t('tt.builder.available') : `${t('tt.builder.busy')}: ${tr.conflict_message ?? ''}`}
                                  </option>
                              ))
                            : assignments.map((a) => (
                                  <option key={a.id} value={a.id}>
                                      {staffName(a.teacher_profile?.staff_profile)}
                                  </option>
                              ))}
                    </select>
                </FormField>
                <FormField label={t('tt.builder.classroom')} error={form.errors.classroom_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.classroom_id} onChange={(e) => form.setData('classroom_id', e.target.value)}>
                        <option value="">—</option>
                        {slotAvail
                            ? slotAvail.classrooms.map((rm) => (
                                  <option key={rm.id} value={rm.id}>
                                      {rm.name} ({rm.code}) — {rm.available ? t('tt.builder.available') : t('tt.builder.busy')}
                                  </option>
                              ))
                            : classrooms.map((rm) => (
                                  <option key={rm.id} value={rm.id}>
                                      {rm.name} ({rm.code})
                                  </option>
                              ))}
                    </select>
                </FormField>
            </FormDialog>
        </>
    );
}
