import { Head, router, useForm } from '@inertiajs/react';
import { Archive, Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { TimetableSectionTabs } from '@/components/timetable/timetable-section-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type ClassOpt = { id: number; name_en: string; name_ar: string; code: string; branch_id: number; academic_year_id: number; grade_level_id: number };
type OfferingOpt = { id: number; branch_id: number; academic_year_id: number; grade_level_id: number; subject?: { name_en: string; name_ar: string } | null };

type ReqRow = {
    id: number;
    weekly_periods_required: number;
    max_periods_per_day: number | null;
    required_classroom_type: string | null;
    requires_physical_classroom: boolean;
    delivery_mode: string;
    status: string;
    teaching_assignments_count: number;
    school_class?: { name_en: string; name_ar: string; code: string } | null;
    subject_offering?: { subject?: { name_en: string; name_ar: string } | null } | null;
};

type Props = {
    requirements: { data: ReqRow[]; total: number };
    classes: ClassOpt[];
    offerings: OfferingOpt[];
    classroomTypes: string[];
    deliveryModes: string[];
};

export default function ClassSubjectRequirementsPage({ requirements, classes, offerings, classroomTypes, deliveryModes }: Props) {
    const { locale, t, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog<ReqRow>();
    const [archiving, setArchiving] = useState<ReqRow | null>(null);

    const form = useForm({
        school_class_id: String(classes[0]?.id ?? ''),
        subject_offering_id: String(offerings[0]?.id ?? ''),
        weekly_periods_required: 4,
        max_periods_per_day: 2,
        required_classroom_type: '',
        requires_physical_classroom: true,
        delivery_mode: 'in_person',
    });

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('navigation.tt_group_setup'), href: '/timetable/templates' },
        { title: t('tt.tabs.requirements'), href: '/timetable/requirements' },
    ]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/timetable/requirements', {
            onSuccess: () => dialog.close(),
        });
    };

    return (
        <>
            <Head title={t('navigation.tt_requirements')} />
            <TimetableSectionTabs section="setup" />
            <PageHeader
                title={t('navigation.tt_requirements')}
                actions={
                    <Button type="button" onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('tt.requirements.create')}
                    </Button>
                }
            />
            <TimetableSubNav group="assignments" />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.tt_requirements')} ({formatNumber(requirements.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {requirements.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        requirements.data.map((req) => (
                            <div key={req.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{req.school_class ? (locale === 'ar' ? req.school_class.name_ar : req.school_class.name_en) : '—'}</span>
                                        <span>·</span>
                                        <span>
                                            {req.subject_offering?.subject
                                                ? locale === 'ar'
                                                    ? req.subject_offering.subject.name_ar
                                                    : req.subject_offering.subject.name_en
                                                : '—'}
                                        </span>
                                        <Badge variant="outline">{enumLabel('delivery_mode', req.delivery_mode)}</Badge>
                                        <Badge variant="secondary">
                                            {t('tt.requirements.weekly_periods')}: {formatNumber(req.weekly_periods_required)}
                                        </Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {t('tt.builder.teachers')}: {formatNumber(req.teaching_assignments_count)}
                                        {req.required_classroom_type ? ` · ${t('tt.requirements.room_type')}: ${req.required_classroom_type}` : ''}
                                    </div>
                                </div>
                                {req.status === 'active' && (
                                    <Button type="button" size="sm" variant="ghost" onClick={() => setArchiving(req)}>
                                        <Archive className="h-4 w-4" />
                                    </Button>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('tt.requirements.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
            >
                <FormField label={t('tt.builder.select_class')} required error={form.errors.school_class_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.school_class_id} onChange={(e) => form.setData('school_class_id', e.target.value)}>
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {locale === 'ar' ? c.name_ar : c.name_en} ({c.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.subject_offerings')} required error={form.errors.subject_offering_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.subject_offering_id} onChange={(e) => form.setData('subject_offering_id', e.target.value)}>
                        {offerings.map((o) => (
                            <option key={o.id} value={o.id}>
                                {o.subject ? (locale === 'ar' ? o.subject.name_ar : o.subject.name_en) : `#${o.id}`}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.requirements.weekly_periods')} required error={form.errors.weekly_periods_required}>
                        <Input type="number" min={1} max={20} value={form.data.weekly_periods_required} onChange={(e) => form.setData('weekly_periods_required', Number(e.target.value))} required />
                    </FormField>
                    <FormField label={t('tt.requirements.max_per_day')} error={form.errors.max_periods_per_day}>
                        <Input type="number" min={1} max={10} value={form.data.max_periods_per_day} onChange={(e) => form.setData('max_periods_per_day', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.requirements.delivery_mode')} required error={form.errors.delivery_mode}>
                        <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.delivery_mode} onChange={(e) => form.setData('delivery_mode', e.target.value)}>
                            {deliveryModes.map((dm) => (
                                <option key={dm} value={dm}>
                                    {enumLabel('delivery_mode', dm)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('tt.requirements.room_type')} error={form.errors.required_classroom_type}>
                        <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.required_classroom_type} onChange={(e) => form.setData('required_classroom_type', e.target.value)}>
                            <option value="">—</option>
                            {classroomTypes.map((ct) => (
                                <option key={ct} value={ct}>
                                    {ct}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={form.data.requires_physical_classroom} onChange={(e) => form.setData('requires_physical_classroom', e.target.checked)} />
                    <span>{t('tt.requirements.requires_room')}</span>
                </label>
            </FormDialog>

            <ConfirmDialog
                open={archiving !== null}
                onOpenChange={(open) => !open && setArchiving(null)}
                title={t('actions.archive')}
                description={archiving?.school_class ? (locale === 'ar' ? archiving.school_class.name_ar : archiving.school_class.name_en) : ''}
                onConfirm={() => {
                    if (!archiving) return;
                    router.patch(`/timetable/requirements/${archiving.id}/archive`, {}, { onSuccess: () => setArchiving(null) });
                }}
            />
        </>
    );
}
