import { Head, router, useForm } from '@inertiajs/react';
import { Plus, UserCheck } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type TeacherOption = {
    id: number;
    staff_profile?: {
        employee_number: string;
        first_name_en: string | null;
        last_name_en: string | null;
        first_name_ar: string | null;
        last_name_ar: string | null;
    } | null;
};

type AssignmentRow = {
    id: number;
    weekly_periods: number | null;
    is_co_teacher: boolean;
    is_active: boolean;
    teacher_profile?: TeacherOption | null;
    subject?: { name_en: string; name_ar: string; code: string } | null;
    school_class?: { name_en: string; name_ar: string; code: string } | null;
    academic_year?: { name_en: string; name_ar: string } | null;
};

type Props = {
    assignments: { data: AssignmentRow[]; total: number };
    teachers: TeacherOption[];
    subjects: { id: number; name_en: string; name_ar: string; code: string }[];
    classes: { id: number; name_en: string; name_ar: string; code: string }[];
    academicYears: { id: number; name_en: string; name_ar: string }[];
    canOverrideSubjectRule: boolean;
};

export default function TeachingAssignmentsPage({ assignments, teachers, subjects, classes, academicYears, canOverrideSubjectRule }: Props) {
    const { locale, t, localized, formatNumber } = useLocale();
    const assignDialog = useResourceDialog<AssignmentRow>();
    const classTeacherDialog = useResourceDialog<never>();
    const [closingAssignment, setClosingAssignment] = useState<AssignmentRow | null>(null);

    const teacherName = (tp?: TeacherOption | null): string => {
        const sp = tp?.staff_profile;
        if (!sp) return '—';
        const ar = `${sp.first_name_ar ?? ''} ${sp.last_name_ar ?? ''}`.trim();
        const en = `${sp.first_name_en ?? ''} ${sp.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const form = useForm({
        teacher_profile_id: String(teachers[0]?.id ?? ''),
        subject_id: String(subjects[0]?.id ?? ''),
        school_class_id: String(classes[0]?.id ?? ''),
        academic_year_id: String(academicYears[0]?.id ?? ''),
        weekly_periods: 4,
        is_co_teacher: false,
        override_subject_rule: false,
        effective_from: new Date().toISOString().slice(0, 10),
    });

    const classTeacherForm = useForm({
        school_class_id: String(classes[0]?.id ?? ''),
        teacher_profile_id: String(teachers[0]?.id ?? ''),
        academic_year_id: String(academicYears[0]?.id ?? ''),
        effective_from: new Date().toISOString().slice(0, 10),
    });

    const openAssign = () => {
        form.reset();
        form.clearErrors();
        assignDialog.openCreate();
    };

    const openClassTeacher = () => {
        classTeacherForm.reset();
        classTeacherForm.clearErrors();
        classTeacherDialog.openCreate();
    };

    const submitAssignment = (e: FormEvent) => {
        e.preventDefault();
        form.post('/staff/teaching-assignments', {
            onSuccess: () => {
                form.reset();
                assignDialog.close();
            },
        });
    };

    const submitClassTeacher = (e: FormEvent) => {
        e.preventDefault();
        classTeacherForm.post('/staff/class-teachers', {
            onSuccess: () => {
                classTeacherForm.reset();
                classTeacherDialog.close();
            },
        });
    };

    const handleCloseAssignment = () => {
        if (!closingAssignment) return;
        router.patch(
            `/staff/teaching-assignments/${closingAssignment.id}/close`,
            {},
            { onFinish: () => setClosingAssignment(null) },
        );
    };

    useBreadcrumbs([
        { title: t('staff.section'), href: '/staff' },
        { title: t('navigation.teaching_assignments'), href: '/staff/teaching-assignments' },
    ]);

    return (
        <>
            <Head title={t('staff.assignments.title')} />
            <PageHeader
                title={t('staff.assignments.title')}
                description={t('staff.assignments.description')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" onClick={openClassTeacher}>
                            <UserCheck className="me-1.5 h-4 w-4" />
                            {t('staff.assignments.class_teacher')}
                        </Button>
                        <Button onClick={openAssign}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.assignments.create')}
                        </Button>
                    </div>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.teaching_assignments')} ({formatNumber(assignments.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {assignments.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        assignments.data.map((a) => (
                            <div key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{teacherName(a.teacher_profile)}</span>
                                        <Badge variant="outline">{localized(a.subject)}</Badge>
                                        <Badge variant="secondary">{localized(a.school_class)}</Badge>
                                        {a.is_co_teacher && <Badge>{t('staff.assignments.co_teacher')}</Badge>}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(a.academic_year)}
                                        {a.weekly_periods ? ` · ${formatNumber(a.weekly_periods)} ${t('staff.assignments.weekly_periods')}` : ''}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={a.is_active ? 'active' : 'archived'} />
                                    {a.is_active && (
                                        <Button size="sm" variant="outline" onClick={() => setClosingAssignment(a)}>
                                            {t('actions.close')}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={assignDialog.isOpen}
                onOpenChange={assignDialog.setOpen}
                title={t('staff.assignments.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submitAssignment}
                onReset={() => {
                    form.reset();
                    form.clearErrors();
                }}
            >
                <FormField label={t('navigation.teachers')} required error={form.errors.teacher_profile_id}>
                    <select
                        value={form.data.teacher_profile_id}
                        onChange={(e) => form.setData('teacher_profile_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {teachers.map((tp) => (
                            <option key={tp.id} value={tp.id}>
                                {teacherName(tp)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.subject')} required error={form.errors.subject_id}>
                    <select
                        value={form.data.subject_id}
                        onChange={(e) => form.setData('subject_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {subjects.map((s) => (
                            <option key={s.id} value={s.id}>
                                {localized(s)} ({s.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.academic_classes')} required error={form.errors.school_class_id}>
                    <select
                        value={form.data.school_class_id}
                        onChange={(e) => form.setData('school_class_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {localized(c)} ({c.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.academic_year')} required>
                    <select
                        value={form.data.academic_year_id}
                        onChange={(e) => form.setData('academic_year_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('staff.assignments.weekly_periods')}>
                    <Input
                        type="number"
                        min={1}
                        max={40}
                        value={form.data.weekly_periods}
                        onChange={(e) => form.setData('weekly_periods', Number(e.target.value))}
                    />
                </FormField>
                <label className="flex items-center gap-2 text-xs">
                    <input
                        type="checkbox"
                        checked={form.data.is_co_teacher}
                        onChange={(e) => form.setData('is_co_teacher', e.target.checked)}
                    />
                    <span>{t('staff.assignments.co_teacher')}</span>
                </label>
                {canOverrideSubjectRule && (
                    <label className="flex items-center gap-2 text-xs">
                        <input
                            type="checkbox"
                            checked={form.data.override_subject_rule}
                            onChange={(e) => form.setData('override_subject_rule', e.target.checked)}
                        />
                        <span>{t('staff.assignments.override_subject')}</span>
                    </label>
                )}
            </FormDialog>

            <FormDialog
                open={classTeacherDialog.isOpen}
                onOpenChange={classTeacherDialog.setOpen}
                title={t('staff.assignments.class_teacher')}
                submitLabel={t('actions.save')}
                size="sm"
                processing={classTeacherForm.processing}
                isDirty={classTeacherForm.isDirty}
                onSubmit={submitClassTeacher}
                onReset={() => {
                    classTeacherForm.reset();
                    classTeacherForm.clearErrors();
                }}
            >
                <FormField label={t('navigation.academic_classes')} required error={classTeacherForm.errors.school_class_id}>
                    <select
                        value={classTeacherForm.data.school_class_id}
                        onChange={(e) => classTeacherForm.setData('school_class_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {localized(c)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.teachers')} required error={classTeacherForm.errors.teacher_profile_id}>
                    <select
                        value={classTeacherForm.data.teacher_profile_id}
                        onChange={(e) => classTeacherForm.setData('teacher_profile_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {teachers.map((tp) => (
                            <option key={tp.id} value={tp.id}>
                                {teacherName(tp)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={closingAssignment !== null}
                onOpenChange={(open) => {
                    if (!open) setClosingAssignment(null);
                }}
                title={t('actions.close')}
                description={
                    closingAssignment
                        ? `${teacherName(closingAssignment.teacher_profile)} — ${localized(closingAssignment.subject)} · ${localized(closingAssignment.school_class)}`
                        : ''
                }
                confirmLabel={t('actions.close')}
                destructive
                onConfirm={handleCloseAssignment}
            />
        </>
    );
}
