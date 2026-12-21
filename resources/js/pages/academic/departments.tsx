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

type DeptRow = { id: number; name_en: string; name_ar: string; code: string; status: string; subjects_count: number };

export default function AcademicDepartmentsPage({ departments }: { departments: DeptRow[] }) {
    const { t, localized, formatNumber } = useLocale();
    const dialog = useResourceDialog<DeptRow>();
    const { data, setData, post, put, processing, reset, isDirty, errors, clearErrors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        display_order: departments.length + 1,
        status: 'active',
    });

    const openCreate = () => {
        clearErrors();
        setData({ name_en: '', name_ar: '', code: '', display_order: departments.length + 1, status: 'active' });
        dialog.openCreate();
    };

    const openEdit = (d: DeptRow) => {
        clearErrors();
        setData({ name_en: d.name_en, name_ar: d.name_ar, code: d.code, display_order: 1, status: d.status });
        dialog.openEdit(d);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.editingItem) {
            put(`/academic/departments/${dialog.editingItem.id}`, {
                onSuccess: () => {
                    reset();
                    dialog.close();
                },
            });
            return;
        }
        post('/academic/departments', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.departments.title'), href: '/academic/departments' },
    ]);

    return (
        <>
            <Head title={t('academic.departments.title')} />
            <PageHeader
                title={t('academic.departments.title')}
                description={t('academic.departments.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        {t('academic.departments.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.departments.list', { count: formatNumber(departments.length) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {departments.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        departments.map((d) => (
                            <div key={d.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div className="flex items-center gap-2 font-medium">
                                    <span>{localized(d)}</span>
                                    <Badge variant="outline">{d.code}</Badge>
                                    <span className="text-xs text-muted-foreground">
                                        ({formatNumber(d.subjects_count)} {t('navigation.subjects')})
                                    </span>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={d.status} />
                                    <Button size="sm" variant="outline" onClick={() => openEdit(d)}>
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
                title={dialog.isEdit ? t('actions.edit') : t('academic.departments.create')}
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
