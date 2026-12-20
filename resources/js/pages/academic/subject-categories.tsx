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

type CategoryRow = { id: number; name_en: string; name_ar: string; code: string; status: string; subjects_count: number };

export default function SubjectCategoriesPage({ categories }: { categories: CategoryRow[] }) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        display_order: categories.length + 1,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/subject-categories', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Subject Categories', href: '/academic/subject-categories' }]}>
            <Head title="Subject Categories" />
            <PageHeader
                title={locale === 'ar' ? 'تصنيفات المواد الدراسية' : 'Subject Categories'}
                description={locale === 'ar' ? 'تصنيفات قابلة للتخصيص لتنظيم المواد الدراسية' : 'Configurable bilingual categories for grouping school subjects'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Categories ({categories.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {categories.map((c) => (
                            <div key={c.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div className="flex items-center gap-2 font-medium">
                                    <span>{locale === 'ar' ? c.name_ar : c.name_en}</span>
                                    <Badge variant="outline">{c.code}</Badge>
                                    <span className="text-xs text-muted-foreground">({c.subjects_count} subjects)</span>
                                </div>
                                <StatusBadge status={c.status} />
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Category</CardTitle>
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
