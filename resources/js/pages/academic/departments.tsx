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

type DeptRow = { id: number; name_en: string; name_ar: string; code: string; status: string; subjects_count: number };

export default function AcademicDepartmentsPage({ departments }: { departments: DeptRow[] }) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        display_order: departments.length + 1,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/departments', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Academic Departments', href: '/academic/departments' }]}>
            <Head title="Academic Departments" />
            <PageHeader
                title={locale === 'ar' ? 'الأقسام الأكاديمية' : 'Academic Departments'}
                description={locale === 'ar' ? 'الأقسام التعليمية المسؤولة عن المواد الدراسية' : 'Subject-focused educational departments (distinct from administrative departments)'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Academic Departments ({departments.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {departments.map((d) => (
                            <div key={d.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div className="flex items-center gap-2 font-medium">
                                    <span>{locale === 'ar' ? d.name_ar : d.name_en}</span>
                                    <Badge variant="outline">{d.code}</Badge>
                                    <span className="text-xs text-muted-foreground">({d.subjects_count} subjects)</span>
                                </div>
                                <StatusBadge status={d.status} />
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Academic Department</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                            </FormField>
                            <FormField label="Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                            </FormField>
                            <FormField label="Code" required error={errors.code}>
                                <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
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
