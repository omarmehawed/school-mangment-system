import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Localization = {
    default_locale: string;
    enabled_locales: string[];
    timezone: string;
    date_format: string;
    time_format: string;
    week_start_day: number;
    number_format: string;
    decimal_separator: string;
    thousands_separator: string;
    currency_code: string;
    secondary_calendar: string | null;
};

type Props = {
    localization: Localization;
    currencies: string[];
    timezones: string[];
};

export default function LocalizationPage({ localization, currencies, timezones }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, put, processing, errors } = useForm({
        ...localization,
        secondary_calendar: localization.secondary_calendar ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put('/school-setup/localization');
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: locale === 'ar' ? 'الإعدادات الإقليمية' : 'Localization', href: '/school-setup/localization' },
    ]);

    return (
        <>
            <Head title={locale === 'ar' ? 'الإعدادات الإقليمية' : 'Localization'} />
            <PageHeader
                title={locale === 'ar' ? 'إعدادات اللغة والمنطقة الزمنية' : 'Localization & Regional Settings'}
                description={locale === 'ar' ? 'اللغة الافتراضية والمنطقة الزمنية والتاريخ والعملة' : 'Default language, IANA timezone, date/number formats, and ISO currency'}
            />

            <form onSubmit={submit} className="space-y-4">
                <Card>
                    <CardContent className="grid gap-4 pt-6 md:grid-cols-3">
                        <FormField label={t('school_setup.localization.default_locale')} error={errors.default_locale}>
                            <select
                                value={data.default_locale}
                                onChange={(e) => setData('default_locale', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                <option value="en">English (LTR)</option>
                                <option value="ar">العربية (RTL)</option>
                            </select>
                        </FormField>
                        <FormField label={t('school_setup.localization.timezone')} error={errors.timezone}>
                            <select
                                value={data.timezone}
                                onChange={(e) => setData('timezone', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                {timezones.map((tz) => (
                                    <option key={tz} value={tz}>
                                        {tz}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('school_setup.localization.currency_code')} error={errors.currency_code}>
                            <select
                                value={data.currency_code}
                                onChange={(e) => setData('currency_code', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                {currencies.map((c) => (
                                    <option key={c} value={c}>
                                        {c}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('school_setup.localization.date_format')}>
                            <Input value={data.date_format} onChange={(e) => setData('date_format', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.localization.time_format')}>
                            <Input value={data.time_format} onChange={(e) => setData('time_format', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.localization.week_start_day')}>
                            <select
                                value={data.week_start_day}
                                onChange={(e) => setData('week_start_day', Number(e.target.value))}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                <option value={0}>Sunday</option>
                                <option value={1}>Monday</option>
                                <option value={6}>Saturday</option>
                            </select>
                        </FormField>
                    </CardContent>
                </Card>
                <Button type="submit" disabled={processing}>
                    {t('actions.save')}
                </Button>
            </form>
        </>
    );
}
