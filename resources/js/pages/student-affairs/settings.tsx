import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type SettingsData = {
    summons_approval_required: boolean;
    guardian_reschedule_allowed: boolean;
    guardian_can_submit_requests: boolean;
    default_appointment_duration_minutes: number;
    overdue_grace_hours: number;
    repeated_no_show_threshold: number;
    restricted_incident_default: boolean;
    document_language_policy: 'ar' | 'en' | 'both';
};

type Props = {
    settings: SettingsData;
};

export default function StudentAffairsSettingsPage({ settings }: Props) {
    const { t } = useLocale();

    const form = useForm<SettingsData>({
        summons_approval_required: settings.summons_approval_required,
        guardian_reschedule_allowed: settings.guardian_reschedule_allowed,
        guardian_can_submit_requests: settings.guardian_can_submit_requests,
        default_appointment_duration_minutes: settings.default_appointment_duration_minutes,
        overdue_grace_hours: settings.overdue_grace_hours,
        repeated_no_show_threshold: settings.repeated_no_show_threshold,
        restricted_incident_default: settings.restricted_incident_default,
        document_language_policy: settings.document_language_policy,
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('sa.settings.title'), href: '/student-affairs/settings' },
    ]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/student-affairs/settings');
    };

    return (
        <>
            <Head title={t('sa.settings.title')} />
            <PageHeader title={t('sa.settings.title')} description={t('sa.settings.description')} />

            <Card>
                <CardContent className="pt-6">
                    <form onSubmit={submit} className="space-y-6">
                        <div className="space-y-3">
                            <label className="flex items-center gap-3 text-sm">
                                <Checkbox
                                    checked={form.data.summons_approval_required}
                                    onCheckedChange={(checked) => form.setData('summons_approval_required', Boolean(checked))}
                                />
                                <span>{t('sa.settings.summons_approval_required')}</span>
                            </label>
                            <label className="flex items-center gap-3 text-sm">
                                <Checkbox
                                    checked={form.data.guardian_reschedule_allowed}
                                    onCheckedChange={(checked) => form.setData('guardian_reschedule_allowed', Boolean(checked))}
                                />
                                <span>{t('sa.settings.guardian_reschedule_allowed')}</span>
                            </label>
                            <label className="flex items-center gap-3 text-sm">
                                <Checkbox
                                    checked={form.data.guardian_can_submit_requests}
                                    onCheckedChange={(checked) => form.setData('guardian_can_submit_requests', Boolean(checked))}
                                />
                                <span>{t('sa.settings.guardian_can_submit_requests')}</span>
                            </label>
                            <label className="flex items-center gap-3 text-sm">
                                <Checkbox
                                    checked={form.data.restricted_incident_default}
                                    onCheckedChange={(checked) => form.setData('restricted_incident_default', Boolean(checked))}
                                />
                                <span>{t('sa.settings.restricted_incident_default')}</span>
                            </label>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <FormField
                                id="default_appointment_duration_minutes"
                                label={t('sa.settings.default_appointment_duration')}
                                error={form.errors.default_appointment_duration_minutes}
                            >
                                <Input
                                    id="default_appointment_duration_minutes"
                                    type="number"
                                    min={10}
                                    max={180}
                                    value={form.data.default_appointment_duration_minutes}
                                    onChange={(e) => form.setData('default_appointment_duration_minutes', Number(e.target.value))}
                                />
                            </FormField>

                            <FormField
                                id="overdue_grace_hours"
                                label={t('sa.settings.overdue_grace_hours')}
                                error={form.errors.overdue_grace_hours}
                            >
                                <Input
                                    id="overdue_grace_hours"
                                    type="number"
                                    min={0}
                                    max={168}
                                    value={form.data.overdue_grace_hours}
                                    onChange={(e) => form.setData('overdue_grace_hours', Number(e.target.value))}
                                />
                            </FormField>

                            <FormField
                                id="repeated_no_show_threshold"
                                label={t('sa.settings.repeated_no_show_threshold')}
                                error={form.errors.repeated_no_show_threshold}
                            >
                                <Input
                                    id="repeated_no_show_threshold"
                                    type="number"
                                    min={1}
                                    max={10}
                                    value={form.data.repeated_no_show_threshold}
                                    onChange={(e) => form.setData('repeated_no_show_threshold', Number(e.target.value))}
                                />
                            </FormField>

                            <FormField
                                id="document_language_policy"
                                label={t('sa.settings.document_language_policy')}
                                error={form.errors.document_language_policy}
                            >
                                <select
                                    id="document_language_policy"
                                    className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                                    value={form.data.document_language_policy}
                                    onChange={(e) =>
                                        form.setData('document_language_policy', e.target.value as SettingsData['document_language_policy'])
                                    }
                                >
                                    <option value="ar">{t('sa.settings.policy_ar')}</option>
                                    <option value="en">{t('sa.settings.policy_en')}</option>
                                    <option value="both">{t('sa.settings.policy_both')}</option>
                                </select>
                            </FormField>
                        </div>

                        <div className="flex justify-end">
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
