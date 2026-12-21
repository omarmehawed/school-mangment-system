import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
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

type ClassRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    section_name: string;
    capacity: number;
    status: string;
    academic_year?: { name_en: string; name_ar?: string };
    branch?: { name_en: string; name_ar?: string };
    grade_level?: { name_en: string; name_ar?: string };
};

type Props = {
    classes: { data: ClassRow[]; total: number };
    academicYears: { id: number; name_en: string; name_ar?: string }[];
    branches: { id: number; name_en: string; name_ar?: string }[];
    gradeLevels: { id: number; name_en: string; name_ar?: string; code: string; default_capacity: number }[];
};

export default function AcademicClassesPage({ classes, academicYears, branches, gradeLevels }: Props) {
    const { t, localized, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const [sectionsText, setSectionsText] = useState('A, B, C');
    const [submitting, setSubmitting] = useState(false);
    const { data, setData, isDirty } = useForm({
        academic_year_id: String(academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        capacity: 30,
    });

    const submitBulk = (e: FormEvent) => {
        e.preventDefault();
        const sections = sectionsText
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);
        setSubmitting(true);
        router.post(
            '/academic/classes/bulk',
            { ...data, sections },
            {
                onSuccess: () => dialog.close(),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.classes.title'), href: '/academic/classes' },
    ]);

    return (
        <>
            <Head title={t('academic.classes.title')} />
            <PageHeader
                title={t('academic.classes.title')}
                description={t('academic.classes.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('academic.classes.bulk_create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.classes.list', { count: formatNumber(classes.total) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {classes.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        classes.data.map((c) => (
                            <div key={c.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{localized(c)}</span>
                                        <Badge variant="outline">{c.code}</Badge>
                                        <Badge variant="secondary">
                                            {t('common.capacity')}: {formatNumber(c.capacity)}
                                        </Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(c.academic_year)} · {localized(c.branch)} · {localized(c.grade_level)}
                                    </div>
                                </div>
                                <StatusBadge status={c.status} />
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('academic.classes.bulk_create')}
                submitLabel={t('actions.generate')}
                processing={submitting}
                isDirty={isDirty}
                onSubmit={submitBulk}
            >
                <FormField label={t('academic.offerings.academic_year')} required>
                    <select
                        value={data.academic_year_id}
                        onChange={(e) => setData('academic_year_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.branch')} required>
                    <select
                        value={data.branch_id}
                        onChange={(e) => setData('branch_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {localized(b)}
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
                <FormField label={t('academic.classes.section_name')} required>
                    <Input value={sectionsText} onChange={(e) => setSectionsText(e.target.value)} placeholder="A, B, C" />
                </FormField>
                <FormField label={t('academic.grade_levels.default_capacity')} required>
                    <Input
                        type="number"
                        min={1}
                        value={data.capacity}
                        onChange={(e) => setData('capacity', Number(e.target.value))}
                    />
                </FormField>
            </FormDialog>
        </>
    );
}
