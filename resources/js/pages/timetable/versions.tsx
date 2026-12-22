import { Head, Link, router, useForm } from '@inertiajs/react';
import { Calendar, CheckCircle2, Copy, Plus, Rocket, ShieldCheck, Sparkles } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { TimetableSectionTabs } from '@/components/timetable/timetable-section-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type VersionRow = {
    id: number;
    name: string;
    code: string;
    version_number: number;
    effective_from: string;
    effective_to: string;
    status: string;
    entries_count: number;
    branch?: { name_en: string; name_ar: string } | null;
    academic_year?: { name_en: string; name_ar: string } | null;
    template?: { name_en: string; name_ar: string } | null;
};

type ValidationReport = {
    total_required_periods: number;
    total_scheduled_periods: number;
    unscheduled_periods: number;
    hard_conflicts: Array<{ entry_id: number; code: string; message: string }>;
    soft_warnings: Array<{ entry_id: number | null; code: string; message: string }>;
    publish_ready: boolean;
};

type Props = {
    versions: VersionRow[];
    selectedVersionId: number | null;
    validationReport: ValidationReport | null;
    branches: Array<{ id: number; name_en: string; name_ar: string }>;
    academicYears: Array<{ id: number; name_en: string; name_ar: string }>;
    templates: Array<{ id: number; branch_id: number; name_en: string; name_ar: string; code: string }>;
};

