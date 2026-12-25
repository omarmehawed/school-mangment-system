import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Play, ShieldAlert, Sparkles } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { studentDisplayName } from './types';
import type { BilingualNamed, StudentSummary } from './types';

type PromotionItemRow = {
    id: number;
    student_id: number;
    decision: string;
    is_override: boolean;
    override_reason: string | null;
    to_grade_level_id: number | null;
    student?: StudentSummary | null;
    from_grade_level?: BilingualNamed | null;
    to_grade_level?: BilingualNamed | null;
};

type PromotionRunRow = {
    id: number;
    status: string;
    checklist_summary?: Record<string, unknown> | null;
    branch?: BilingualNamed | null;
    from_academic_year?: BilingualNamed | null;
    to_academic_year?: BilingualNamed | null;
    items?: PromotionItemRow[];
};

type Props = {
    activeRun: PromotionRunRow | null;
    runs: PromotionRunRow[];
    lookups: {
        branches: BilingualNamed[];
        academicYears: Array<BilingualNamed & { is_current?: boolean }>;
        gradeLevels: BilingualNamed[];
        decisions: string[];
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-2.5 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function PromotionWizardPage({ activeRun, runs, lookups }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('results.title'), href: '/results' },
        { title: t('results.wizard.title'), href: '/results/promotion-wizard' },
    ]);

    const checklistForm = useForm({
        branch_id: String(lookups.branches[0]?.id ?? ''),
        from_academic_year_id: String(lookups.academicYears[1]?.id ?? lookups.academicYears[0]?.id ?? ''),
        to_academic_year_id: String(lookups.academicYears[0]?.id ?? ''),
    });

    const [overrideItem, setOverrideItem] = useState<PromotionItemRow | null>(null);
    const overrideForm = useForm({
        decision: 'promote',
        to_grade_level_id: '',
        override_reason: '',
    });

    const openOverride = (item: PromotionItemRow) => {
        setOverrideItem(item);
        overrideForm.setData({
            decision: item.decision,
            to_grade_level_id: item.to_grade_level_id ? String(item.to_grade_level_id) : '',
            override_reason: item.override_reason ?? '',
        });
    };

    const handleChecklistSubmit = (e: FormEvent) => {
        e.preventDefault();
        checklistForm.post('/results/promotion-wizard/checklist', { preserveScroll: true });
    };

    const handleOverrideSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!overrideItem) {
            return;
        }
        overrideForm.post(`/results/promotion-wizard/items/${overrideItem.id}/override`, {
            preserveScroll: true,
            onSuccess: () => {
                setOverrideItem(null);
                overrideForm.reset();
            },
        });
    };

    const steps = [
        t('results.wizard.step_checklist'),
        t('results.wizard.step_simulate'),
        t('results.wizard.step_override'),
        t('results.wizard.step_approve'),
        t('results.wizard.step_execute'),
    ];

    return (
        <div className="space-y-6">
            <Head title={t('results.wizard.title')} />

            <PageHeader
                title={t('results.wizard.title')}
                description={t('results.wizard.subtitle')}
                actions={
                    <Button variant="outline" asChild>
                        <Link href="/results">
                            <ArrowLeft className="me-1.5 h-4 w-4" />
                            {t('results.wizard.back_to_results')}
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-2 sm:grid-cols-5">
                {steps.map((label, idx) => (
                    <div key={label} className="rounded-lg border bg-card px-3 py-2 text-xs font-medium">
                        <span className="text-muted-foreground">{idx + 1}. </span>
                        {label}
                    </div>
                ))}
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('results.wizard.step_checklist')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <form onSubmit={handleChecklistSubmit} className="grid gap-3 sm:grid-cols-4">
                        <FormField label={t('results.wizard.branch_label')} error={checklistForm.errors.branch_id}>
                            <select
                                className={SELECT_CLASS}
                                value={checklistForm.data.branch_id}
                                onChange={(e) => checklistForm.setData('branch_id', e.target.value)}
                            >
                                {lookups.branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {isAr ? b.name_ar : b.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('results.wizard.from_year')} error={checklistForm.errors.from_academic_year_id}>
                            <select
                                className={SELECT_CLASS}
                                value={checklistForm.data.from_academic_year_id}
                                onChange={(e) => checklistForm.setData('from_academic_year_id', e.target.value)}
                            >
                                {lookups.academicYears.map((y) => (
                                    <option key={y.id} value={y.id}>
                                        {isAr ? y.name_ar : y.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('results.wizard.to_year')} error={checklistForm.errors.to_academic_year_id}>
                            <select
                                className={SELECT_CLASS}
                                value={checklistForm.data.to_academic_year_id}
                                onChange={(e) => checklistForm.setData('to_academic_year_id', e.target.value)}
                            >
                                {lookups.academicYears.map((y) => (
                                    <option key={y.id} value={y.id}>
                                        {isAr ? y.name_ar : y.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <div className="flex items-end">
                            <Button type="submit" disabled={checklistForm.processing} className="w-full">
                                <Sparkles className="me-1.5 h-4 w-4" />
                                {t('results.wizard.run_checklist')}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            {activeRun && (
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                            <CardTitle className="text-base">
                                #{activeRun.id}{' '}
                                {activeRun.from_academic_year
                                    ? isAr
                                        ? activeRun.from_academic_year.name_ar
                                        : activeRun.from_academic_year.name_en
                                    : ''}{' '}
                                →{' '}
                                {activeRun.to_academic_year
                                    ? isAr
                                        ? activeRun.to_academic_year.name_ar
                                        : activeRun.to_academic_year.name_en
                                    : ''}
                            </CardTitle>
                            <Badge variant="secondary">{activeRun.status}</Badge>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => router.post(`/results/promotion-wizard/${activeRun.id}/simulate`)}
                            >
                                <Play className="me-1.5 h-4 w-4" />
                                {t('results.wizard.run_simulate')}
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => router.post(`/results/promotion-wizard/${activeRun.id}/approve`)}
                            >
                                <CheckCircle2 className="me-1.5 h-4 w-4" />
                                {t('results.wizard.run_approve')}
                            </Button>
                            <Button
                                size="sm"
                                onClick={() => router.post(`/results/promotion-wizard/${activeRun.id}/execute`)}
                            >
                                {t('results.wizard.run_execute')}
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {!activeRun.items || activeRun.items.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">{t('results.wizard.no_items')}</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-start text-xs text-muted-foreground">
                                            <th className="p-2 text-start">{t('results.wizard.col_student')}</th>
                                            <th className="p-2 text-start">{t('results.wizard.col_from_grade')}</th>
                                            <th className="p-2 text-start">{t('results.wizard.col_to_grade')}</th>
                                            <th className="p-2 text-start">{t('results.wizard.col_decision')}</th>
                                            <th className="p-2 text-start">{t('results.wizard.col_override')}</th>
                                            <th className="p-2 text-start">{t('results.wizard.col_actions')}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {activeRun.items.map((item) => (
                                            <tr key={item.id} className="border-b last:border-0">
                                                <td className="p-2 font-medium">{studentDisplayName(item.student, isAr)}</td>
                                                <td className="p-2">
                                                    {item.from_grade_level
                                                        ? isAr
                                                            ? item.from_grade_level.name_ar
                                                            : item.from_grade_level.name_en
                                                        : '-'}
                                                </td>
                                                <td className="p-2">
                                                    {item.to_grade_level
                                                        ? isAr
                                                            ? item.to_grade_level.name_ar
                                                            : item.to_grade_level.name_en
                                                        : '-'}
                                                </td>
                                                <td className="p-2">
                                                    <Badge variant="outline">{item.decision}</Badge>
                                                </td>
                                                <td className="p-2">
                                                    {item.is_override && (
                                                        <Badge variant="destructive">
                                                            <ShieldAlert className="me-1 h-3 w-3" />
                                                            {item.override_reason}
                                                        </Badge>
                                                    )}
                                                </td>
                                                <td className="p-2">
                                                    <Button size="sm" variant="outline" onClick={() => openOverride(item)}>
                                                        {t('results.wizard.override_btn')}
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('results.wizard.next_steps')}</CardTitle>
                </CardHeader>
                <CardContent className="flex flex-wrap gap-3">
                    <Button variant="outline" asChild>
                        <Link href="/students/enrollments">{t('results.wizard.link_class_distribution')}</Link>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href="/learning">{t('results.wizard.link_copy_content')}</Link>
                    </Button>
                </CardContent>
            </Card>

            {runs.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('results.wizard.recent_runs')}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        {runs.map((run) => (
                            <Button
                                key={run.id}
                                size="sm"
                                variant={activeRun?.id === run.id ? 'default' : 'outline'}
                                onClick={() => router.get('/results/promotion-wizard', { run_id: run.id })}
                            >
                                #{run.id} ({run.status})
                            </Button>
                        ))}
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={overrideItem !== null}
                onOpenChange={(open) => !open && setOverrideItem(null)}
                title={t('results.wizard.override_title')}
                onSubmit={handleOverrideSubmit}
                processing={overrideForm.processing}
                submitLabel={t('results.common.save')}
            >
                <div className="grid gap-3">
                    <FormField label={t('results.wizard.decision_label')} error={overrideForm.errors.decision}>
                        <select
                            className={SELECT_CLASS}
                            value={overrideForm.data.decision}
                            onChange={(e) => overrideForm.setData('decision', e.target.value)}
                        >
                            {lookups.decisions.map((d) => (
                                <option key={d} value={d}>
                                    {d}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.wizard.to_grade_label')} error={overrideForm.errors.to_grade_level_id}>
                        <select
                            className={SELECT_CLASS}
                            value={overrideForm.data.to_grade_level_id}
                            onChange={(e) => overrideForm.setData('to_grade_level_id', e.target.value)}
                        >
                            <option value="">-</option>
                            {lookups.gradeLevels.map((gl) => (
                                <option key={gl.id} value={gl.id}>
                                    {isAr ? gl.name_ar : gl.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.wizard.override_reason')} error={overrideForm.errors.override_reason}>
                        <Input
                            value={overrideForm.data.override_reason}
                            onChange={(e) => overrideForm.setData('override_reason', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>
        </div>
    );
}
