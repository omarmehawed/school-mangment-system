import { Head, router, useForm } from '@inertiajs/react';
import { Archive, Clock, Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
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

type BranchOpt = { id: number; name_en: string; name_ar: string };

type PeriodRow = {
    id: number;
    period_name_en: string;
    period_name_ar: string;
    period_number: number;
    day_of_week: number | null;
    start_time: string;
    end_time: string;
    period_type: string;
    display_order: number;
    status: string;
};

type TemplateRow = {
    id: number;
    branch_id: number;
    name_en: string;
    name_ar: string;
    code: string;
    shift_name: string | null;
    status: string;
    versions_count: number;
    branch?: BranchOpt | null;
    periods: PeriodRow[];
};

type Props = {
    templates: TemplateRow[];
    branches: BranchOpt[];
    periodTypes: string[];
};

export default function TimetableTemplatesPage({ templates, branches, periodTypes }: Props) {
    const { locale, t, enumLabel, formatNumber } = useLocale();
    const tplDialog = useResourceDialog<TemplateRow>();
    const [periodTemplate, setPeriodTemplate] = useState<TemplateRow | null>(null);
    const [archiving, setArchiving] = useState<TemplateRow | null>(null);

    const tplForm = useForm({
        branch_id: String(branches[0]?.id ?? ''),
        name_en: '',
        name_ar: '',
        code: '',
        shift_name: '',
        description: '',
    });

    const periodForm = useForm({
        period_name_en: '',
        period_name_ar: '',
        period_number: 1,
        day_of_week: '',
        start_time: '08:00',
        end_time: '08:45',
        period_type: 'teaching',
        display_order: 1,
    });

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('navigation.tt_group_setup'), href: '/timetable/templates' },
        { title: t('tt.tabs.templates'), href: '/timetable/templates' },
    ]);

    const submitTemplate = (e: FormEvent) => {
        e.preventDefault();
        tplForm.post('/timetable/templates', {
            onSuccess: () => {
                tplForm.reset('name_en', 'name_ar', 'code', 'shift_name', 'description');
                tplDialog.close();
            },
        });
    };

    const submitPeriod = (e: FormEvent) => {
        e.preventDefault();
        if (!periodTemplate) return;
        periodForm.post(`/timetable/templates/${periodTemplate.id}/periods`, {
            onSuccess: () => {
                periodForm.reset('period_name_en', 'period_name_ar');
                setPeriodTemplate(null);
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.tt_templates')} />
            <TimetableSectionTabs section="setup" />
            <PageHeader
                title={t('navigation.tt_templates')}
                actions={
                    <Button type="button" onClick={() => tplDialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('tt.templates.create')}
                    </Button>
                }
            />
            <TimetableSubNav group="templates" />

            <div className="space-y-4">
                {templates.length === 0 ? (
                    <Card>
                        <CardContent className="py-8 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent>
                    </Card>
                ) : (
                    templates.map((tpl) => (
                        <Card key={tpl.id}>
                            <CardHeader className="pb-2">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <CardTitle className="flex flex-wrap items-center gap-2 text-base">
                                        <span>{locale === 'ar' ? tpl.name_ar : tpl.name_en}</span>
                                        <LtrText className="font-mono text-xs text-muted-foreground">{tpl.code}</LtrText>
                                        {tpl.shift_name && <Badge variant="secondary">{tpl.shift_name}</Badge>}
                                        <Badge variant="outline">{tpl.status}</Badge>
                                    </CardTitle>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                periodForm.setData('period_number', tpl.periods.length + 1);
                                                periodForm.setData('display_order', tpl.periods.length + 1);
                                                setPeriodTemplate(tpl);
                                            }}
                                        >
                                            <Clock className="me-1.5 h-4 w-4" />
                                            {t('tt.templates.add_period')}
                                        </Button>
                                        {tpl.status === 'active' && (
                                            <Button type="button" size="sm" variant="ghost" onClick={() => setArchiving(tpl)}>
                                                <Archive className="h-4 w-4" />
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                {tpl.periods.filter((p) => p.status === 'active').length === 0 ? (
                                    <p className="text-xs text-muted-foreground">{t('common.no_data')}</p>
                                ) : (
                                    <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                        {tpl.periods
                                            .filter((p) => p.status === 'active')
                                            .map((p) => (
                                                <div key={p.id} className="rounded border p-2.5 text-xs">
                                                    <div className="flex items-center justify-between gap-1 font-medium">
                                                        <span>
                                                            #{formatNumber(p.period_number)} {locale === 'ar' ? p.period_name_ar : p.period_name_en}
                                                        </span>
                                                        <Badge variant={p.period_type === 'teaching' ? 'default' : 'secondary'}>
                                                            {enumLabel('period_type', p.period_type)}
                                                        </Badge>
                                                    </div>
                                                    <div className="mt-1 text-muted-foreground">
                                                        <LtrText>
                                                            {p.start_time.slice(0, 5)} – {p.end_time.slice(0, 5)}
                                                        </LtrText>
                                                    </div>
                                                </div>
                                            ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            <FormDialog
                open={tplDialog.isOpen}
                onOpenChange={tplDialog.setOpen}
                title={t('tt.templates.create')}
                submitLabel={t('actions.create')}
                processing={tplForm.processing}
                isDirty={tplForm.isDirty}
                onSubmit={submitTemplate}
            >
                <FormField label={t('navigation.branches')} required error={tplForm.errors.branch_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={tplForm.data.branch_id} onChange={(e) => tplForm.setData('branch_id', e.target.value)}>
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {locale === 'ar' ? b.name_ar : b.name_en}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.name_en')} required error={tplForm.errors.name_en}>
                        <Input value={tplForm.data.name_en} onChange={(e) => tplForm.setData('name_en', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.name_ar')} required error={tplForm.errors.name_ar}>
                        <Input value={tplForm.data.name_ar} onChange={(e) => tplForm.setData('name_ar', e.target.value)} required />
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.code')} required error={tplForm.errors.code}>
                        <Input value={tplForm.data.code} onChange={(e) => tplForm.setData('code', e.target.value)} required />
                    </FormField>
                    <FormField label={t('tt.templates.shift')} error={tplForm.errors.shift_name}>
                        <Input value={tplForm.data.shift_name} onChange={(e) => tplForm.setData('shift_name', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={periodTemplate !== null}
                onOpenChange={(open) => !open && setPeriodTemplate(null)}
                title={t('tt.templates.add_period')}
                submitLabel={t('actions.save')}
                processing={periodForm.processing}
                isDirty={periodForm.isDirty}
                onSubmit={submitPeriod}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.name_en')} required error={periodForm.errors.period_name_en}>
                        <Input value={periodForm.data.period_name_en} onChange={(e) => periodForm.setData('period_name_en', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.name_ar')} required error={periodForm.errors.period_name_ar}>
                        <Input value={periodForm.data.period_name_ar} onChange={(e) => periodForm.setData('period_name_ar', e.target.value)} required />
                    </FormField>
                    <FormField label={t('tt.templates.start_time')} required error={periodForm.errors.start_time}>
                        <Input type="time" value={periodForm.data.start_time} onChange={(e) => periodForm.setData('start_time', e.target.value)} required />
                    </FormField>
                    <FormField label={t('tt.templates.end_time')} required error={periodForm.errors.end_time}>
                        <Input type="time" value={periodForm.data.end_time} onChange={(e) => periodForm.setData('end_time', e.target.value)} required />
                    </FormField>
                    <FormField label={t('tt.templates.period_type')} required error={periodForm.errors.period_type}>
                        <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={periodForm.data.period_type} onChange={(e) => periodForm.setData('period_type', e.target.value)}>
                            {periodTypes.map((pt) => (
                                <option key={pt} value={pt}>
                                    {enumLabel('period_type', pt)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('tt.templates.period_number')} required error={periodForm.errors.period_number}>
                        <Input type="number" min={1} max={30} value={periodForm.data.period_number} onChange={(e) => periodForm.setData('period_number', Number(e.target.value))} required />
                    </FormField>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={archiving !== null}
                onOpenChange={(open) => !open && setArchiving(null)}
                title={t('actions.archive')}
                description={archiving ? (locale === 'ar' ? archiving.name_ar : archiving.name_en) : ''}
                onConfirm={() => {
                    if (!archiving) return;
                    router.patch(`/timetable/templates/${archiving.id}/archive`, {}, { onSuccess: () => setArchiving(null) });
                }}
            />
        </>
    );
}
