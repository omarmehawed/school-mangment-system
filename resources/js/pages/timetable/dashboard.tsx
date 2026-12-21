import { Head, useForm } from '@inertiajs/react';
import { Settings } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type SettingsData = {
    default_availability_policy: string;
    classroom_capacity_policy: string;
    capacity_threshold_percent: number;
    max_periods_per_day_default: number;
    max_periods_per_week_default: number;
    max_consecutive_periods_default: number;
    min_break_minutes_between_blocks: number;
    min_branch_travel_minutes: number;
    require_specialization_match: boolean;
    allow_incomplete_publish_with_override: boolean;
    require_approval_before_publish: boolean;
};

type ActivityRow = {
    id: number;
    action: string;
    reason: string | null;
    created_at: string;
    version?: { id: number; name: string; code: string; status: string } | null;
    actor?: { id: number; name: string } | null;
};

type Props = {
    stats: {
        published_timetables: number;
        draft_timetables: number;
        assigned_classes: number;
        unassigned_requirements: number;
        scheduled_weekly_periods: number;
        unscheduled_required_periods: number;
        teacher_workload_warnings: number;
        classroom_utilization_percent: number;
    };
    recentActivity: ActivityRow[];
    settings: SettingsData;
};

export default function TimetableDashboardPage({ stats, recentActivity, settings }: Props) {
    const { t, formatDate, formatNumber } = useLocale();
    const [settingsOpen, setSettingsOpen] = useState(false);

    const form = useForm<SettingsData>({ ...settings });

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('tt.dashboard.title'), href: '/timetable/dashboard' },
    ]);

    const kpis = [
        { key: 'pub', label: t('tt.kpi.published'), value: formatNumber(stats.published_timetables) },
        { key: 'draft', label: t('tt.kpi.drafts'), value: formatNumber(stats.draft_timetables) },
        { key: 'cls', label: t('tt.kpi.assigned_classes'), value: formatNumber(stats.assigned_classes) },
        { key: 'unass', label: t('tt.kpi.unassigned_reqs'), value: formatNumber(stats.unassigned_requirements) },
        { key: 'sched', label: t('tt.kpi.scheduled_periods'), value: formatNumber(stats.scheduled_weekly_periods) },
        { key: 'unsched', label: t('tt.kpi.unscheduled_periods'), value: formatNumber(stats.unscheduled_required_periods) },
        { key: 'warn', label: t('tt.kpi.workload_warnings'), value: formatNumber(stats.teacher_workload_warnings) },
        { key: 'util', label: t('tt.kpi.room_utilization'), value: `${formatNumber(stats.classroom_utilization_percent)}%` },
    ];

    const submitSettings = (e: FormEvent) => {
        e.preventDefault();
        form.put('/timetable/settings', {
            onSuccess: () => setSettingsOpen(false),
        });
    };

    return (
        <>
            <Head title={t('tt.dashboard.title')} />
            <PageHeader
                title={t('tt.dashboard.title')}
                description={t('tt.dashboard.description')}
                actions={
                    <Button type="button" variant="outline" onClick={() => setSettingsOpen(true)}>
                        <Settings className="me-1.5 h-4 w-4" />
                        {t('tt.settings.title')}
                    </Button>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {kpis.map((kpi) => (
                    <Card key={kpi.key}>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm font-medium text-muted-foreground">{kpi.label}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{kpi.value}</div>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Card className="mt-4">
                <CardHeader>
                    <CardTitle>{t('tt.history.title')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {recentActivity.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        recentActivity.map((row) => (
                            <div key={row.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="space-y-0.5">
                                    <div className="flex items-center gap-2 font-medium">
                                        <Badge variant="outline">{row.action}</Badge>
                                        <span>{row.version?.name ?? '—'}</span>
                                    </div>
                                    {row.reason && <p className="text-xs text-muted-foreground">{row.reason}</p>}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {row.actor?.name ?? '—'} · {formatDate(row.created_at)}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={settingsOpen}
                onOpenChange={setSettingsOpen}
                title={t('tt.settings.title')}
                submitLabel={t('actions.save')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submitSettings}
                size="lg"
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('tt.settings.availability_policy')} error={form.errors.default_availability_policy}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={form.data.default_availability_policy}
                            onChange={(e) => form.setData('default_availability_policy', e.target.value)}
                        >
                            <option value="branch_hours_available">branch_hours_available</option>
                            <option value="require_explicit_rules">require_explicit_rules</option>
                        </select>
                    </FormField>
                    <FormField label={t('tt.settings.capacity_policy')} error={form.errors.classroom_capacity_policy}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                            value={form.data.classroom_capacity_policy}
                            onChange={(e) => form.setData('classroom_capacity_policy', e.target.value)}
                        >
                            <option value="active_enrollment">active_enrollment</option>
                            <option value="class_capacity">class_capacity</option>
                            <option value="threshold_percent">threshold_percent</option>
                        </select>
                    </FormField>
                    <FormField label={t('tt.settings.max_day')} error={form.errors.max_periods_per_day_default}>
                        <Input type="number" min={1} max={14} value={form.data.max_periods_per_day_default} onChange={(e) => form.setData('max_periods_per_day_default', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.max_week')} error={form.errors.max_periods_per_week_default}>
                        <Input type="number" min={1} max={60} value={form.data.max_periods_per_week_default} onChange={(e) => form.setData('max_periods_per_week_default', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.max_consec')} error={form.errors.max_consecutive_periods_default}>
                        <Input type="number" min={1} max={10} value={form.data.max_consecutive_periods_default} onChange={(e) => form.setData('max_consecutive_periods_default', Number(e.target.value))} />
                    </FormField>
                    <FormField label={t('tt.settings.travel_min')} error={form.errors.min_branch_travel_minutes}>
                        <Input type="number" min={0} max={180} value={form.data.min_branch_travel_minutes} onChange={(e) => form.setData('min_branch_travel_minutes', Number(e.target.value))} />
                    </FormField>
                </div>
                <div className="space-y-2 pt-2 text-sm">
                    <label className="flex items-center gap-2">
                        <input type="checkbox" checked={form.data.require_specialization_match} onChange={(e) => form.setData('require_specialization_match', e.target.checked)} />
                        <span>{t('tt.settings.require_spec')}</span>
                    </label>
                    <label className="flex items-center gap-2">
                        <input type="checkbox" checked={form.data.require_approval_before_publish} onChange={(e) => form.setData('require_approval_before_publish', e.target.checked)} />
                        <span>{t('tt.settings.require_approval')}</span>
                    </label>
                    <label className="flex items-center gap-2">
                        <input type="checkbox" checked={form.data.allow_incomplete_publish_with_override} onChange={(e) => form.setData('allow_incomplete_publish_with_override', e.target.checked)} />
                        <span>{t('tt.settings.allow_incomplete')}</span>
                    </label>
                </div>
            </FormDialog>
        </>
    );
}
