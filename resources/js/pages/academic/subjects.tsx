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

type SubjectRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    subject_type: string;
    status: string;
    category?: { name_en: string; name_ar: string } | null;
    academic_department?: { name_en: string; name_ar: string } | null;
};

type Props = {
    subjects: { data: SubjectRow[]; total: number };
    categories: { id: number; name_en: string; name_ar: string }[];
    departments: { id: number; name_en: string; name_ar: string }[];
    subjectTypes: string[];
};

export default function SubjectsPage({ subjects, categories, departments, subjectTypes }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        subject_category_id: '',
        academic_department_id: '',
        subject_type: 'core',
        display_order: 1,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/subjects', { onSuccess: () => reset('name_en', 'name_ar', 'code') });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: t('navigation.subjects'), href: '/academic/subjects' }]}>
            <Head title={t('navigation.subjects')} />
            <PageHeader
                title={t('navigation.subjects')}
                description={locale === 'ar' ? 'إدارة المواد الدراسية القابلة لإعادة الاستخدام في المدرسة' : 'Reusable school subjects linked to categories and academic departments'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Subjects ({subjects.total})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {subjects.data.map((s) => (
                            <div key={s.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{locale === 'ar' ? s.name_ar : s.name_en}</span>
                                        <Badge variant="outline">{s.code}</Badge>
                                        <Badge variant="secondary">{s.subject_type}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {s.category ? (locale === 'ar' ? s.category.name_ar : s.category.name_en) : 'Uncategorized'}
                                    </div>
                                </div>
                                <StatusBadge status={s.status} />
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Subject</CardTitle>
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
                            <FormField label="Type">
                                <select
                                    value={data.subject_type}
                                    onChange={(e) => setData('subject_type', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {subjectTypes.map((st) => (
                                        <option key={st} value={st}>
                                            {st}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Category">
                                <select
                                    value={data.subject_category_id}
                                    onChange={(e) => setData('subject_category_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="">—</option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {locale === 'ar' ? c.name_ar : c.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Academic Department">
                                <select
                                    value={data.academic_department_id}
                                    onChange={(e) => setData('academic_department_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="">—</option>
                                    {departments.map((d) => (
                                        <option key={d.id} value={d.id}>
                                            {locale === 'ar' ? d.name_ar : d.name_en}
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
