import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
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

type StaffOption = {
    id: number;
    employee_number: string;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};

type AssignmentRow = {
    id: number;
    scope_type: string;
    floor_label: string | null;
    effective_from: string;
    effective_to: string | null;
    is_active: boolean;
    staff_profile?: StaffOption | null;
    branch?: { name_en: string; name_ar: string } | null;
    academic_year?: { name_en: string; name_ar: string } | null;
    classes: { id: number; name_en: string; name_ar: string; code: string }[];
};

type Props = {
    assignments: AssignmentRow[];
    staffOptions: StaffOption[];
    branches: { id: number; name_en: string; name_ar: string }[];
    academicYears: { id: number; name_en: string; name_ar: string }[];
    classes: { id: number; name_en: string; name_ar: string; code: string }[];
    scopeTypes: string[];
};

export default function FloorSupervisorsPage({ assignments, staffOptions, branches, academicYears, classes, scopeTypes }: Props) {
    const { locale, t, localized, enumLabel, formatDate } = useLocale();
    const dialog = useResourceDialog<AssignmentRow>();
    const [endingAssignment, setEndingAssignment] = useState<AssignmentRow | null>(null);

    const staffName = (sp?: StaffOption | null): string => {
        if (!sp) return '—';
        const ar = `${sp.first_name_ar ?? ''} ${sp.last_name_ar ?? ''}`.trim();
        const en = `${sp.first_name_en ?? ''} ${sp.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const form = useForm({
        staff_profile_id: String(staffOptions[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        academic_year_id: String(academicYears[0]?.id ?? ''),
        scope_type: 'floor',
        floor_label: '',
        class_ids: [] as number[],
        effective_from: new Date().toISOString().slice(0, 10),
    });

    const openCreate = () => {
        form.reset('floor_label', 'class_ids');
        form.clearErrors();
        dialog.openCreate();
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/staff/floor-supervisors', {
            onSuccess: () => {
                form.reset('floor_label', 'class_ids');
                dialog.close();
            },
        });
    };

    const handleEnd = () => {
        if (!endingAssignment) return;
        router.patch(
            `/staff/floor-supervisors/${endingAssignment.id}/end`,
            {},
            { onFinish: () => setEndingAssignment(null) },
        );
    };

    useBreadcrumbs([
        { title: t('staff.section'), href: '/staff' },
        { title: t('navigation.floor_supervisors'), href: '/staff/floor-supervisors' },
    ]);

    return (
        <>
            <Head title={t('staff.floor_supervisors.title')} />
            <PageHeader
                title={t('staff.floor_supervisors.title')}
                description={t('staff.floor_supervisors.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('staff.floor_supervisors.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('staff.floor_supervisors.title')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {assignments.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        assignments.map((a) => (
                            <div key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{staffName(a.staff_profile)}</span>
                                        <Badge variant="outline">{enumLabel('floor_scope', a.scope_type)}</Badge>
                                        {a.floor_label && <Badge variant="secondary">{a.floor_label}</Badge>}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(a.branch)} · {localized(a.academic_year)} · {formatDate(a.effective_from)}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={a.is_active ? 'active' : 'archived'} />
                                    {a.is_active && (
                                        <Button size="sm" variant="outline" onClick={() => setEndingAssignment(a)}>
                                            {t('staff.floor_supervisors.end')}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('staff.floor_supervisors.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
                onReset={() => {
                    form.reset('floor_label', 'class_ids');
                    form.clearErrors();
                }}
            >
                <FormField label={t('staff.section')} required error={form.errors.staff_profile_id}>
                    <select
                        value={form.data.staff_profile_id}
                        onChange={(e) => form.setData('staff_profile_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {staffOptions.map((sp) => (
                            <option key={sp.id} value={sp.id}>
                                {staffName(sp)} ({sp.employee_number})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.branch')} required>
                    <select
                        value={form.data.branch_id}
                        onChange={(e) => form.setData('branch_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {localized(b)}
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
                <FormField label={t('staff.floor_supervisors.scope_type')} required>
                    <select
                        value={form.data.scope_type}
                        onChange={(e) => form.setData('scope_type', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {scopeTypes.map((st) => (
                            <option key={st} value={st}>
                                {enumLabel('floor_scope', st)}
                            </option>
                        ))}
                    </select>
                </FormField>
                {form.data.scope_type === 'floor' ? (
                    <FormField label={t('staff.floor_supervisors.floor_label')} required error={form.errors.floor_label}>
                        <Input value={form.data.floor_label} onChange={(e) => form.setData('floor_label', e.target.value)} />
                    </FormField>
                ) : (
                    <div className="max-h-40 space-y-1 overflow-y-auto rounded border p-2 text-xs">
                        {classes.map((c) => (
                            <label key={c.id} className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.class_ids.includes(c.id)}
                                    onChange={() =>
                                        form.setData(
                                            'class_ids',
                                            form.data.class_ids.includes(c.id)
                                                ? form.data.class_ids.filter((id) => id !== c.id)
                                                : [...form.data.class_ids, c.id],
                                        )
                                    }
                                />
                                <span>{localized(c)}</span>
                            </label>
                        ))}
                    </div>
                )}
                <FormField label={t('common.effective_from')} required>
                    <Input
                        type="date"
                        value={form.data.effective_from}
                        onChange={(e) => form.setData('effective_from', e.target.value)}
                        required
                    />
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={endingAssignment !== null}
                onOpenChange={(open) => {
                    if (!open) setEndingAssignment(null);
                }}
                title={t('staff.floor_supervisors.end')}
                description={endingAssignment ? staffName(endingAssignment.staff_profile) : ''}
                confirmLabel={t('staff.floor_supervisors.end')}
                destructive
                onConfirm={handleEnd}
            />
        </>
    );
}
