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

type EventRow = {
    id: number;
    name_en: string;
    name_ar: string;
    event_type: string;
    start_date: string;
    end_date: string;
    status: string;
    branch?: { name_en: string; name_ar: string } | null;
};

type Props = {
    events: EventRow[];
    branches: { id: number; name_en: string; name_ar: string }[];
    eventTypes: string[];
};

export default function SchoolCalendarPage({ events, branches, eventTypes }: Props) {
    const { t, localized, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const [eventToDelete, setEventToDelete] = useState<EventRow | null>(null);
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        name_en: '',
        name_ar: '',
        event_type: 'official_holiday',
        branch_id: '',
        start_date: '',
        end_date: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/calendar', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: t('school_setup.calendar.title'), href: '/school-setup/calendar' },
    ]);

    return (
        <>
            <Head title={t('school_setup.calendar.title')} />
            <PageHeader
                title={t('school_setup.calendar.title')}
                description={t('school_setup.calendar.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('school_setup.calendar.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('school_setup.calendar.events')} ({formatNumber(events.length)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {events.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        events.map((ev) => (
                            <div key={ev.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{localized(ev)}</span>
                                        <Badge variant="outline">{ev.event_type}</Badge>
                                        <StatusBadge status={ev.status} />
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(ev.start_date)} → {formatDate(ev.end_date)} ·{' '}
                                        {ev.branch ? localized(ev.branch) : t('staff.directory.all_branches')}
                                    </div>
                                </div>
                                <div className="flex gap-2">
                                    {ev.status === 'draft' && (
                                        <>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() => router.patch(`/school-setup/calendar/${ev.id}/status`, { status: 'published' })}
                                            >
                                                {t('actions.publish')}
                                            </Button>
                                            <Button size="sm" variant="destructive" onClick={() => setEventToDelete(ev)}>
                                                {t('actions.delete')}
                                            </Button>
                                        </>
                                    )}
                                    {ev.status === 'published' && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => router.patch(`/school-setup/calendar/${ev.id}/status`, { status: 'cancelled' })}
                                        >
                                            {t('actions.cancel')}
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
                title={t('school_setup.calendar.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('common.title_en')} required error={errors.name_en}>
                    <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.title_ar')} required error={errors.name_ar}>
                    <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.type')}>
                    <select
                        value={data.event_type}
                        onChange={(e) => setData('event_type', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {eventTypes.map((et) => (
                            <option key={et} value={et}>
                                {et}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('school_setup.branches.branch_scope')}>
                    <select
                        value={data.branch_id}
                        onChange={(e) => setData('branch_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{t('staff.directory.all_branches')}</option>
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {localized(b)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.start_date')} required error={errors.start_date}>
                    <Input type="date" value={data.start_date} onChange={(e) => setData('start_date', e.target.value)} required />
                </FormField>
                <FormField label={t('common.end_date')} required error={errors.end_date}>
                    <Input type="date" value={data.end_date} onChange={(e) => setData('end_date', e.target.value)} required />
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={eventToDelete !== null}
                onOpenChange={(open) => !open && setEventToDelete(null)}
                title={t('actions.delete')}
                description={eventToDelete ? localized(eventToDelete) : ''}
                confirmLabel={t('actions.delete')}
                destructive
                onConfirm={() => {
                    if (!eventToDelete) return;
                    router.delete(`/school-setup/calendar/${eventToDelete.id}`, {
                        onFinish: () => setEventToDelete(null),
                    });
                }}
            />
        </>
    );
}
