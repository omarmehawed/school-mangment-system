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
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type CategoryRow = { id: number; name_en: string; name_ar: string; code: string; status: string; subjects_count: number };

export default function SubjectCategoriesPage({ categories }: { categories: CategoryRow[] }) {
    const { t, localized, formatNumber } = useLocale();
    const dialog = useResourceDialog<CategoryRow>();
    const { data, setData, post, put, processing, reset, isDirty, errors, clearErrors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        display_order: categories.length + 1,
        status: 'active',
    });

    const openCreate = () => {
        clearErrors();
        setData({ name_en: '', name_ar: '', code: '', display_order: categories.length + 1, status: 'active' });
        dialog.openCreate();
    };

    const openEdit = (c: CategoryRow) => {
        clearErrors();
        setData({ name_en: c.name_en, name_ar: c.name_ar, code: c.code, display_order: 1, status: c.status });
        dialog.openEdit(c);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.editingItem) {
            put(`/academic/subject-categories/${dialog.editingItem.id}`, {
                onSuccess: () => {
                    reset();
                    dialog.close();
                },
            });
            return;
        }
        post('/academic/subject-categories', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.subject_categories.title'), href: '/academic/subject-categories' },
    ]);

    return (
        <>
            <Head title={t('academic.subject_categories.title')} />
            <PageHeader
                title={t('academic.subject_categories.title')}
                description={t('academic.subject_categories.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        {t('academic.subject_categories.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.subject_categories.list', { count: formatNumber(categories.length) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {categories.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        categories.map((c) => (
                            <div key={c.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div className="flex items-center gap-2 font-medium">
                                    <span>{localized(c)}</span>
                                    <Badge variant="outline">{c.code}</Badge>
                                    <span className="text-xs text-muted-foreground">
                                        ({formatNumber(c.subjects_count)} {t('navigation.subjects')})
                                    </span>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={c.status} />
                                    <Button size="sm" variant="outline" onClick={() => openEdit(c)}>
                                        {t('actions.edit')}
                                    </Button>
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={dialog.isEdit ? t('actions.edit') : t('academic.subject_categories.create')}
                submitLabel={dialog.isEdit ? t('actions.save') : t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('common.name_en')} required error={errors.name_en}>
                    <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={errors.name_ar}>
                    <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={errors.code}>
                    <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
