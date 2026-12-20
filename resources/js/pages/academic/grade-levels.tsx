import { Head, useForm } from '@inertiajs/react';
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

type GradeRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    display_order: number;
    default_capacity: number;
    status: string;
    stage?: { name_en: string; name_ar: string };
};

export default function GradeLevelsPage({
    gradeLevels,
    stages,
}: {
    gradeLevels: GradeRow[];
    stages: { id: number; name_en: string; name_ar: string }[];
}) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        educational_stage_id: String(stages[0]?.id ?? ''),
        name_en: '',
        name_ar: '',
        code: '',
        display_order: gradeLevels.length + 1,
        default_capacity: 30,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/grade-levels', { onSuccess: () => reset('name_en', 'name_ar', 'code') });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Grade Levels', href: '/academic/grade-levels' }]}>
            <Head title="Grade Levels" />
            <PageHeader
                title={locale === 'ar' ? 'الصفوف الدراسية' : 'Grade Levels'}
                description={locale === 'ar' ? 'إدارة الصفوف الدراسية والسعة الافتراضية لكل صف' : 'Configure grade levels per educational stage and default capacity'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Grade Levels ({gradeLevels.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {gradeLevels.map((g) => (
                            <div key={g.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{locale === 'ar' ? g.name_ar : g.name_en}</span>
                                        <Badge variant="outline">{g.code}</Badge>
                                        <StatusBadge status={g.status} />
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {g.stage ? (locale === 'ar' ? g.stage.name_ar : g.stage.name_en) : ''} · Default Capacity: {g.default_capacity}
                                    </div>
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Grade Level</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Educational Stage" required error={errors.educational_stage_id}>
                                <select
                                    value={data.educational_stage_id}
                                    onChange={(e) => setData('educational_stage_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                    required
                                >
                                    <option value="">Select stage</option>
                                    {stages.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {locale === 'ar' ? s.name_ar : s.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                            </FormField>
                            <FormField label="Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                            </FormField>
                            <FormField label="Code" required error={errors.code}>
                                <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                            </FormField>
                            <FormField label="Default Capacity" required error={errors.default_capacity}>
                                <Input
                                    type="number"
                                    min={1}
                                    value={data.default_capacity}
                                    onChange={(e) => setData('default_capacity', Number(e.target.value))}
                                    required
                                />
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
