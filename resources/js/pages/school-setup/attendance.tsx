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

type AttendancePolicyRow = {
    id: number;
    name_en: string;
    name_ar: string;
    mode: string;
    grace_period_minutes: number;
    late_threshold_minutes: number;
    repeated_absence_threshold: number;
    effective_from: string;
    status: string;
    branch?: { name_en: string; name_ar: string } | null;
};

export default function AttendancePoliciesPage({
    policies,
    branches,
    modes,
}: {
    policies: AttendancePolicyRow[];
    branches: { id: number; name_en: string; name_ar: string }[];
    modes: string[];
}) {
    const { t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        name_en: '',
        name_ar: '',
        branch_id: '',
        mode: 'daily',
        grace_period_minutes: 10,
        late_threshold_minutes: 15,
        repeated_late_alert_count: 3,
        excuse_required: true,
        parent_excuse_allowed: true,
        approval_required: true,
        repeated_absence_threshold: 3,
        guardian_notification_enabled: true,
        floor_supervisor_handover_required: false,
        effective_from: new Date().toISOString().slice(0, 10),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/attendance', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: t('school_setup.attendance.title'), href: '/school-setup/attendance' },
    ]);

    return (
        <>
            <Head title={t('school_setup.attendance.title')} />
            <PageHeader
                title={t('school_setup.attendance.title')}
                description={t('school_setup.attendance.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('school_setup.attendance.create')}
                    </Button>
                }
            />

            <div className="space-y-3">
                {policies.length === 0 ? (
                    <Card>
                        <CardContent className="py-8 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent>
                    </Card>
                ) : (
                    policies.map((p) => (
                        <Card key={p.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">{localized(p)}</CardTitle>
                                <div className="flex gap-2">
                                    <Badge variant="outline">{enumLabel('attendance_mode', p.mode)}</Badge>
                                    <StatusBadge status={p.status} />
                                </div>
                            </CardHeader>
                            <CardContent className="text-xs text-muted-foreground">
                                {t('school_setup.attendance.grace_period')}: {formatNumber(p.grace_period_minutes)} ·{' '}
                                {t('school_setup.attendance.late_threshold')}: {formatNumber(p.late_threshold_minutes)} ·{' '}
                                {t('school_setup.attendance.absence_threshold')}: {formatNumber(p.repeated_absence_threshold)} ·{' '}
                                {formatDate(p.effective_from)}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('school_setup.attendance.create')}
                size="lg"
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('common.name_en')} required error={errors.name_en}>
                    <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={errors.name_ar}>
                    <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                </FormField>
                <div className="grid grid-cols-2 gap-3">
                    <FormField label={t('school_setup.attendance.mode')}>
                        <select
                            value={data.mode}
                            onChange={(e) => setData('mode', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {modes.map((m) => (
                                <option key={m} value={m}>
                                    {enumLabel('attendance_mode', m)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('school_setup.branches.branch_override')}>
                        <select
                            value={data.branch_id}
                            onChange={(e) => setData('branch_id', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{t('common.default')}</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <div className="grid grid-cols-3 gap-2">
                    <FormField label={t('school_setup.attendance.grace_period')}>
                        <Input
                            type="number"
                            value={data.grace_period_minutes}
                            onChange={(e) => setData('grace_period_minutes', Number(e.target.value))}
                        />
                    </FormField>
                    <FormField label={t('school_setup.attendance.late_threshold')}>
                        <Input
                            type="number"
                            value={data.late_threshold_minutes}
                            onChange={(e) => setData('late_threshold_minutes', Number(e.target.value))}
                        />
                    </FormField>
                    <FormField label={t('common.effective_from')}>
                        <Input type="date" value={data.effective_from} onChange={(e) => setData('effective_from', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>
        </>
    );
}
