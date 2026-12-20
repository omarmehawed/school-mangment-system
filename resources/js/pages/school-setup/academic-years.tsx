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

type TermRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    sequence: number;
    start_date: string;
    end_date: string;
    status: string;
};

type YearRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    start_date: string;
    end_date: string;
    status: string;
    is_current: boolean;
    terms: TermRow[];
};

export default function AcademicYearsPage({ academicYears }: { academicYears: YearRow[] }) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        start_date: '',
        end_date: '',
        is_current: true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/academic-years', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: locale === 'ar' ? 'السنوات الدراسية' : 'Academic Years', href: '/school-setup/academic-years' }]}>
            <Head title={locale === 'ar' ? 'السنوات الدراسية' : 'Academic Years'} />
            <PageHeader
                title={locale === 'ar' ? 'السنوات والفصول الدراسية' : 'Academic Years & Terms'}
                description={locale === 'ar' ? 'إدارة السنوات الدراسية والفصول مع حفظ السجل التاريخي' : 'Configure academic years, current year, and non-overlapping academic terms'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    {academicYears.map((year) => (
                        <Card key={year.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <div className="flex flex-wrap items-center gap-2">
                                    <CardTitle className="text-base">{locale === 'ar' ? year.name_ar : year.name_en}</CardTitle>
                                    <Badge variant="outline">{year.code}</Badge>
                                    {year.is_current && <Badge>Current</Badge>}
                                    <StatusBadge status={year.status} />
                                </div>
                                {!year.is_current && (
                                    <Button size="sm" variant="outline" onClick={() => router.post(`/school-setup/academic-years/${year.id}/current`)}>
                                        Set Current
                                    </Button>
                                )}
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                <p className="text-xs text-muted-foreground">
                                    {year.start_date.slice(0, 10)} → {year.end_date.slice(0, 10)}
                                </p>
                                {year.terms.length > 0 && (
                                    <div className="grid gap-2 pt-2 sm:grid-cols-2">
                                        {year.terms.map((term) => (
                                            <div key={term.id} className="rounded border p-2 text-xs">
                                                <div className="font-medium">{locale === 'ar' ? term.name_ar : term.name_en}</div>
                                                <div className="text-muted-foreground">
                                                    {term.start_date.slice(0, 10)} → {term.end_date.slice(0, 10)}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'إضافة سنة دراسية' : 'Create Academic Year'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} placeholder="2026-2027" required />
                            </FormField>
                            <FormField label="Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} placeholder="2026-2027" required />
                            </FormField>
                            <FormField label="Code" required error={errors.code}>
                                <Input value={data.code} onChange={(e) => setData('code', e.target.value)} placeholder="AY-2026-27" required />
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
