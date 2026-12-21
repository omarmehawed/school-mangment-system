import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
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

type StaffOption = {
    id: number;
    employee_number: string;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};

type LeaveTypeRow = { id: number; code: string; name_en: string; name_ar: string; annual_allowance_days: number; is_paid: boolean };

type LeaveRequestRow = {
    id: number;
    start_date: string;
    end_date: string;
    days_count: number;
    reason: string;
    status: string;
    staff_profile?: StaffOption | null;
    leave_type?: LeaveTypeRow | null;
};

type Props = {
    leaveTypes: LeaveTypeRow[];
    requests: { data: LeaveRequestRow[]; total: number };
    staffOptions: StaffOption[];
    canApprove: boolean;
};

export default function LeaveManagementPage({ leaveTypes, requests, staffOptions, canApprove }: Props) {
    const { locale, t, localized, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<LeaveRequestRow>();
    const [rejectingRequest, setRejectingRequest] = useState<LeaveRequestRow | null>(null);

    const staffName = (sp?: StaffOption | null): string => {
        if (!sp) return '—';
        const ar = `${sp.first_name_ar ?? ''} ${sp.last_name_ar ?? ''}`.trim();
        const en = `${sp.first_name_en ?? ''} ${sp.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const reqForm = useForm({
        staff_profile_id: String(staffOptions[0]?.id ?? ''),
        leave_type_id: String(leaveTypes[0]?.id ?? ''),
        start_date: new Date().toISOString().slice(0, 10),
        end_date: new Date().toISOString().slice(0, 10),
        is_half_day: false,
        reason: '',
    });

    const rejectForm = useForm({
        review_note: '',
    });

    const openCreate = () => {
        reqForm.reset('reason', 'is_half_day');
        reqForm.clearErrors();
        dialog.openCreate();
    };

    const submitRequest = (e: FormEvent) => {
        e.preventDefault();
        reqForm.post('/staff/leave/requests', {
            onSuccess: () => {
                reqForm.reset('reason', 'is_half_day');
                dialog.close();
            },
        });
    };

    const submitReject = (e: FormEvent) => {
        e.preventDefault();
        if (!rejectingRequest) return;
        rejectForm.patch(`/staff/leave/requests/${rejectingRequest.id}/reject`, {
            onSuccess: () => {
                rejectForm.reset();
                setRejectingRequest(null);
            },
        });
    };

    useBreadcrumbs([
        { title: t('staff.section'), href: '/staff' },
        { title: t('navigation.leave_management'), href: '/staff/leave' },
    ]);

    return (
        <>
            <Head title={t('staff.leave.title')} />
            <PageHeader
                title={t('staff.leave.title')}
                description={t('staff.leave.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('staff.leave.submit')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('staff.leave.requests')} ({formatNumber(requests.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {requests.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        requests.data.map((lr) => (
                            <div key={lr.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{staffName(lr.staff_profile)}</span>
                                        <Badge variant="outline">{localized(lr.leave_type)}</Badge>
                                        <Badge variant="secondary">
                                            {formatNumber(lr.days_count)} {t('staff.leave.days')}
                                        </Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(lr.start_date)} → {formatDate(lr.end_date)} · {lr.reason}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <StatusBadge status={lr.status} />
                                    {canApprove && lr.status === 'submitted' && (
                                        <>
                                            <Button
                                                size="sm"
                                                onClick={() => router.patch(`/staff/leave/requests/${lr.id}/approve`)}
                                            >
                                                {t('staff.leave.approve')}
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() => {
                                                    rejectForm.reset();
                                                    rejectForm.clearErrors();
                                                    setRejectingRequest(lr);
                                                }}
                                            >
                                                {t('staff.leave.reject')}
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('staff.leave.submit')}
                submitLabel={t('staff.leave.submit')}
                processing={reqForm.processing}
                isDirty={reqForm.isDirty}
                onSubmit={submitRequest}
                onReset={() => {
                    reqForm.reset('reason', 'is_half_day');
                    reqForm.clearErrors();
                }}
            >
                <FormField label={t('staff.section')} required>
                    <select
                        value={reqForm.data.staff_profile_id}
                        onChange={(e) => reqForm.setData('staff_profile_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {staffOptions.map((sp) => (
                            <option key={sp.id} value={sp.id}>
                                {staffName(sp)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('staff.leave.types')} required error={reqForm.errors.leave_type_id}>
                    <select
                        value={reqForm.data.leave_type_id}
                        onChange={(e) => reqForm.setData('leave_type_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {leaveTypes.map((lt) => (
                            <option key={lt.id} value={lt.id}>
                                {localized(lt)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.start_date')} required error={reqForm.errors.start_date}>
                        <Input
                            type="date"
                            value={reqForm.data.start_date}
                            onChange={(e) => reqForm.setData('start_date', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('common.end_date')} required error={reqForm.errors.end_date}>
                        <Input
                            type="date"
                            value={reqForm.data.end_date}
                            onChange={(e) => reqForm.setData('end_date', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
                <label className="flex items-center gap-2 text-xs">
                    <input
                        type="checkbox"
                        checked={reqForm.data.is_half_day}
                        onChange={(e) => reqForm.setData('is_half_day', e.target.checked)}
                    />
                    <span>{t('staff.leave.half_day')}</span>
                </label>
                <FormField label={t('staff.leave.reason')} required error={reqForm.errors.reason}>
                    <Input value={reqForm.data.reason} onChange={(e) => reqForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={rejectingRequest !== null}
                onOpenChange={(open) => {
                    if (!open) setRejectingRequest(null);
                }}
                title={t('staff.leave.reject')}
                description={rejectingRequest ? staffName(rejectingRequest.staff_profile) : undefined}
                submitLabel={t('staff.leave.reject')}
                size="sm"
                processing={rejectForm.processing}
                isDirty={rejectForm.isDirty}
                onSubmit={submitReject}
                onReset={() => {
                    rejectForm.reset();
                    rejectForm.clearErrors();
                }}
            >
                <FormField label={t('staff.leave.review_note')} required error={rejectForm.errors.review_note}>
                    <Input
                        value={rejectForm.data.review_note}
                        onChange={(e) => rejectForm.setData('review_note', e.target.value)}
                        required
                    />
                </FormField>
            </FormDialog>
        </>
    );
}
