import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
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

type StageRow = {
    id: number;
    name_ar: string;
    name_en: string;
    code: string;
    display_order: number;
    status: string;
    grade_levels_count: number;
};

export default function EducationalStagesPage({ stages }: { stages: StageRow[] }) {
    const { t, localized, formatNumber } = useLocale();
    const dialog = useResourceDialog<StageRow>();
    const [stageToDelete, setStageToDelete] = useState<StageRow | null>(null);

    const { data, setData, post, put, processing, reset, isDirty, errors, clearErrors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        display_order: stages.length + 1,
        status: 'active',
    });

    const openCreate = () => {
        clearErrors();
        setData({ name_en: '', name_ar: '', code: '', display_order: stages.length + 1, status: 'active' });
        dialog.openCreate();
    };

    const openEdit = (stage: StageRow) => {
        clearErrors();
        setData({
            name_en: stage.name_en,
            name_ar: stage.name_ar,
            code: stage.code,
            display_order: stage.display_order,
            status: stage.status,
        });
        dialog.openEdit(stage);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.editingItem) {
            put(`/academic/stages/${dialog.editingItem.id}`, {
                onSuccess: () => {
                    reset();
                    dialog.close();
                },
            });
            return;
        }
        post('/academic/stages', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.stages.title'), href: '/academic/stages' },
    ]);

    return (
        <>
            <Head title={t('academic.stages.title')} />
            <PageHeader
                title={t('academic.stages.title')}
                description={t('academic.stages.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        {t('academic.stages.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.stages.list', { count: formatNumber(stages.length) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {stages.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        stages.map((s) => (
                            <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>
                                            #{formatNumber(s.display_order)} {localized(s)}
                                        </span>
                                        <Badge variant="outline">{s.code}</Badge>
                                        <StatusBadge status={s.status} />
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {t('academic.stages.grades_count', { count: formatNumber(s.grade_levels_count) })}
                                    </div>
                                </div>
                                <div className="flex gap-2">
                                    <Button size="sm" variant="outline" onClick={() => openEdit(s)}>
                                        {t('actions.edit')}
                                    </Button>
                                    {s.grade_levels_count === 0 && (
                                        <Button size="sm" variant="destructive" onClick={() => setStageToDelete(s)}>
                                            {t('actions.delete')}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={dialog.isEdit ? t('actions.edit') : t('academic.stages.create')}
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
                <FormField label={t('common.order')} required>
                    <Input
                        type="number"
                        min={1}
                        value={data.display_order}
                        onChange={(e) => setData('display_order', Number(e.target.value))}
                    />
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={stageToDelete !== null}
                onOpenChange={(open) => !open && setStageToDelete(null)}
                title={t('actions.delete')}
                description={stageToDelete ? localized(stageToDelete) : ''}
                confirmLabel={t('actions.delete')}
                destructive
                onConfirm={() => {
                    if (!stageToDelete) return;
                    router.delete(`/academic/stages/${stageToDelete.id}`, {
                        onFinish: () => setStageToDelete(null),
                    });
                }}
            />
        </>
    );
}
