import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type CategoryRow = { id: number; name_en: string; name_ar: string; code: string; display_order: number; status: string; job_positions_count: number };
type PositionRow = {
    id: number;
    staff_category_id: number;
    name_en: string;
    name_ar: string;
    code: string;
    default_school_department_id: number | null;
    status: string;
    employment_records_count: number;
    category?: { name_en: string; name_ar: string } | null;
    default_department?: { name_en: string; name_ar: string } | null;
};
type EmploymentTypeRow = { id: number; name_en: string; name_ar: string; code: string; status: string; employment_records_count: number };
type DocumentTypeRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    requires_expiry_date: boolean;
    is_sensitive: boolean;
    status: string;
    documents_count: number;
};

type Props = {
    categories: CategoryRow[];
    positions: PositionRow[];
    employmentTypes: EmploymentTypeRow[];
    documentTypes: DocumentTypeRow[];
    departments: { id: number; name_en: string; name_ar: string }[];
};

type TabId = 'categories' | 'positions' | 'employment_types' | 'document_types';

export default function StaffClassificationsPage({ categories, positions, employmentTypes, documentTypes, departments }: Props) {
    const { t, localized, formatNumber } = useLocale();
    const [activeTab, setActiveTab] = useState<TabId>('categories');

    const categoryDialog = useResourceDialog<CategoryRow>();
    const positionDialog = useResourceDialog<PositionRow>();
    const empTypeDialog = useResourceDialog<EmploymentTypeRow>();
    const docTypeDialog = useResourceDialog<DocumentTypeRow>();

    const [deleteTarget, setDeleteTarget] = useState<{ url: string; label: string } | null>(null);

    const categoryForm = useForm({ name_en: '', name_ar: '', code: '', display_order: 0, description: '' });
    const positionForm = useForm({
        staff_category_id: String(categories[0]?.id ?? ''),
        name_en: '',
        name_ar: '',
        code: '',
        default_school_department_id: '',
        display_order: 0,
    });
    const empTypeForm = useForm({ name_en: '', name_ar: '', code: '', description: '' });
    const docTypeForm = useForm({ name_en: '', name_ar: '', code: '', requires_expiry_date: false, is_sensitive: false });

    useBreadcrumbs([
        { title: t('staff.section'), href: '/staff' },
        { title: t('staff.classifications.title'), href: '/staff/classifications' },
    ]);

    const openCreateForActiveTab = () => {
        if (activeTab === 'categories') {
            categoryForm.reset();
            categoryForm.clearErrors();
            categoryDialog.openCreate();
        } else if (activeTab === 'positions') {
            positionForm.reset();
            positionForm.clearErrors();
            positionDialog.openCreate();
        } else if (activeTab === 'employment_types') {
            empTypeForm.reset();
            empTypeForm.clearErrors();
            empTypeDialog.openCreate();
        } else {
            docTypeForm.reset();
            docTypeForm.clearErrors();
            docTypeDialog.openCreate();
        }
    };

    const createButtonLabel =
        activeTab === 'categories'
            ? t('staff.classifications.create_category')
            : activeTab === 'positions'
              ? t('staff.classifications.create_position')
              : activeTab === 'employment_types'
                ? t('staff.classifications.create_employment_type')
                : t('staff.classifications.create_document_type');

    const submitCategory = (e: FormEvent) => {
        e.preventDefault();
        categoryForm.post('/staff/classifications/categories', {
            onSuccess: () => {
                categoryForm.reset();
                categoryDialog.close();
            },
        });
    };

    const submitPosition = (e: FormEvent) => {
        e.preventDefault();
        positionForm.post('/staff/classifications/positions', {
            onSuccess: () => {
                positionForm.reset();
                positionDialog.close();
            },
        });
    };

    const submitEmpType = (e: FormEvent) => {
        e.preventDefault();
        empTypeForm.post('/staff/classifications/employment-types', {
            onSuccess: () => {
                empTypeForm.reset();
                empTypeDialog.close();
            },
        });
    };

    const submitDocType = (e: FormEvent) => {
        e.preventDefault();
        docTypeForm.post('/staff/classifications/document-types', {
            onSuccess: () => {
                docTypeForm.reset();
                docTypeDialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('staff.classifications.title')} />
            <PageHeader
                title={t('staff.classifications.title')}
                description={t('staff.classifications.description')}
                actions={
                    <Button onClick={openCreateForActiveTab}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {createButtonLabel}
                    </Button>
                }
            />

            <div className="flex flex-wrap gap-2 border-b pb-3">
                {(
                    [
                        ['categories', t('staff.classifications.categories')],
                        ['positions', t('staff.classifications.positions')],
                        ['employment_types', t('staff.classifications.employment_types')],
                        ['document_types', t('staff.classifications.document_types')],
                    ] as [TabId, string][]
                ).map(([id, label]) => (
                    <Button key={id} size="sm" variant={activeTab === id ? 'default' : 'ghost'} onClick={() => setActiveTab(id)}>
                        {label}
                    </Button>
                ))}
            </div>

            {activeTab === 'categories' && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {t('staff.classifications.categories')} ({formatNumber(categories.length)})
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {categories.map((cat) => (
                            <div key={cat.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="font-medium">
                                        {localized(cat)} <LtrText className="ms-2 font-mono text-xs text-muted-foreground">{cat.code}</LtrText>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={cat.status} />
                                    {cat.job_positions_count === 0 && (
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            onClick={() =>
                                                setDeleteTarget({
                                                    url: `/staff/classifications/categories/${cat.id}`,
                                                    label: localized(cat),
                                                })
                                            }
                                        >
                                            {t('actions.delete')}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'positions' && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {t('staff.classifications.positions')} ({formatNumber(positions.length)})
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {positions.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            positions.map((pos) => (
                                <div key={pos.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">
                                            {localized(pos)} <LtrText className="ms-2 font-mono text-xs text-muted-foreground">{pos.code}</LtrText>
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {localized(pos.category)}
                                            {pos.default_department ? ` · ${localized(pos.default_department)}` : ''}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge status={pos.status} />
                                        {pos.employment_records_count === 0 && (
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() =>
                                                    setDeleteTarget({
                                                        url: `/staff/classifications/positions/${pos.id}`,
                                                        label: localized(pos),
                                                    })
                                                }
                                            >
                                                {t('actions.delete')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'employment_types' && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {t('staff.classifications.employment_types')} ({formatNumber(employmentTypes.length)})
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {employmentTypes.map((et) => (
                            <div key={et.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="font-medium">
                                    {localized(et)} <LtrText className="ms-2 font-mono text-xs text-muted-foreground">{et.code}</LtrText>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={et.status} />
                                    {et.employment_records_count === 0 && (
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            onClick={() =>
                                                setDeleteTarget({
                                                    url: `/staff/classifications/employment-types/${et.id}`,
                                                    label: localized(et),
                                                })
                                            }
                                        >
                                            {t('actions.delete')}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'document_types' && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {t('staff.classifications.document_types')} ({formatNumber(documentTypes.length)})
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {documentTypes.map((dt) => (
                            <div key={dt.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="flex flex-wrap items-center gap-2 font-medium">
                                    <span>{localized(dt)}</span>
                                    <LtrText className="font-mono text-xs text-muted-foreground">{dt.code}</LtrText>
                                    {dt.requires_expiry_date && <Badge variant="outline">{t('staff.classifications.requires_expiry')}</Badge>}
                                    {dt.is_sensitive && <Badge variant="destructive">{t('staff.classifications.is_sensitive')}</Badge>}
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={dt.status} />
                                    {dt.documents_count === 0 && (
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            onClick={() =>
                                                setDeleteTarget({
                                                    url: `/staff/classifications/document-types/${dt.id}`,
                                                    label: localized(dt),
                                                })
                                            }
                                        >
                                            {t('actions.delete')}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={categoryDialog.isOpen}
                onOpenChange={categoryDialog.setOpen}
                title={t('staff.classifications.create_category')}
                submitLabel={t('actions.create')}
                processing={categoryForm.processing}
                isDirty={categoryForm.isDirty}
                onSubmit={submitCategory}
                onReset={() => categoryForm.reset()}
            >
                <FormField label={t('common.name_en')} required error={categoryForm.errors.name_en}>
                    <Input value={categoryForm.data.name_en} onChange={(e) => categoryForm.setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={categoryForm.errors.name_ar}>
                    <Input value={categoryForm.data.name_ar} onChange={(e) => categoryForm.setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={categoryForm.errors.code}>
                    <Input value={categoryForm.data.code} onChange={(e) => categoryForm.setData('code', e.target.value)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={positionDialog.isOpen}
                onOpenChange={positionDialog.setOpen}
                title={t('staff.classifications.create_position')}
                submitLabel={t('actions.create')}
                processing={positionForm.processing}
                isDirty={positionForm.isDirty}
                onSubmit={submitPosition}
                onReset={() => positionForm.reset()}
            >
                <FormField label={t('staff.classifications.categories')} required error={positionForm.errors.staff_category_id}>
                    <select
                        value={positionForm.data.staff_category_id}
                        onChange={(e) => positionForm.setData('staff_category_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {categories.map((cat) => (
                            <option key={cat.id} value={cat.id}>
                                {localized(cat)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.name_en')} required error={positionForm.errors.name_en}>
                    <Input value={positionForm.data.name_en} onChange={(e) => positionForm.setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={positionForm.errors.name_ar}>
                    <Input value={positionForm.data.name_ar} onChange={(e) => positionForm.setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={positionForm.errors.code}>
                    <Input value={positionForm.data.code} onChange={(e) => positionForm.setData('code', e.target.value)} required />
                </FormField>
                <FormField label={t('navigation.departments')}>
                    <select
                        value={positionForm.data.default_school_department_id}
                        onChange={(e) => positionForm.setData('default_school_department_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">—</option>
                        {departments.map((d) => (
                            <option key={d.id} value={d.id}>
                                {localized(d)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={empTypeDialog.isOpen}
                onOpenChange={empTypeDialog.setOpen}
                title={t('staff.classifications.create_employment_type')}
                submitLabel={t('actions.create')}
                processing={empTypeForm.processing}
                isDirty={empTypeForm.isDirty}
                onSubmit={submitEmpType}
                onReset={() => empTypeForm.reset()}
            >
                <FormField label={t('common.name_en')} required error={empTypeForm.errors.name_en}>
                    <Input value={empTypeForm.data.name_en} onChange={(e) => empTypeForm.setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={empTypeForm.errors.name_ar}>
                    <Input value={empTypeForm.data.name_ar} onChange={(e) => empTypeForm.setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={empTypeForm.errors.code}>
                    <Input value={empTypeForm.data.code} onChange={(e) => empTypeForm.setData('code', e.target.value)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={docTypeDialog.isOpen}
                onOpenChange={docTypeDialog.setOpen}
                title={t('staff.classifications.create_document_type')}
                submitLabel={t('actions.create')}
                processing={docTypeForm.processing}
                isDirty={docTypeForm.isDirty}
                onSubmit={submitDocType}
                onReset={() => docTypeForm.reset()}
            >
                <FormField label={t('common.name_en')} required error={docTypeForm.errors.name_en}>
                    <Input value={docTypeForm.data.name_en} onChange={(e) => docTypeForm.setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={docTypeForm.errors.name_ar}>
                    <Input value={docTypeForm.data.name_ar} onChange={(e) => docTypeForm.setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={docTypeForm.errors.code}>
                    <Input value={docTypeForm.data.code} onChange={(e) => docTypeForm.setData('code', e.target.value)} required />
                </FormField>
                <label className="flex items-center gap-2 text-xs">
                    <input
                        type="checkbox"
                        checked={docTypeForm.data.requires_expiry_date}
                        onChange={(e) => docTypeForm.setData('requires_expiry_date', e.target.checked)}
                    />
                    <span>{t('staff.classifications.requires_expiry')}</span>
                </label>
                <label className="flex items-center gap-2 text-xs">
                    <input
                        type="checkbox"
                        checked={docTypeForm.data.is_sensitive}
                        onChange={(e) => docTypeForm.setData('is_sensitive', e.target.checked)}
                    />
                    <span>{t('staff.classifications.is_sensitive')}</span>
                </label>
            </FormDialog>

            <ConfirmDialog
                open={deleteTarget !== null}
                onOpenChange={(open) => {
                    if (!open) setDeleteTarget(null);
                }}
                title={t('actions.delete')}
                description={deleteTarget?.label ?? ''}
                confirmLabel={t('actions.delete')}
                destructive
                onConfirm={() => {
                    if (!deleteTarget) return;
                    router.delete(deleteTarget.url, { onFinish: () => setDeleteTarget(null) });
                }}
            />
        </>
    );
}
