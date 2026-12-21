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
type TransferCaseRow = {
    id: number;
    case_number: string;
    transfer_type: string;
    reason: string;
    administrative_status: string;
    student?: StudentOption | null;
};

type Props = {
    cases: { data: TransferCaseRow[]; total: number };
    enrollments: { id: number; enrollment_number: string; student?: StudentOption | null }[];
    branches: { id: number; name_en: string; name_ar: string }[];
    classes: { id: number; name_en: string; name_ar: string }[];
};

export default function TransferCasesPage({ cases, enrollments, branches, classes }: Props) {
    const { locale, t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog<TransferCaseRow>();

    const form = useForm({
        student_enrollment_id: String(enrollments[0]?.id ?? ''),
        transfer_type: 'class_transfer',
        destination_branch_id: String(branches[0]?.id ?? ''),
        destination_school_class_id: String(classes[0]?.id ?? ''),
        reason: '',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_transfer_cases'), href: '/student-affairs/transfer-cases' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/transfer-cases', {
            onSuccess: () => {
                form.reset('reason');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_transfer_cases')} />
            <PageHeader
                title={t('navigation.sa_transfer_cases')}
                actions={
                    <Button onClick={() => dialog.openCreate()} disabled={enrollments.length === 0}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.transfers.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_transfer_cases')} ({formatNumber(cases.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {cases.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        cases.data.map((tc) => (
                            <div key={tc.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{tc.case_number}</LtrText>
                                        <span>{studentName(tc.student)}</span>
                                        <Badge variant="secondary">{enumLabel('movement_type', tc.transfer_type)}</Badge>
                                        <Badge variant="outline">{tc.administrative_status}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">{tc.reason}</div>
                                </div>
                                {tc.administrative_status === 'open' && (
                                    <Button size="sm" onClick={() => router.patch(`/student-affairs/transfer-cases/${tc.id}/execute`)}>
                                        {t('sa.transfers.execute')}
                                    </Button>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('sa.transfers.create')}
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
                <FormField label={t('common.type')} required>
                    <select
                        value={form.data.transfer_type}
                        onChange={(e) => form.setData('transfer_type', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="class_transfer">{enumLabel('movement_type', 'class_transfer')}</option>
                        <option value="branch_transfer">{enumLabel('movement_type', 'branch_transfer')}</option>
                    </select>
                </FormField>
                {form.data.transfer_type === 'branch_transfer' && (
                    <FormField label={t('academic.offerings.branch')} required>
                        <select
                            value={form.data.destination_branch_id}
                            onChange={(e) => form.setData('destination_branch_id', e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        >
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                )}
                <FormField label={t('navigation.academic_classes')}>
                    <select
                        value={form.data.destination_school_class_id}
                        onChange={(e) => form.setData('destination_school_class_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">—</option>
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {localized(c)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('students.applications.reason')} required error={form.errors.reason}>
                    <Input value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
