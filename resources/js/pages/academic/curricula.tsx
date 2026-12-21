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

type CurriculumRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    status: string;
    versions: {
        id: number;
        version_number: string;
        version_name: string;
        status: string;
        units: {
            id: number;
            name_en: string;
            name_ar: string;
            code: string;
            objectives: { id: number; name_en: string; name_ar: string }[];
        }[];
    }[];
};

type Props = {
    curricula: CurriculumRow[];
    stages: { id: number; name_en: string; name_ar: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string }[];
    subjects: { id: number; name_en: string; name_ar: string }[];
};

export default function CurriculaPage({ curricula, stages, gradeLevels, subjects }: Props) {
    const { t, localized, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        educational_stage_id: String(stages[0]?.id ?? ''),
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        subject_id: String(subjects[0]?.id ?? ''),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/curricula', {
            onSuccess: () => {
                reset('name_en', 'name_ar', 'code');
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.curricula.title'), href: '/academic/curricula' },
    ]);

    return (
        <>
            <Head title={t('academic.curricula.title')} />
            <PageHeader
                title={t('academic.curricula.title')}
                description={t('academic.curricula.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('academic.curricula.create')}
                    </Button>
                }
            />

            <div className="space-y-4">
                {curricula.length === 0 ? (
                    <Card>
                        <CardContent className="py-8 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent>
                    </Card>
                ) : (
                    curricula.map((c) => (
                        <Card key={c.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">
                                    {localized(c)} <Badge variant="outline">{c.code}</Badge>
                                </CardTitle>
                                <StatusBadge status={c.status} />
                            </CardHeader>
                            <CardContent className="space-y-3 text-sm">
                                {c.versions.map((v) => (
                                    <div key={v.id} className="rounded border p-3">
                                        <div className="flex items-center justify-between font-medium">
                                            <span>
                                                v{v.version_number} — {v.version_name}
                                            </span>
                                            <StatusBadge status={v.status} />
                                        </div>
                                        {v.units.length > 0 && (
                                            <ul className="mt-2 space-y-1 text-xs text-muted-foreground">
                                                {v.units.map((u) => (
                                                    <li key={u.id}>
                                                        • {localized(u)} ({formatNumber(u.objectives.length)})
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('academic.curricula.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset('name_en', 'name_ar', 'code')}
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
                <FormField label={t('academic.grade_levels.stage')} required>
                    <select
                        value={data.educational_stage_id}
                        onChange={(e) => setData('educational_stage_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {stages.map((s) => (
                            <option key={s.id} value={s.id}>
                                {localized(s)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.grade_level')} required>
                    <select
                        value={data.grade_level_id}
                        onChange={(e) => setData('grade_level_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {gradeLevels.map((g) => (
                            <option key={g.id} value={g.id}>
                                {localized(g)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.subject')} required>
                    <select
                        value={data.subject_id}
                        onChange={(e) => setData('subject_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {subjects.map((s) => (
                            <option key={s.id} value={s.id}>
                                {localized(s)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>
        </>
    );
}
