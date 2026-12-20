import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
import { useLocale } from '@/lib/i18n';

type PlanRow = {
    id: number;
    title: string;
    status: string;
    academic_year?: { name_en: string };
    branch?: { name_en: string };
    grade_level?: { name_en: string };
    items: { id: number; planned_start_date: string; planned_end_date: string; unit?: { name_en: string } }[];
};

type Props = {
    plans: PlanRow[];
    offerings: { id: number; subject?: { name_en: string }; grade_level?: { name_en: string } }[];
    versions: { id: number; version_number: string; curriculum?: { name_en: string } }[];
};

export default function TeachingPlansPage({ plans, offerings, versions }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        subject_offering_id: String(offerings[0]?.id ?? ''),
        curriculum_version_id: String(versions[0]?.id ?? ''),
        title: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/teaching-plans', { onSuccess: () => reset('title') });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Teaching Plans', href: '/academic/teaching-plans' }]}>
            <Head title="Teaching Plans" />
            <PageHeader
                title={locale === 'ar' ? 'خطط التدريس السنوية' : 'Teaching Plans Foundation'}
                description={locale === 'ar' ? 'توزيع وحدات المنهج على مدار السنة الدراسية' : 'Annual distribution plans linking subject offerings to curriculum versions'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-3 lg:col-span-2">
                    {plans.map((p) => (
                        <Card key={p.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">{p.title}</CardTitle>
                                <StatusBadge status={p.status} />
                            </CardHeader>
                            <CardContent className="text-xs text-muted-foreground">
                                {p.academic_year?.name_en} · {p.branch?.name_en} · {p.grade_level?.name_en} · {p.items.length} planned units
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Teaching Plan</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Plan Title" required error={errors.title}>
                                <Input value={data.title} onChange={(e) => setData('title', e.target.value)} required />
                            </FormField>
                            <FormField label="Subject Offering" required>
                                <select
                                    value={data.subject_offering_id}
                                    onChange={(e) => setData('subject_offering_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {offerings.map((o) => (
                                        <option key={o.id} value={o.id}>
                                            {o.grade_level?.name_en} — {o.subject?.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Curriculum Version" required>
                                <select
                                    value={data.curriculum_version_id}
                                    onChange={(e) => setData('curriculum_version_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {versions.map((v) => (
                                        <option key={v.id} value={v.id}>
                                            {v.curriculum?.name_en} (v{v.version_number})
                                        </option>
                                    ))}
                                </select>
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
