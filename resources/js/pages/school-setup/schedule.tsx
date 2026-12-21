import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ScheduleRow = {
    id: number;
    branch_id: number | null;
    working_days: number[];
    opening_time: string;
    closing_time: string;
    arrival_time: string | null;
    dismissal_time: string | null;
    branch?: { name_en: string; name_ar: string } | null;
};

const DAYS = [
    { id: 0, en: 'Sunday', ar: 'الأحد' },
    { id: 1, en: 'Monday', ar: 'الاثنين' },
    { id: 2, en: 'Tuesday', ar: 'الثلاثاء' },
    { id: 3, en: 'Wednesday', ar: 'الأربعاء' },
    { id: 4, en: 'Thursday', ar: 'الخميس' },
    { id: 5, en: 'Friday', ar: 'الجمعة' },
    { id: 6, en: 'Saturday', ar: 'السبت' },
];

export default function SchoolSchedulePage({
    schedules,
    branches,
}: {
    schedules: ScheduleRow[];
    branches: { id: number; name_en: string; name_ar: string }[];
}) {
    const { locale, t } = useLocale();
    const defaultSchedule = schedules.find((s) => s.branch_id === null);

    const { data, setData, put, processing, errors } = useForm({
        branch_id: '' as string | number,
        working_days: defaultSchedule?.working_days ?? [0, 1, 2, 3, 4],
        opening_time: defaultSchedule?.opening_time?.slice(0, 5) ?? '07:30',
        closing_time: defaultSchedule?.closing_time?.slice(0, 5) ?? '14:30',
        arrival_time: defaultSchedule?.arrival_time?.slice(0, 5) ?? '07:45',
        dismissal_time: defaultSchedule?.dismissal_time?.slice(0, 5) ?? '14:15',
    });

    const toggleDay = (day: number) => {
        setData(
            'working_days',
            data.working_days.includes(day)
                ? data.working_days.filter((d) => d !== day)
                : [...data.working_days, day].sort(),
        );
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put('/school-setup/schedule');
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: locale === 'ar' ? 'أيام وساعات العمل' : 'Working Days & Hours', href: '/school-setup/schedule' },
    ]);

    return (
        <>
            <Head title={locale === 'ar' ? 'أيام وساعات العمل' : 'Working Days & Hours'} />
            <PageHeader
                title={locale === 'ar' ? 'أيام العمل ومواعيد الدوام المدرسي' : 'Working Days & Operating Hours'}
                description={locale === 'ar' ? 'تحديد أيام العمل وساعات الدوام مع إمكانية تخصيص الفروع' : 'Configure school operating days, opening/closing hours, and branch overrides'}
            />

            <form onSubmit={submit} className="space-y-4">
                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'إعداد الجدول التشغيلي' : 'Operating Schedule'}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <FormField label={t('school_setup.branches.school_default_scope')}>
                            <select
                                value={data.branch_id}
                                onChange={(e) => setData('branch_id', e.target.value)}
                                className="h-9 max-w-sm rounded-md border bg-background px-3 text-sm"
                            >
                                <option value="">School Default</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {locale === 'ar' ? b.name_ar : b.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>

                        <div className="flex flex-wrap gap-3">
                            {DAYS.map((day) => (
                                <label key={day.id} className="flex items-center gap-2 rounded border px-3 py-1.5 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={data.working_days.includes(day.id)}
                                        onChange={() => toggleDay(day.id)}
                                    />
                                    <span>{locale === 'ar' ? day.ar : day.en}</span>
                                </label>
                            ))}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                            <FormField label={t('school_setup.schedule.start_time')} error={errors.opening_time}>
                                <Input type="time" value={data.opening_time} onChange={(e) => setData('opening_time', e.target.value)} />
                            </FormField>
                            <FormField label={t('school_setup.schedule.end_time')} error={errors.closing_time}>
                                <Input type="time" value={data.closing_time} onChange={(e) => setData('closing_time', e.target.value)} />
                            </FormField>
                            <FormField label={t('school_setup.schedule.arrival_time')}>
                                <Input type="time" value={data.arrival_time} onChange={(e) => setData('arrival_time', e.target.value)} />
                            </FormField>
                            <FormField label={t('school_setup.schedule.dismissal_time')}>
                                <Input type="time" value={data.dismissal_time} onChange={(e) => setData('dismissal_time', e.target.value)} />
                            </FormField>
                        </div>
                    </CardContent>
                </Card>

                <Button type="submit" disabled={processing}>
                    {t('actions.save')}
                </Button>
            </form>
        </>
    );
}
