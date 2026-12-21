import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type PlanRow = {
    id: number;
    title: string;
    status: string;
    academic_year?: { name_en: string; name_ar?: string };
    branch?: { name_en: string; name_ar?: string };
    grade_level?: { name_en: string; name_ar?: string };
    items: { id: number; planned_start_date: string; planned_end_date: string; unit?: { name_en: string; name_ar?: string } }[];
};

type Props = {
    plans: PlanRow[];
    offerings: { id: number; subject?: { name_en: string; name_ar?: string }; grade_level?: { name_en: string; name_ar?: string } }[];
    versions: { id: number; version_number: string; curriculum?: { name_en: string; name_ar?: string } }[];
};

export default function TeachingPlansPage({ plans, offerings, versions }: Props) {
    const { t, localized, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        subject_offering_id: String(offerings[0]?.id ?? ''),
        curriculum_version_id: String(versions[0]?.id ?? ''),
        title: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/teaching-plans', {
            onSuccess: () => {
                reset('title');
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.teaching_plans.title'), href: '/academic/teaching-plans' },
    ]);

    return (
        <>
            <Head title={t('academic.teaching_plans.title')} />
            <PageHeader
                title={t('academic.teaching_plans.title')}
                description={t('academic.teaching_plans.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('academic.teaching_plans.create')}
                    </Button>
                }
            />

            <div className="space-y-3">
                {plans.length === 0 ? (
                    <Card>
                        <CardContent className="py-8 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent>
                    </Card>
                ) : (
                    plans.map((p) => (
                        <Card key={p.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">{p.title}</CardTitle>
                                <StatusBadge status={p.status} />
                            </CardHeader>
                            <CardContent className="text-xs text-muted-foreground">
                                {localized(p.academic_year)} · {localized(p.branch)} · {localized(p.grade_level)} ·{' '}
                                {formatNumber(p.items.length)} {t('academic.teaching_plans.unit')}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('academic.teaching_plans.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset('title')}
            >
                <FormField label={t('common.title_en')} required error={errors.title}>
                    <Input value={data.title} onChange={(e) => setData('title', e.target.value)} required />
                </FormField>
                <FormField label={t('academic.offerings.title')} required>
                    <select
                        value={data.subject_offering_id}
                        onChange={(e) => setData('subject_offering_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {offerings.map((o) => (
                            <option key={o.id} value={o.id}>
                                {localized(o.grade_level)} — {localized(o.subject)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.teaching_plans.curriculum_version')} required>
                    <select
                        value={data.curriculum_version_id}
                        onChange={(e) => setData('curriculum_version_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {versions.map((v) => (
                            <option key={v.id} value={v.id}>
                                {localized(v.curriculum)} (v{v.version_number})
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>
        </>
    );
}
