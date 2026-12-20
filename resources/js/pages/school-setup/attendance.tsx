import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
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
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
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
        post('/school-setup/attendance', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: locale === 'ar' ? 'سياسات الحضور' : 'Attendance Policies', href: '/school-setup/attendance' }]}>
            <Head title={locale === 'ar' ? 'سياسات الحضور' : 'Attendance Policies'} />
            <PageHeader
                title={locale === 'ar' ? 'سياسات الحضور والانصراف' : 'Attendance Policies'}
                description={locale === 'ar' ? 'إعداد أنماط الحضور وقواعد التأخير والغياب وإشراف الدور' : 'Configure daily/period attendance modes, late thresholds, and absence rules'}
            />

            <div className="grid gap-6 lg:grid-cols-2">
                <div className="space-y-3">
                    {policies.map((p) => (
                        <Card key={p.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">{locale === 'ar' ? p.name_ar : p.name_en}</CardTitle>
                                <div className="flex gap-2">
                                    <Badge variant="outline">{p.mode}</Badge>
                                    <StatusBadge status={p.status} />
                                </div>
                            </CardHeader>
                            <CardContent className="text-xs text-muted-foreground">
                                Grace: {p.grace_period_minutes}m · Late: {p.late_threshold_minutes}m · Absence Alert: {p.repeated_absence_threshold} · Effective: {p.effective_from.slice(0, 10)}
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'إنشاء سياسة حضور' : 'Create Attendance Policy'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Policy Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                            </FormField>
                            <FormField label="Policy Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                            </FormField>
                            <div className="grid grid-cols-2 gap-3">
                                <FormField label="Attendance Mode">
                                    <select
                                        value={data.mode}
                                        onChange={(e) => setData('mode', e.target.value)}
                                        className="h-9 rounded-md border bg-background px-3 text-sm"
                                    >
                                        {modes.map((m) => (
                                            <option key={m} value={m}>
                                                {m}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                                <FormField label="Branch Override">
                                    <select
                                        value={data.branch_id}
                                        onChange={(e) => setData('branch_id', e.target.value)}
                                        className="h-9 rounded-md border bg-background px-3 text-sm"
                                    >
                                        <option value="">School Default</option>
                                        {branches.map((b) => (
                                            <option key={b.id} value={b.id}>
                                                {locale === 'ar' ? b.name_ar : b.name_en}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                            </div>
                            <div className="grid grid-cols-3 gap-2">
                                <FormField label="Grace (min)">
                                    <Input
                                        type="number"
                                        value={data.grace_period_minutes}
                                        onChange={(e) => setData('grace_period_minutes', Number(e.target.value))}
                                    />
                                </FormField>
                                <FormField label="Late (min)">
                                    <Input
                                        type="number"
                                        value={data.late_threshold_minutes}
                                        onChange={(e) => setData('late_threshold_minutes', Number(e.target.value))}
                                    />
                                </FormField>
                                <FormField label="Effective Date">
                                    <Input
                                        type="date"
                                        value={data.effective_from}
                                        onChange={(e) => setData('effective_from', e.target.value)}
                                    />
                                </FormField>
                            </div>
                            <Button type="submit" disabled={processing} className="w-full">
                                {t('actions.create')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AdministrationLayout>
    );
}