export default function TimetableVersionsPage({ versions, selectedVersionId, validationReport, branches, academicYears, templates }: Props) {
    const { locale, t, enumLabel, formatDate, formatNumber } = useLocale();
    const createDialog = useResourceDialog<VersionRow>();
    const [cloning, setCloning] = useState<VersionRow | null>(null);
    const [publishing, setPublishing] = useState<VersionRow | null>(null);

    const createForm = useForm({
        name: '',
        branch_id: String(branches[0]?.id ?? ''),
        academic_year_id: String(academicYears[0]?.id ?? ''),
        timetable_template_id: String(templates[0]?.id ?? ''),
        effective_from: new Date().toISOString().slice(0, 10),
        effective_to: new Date(Date.now() + 180 * 86400000).toISOString().slice(0, 10),
    });

    const cloneForm = useForm({
        name: '',
        effective_from: new Date().toISOString().slice(0, 10),
        effective_to: new Date(Date.now() + 180 * 86400000).toISOString().slice(0, 10),
        reason: '',
    });

    const publishForm = useForm({
        override_reason: '',
    });

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('navigation.tt_group_builder'), href: '/timetable/versions' },
        { title: t('tt.tabs.versions'), href: '/timetable/versions' },
    ]);

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        createForm.post('/timetable/versions', { onSuccess: () => createDialog.close() });
    };

    const submitClone = (e: FormEvent) => {
        e.preventDefault();
        if (!cloning) return;
        cloneForm.post(`/timetable/versions/${cloning.id}/clone`, { onSuccess: () => setCloning(null) });
    };

    const submitPublish = (e: FormEvent) => {
        e.preventDefault();
        if (!publishing) return;
        publishForm.patch(`/timetable/versions/${publishing.id}/publish`, { onSuccess: () => setPublishing(null) });
    };

    return (
        <>
            <Head title={t('navigation.tt_versions')} />
            <TimetableSectionTabs section="builder" versionId={selectedVersionId} />
            <PageHeader
                title={t('navigation.tt_versions')}
                actions={
                    <Button type="button" onClick={() => createDialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('tt.versions.create')}
                    </Button>
                }
            />
            <TimetableSubNav group="builder" />

            <div className="space-y-3">
                {versions.length === 0 ? (
                    <Card>
                        <CardContent className="py-8 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent>
                    </Card>
                ) : (
                    versions.map((v) => {
                        const editable = v.status === 'draft' || v.status === 'validated';
                        return (
                            <Card key={v.id} className={selectedVersionId === v.id ? 'border-primary' : undefined}>
                                <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-4 text-sm">
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2 font-medium">
                                            <button
                                                type="button"
                                                className="text-start hover:underline"
                                                onClick={() => router.get('/timetable/versions', { version_id: v.id }, { preserveState: true })}
                                            >
                                                {v.name}
                                            </button>
                                            <LtrText className="font-mono text-xs text-muted-foreground">{v.code}</LtrText>
                                            <Badge variant={v.status === 'published' ? 'default' : 'outline'}>
                                                {enumLabel('timetable_version_status', v.status)}
                                            </Badge>
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {v.branch ? (locale === 'ar' ? v.branch.name_ar : v.branch.name_en) : '—'} ·{' '}
                                            {formatDate(v.effective_from)} → {formatDate(v.effective_to)} · {formatNumber(v.entries_count)}
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Button size="sm" variant="outline" asChild>
                                            <Link href={`/timetable/builder?version_id=${v.id}`}>
                                                <Calendar className="me-1.5 h-3.5 w-3.5" />
                                                {t('tt.versions.open_in_builder')}
                                            </Link>
                                        </Button>
                                        {editable && (
                                            <Button size="sm" variant="outline" asChild>
                                                <Link href={`/timetable/generator?version_id=${v.id}`}>
                                                    <Sparkles className="me-1.5 h-3.5 w-3.5" />
                                                    {t('tt.versions.auto_generate')}
                                                </Link>
                                            </Button>
                                        )}
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                cloneForm.setData('name', `${v.name} (Copy)`);
                                                setCloning(v);
                                            }}
                                        >
                                            <Copy className="me-1.5 h-3.5 w-3.5" />
                                            {t('tt.versions.clone')}
                                        </Button>
                                        {editable && (
                                            <>
                                                <Button type="button" size="sm" variant="outline" onClick={() => router.post(`/timetable/versions/${v.id}/validate`)}>
                                                    <ShieldCheck className="me-1.5 h-3.5 w-3.5" />
                                                    {t('tt.versions.validate')}
                                                </Button>
                                                <Button type="button" size="sm" variant="outline" onClick={() => router.patch(`/timetable/versions/${v.id}/approve`)}>
                                                    <CheckCircle2 className="me-1.5 h-3.5 w-3.5" />
                                                    {t('tt.versions.approve')}
                                                </Button>
                                                <Button type="button" size="sm" onClick={() => setPublishing(v)}>
                                                    <Rocket className="me-1.5 h-3.5 w-3.5" />
                                                    {t('tt.versions.publish')}
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        );
                    })
                )}
            </div>

            {validationReport && (
                <Card className="mt-4">
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>{t('tt.versions.validate')}</CardTitle>
                        <Badge variant={validationReport.publish_ready ? 'default' : 'destructive'}>
                            {validationReport.publish_ready ? t('tt.versions.publish_ready') : t('tt.versions.not_ready')}
                        </Badge>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <div className="grid gap-2 sm:grid-cols-4">
                            <div className="rounded border p-2">
                                <div className="text-xs text-muted-foreground">{t('tt.kpi.scheduled_periods')}</div>
                                <div className="text-lg font-bold">{formatNumber(validationReport.total_scheduled_periods)}</div>
                            </div>
                            <div className="rounded border p-2">
                                <div className="text-xs text-muted-foreground">{t('tt.kpi.unscheduled_periods')}</div>
                                <div className="text-lg font-bold">{formatNumber(validationReport.unscheduled_periods)}</div>
                            </div>
                            <div className="rounded border p-2">
                                <div className="text-xs text-muted-foreground">{t('tt.versions.hard_conflicts')}</div>
                                <div className="text-lg font-bold text-destructive">{formatNumber(validationReport.hard_conflicts.length)}</div>
                            </div>
                            <div className="rounded border p-2">
                                <div className="text-xs text-muted-foreground">{t('tt.versions.soft_warnings')}</div>
                                <div className="text-lg font-bold">{formatNumber(validationReport.soft_warnings.length)}</div>
                            </div>
                        </div>
                        {validationReport.hard_conflicts.map((c, idx) => (
                            <div key={`${c.code}-${idx}`} className="rounded border border-destructive/40 bg-destructive/5 p-2 text-xs text-destructive">
                                {c.message}
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            <FormDialog open={createDialog.isOpen} onOpenChange={createDialog.setOpen} title={t('tt.versions.create')} submitLabel={t('actions.create')} processing={createForm.processing} isDirty={createForm.isDirty} onSubmit={submitCreate}>
                <FormField label={t('common.title')} required error={createForm.errors.name}>
                    <Input value={createForm.data.name} onChange={(e) => createForm.setData('name', e.target.value)} required />
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('navigation.branches')} required error={createForm.errors.branch_id}>
                        <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={createForm.data.branch_id} onChange={(e) => createForm.setData('branch_id', e.target.value)}>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {locale === 'ar' ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('navigation.academic_years')} required error={createForm.errors.academic_year_id}>
                        <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={createForm.data.academic_year_id} onChange={(e) => createForm.setData('academic_year_id', e.target.value)}>
                            {academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {locale === 'ar' ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <FormField label={t('navigation.tt_templates')} required error={createForm.errors.timetable_template_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={createForm.data.timetable_template_id} onChange={(e) => createForm.setData('timetable_template_id', e.target.value)}>
                        {templates.map((tpl) => (
                            <option key={tpl.id} value={tpl.id}>
                                {locale === 'ar' ? tpl.name_ar : tpl.name_en}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.assignments.effective_from')} required error={createForm.errors.effective_from}>
                        <Input type="date" value={createForm.data.effective_from} onChange={(e) => createForm.setData('effective_from', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.end_date')} required error={createForm.errors.effective_to}>
                        <Input type="date" value={createForm.data.effective_to} onChange={(e) => createForm.setData('effective_to', e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog open={cloning !== null} onOpenChange={(o) => !o && setCloning(null)} title={t('tt.versions.clone')} submitLabel={t('actions.save')} processing={cloneForm.processing} isDirty={cloneForm.isDirty} onSubmit={submitClone}>
                <FormField label={t('common.title')} required error={cloneForm.errors.name}>
                    <Input value={cloneForm.data.name} onChange={(e) => cloneForm.setData('name', e.target.value)} required />
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.assignments.effective_from')} required error={cloneForm.errors.effective_from}>
                        <Input type="date" value={cloneForm.data.effective_from} onChange={(e) => cloneForm.setData('effective_from', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.end_date')} required error={cloneForm.errors.effective_to}>
                        <Input type="date" value={cloneForm.data.effective_to} onChange={(e) => cloneForm.setData('effective_to', e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog open={publishing !== null} onOpenChange={(o) => !o && setPublishing(null)} title={t('tt.versions.publish')} submitLabel={t('tt.versions.publish')} processing={publishForm.processing} isDirty={publishForm.isDirty} onSubmit={submitPublish}>
                <FormField label={t('tt.versions.override_reason')} error={publishForm.errors.override_reason}>
                    <Input value={publishForm.data.override_reason} onChange={(e) => publishForm.setData('override_reason', e.target.value)} />
                </FormField>
            </FormDialog>
        </>
    );
}
