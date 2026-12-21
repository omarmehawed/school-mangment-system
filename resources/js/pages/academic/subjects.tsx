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

type SubjectRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    subject_type: string;
    subject_category_id?: number | null;
    academic_department_id?: number | null;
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
    const { t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog<SubjectRow>();
    const { data, setData, post, put, processing, reset, isDirty, errors, clearErrors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        subject_category_id: '',
        academic_department_id: '',
        subject_type: 'core',
        display_order: 1,
        status: 'active',
    });

    const openCreate = () => {
        clearErrors();
        setData({
            name_en: '',
            name_ar: '',
            code: '',
            subject_category_id: '',
            academic_department_id: '',
            subject_type: 'core',
            display_order: 1,
            status: 'active',
        });
        dialog.openCreate();
    };

    const openEdit = (s: SubjectRow) => {
        clearErrors();
        setData({
            name_en: s.name_en,
            name_ar: s.name_ar,
            code: s.code,
            subject_category_id: s.subject_category_id ? String(s.subject_category_id) : '',
            academic_department_id: s.academic_department_id ? String(s.academic_department_id) : '',
            subject_type: s.subject_type,
            display_order: 1,
            status: s.status,
        });
        dialog.openEdit(s);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.editingItem) {
            put(`/academic/subjects/${dialog.editingItem.id}`, {
                onSuccess: () => {
                    reset();
                    dialog.close();
                },
            });
            return;
        }
        post('/academic/subjects', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.subjects.title'), href: '/academic/subjects' },
    ]);

    return (
        <>
            <Head title={t('academic.subjects.title')} />
            <PageHeader
                title={t('academic.subjects.title')}
                description={t('academic.subjects.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        {t('academic.subjects.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.subjects.list', { count: formatNumber(subjects.total) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {subjects.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        subjects.data.map((s) => (
                            <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{localized(s)}</span>
                                        <Badge variant="outline">{s.code}</Badge>
                                        <Badge variant="secondary">{enumLabel('subject_type', s.subject_type)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {s.category ? localized(s.category) : t('common.none')}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={s.status} />
                                    <Button size="sm" variant="outline" onClick={() => openEdit(s)}>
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
                title={dialog.isEdit ? t('actions.edit') : t('academic.subjects.create')}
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
                <FormField label={t('academic.subjects.subject_type')}>
                    <select
                        value={data.subject_type}
                        onChange={(e) => setData('subject_type', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {subjectTypes.map((st) => (
                            <option key={st} value={st}>
                                {enumLabel('subject_type', st)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.subjects.category')}>
                    <select
                        value={data.subject_category_id}
                        onChange={(e) => setData('subject_category_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{t('common.none')}</option>
                        {categories.map((c) => (
                            <option key={c.id} value={c.id}>
                                {localized(c)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.subjects.department')}>
                    <select
                        value={data.academic_department_id}
                        onChange={(e) => setData('academic_department_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{t('common.none')}</option>
                        {departments.map((d) => (
                            <option key={d.id} value={d.id}>
                                {localized(d)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>
        </>
    );
}
