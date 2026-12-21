import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type OfferingRow = {
    id: number;
    offering_type: string;
    status: string;
    academic_year?: { name_en: string; name_ar: string };
    branch?: { name_en: string; name_ar: string };
    grade_level?: { name_en: string; name_ar: string };
    subject?: { name_en: string; name_ar: string; code: string };
};

type Props = {
    offerings: { data: OfferingRow[]; total: number };
    academicYears: { id: number; name_en: string; name_ar: string }[];
    branches: { id: number; name_en: string; name_ar: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string }[];
    subjects: { id: number; name_en: string; name_ar: string; code: string }[];
    offeringTypes: string[];
};

export default function SubjectOfferingsPage({ offerings, academicYears, branches, gradeLevels, subjects, offeringTypes }: Props) {
    const { t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        academic_year_id: String(academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        subject_id: String(subjects[0]?.id ?? ''),
        offering_type: 'required',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/subject-offerings', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.offerings.title'), href: '/academic/subject-offerings' },
    ]);

    return (
        <>
            <Head title={t('academic.offerings.title')} />
            <PageHeader
                title={t('academic.offerings.title')}
                description={t('academic.offerings.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('academic.offerings.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.offerings.list', { count: formatNumber(offerings.total) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {offerings.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        offerings.data.map((o) => (
                            <div key={o.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{localized(o.subject)}</span>
                                        <Badge variant="outline">{enumLabel('offering_type', o.offering_type)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(o.academic_year)} · {localized(o.branch)} · {localized(o.grade_level)}
                                    </div>
                                </div>
                                <StatusBadge status={o.status} />
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('academic.offerings.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('academic.offerings.academic_year')} required error={errors.academic_year_id}>
                    <select
                        value={data.academic_year_id}
                        onChange={(e) => setData('academic_year_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.branch')} required error={errors.branch_id}>
                    <select
                        value={data.branch_id}
                        onChange={(e) => setData('branch_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {localized(b)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.grade_level')} required error={errors.grade_level_id}>
                    <select
                        value={data.grade_level_id}
                        onChange={(e) => setData('grade_level_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {gradeLevels.map((g) => (
                            <option key={g.id} value={g.id}>
                                {localized(g)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.subject')} required error={errors.subject_id}>
                    <select
                        value={data.subject_id}
                        onChange={(e) => setData('subject_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {subjects.map((s) => (
                            <option key={s.id} value={s.id}>
                                {localized(s)} ({s.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.offering_type')}>
                    <select
                        value={data.offering_type}
                        onChange={(e) => setData('offering_type', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {offeringTypes.map((ot) => (
                            <option key={ot} value={ot}>
                                {enumLabel('offering_type', ot)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>
        </>
    );
}
