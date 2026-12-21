import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type SchoolProfile = {
    name_en: string;
    name_ar: string;
    official_name: string | null;
    display_name: string | null;
    code: string;
    classification: string;
    educational_system: string | null;
    established_year: number | null;
    description_en: string | null;
    description_ar: string | null;
    supported_stages: string[] | null;
    status: string;
    email: string | null;
    primary_phone: string | null;
    alternative_phone: string | null;
    whatsapp: string | null;
    address: string | null;
    city: string | null;
    governorate: string | null;
    country: string | null;
    postal_code: string | null;
    website: string | null;
};

type Props = {
    school: SchoolProfile;
    classifications: string[];
    statuses: string[];
    availableStages: string[];
};

export default function SchoolProfilePage({ school, classifications, statuses, availableStages }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, put, processing, errors } = useForm({
        name_en: school.name_en,
        name_ar: school.name_ar,
        official_name: school.official_name ?? '',
        display_name: school.display_name ?? '',
        code: school.code,
        classification: school.classification,
        educational_system: school.educational_system ?? '',
        established_year: school.established_year ?? '',
        description_en: school.description_en ?? '',
        description_ar: school.description_ar ?? '',
        supported_stages: school.supported_stages ?? [],
        status: school.status,
        email: school.email ?? '',
        primary_phone: school.primary_phone ?? '',
        alternative_phone: school.alternative_phone ?? '',
        whatsapp: school.whatsapp ?? '',
        address: school.address ?? '',
        city: school.city ?? '',
        governorate: school.governorate ?? '',
        country: school.country ?? '',
        postal_code: school.postal_code ?? '',
        website: school.website ?? '',
    });

    const toggleStage = (stage: string) => {
        setData(
            'supported_stages',
            data.supported_stages.includes(stage)
                ? data.supported_stages.filter((s) => s !== stage)
                : [...data.supported_stages, stage],
        );
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put('/school-setup/profile');
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: locale === 'ar' ? 'ملف المدرسة' : 'School Profile', href: '/school-setup/profile' },
    ]);

    return (
        <>
            <Head title={locale === 'ar' ? 'ملف المدرسة' : 'School Profile'} />

            <PageHeader
                title={locale === 'ar' ? 'ملف المدرسة' : 'School Profile'}
                description={locale === 'ar' ? 'البيانات الأساسية ومعلومات التواصل والمراحل التعليمية' : 'Core school identity, classification, stages, and contact details'}
                badge={<StatusBadge status={school.status} />}
            />

            <form onSubmit={submit} className="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'المعلومات الأساسية' : 'General Information'}</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <FormField label={t('common.name_en')} required error={errors.name_en}>
                            <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                        </FormField>
                        <FormField label={t('common.name_ar')} required error={errors.name_ar}>
                            <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                        </FormField>
                        <FormField label={t('school_setup.profile.school_code')} required error={errors.code}>
                            <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                        </FormField>
                        <FormField label={t('school_setup.profile.classification')} required error={errors.classification}>
                            <select
                                value={data.classification}
                                onChange={(e) => setData('classification', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                {classifications.map((c) => (
                                    <option key={c} value={c}>
                                        {c}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('school_setup.profile.educational_system')} error={errors.educational_system}>
                            <Input value={data.educational_system} onChange={(e) => setData('educational_system', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.profile.established_year')} error={errors.established_year}>
                            <Input
                                type="number"
                                value={data.established_year}
                                onChange={(e) => setData('established_year', e.target.value)}
                            />
                        </FormField>
                        <FormField label={t('common.status')} error={errors.status}>
                            <select
                                value={data.status}
                                onChange={(e) => setData('status', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                {statuses.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('school_setup.profile.supported_stages')}>
                            <div className="flex flex-wrap gap-3 pt-1">
                                {availableStages.map((stage) => (
                                    <label key={stage} className="flex items-center gap-1.5 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={data.supported_stages.includes(stage)}
                                            onChange={() => toggleStage(stage)}
                                        />
                                        <span className="capitalize">{stage}</span>
                                    </label>
                                ))}
                            </div>
                        </FormField>
                        <FormField label={t('common.description_en')} className="md:col-span-2">
                            <Textarea value={data.description_en} onChange={(e) => setData('description_en', e.target.value)} />
                        </FormField>
                        <FormField label={t('common.description_ar')} className="md:col-span-2">
                            <Textarea dir="rtl" value={data.description_ar} onChange={(e) => setData('description_ar', e.target.value)} />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'معلومات التواصل' : 'Contact Information'}</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <FormField label={t('common.email')} error={errors.email}>
                            <Input type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.profile.primary_phone')} error={errors.primary_phone}>
                            <Input value={data.primary_phone} onChange={(e) => setData('primary_phone', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.profile.whatsapp')} error={errors.whatsapp}>
                            <Input value={data.whatsapp} onChange={(e) => setData('whatsapp', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.profile.website')} error={errors.website}>
                            <Input type="url" value={data.website} onChange={(e) => setData('website', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.profile.city')}>
                            <Input value={data.city} onChange={(e) => setData('city', e.target.value)} />
                        </FormField>
                        <FormField label={t('school_setup.profile.country')}>
                            <Input value={data.country} onChange={(e) => setData('country', e.target.value)} />
                        </FormField>
                        <FormField label={t('common.address')} className="md:col-span-3">
                            <Input value={data.address} onChange={(e) => setData('address', e.target.value)} />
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
