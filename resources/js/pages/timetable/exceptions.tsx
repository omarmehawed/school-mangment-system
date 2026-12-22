import { Head, router, useForm } from '@inertiajs/react';
import { Plus, XCircle } from 'lucide-react';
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

type ExceptionRow = {
    id: number;
    exception_date: string;
    exception_type: string;
    reason: string;
    status: string;
    version?: { name: string; code: string } | null;
    entry?: {
        school_class?: { name_en: string; name_ar: string } | null;
        requirement?: { subject_offering?: { subject?: { name_en: string; name_ar: string } | null } | null } | null;
    } | null;
    replacement_classroom?: { name: string; code: string } | null;
};

type Props = {
    exceptions: { data: ExceptionRow[]; total: number };
    publishedVersions: Array<{ id: number; name: string; code: string }>;
    entries: Array<{
        id: number;
        timetable_version_id: number;
        school_class?: { name_en: string; name_ar: string } | null;
        requirement?: { subject_offering?: { subject?: { name_en: string; name_ar: string } | null } | null } | null;
        period?: { period_name_en: string; period_name_ar: string } | null;
    }>;
    classrooms: Array<{ id: number; name: string; code: string }>;
    exceptionTypes: string[];
};

export default function TemporaryExceptionsPage({ exceptions, publishedVersions, entries, classrooms, exceptionTypes }: Props) {
    const { locale, t, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<ExceptionRow>();
    const [cancelling, setCancelling] = useState<ExceptionRow | null>(null);

    const form = useForm({
        timetable_version_id: String(publishedVersions[0]?.id ?? ''),
        timetable_entry_id: String(entries[0]?.id ?? ''),
        exception_date: new Date().toISOString().slice(0, 10),
        exception_type: 'room_changed',
        replacement_classroom_id: '',
        reason: '',
    });

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('navigation.tt_group_exceptions'), href: '/timetable/exceptions' },
        { title: t('tt.tabs.exceptions'), href: '/timetable/exceptions' },
    ]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/timetable/exceptions', {
            onSuccess: () => {
                form.reset('reason');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('tt.exceptions.title')} />
            <TimetableSectionTabs section="exceptions" />
            <PageHeader
                title={t('tt.exceptions.title')}
                actions={
                    <Button type="button" onClick={() => dialog.openCreate()} disabled={publishedVersions.length === 0}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('tt.exceptions.create')}
                    </Button>
                }
            />
            <TimetableSubNav group="exceptions" />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('tt.exceptions.title')} ({formatNumber(exceptions.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {exceptions.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        exceptions.data.map((ex) => (
                            <div key={ex.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{formatDate(ex.exception_date)}</span>
                                        <Badge variant="outline">{enumLabel('exception_type', ex.exception_type)}</Badge>
                                        <Badge variant={ex.status === 'active' ? 'default' : 'secondary'}>{ex.status}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {ex.entry?.school_class ? (locale === 'ar' ? ex.entry.school_class.name_ar : ex.entry.school_class.name_en) : '—'} ·{' '}
                                        {ex.reason}
                                    </div>
                                </div>
                                {ex.status === 'active' && (
                                    <Button type="button" size="sm" variant="ghost" onClick={() => setCancelling(ex)}>
                                        <XCircle className="h-4 w-4" />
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
                title={t('tt.exceptions.create')}
                submitLabel={t('actions.save')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
            >
                <FormField label={t('tt.builder.select_version')} required error={form.errors.timetable_version_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.timetable_version_id} onChange={(e) => form.setData('timetable_version_id', e.target.value)}>
                        {publishedVersions.map((v) => (
                            <option key={v.id} value={v.id}>
                                {v.name} ({v.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('tt.exceptions.session')} required error={form.errors.timetable_entry_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.timetable_entry_id} onChange={(e) => form.setData('timetable_entry_id', e.target.value)}>
                        {entries.map((en) => (
                            <option key={en.id} value={en.id}>
                                {en.school_class ? (locale === 'ar' ? en.school_class.name_ar : en.school_class.name_en) : ''} —{' '}
                                {en.requirement?.subject_offering?.subject ? (locale === 'ar' ? en.requirement.subject_offering.subject.name_ar : en.requirement.subject_offering.subject.name_en) : ''}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.exceptions.date')} required error={form.errors.exception_date}>
                        <Input type="date" value={form.data.exception_date} onChange={(e) => form.setData('exception_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('tt.exceptions.type')} required error={form.errors.exception_type}>
                        <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.exception_type} onChange={(e) => form.setData('exception_type', e.target.value)}>
                            {exceptionTypes.map((et) => (
                                <option key={et} value={et}>
                                    {enumLabel('exception_type', et)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <FormField label={t('tt.exceptions.replacement_room')} error={form.errors.replacement_classroom_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.replacement_classroom_id} onChange={(e) => form.setData('replacement_classroom_id', e.target.value)}>
                        <option value="">—</option>
                        {classrooms.map((rm) => (
                            <option key={rm.id} value={rm.id}>
                                {rm.name} ({rm.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('tt.exceptions.reason')} required error={form.errors.reason}>
                    <Input value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={cancelling !== null}
                onOpenChange={(o) => !o && setCancelling(null)}
                title={t('actions.cancel')}
                description={cancelling?.reason ?? ''}
                onConfirm={() => {
                    if (!cancelling) return;
                    router.patch(`/timetable/exceptions/${cancelling.id}/cancel`, {}, { onSuccess: () => setCancelling(null) });
                }}
            />
        </>
    );
}
