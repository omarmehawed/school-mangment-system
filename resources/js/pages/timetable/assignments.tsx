import { Head, router, useForm } from '@inertiajs/react';
import { Archive, Plus, Sliders } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type StaffSummary = { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type TeacherOpt = { id: number; staff_profile?: StaffSummary | null };
type ReqOpt = {
    id: number;
    school_class?: { name_en: string; name_ar: string } | null;
    subject_offering?: { subject?: { name_en: string; name_ar: string } | null } | null;
};

type AssignmentRow = {
    id: number;
    assignment_role: string;
    status: string;
    weekly_periods: number | null;
    effective_from: string;
    teacher_profile?: TeacherOpt | null;
    school_class?: { name_en: string; name_ar: string } | null;
    subject?: { name_en: string; name_ar: string } | null;
};

type WorkloadRow = {
    id: number;
    max_periods_per_day: number;
    max_periods_per_week: number;
    max_consecutive_periods: number;
    min_branch_travel_minutes: number;
    teacher_profile?: TeacherOpt | null;
};

type Props = {
    assignments: { data: AssignmentRow[]; total: number };
    teachers: TeacherOpt[];
    workloadRules: WorkloadRow[];
    requirements: ReqOpt[];
    assignmentRoles: string[];
};

export default function TeachingAssignmentsPage({ assignments, teachers, workloadRules, requirements, assignmentRoles }: Props) {
    const { locale, t, enumLabel, formatDate, formatNumber } = useLocale();
    const assignDialog = useResourceDialog<AssignmentRow>();
    const [workloadOpen, setWorkloadOpen] = useState(false);
    const [archiving, setArchiving] = useState<AssignmentRow | null>(null);

    const assignForm = useForm({
        class_subject_requirement_id: String(requirements[0]?.id ?? ''),
        teacher_profile_id: String(teachers[0]?.id ?? ''),
        assignment_role: 'primary',
        effective_from: new Date().toISOString().slice(0, 10),
        notes: '',
    });

    const workloadForm = useForm({
        teacher_profile_id: String(teachers[0]?.id ?? ''),
        max_periods_per_day: 6,
        max_periods_per_week: 24,
        max_consecutive_periods: 3,
        min_break_minutes: 0,
        min_branch_travel_minutes: 30,
    });

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('navigation.tt_assignments'), href: '/timetable/assignments' },
    ]);

    const teacherName = (tp?: TeacherOpt | null): string => {
        const s = tp?.staff_profile;
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submitAssignment = (e: FormEvent) => {
        e.preventDefault();
        assignForm.post('/timetable/assignments', {
            onSuccess: () => assignDialog.close(),
        });
    };

    const submitWorkload = (e: FormEvent) => {
        e.preventDefault();
        workloadForm.post('/timetable/workload-rules', {
            onSuccess: () => setWorkloadOpen(false),
        });
    };

    return (
        <>
            <Head title={t('navigation.tt_assignments')} />
            <PageHeader
                title={t('navigation.tt_assignments')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="button" variant="outline" onClick={() => setWorkloadOpen(true)}>
                            <Sliders className="me-1.5 h-4 w-4" />
                            {t('tt.assignments.workload_rule')}
                        </Button>
                        <Button type="button" onClick={() => assignDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('tt.assignments.create')}
                        </Button>
                    </div>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.tt_assignments')} ({formatNumber(assignments.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {assignments.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        assignments.data.map((a) => (
                            <div key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{teacherName(a.teacher_profile)}</span>
                                        <Badge variant="outline">{enumLabel('assignment_role', a.assignment_role)}</Badge>
                                        <Badge variant="secondary">{a.status}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {a.school_class ? (locale === 'ar' ? a.school_class.name_ar : a.school_class.name_en) : '—'} ·{' '}
                                        {a.subject ? (locale === 'ar' ? a.subject.name_ar : a.subject.name_en) : '—'} ·{' '}
                                        {formatDate(a.effective_from)}
                                    </div>
                                </div>
                                {a.status === 'active' && (
                                    <Button type="button" size="sm" variant="ghost" onClick={() => setArchiving(a)}>
                                        <Archive className="h-4 w-4" />
                                    </Button>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            {workloadRules.length > 0 && (
                <Card className="mt-4">
                    <CardHeader>
                        <CardTitle>{t('tt.assignments.workload_rule')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {workloadRules.map((w) => (
                            <div key={w.id} className="flex flex-wrap items-center justify-between rounded border p-3">
                                <span className="font-medium">{teacherName(w.teacher_profile)}</span>
                                <span className="text-xs text-muted-foreground">
                                    {t('tt.settings.max_day')}: {formatNumber(w.max_periods_per_day)} · {t('tt.settings.max_week')}:{' '}
                                    {formatNumber(w.max_periods_per_week)} · {t('tt.settings.travel_min')}: {formatNumber(w.min_branch_travel_minutes)}
                                </span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={assignDialog.isOpen}
                onOpenChange={assignDialog.setOpen}
                title={t('tt.assignments.create')}
                submitLabel={t('actions.create')}
                processing={assignForm.processing}
                isDirty={assignForm.isDirty}
                onSubmit={submitAssignment}
            >
                <FormField label={t('navigation.tt_requirements')} required error={assignForm.errors.class_subject_requirement_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={assignForm.data.class_subject_requirement_id} onChange={(e) => assignForm.setData('class_subject_requirement_id', e.target.value)}>
                        {requirements.map((r) => (
                            <option key={r.id} value={r.id}>
                                {r.school_class ? (locale === 'ar' ? r.school_class.name_ar : r.school_class.name_en) : ''} —{' '}
                                {r.subject_offering?.subject ? (locale === 'ar' ? r.subject_offering.subject.name_ar : r.subject_offering.subject.name_en) : ''}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('tt.builder.teachers')} required error={assignForm.errors.teacher_profile_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={assignForm.data.teacher_profile_id} onChange={(e) => assignForm.setData('teacher_profile_id', e.target.value)}>
                        {teachers.map((tp) => (
                            <option key={tp.id} value={tp.id}>
                                {teacherName(tp)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.assignments.role')} required error={assignForm.errors.assignment_role}>
                        <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={assignForm.data.assignment_role} onChange={(e) => assignForm.setData('assignment_role', e.target.value)}>
                            {assignmentRoles.map((role) => (
                                <option key={role} value={role}>
                                    {enumLabel('assignment_role', role)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('tt.assignments.effective_from')} required error={assignForm.errors.effective_from}>
                        <Input type="date" value={assignForm.data.effective_from} onChange={(e) => assignForm.setData('effective_from', e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={workloadOpen}
                onOpenChange={setWorkloadOpen}
                title={t('tt.assignments.workload_rule')}
                submitLabel={t('actions.save')}
                processing={workloadForm.processing}
                isDirty={workloadForm.isDirty}
                onSubmit={submitWorkload}
            >
                <FormField label={t('tt.builder.teachers')} required error={workloadForm.errors.teacher_profile_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={workloadForm.data.teacher_profile_id} onChange={(e) => workloadForm.setData('teacher_profile_id', e.target.value)}>
                        {teachers.map((tp) => (
                            <option key={tp.id} value={tp.id}>
                                {teacherName(tp)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.settings.max_day')} required error={workloadForm.errors.max_periods_per_day}>
                        <Input type="number" min={1} max={14} value={workloadForm.data.max_periods_per_day} onChange={(e) => workloadForm.setData('max_periods_per_day', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.max_week')} required error={workloadForm.errors.max_periods_per_week}>
                        <Input type="number" min={1} max={60} value={workloadForm.data.max_periods_per_week} onChange={(e) => workloadForm.setData('max_periods_per_week', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.max_consec')} required error={workloadForm.errors.max_consecutive_periods}>
                        <Input type="number" min={1} max={10} value={workloadForm.data.max_consecutive_periods} onChange={(e) => workloadForm.setData('max_consecutive_periods', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.travel_min')} required error={workloadForm.errors.min_branch_travel_minutes}>
                        <Input type="number" min={0} max={180} value={workloadForm.data.min_branch_travel_minutes} onChange={(e) => workloadForm.setData('min_branch_travel_minutes', Number(e.target.value))} />
                    </FormField>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={archiving !== null}
                onOpenChange={(open) => !open && setArchiving(null)}
                title={t('actions.archive')}
                description={archiving ? teacherName(archiving.teacher_profile) : ''}
                onConfirm={() => {
                    if (!archiving) return;
                    router.patch(`/timetable/assignments/${archiving.id}/archive`, {}, { onSuccess: () => setArchiving(null) });
                }}
            />
        </>
    );
}
