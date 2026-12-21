import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type StudentOption = { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type WithdrawalRow = {
    id: number;
    case_number: string;
    withdrawal_reason: string;
    administrative_status: string;
    student?: StudentOption | null;
    clearance_items: { id: number; clearance_type: string; status: string }[];
};

type Props = {
    cases: { data: WithdrawalRow[]; total: number };
    enrollments: { id: number; enrollment_number: string; student?: StudentOption | null }[];
};

export default function WithdrawalCasesPage({ cases, enrollments }: Props) {
    const { locale, t, formatNumber } = useLocale();
    const dialog = useResourceDialog<WithdrawalRow>();

    const form = useForm({
        student_enrollment_id: String(enrollments[0]?.id ?? ''),
        effective_withdrawal_date: new Date().toISOString().slice(0, 10),
        withdrawal_reason: '',
        destination_school: '',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_withdrawal_cases'), href: '/student-affairs/withdrawal-cases' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/withdrawal-cases', {
            onSuccess: () => {
                form.reset('withdrawal_reason', 'destination_school');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_withdrawal_cases')} />
            <PageHeader
                title={t('navigation.sa_withdrawal_cases')}
                actions={
                    <Button onClick={() => dialog.openCreate()} disabled={enrollments.length === 0}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.withdrawals.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_withdrawal_cases')} ({formatNumber(cases.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-3 text-sm">
                    {cases.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        cases.data.map((wc) => (
                            <div key={wc.id} className="space-y-2 rounded border p-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{wc.case_number}</LtrText>
                                        <span>{studentName(wc.student)}</span>
                                        <Badge variant="outline">{wc.administrative_status}</Badge>
                                    </div>
                                    {wc.administrative_status !== 'completed' && (
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            onClick={() => router.patch(`/student-affairs/withdrawal-cases/${wc.id}/complete`)}
                                        >
                                            {t('sa.withdrawals.complete')}
                                        </Button>
                                    )}
                                </div>
                                <div className="flex flex-wrap gap-2 text-xs">
                                    {wc.clearance_items.map((ci) => (
                                        <Button
                                            key={ci.id}
                                            size="sm"
                                            variant={ci.status === 'cleared' ? 'secondary' : 'outline'}
                                            onClick={() =>
                                                router.patch(`/student-affairs/withdrawal-clearances/${ci.id}`, {
                                                    status: ci.status === 'cleared' ? 'pending' : 'cleared',
                                                })
                                            }
                                        >
                                            {ci.clearance_type}: {ci.status}
                                        </Button>
                                    ))}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('sa.withdrawals.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
            >
                <FormField label={t('navigation.student_enrollments')} required>
                    <select
                        value={form.data.student_enrollment_id}
                        onChange={(e) => form.setData('student_enrollment_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {enrollments.map((e) => (
                            <option key={e.id} value={e.id}>
                                {studentName(e.student)} ({e.enrollment_number})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.effective_from')}>
                    <Input
                        type="date"
                        value={form.data.effective_withdrawal_date}
                        onChange={(e) => form.setData('effective_withdrawal_date', e.target.value)}
                    />
                </FormField>
                <FormField label={t('students.applications.reason')} required error={form.errors.withdrawal_reason}>
                    <Input value={form.data.withdrawal_reason} onChange={(e) => form.setData('withdrawal_reason', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
