import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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

type Props = {
    settings: SettingsData;
};

export default function TimetableSettingsPage({ settings }: Props) {
    const { t } = useLocale();
    const form = useForm<SettingsData>({ ...settings });

    useBreadcrumbs([
        { title: t('navigation.groups.timetable'), href: '/timetable/views' },
        { title: t('tt.settings.title'), href: '/timetable/settings' },
    ]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/timetable/settings');
    };

    return (
        <>
            <Head title={t('tt.settings.title')} />
            <PageHeader title={t('tt.settings.title')} description={t('tt.settings.description')} />
            <TimetableSubNav group="templates" />

            <Card>
                <CardContent className="pt-6">
                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid gap-4 sm:grid-cols-2">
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
                                <Input
                                    type="number"
                                    min={1}
                                    max={14}
                                    value={form.data.max_periods_per_day_default}
                                    onChange={(e) => form.setData('max_periods_per_day_default', Number(e.target.value))}
                                />
                            </FormField>
                            <FormField label={t('tt.settings.max_week')} error={form.errors.max_periods_per_week_default}>
                                <Input
                                    type="number"
                                    min={1}
                                    max={60}
                                    value={form.data.max_periods_per_week_default}
                                    onChange={(e) => form.setData('max_periods_per_week_default', Number(e.target.value))}
                                />
                            </FormField>
                            <FormField label={t('tt.settings.max_consec')} error={form.errors.max_consecutive_periods_default}>
                                <Input
                                    type="number"
                                    min={1}
                                    max={10}
                                    value={form.data.max_consecutive_periods_default}
                                    onChange={(e) => form.setData('max_consecutive_periods_default', Number(e.target.value))}
                                />
                            </FormField>
                            <FormField label={t('tt.settings.travel_min')} error={form.errors.min_branch_travel_minutes}>
                                <Input
                                    type="number"
                                    min={0}
                                    max={180}
                                    value={form.data.min_branch_travel_minutes}
                                    onChange={(e) => form.setData('min_branch_travel_minutes', Number(e.target.value))}
                                />
                            </FormField>
                        </div>

                        <div className="space-y-3 text-sm">
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.require_specialization_match}
                                    onChange={(e) => form.setData('require_specialization_match', e.target.checked)}
                                />
                                <span>{t('tt.settings.require_spec')}</span>
                            </label>
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.require_approval_before_publish}
                                    onChange={(e) => form.setData('require_approval_before_publish', e.target.checked)}
                                />
                                <span>{t('tt.settings.require_approval')}</span>
                            </label>
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.allow_incomplete_publish_with_override}
                                    onChange={(e) => form.setData('allow_incomplete_publish_with_override', e.target.checked)}
                                />
                                <span>{t('tt.settings.allow_incomplete')}</span>
                            </label>
                        </div>

                        <div className="flex justify-end border-t pt-4">
                            <Button type="submit" disabled={form.processing}>
                                {t('actions.save')}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </>
    );
}
