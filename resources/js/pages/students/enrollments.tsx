import { Head, router, useForm } from '@inertiajs/react';
import { ArrowRightLeft, Layers, Plus } from 'lucide-react';
import { useState } from 'react';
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

type StudentOption = {
    id: number;
    student_number: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};

type EnrollmentRow = {
    id: number;
    enrollment_number: string;
    enrollment_status: string;
    academic_year_id: number;
    branch_id: number;
    grade_level_id: number;
    school_class_id: number | null;
    student?: StudentOption | null;
    academic_year?: { name_en: string; name_ar: string } | null;
    branch?: { name_en: string; name_ar: string } | null;
    grade_level?: { name_en: string; name_ar: string } | null;
    school_class?: { name_en: string; name_ar: string; code: string } | null;
};

type ClassOption = {
    id: number;
    academic_year_id: number;
    branch_id: number;
    grade_level_id: number;
    name_en: string;
    name_ar: string;
    code: string;
    capacity: number;
    occupied: number;
};

type TransferRow = {
    id: number;
    movement_type: string;
    effective_date: string;
    reason: string;
    approval_status: string;
    enrollment?: { student?: StudentOption | null } | null;
    from_branch?: { name_en: string; name_ar: string } | null;
    to_branch?: { name_en: string; name_ar: string } | null;
    from_school_class?: { name_en: string; name_ar: string } | null;
    to_school_class?: { name_en: string; name_ar: string } | null;
};

type Props = {
    enrollments: { data: EnrollmentRow[]; total: number };
    classes: ClassOption[];
    pendingTransfers: TransferRow[];
    students: StudentOption[];
    academicYears: { id: number; name_en: string; name_ar: string }[];
    branches: { id: number; name_en: string; name_ar: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string }[];
    canDirectEnroll: boolean;
    canApproveTransfers: boolean;
};

