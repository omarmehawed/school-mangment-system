import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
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
    const { t, localized, formatDate } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        start_date: '',
        end_date: '',
        is_current: true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/academic-years', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: t('school_setup.academic_years.title'), href: '/school-setup/academic-years' },
    ]);

    return (
        <>
            <Head title={t('school_setup.academic_years.title')} />
            <PageHeader
                title={t('school_setup.academic_years.title')}
                description={t('school_setup.academic_years.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('school_setup.academic_years.create')}
                    </Button>
                }
            />

            <div className="space-y-4">
                {academicYears.length === 0 ? (
                    <Card>
                        <CardContent className="py-8 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent>
                    </Card>
                ) : (
                    academicYears.map((year) => (
                        <Card key={year.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <div className="flex flex-wrap items-center gap-2">
                                    <CardTitle className="text-base">{localized(year)}</CardTitle>
                                    <Badge variant="outline">{year.code}</Badge>
                                    {year.is_current && <Badge>{t('common.current')}</Badge>}
                                    <StatusBadge status={year.status} />
                                </div>
                                {!year.is_current && (
                                    <Button size="sm" variant="outline" onClick={() => router.post(`/school-setup/academic-years/${year.id}/current`)}>
                                        {t('school_setup.academic_years.set_current')}
                                    </Button>
                                )}
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                <p className="text-xs text-muted-foreground">
                                    {formatDate(year.start_date)} → {formatDate(year.end_date)}
                                </p>
                                {year.terms.length > 0 && (
                                    <div className="grid gap-2 pt-2 sm:grid-cols-2">
                                        {year.terms.map((term) => (
                                            <div key={term.id} className="rounded border p-2 text-xs">
                                                <div className="font-medium">{localized(term)}</div>
                                                <div className="text-muted-foreground">
                                                    {formatDate(term.start_date)} → {formatDate(term.end_date)}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('school_setup.academic_years.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('common.name_en')} required error={errors.name_en}>
                    <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} placeholder="2026-2027" required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={errors.name_ar}>
                    <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} placeholder="2026-2027" required />
                </FormField>
                <FormField label={t('common.code')} required error={errors.code}>
                    <Input value={data.code} onChange={(e) => setData('code', e.target.value)} placeholder="AY-2026-27" required />
                </FormField>
                <FormField label={t('common.start_date')} required error={errors.start_date}>
                    <Input type="date" value={data.start_date} onChange={(e) => setData('start_date', e.target.value)} required />
                </FormField>
                <FormField label={t('common.end_date')} required error={errors.end_date}>
                    <Input type="date" value={data.end_date} onChange={(e) => setData('end_date', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
