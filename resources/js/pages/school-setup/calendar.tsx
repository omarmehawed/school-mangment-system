import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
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
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        event_type: 'official_holiday',
        branch_id: '',
        start_date: '',
        end_date: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/calendar', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: locale === 'ar' ? 'التقويم المدرسي' : 'School Calendar', href: '/school-setup/calendar' }]}>
            <Head title={locale === 'ar' ? 'التقويم المدرسي' : 'School Calendar'} />
            <PageHeader
                title={locale === 'ar' ? 'التقويم المدرسي والعطلات' : 'School Calendar & Holidays'}
                description={locale === 'ar' ? 'إدارة العطلات الرسمية وأحداث المدرسة وإغلاقات الفروع' : 'Manage official holidays, school closures, and academic events'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'جدول الأحداث' : 'Calendar Agenda'} ({events.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {events.map((ev) => (
                            <div key={ev.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{locale === 'ar' ? ev.name_ar : ev.name_en}</span>
                                        <Badge variant="outline">{ev.event_type}</Badge>
                                        <StatusBadge status={ev.status} />
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {ev.start_date.slice(0, 10)} → {ev.end_date.slice(0, 10)} ·{' '}
                                        {ev.branch ? (locale === 'ar' ? ev.branch.name_ar : ev.branch.name_en) : 'All Branches'}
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
                                                Publish
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() => router.delete(`/school-setup/calendar/${ev.id}`)}
                                            >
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
                                            Cancel Event
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'إضافة حدث أو عطلة' : 'Create Calendar Event'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Event Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                            </FormField>
                            <FormField label="Event Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                            </FormField>
                            <FormField label="Type">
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
                            <FormField label="Branch Scope">
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => setData('branch_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="">All Branches</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {locale === 'ar' ? b.name_ar : b.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Start Date" required error={errors.start_date}>
                                <Input type="date" value={data.start_date} onChange={(e) => setData('start_date', e.target.value)} required />
                            </FormField>
                            <FormField label="End Date" required error={errors.end_date}>
                                <Input type="date" value={data.end_date} onChange={(e) => setData('end_date', e.target.value)} required />
                            </FormField>
                            <Button type="submit" disabled={processing} className="w-full">
                                {t('actions.create')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AdministrationLayout>
    );
}
