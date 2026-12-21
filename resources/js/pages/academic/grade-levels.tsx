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

type GradeRow = {
    id: number;
    educational_stage_id: number;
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
    const { t, localized, formatNumber } = useLocale();
    const dialog = useResourceDialog<GradeRow>();
    const { data, setData, post, put, processing, reset, isDirty, errors, clearErrors } = useForm({
        educational_stage_id: String(stages[0]?.id ?? ''),
        name_en: '',
        name_ar: '',
        code: '',
        display_order: gradeLevels.length + 1,
        default_capacity: 30,
        status: 'active',
    });

    const openCreate = () => {
        clearErrors();
        setData({
            educational_stage_id: String(stages[0]?.id ?? ''),
            name_en: '',
            name_ar: '',
            code: '',
            display_order: gradeLevels.length + 1,
            default_capacity: 30,
            status: 'active',
        });
        dialog.openCreate();
    };

    const openEdit = (g: GradeRow) => {
        clearErrors();
        setData({
            educational_stage_id: String(g.educational_stage_id),
            name_en: g.name_en,
            name_ar: g.name_ar,
            code: g.code,
            display_order: g.display_order,
            default_capacity: g.default_capacity,
            status: g.status,
        });
        dialog.openEdit(g);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.editingItem) {
            put(`/academic/grade-levels/${dialog.editingItem.id}`, {
                onSuccess: () => {
                    reset();
                    dialog.close();
                },
            });
            return;
        }
        post('/academic/grade-levels', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.grade_levels.title'), href: '/academic/grade-levels' },
    ]);

    return (
        <>
            <Head title={t('academic.grade_levels.title')} />
            <PageHeader
                title={t('academic.grade_levels.title')}
                description={t('academic.grade_levels.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        {t('academic.grade_levels.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.grade_levels.list', { count: formatNumber(gradeLevels.length) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {gradeLevels.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        gradeLevels.map((g) => (
                            <div key={g.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{localized(g)}</span>
                                        <Badge variant="outline">{g.code}</Badge>
                                        <StatusBadge status={g.status} />
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {g.stage ? localized(g.stage) : ''} · {t('academic.grade_levels.default_capacity')}:{' '}
                                        {formatNumber(g.default_capacity)}
                                    </div>
                                </div>
                                <Button size="sm" variant="outline" onClick={() => openEdit(g)}>
                                    {t('actions.edit')}
                                </Button>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={dialog.isEdit ? t('actions.edit') : t('academic.grade_levels.create')}
                submitLabel={dialog.isEdit ? t('actions.save') : t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('academic.grade_levels.stage')} required error={errors.educational_stage_id}>
                    <select
                        value={data.educational_stage_id}
                        onChange={(e) => setData('educational_stage_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        required
                    >
                        <option value="">{t('common.select_placeholder')}</option>
                        {stages.map((s) => (
                            <option key={s.id} value={s.id}>
                                {localized(s)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.name_en')} required error={errors.name_en}>
                    <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={errors.name_ar}>
                    <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={errors.code}>
                    <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                </FormField>
                <FormField label={t('academic.grade_levels.default_capacity')} required error={errors.default_capacity}>
                    <Input
                        type="number"
                        min={1}
                        value={data.default_capacity}
                        onChange={(e) => setData('default_capacity', Number(e.target.value))}
                        required
                    />
                </FormField>
            </FormDialog>
        </>
    );
}
