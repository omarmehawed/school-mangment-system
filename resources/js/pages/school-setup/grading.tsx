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

type PolicyRow = {
    id: number;
    name_en: string;
    name_ar: string;
    grading_system: string;
    min_score: string;
    max_score: string;
    passing_score: string;
    status: string;
    scales: { id: number; label: string; min_score: string; max_score: string }[];
    components: { id: number; name_en: string; name_ar: string; weight: string }[];
};

export default function GradingPoliciesPage({
    policies,
    gradingSystems,
}: {
    policies: PolicyRow[];
    gradingSystems: string[];
}) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        grading_system: 'percentage',
        min_score: 0,
        max_score: 100,
        passing_score: 50,
        decimal_precision: 2,
        rounding_rule: 'half_up',
        scales: [
            { label: 'A', min_score: 90, max_score: 100 },
            { label: 'B', min_score: 80, max_score: 89.99 },
            { label: 'C', min_score: 70, max_score: 79.99 },
            { label: 'D', min_score: 50, max_score: 69.99 },
            { label: 'F', min_score: 0, max_score: 49.99 },
        ],
        components: [
            { name_en: 'Homework', name_ar: 'الواجبات المنزلية', weight: 20 },
            { name_en: 'Mid-Term', name_ar: 'اختبار منتصف الفصل', weight: 30 },
            { name_en: 'Final Exam', name_ar: 'الاختبار النهائي', weight: 50 },
        ],
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/grading', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: locale === 'ar' ? 'سياسات التقييم' : 'Grading Policies', href: '/school-setup/grading' }]}>
            <Head title={locale === 'ar' ? 'سياسات التقييم' : 'Grading Policies'} />
            <PageHeader
                title={locale === 'ar' ? 'إعدادات التقييم والدرجات' : 'Grading Configuration'}
                description={locale === 'ar' ? 'تحديد نظام الدرجات ومقاييس التقدير وأوزان التقييم' : 'Configure grading systems, scales, and weighted assessment components'}
            />

            <div className="grid gap-6 lg:grid-cols-2">
                <div className="space-y-4">
                    {policies.map((p) => (
                        <Card key={p.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">{locale === 'ar' ? p.name_ar : p.name_en}</CardTitle>
                                <div className="flex gap-2">
                                    <Badge variant="outline">{p.grading_system}</Badge>
                                    <StatusBadge status={p.status} />
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-2 text-xs">
                                <p>
                                    Range: {p.min_score} – {p.max_score} · Passing: {p.passing_score}
                                </p>
                                <div className="flex flex-wrap gap-1.5">
                                    {p.components.map((c) => (
                                        <Badge key={c.id} variant="secondary">
                                            {locale === 'ar' ? c.name_ar : c.name_en}: {c.weight}%
                                        </Badge>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'إنشاء سياسة تقييم' : 'Create Grading Policy'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Policy Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                            </FormField>
                            <FormField label="Policy Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                            </FormField>
                            <FormField label="Grading System">
                                <select
                                    value={data.grading_system}
                                    onChange={(e) => setData('grading_system', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {gradingSystems.map((gs) => (
                                        <option key={gs} value={gs}>
                                            {gs}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <div className="grid grid-cols-3 gap-2">
                                <FormField label="Min Score">
                                    <Input type="number" value={data.min_score} onChange={(e) => setData('min_score', Number(e.target.value))} />
                                </FormField>
                                <FormField label="Max Score">
                                    <Input type="number" value={data.max_score} onChange={(e) => setData('max_score', Number(e.target.value))} />
                                </FormField>
                                <FormField label="Passing">
                                    <Input
                                        type="number"
                                        value={data.passing_score}
                                        onChange={(e) => setData('passing_score', Number(e.target.value))}
                                    />
                                </FormField>
                            </div>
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
