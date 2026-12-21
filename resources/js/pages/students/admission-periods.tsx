import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type PeriodRow = {
    id: number;
    name_en: string;
    name_ar: string;
    start_date: string;
    end_date: string;
    application_capacity: number | null;
    status: string;
    applications_count: number;
    academic_year?: { name_en: string; name_ar: string } | null;
    branch?: { name_en: string; name_ar: string } | null;
};

type Props = {
    periods: PeriodRow[];
    academicYears: { id: number; name_en: string; name_ar: string }[];
    branches: { id: number; name_en: string; name_ar: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string }[];
    statuses: string[];
};

export default function AdmissionPeriodsPage({ periods, academicYears, branches, gradeLevels, statuses }: Props) {
    const { t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<PeriodRow>();

    const form = useForm({
        name_en: '',
        name_ar: '',
        academic_year_id: String(academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        start_date: new Date().toISOString().slice(0, 10),
        end_date: new Date().toISOString().slice(0, 10),
        application_capacity: '',
        status: 'open',
        grade_level_ids: [] as number[],
    });

    useBreadcrumbs([
        { title: t('students.section'), href: '/students' },
        { title: t('students.periods.title'), href: '/students/admission-periods' },
    ]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/students/admission-periods', {
            onSuccess: () => {
                form.reset('name_en', 'name_ar', 'application_capacity', 'grade_level_ids');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('students.periods.title')} />
            <PageHeader
                title={t('students.periods.title')}
                description={t('students.periods.description')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('students.periods.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('students.periods.title')} ({formatNumber(periods.length)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {periods.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        periods.map((p) => (
                            <div key={p.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{localized(p)}</span>
                                        <Badge variant="outline">{enumLabel('admission_period_status', p.status)}</Badge>
                                        <Badge variant="secondary">{formatNumber(p.applications_count)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(p.academic_year)} · {localized(p.branch)} · {formatDate(p.start_date)} → {formatDate(p.end_date)}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    {p.status !== 'open' && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => router.patch(`/students/admission-periods/${p.id}/status`, { status: 'open' })}
                                        >
                                            {enumLabel('admission_period_status', 'open')}
                                        </Button>
                                    )}
                                    {p.status === 'open' && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => router.patch(`/students/admission-periods/${p.id}/status`, { status: 'closed' })}
                                        >
                                            {enumLabel('admission_period_status', 'closed')}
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
                title={t('students.periods.create')}
                submitLabel={t('actions.create')}
                size="lg"
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
                onReset={() => form.reset()}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.name_en')} required error={form.errors.name_en}>
                        <Input value={form.data.name_en} onChange={(e) => form.setData('name_en', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.name_ar')} required error={form.errors.name_ar}>
                        <Input value={form.data.name_ar} onChange={(e) => form.setData('name_ar', e.target.value)} required />
                    </FormField>
                    <FormField label={t('academic.offerings.academic_year')} required>
                        <select
                            value={form.data.academic_year_id}
                            onChange={(e) => form.setData('academic_year_id', e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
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
                            value={form.data.branch_id}
                            onChange={(e) => form.setData('branch_id', e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        >
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('common.start_date')} required error={form.errors.start_date}>
                        <Input type="date" value={form.data.start_date} onChange={(e) => form.setData('start_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.end_date')} required error={form.errors.end_date}>
                        <Input type="date" value={form.data.end_date} onChange={(e) => form.setData('end_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('students.periods.capacity')} error={form.errors.application_capacity}>
                        <Input
                            type="number"
                            min={1}
                            value={form.data.application_capacity}
                            onChange={(e) => form.setData('application_capacity', e.target.value)}
                        />
                    </FormField>
                    <FormField label={t('common.status')} required>
                        <select
                            value={form.data.status}
                            onChange={(e) => form.setData('status', e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        >
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {enumLabel('admission_period_status', s)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <div className="space-y-1">
                    <div className="text-xs font-medium">{t('navigation.grade_levels')}</div>
                    <div className="grid max-h-36 grid-cols-2 gap-1.5 overflow-y-auto rounded border p-2 text-xs">
                        {gradeLevels.map((g) => (
                            <label key={g.id} className="flex items-center gap-1.5">
                                <input
                                    type="checkbox"
                                    checked={form.data.grade_level_ids.includes(g.id)}
                                    onChange={() =>
                                        form.setData(
                                            'grade_level_ids',
                                            form.data.grade_level_ids.includes(g.id)
                                                ? form.data.grade_level_ids.filter((id) => id !== g.id)
                                                : [...form.data.grade_level_ids, g.id],
                                        )
                                    }
                                />
                                <span>{localized(g)}</span>
                            </label>
                        ))}
                    </div>
                </div>
            </FormDialog>
        </>
    );
}