export default function StudentEnrollmentsPage({
    enrollments,
    classes,
    pendingTransfers,
    students,
    academicYears,
    branches,
    gradeLevels,
    canDirectEnroll,
    canApproveTransfers,
}: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const directDialog = useResourceDialog<never>();
    const bulkDialog = useResourceDialog<never>();
    const [placingEnrollment, setPlacingEnrollment] = useState<EnrollmentRow | null>(null);
    const [transferringEnrollment, setTransferringEnrollment] = useState<EnrollmentRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const directForm = useForm({
        student_id: String(students[0]?.id ?? ''),
        academic_year_id: String(academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        start_date: new Date().toISOString().slice(0, 10),
        reason: '',
    });

    const placeForm = useForm({ school_class_id: String(classes[0]?.id ?? '') });
    const bulkForm = useForm({ school_class_id: String(classes[0]?.id ?? ''), enrollment_ids: [] as number[] });
    const transferForm = useForm({
        movement_type: 'class_transfer',
        to_branch_id: String(branches[0]?.id ?? ''),
        to_school_class_id: String(classes[0]?.id ?? ''),
        effective_date: new Date().toISOString().slice(0, 10),
        reason: '',
    });

    useBreadcrumbs([
        { title: t('students.section'), href: '/students' },
        { title: t('students.enrollments.title'), href: '/students/enrollments' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submitDirect = (e: FormEvent) => {
        e.preventDefault();
        directForm.post('/students/enrollments/direct', {
            onSuccess: () => {
                directForm.reset('reason');
                directDialog.close();
            },
        });
    };

    const submitPlace = (e: FormEvent) => {
        e.preventDefault();
        if (!placingEnrollment) return;
        placeForm.patch(`/students/enrollments/${placingEnrollment.id}/place`, {
            onSuccess: () => setPlacingEnrollment(null),
        });
    };

    const submitBulk = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            '/students/enrollments/bulk-place',
            { school_class_id: bulkForm.data.school_class_id, enrollment_ids: selectedIds },
            {
                onSuccess: () => {
                    setSelectedIds([]);
                    bulkDialog.close();
                },
            },
        );
    };

    const submitTransfer = (e: FormEvent) => {
        e.preventDefault();
        if (!transferringEnrollment) return;
        transferForm.post(`/students/enrollments/${transferringEnrollment.id}/transfers`, {
            onSuccess: () => {
                transferForm.reset('reason');
                setTransferringEnrollment(null);
            },
        });
    };

    return (
        <>
            <Head title={t('students.enrollments.title')} />
            <PageHeader
                title={t('students.enrollments.title')}
                description={t('students.enrollments.description')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <Button variant="outline" onClick={() => bulkDialog.openCreate()}>
                                <Layers className="me-1.5 h-4 w-4" />
                                {t('students.enrollments.bulk_place')} ({formatNumber(selectedIds.length)})
                            </Button>
                        )}
                        {canDirectEnroll && (
                            <Button onClick={() => directDialog.openCreate()}>
                                <Plus className="me-1.5 h-4 w-4" />
                                {t('students.enrollments.direct')}
                            </Button>
                        )}
                    </div>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('students.enrollments.title')} ({formatNumber(enrollments.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {enrollments.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        enrollments.data.map((enr) => (
                            <div key={enr.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="flex items-center gap-3">
                                    <input
                                        type="checkbox"
                                        checked={selectedIds.includes(enr.id)}
                                        onChange={() =>
                                            setSelectedIds((prev) =>
                                                prev.includes(enr.id) ? prev.filter((id) => id !== enr.id) : [...prev, enr.id],
                                            )
                                        }
                                    />
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2 font-medium">
                                            <span>{studentName(enr.student)}</span>
                                            <LtrText className="font-mono text-xs text-muted-foreground">{enr.enrollment_number}</LtrText>
                                            <Badge variant="outline">{enumLabel('enrollment_status', enr.enrollment_status)}</Badge>
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {localized(enr.academic_year)} · {localized(enr.branch)} · {localized(enr.grade_level)} ·{' '}
                                            {enr.school_class ? localized(enr.school_class) : t('students.enrollments.unassigned')}
                                        </div>
                                    </div>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Button size="sm" variant="outline" onClick={() => setPlacingEnrollment(enr)}>
                                        {t('students.enrollments.place')}
                                    </Button>
                                    <Button size="sm" variant="outline" onClick={() => setTransferringEnrollment(enr)}>
                                        <ArrowRightLeft className="me-1 h-3.5 w-3.5" />
                                        {t('students.enrollments.transfer')}
                                    </Button>
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            {pendingTransfers.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('students.enrollments.transfers_title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {pendingTransfers.map((tr) => (
                            <div key={tr.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{studentName(tr.enrollment?.student)}</span>
                                        <Badge variant="outline">{enumLabel('movement_type', tr.movement_type)}</Badge>
                                        <Badge variant="secondary">{enumLabel('transfer_status', tr.approval_status)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(tr.effective_date)} · {tr.reason}
                                    </div>
                                </div>
                                {canApproveTransfers && tr.approval_status === 'pending' && (
                                    <Button size="sm" onClick={() => router.patch(`/students/transfers/${tr.id}/approve`)}>
                                        {t('staff.leave.approve')}
                                    </Button>
                                )}
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={directDialog.isOpen}
                onOpenChange={directDialog.setOpen}
                title={t('students.enrollments.direct')}
                submitLabel={t('actions.create')}
                processing={directForm.processing}
                isDirty={directForm.isDirty}
                onSubmit={submitDirect}
            >
                <FormField label={t('students.directory.title')} required error={directForm.errors.student_id}>
                    <select
                        value={directForm.data.student_id}
                        onChange={(e) => directForm.setData('student_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {students.map((s) => (
                            <option key={s.id} value={s.id}>
                                {studentName(s)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.academic_year')} required error={directForm.errors.academic_year_id}>
                    <select
                        value={directForm.data.academic_year_id}
                        onChange={(e) => directForm.setData('academic_year_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {academicYears.map((y) => (
                            <option key={y.id} value={y.id}>
                                {localized(y)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('academic.offerings.branch')} required>
                    <select
                        value={directForm.data.branch_id}
                        onChange={(e) => directForm.setData('branch_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {localized(b)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.grade_levels')} required error={directForm.errors.grade_level_id}>
                    <select
                        value={directForm.data.grade_level_id}
                        onChange={(e) => directForm.setData('grade_level_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {gradeLevels.map((g) => (
                            <option key={g.id} value={g.id}>
                                {localized(g)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.start_date')} required>
                    <Input type="date" value={directForm.data.start_date} onChange={(e) => directForm.setData('start_date', e.target.value)} required />
                </FormField>
                <FormField label={t('students.applications.reason')} required error={directForm.errors.reason}>
                    <Input value={directForm.data.reason} onChange={(e) => directForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={placingEnrollment !== null}
                onOpenChange={(open) => {
                    if (!open) setPlacingEnrollment(null);
                }}
                title={t('students.enrollments.place')}
                submitLabel={t('actions.save')}
                size="sm"
                processing={placeForm.processing}
                isDirty={placeForm.isDirty}
                onSubmit={submitPlace}
            >
                <FormField label={t('navigation.academic_classes')} required error={placeForm.errors.school_class_id}>
                    <select
                        value={placeForm.data.school_class_id}
                        onChange={(e) => placeForm.setData('school_class_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {localized(c)} ({formatNumber(c.occupied)}/{formatNumber(c.capacity)})
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={bulkDialog.isOpen}
                onOpenChange={bulkDialog.setOpen}
                title={t('students.enrollments.bulk_place')}
                submitLabel={t('actions.save')}
                size="sm"
                processing={bulkForm.processing}
                isDirty={false}
                onSubmit={submitBulk}
            >
                <FormField label={t('navigation.academic_classes')} required>
                    <select
                        value={bulkForm.data.school_class_id}
                        onChange={(e) => bulkForm.setData('school_class_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {classes.map((c) => (
                            <option key={c.id} value={c.id}>
                                {localized(c)} ({formatNumber(c.occupied)}/{formatNumber(c.capacity)})
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={transferringEnrollment !== null}
                onOpenChange={(open) => {
                    if (!open) setTransferringEnrollment(null);
                }}
                title={t('students.enrollments.transfer')}
                submitLabel={t('actions.create')}
                processing={transferForm.processing}
                isDirty={transferForm.isDirty}
                onSubmit={submitTransfer}
            >
                <FormField label={t('common.type')} required>
                    <select
                        value={transferForm.data.movement_type}
                        onChange={(e) => transferForm.setData('movement_type', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="class_transfer">{enumLabel('movement_type', 'class_transfer')}</option>
                        <option value="branch_transfer">{enumLabel('movement_type', 'branch_transfer')}</option>
                    </select>
                </FormField>
                {transferForm.data.movement_type === 'branch_transfer' && (
                    <FormField label={t('academic.offerings.branch')} required error={transferForm.errors.to_branch_id}>
                        <select
                            value={transferForm.data.to_branch_id}
                            onChange={(e) => transferForm.setData('to_branch_id', e.target.value)}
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
                <FormField label={t('navigation.academic_classes')} error={transferForm.errors.to_school_class_id}>
                    <select
                        value={transferForm.data.to_school_class_id}
                        onChange={(e) => transferForm.setData('to_school_class_id', e.target.value)}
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
                <FormField label={t('common.effective_from')} required>
                    <Input
                        type="date"
                        value={transferForm.data.effective_date}
                        onChange={(e) => transferForm.setData('effective_date', e.target.value)}
                        required
                    />
                </FormField>
                <FormField label={t('students.applications.reason')} required error={transferForm.errors.reason}>
                    <Input value={transferForm.data.reason} onChange={(e) => transferForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
