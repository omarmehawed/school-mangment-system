import { Head, router, useForm } from '@inertiajs/react';
import { ArrowLeftRight, CheckCircle2, XCircle } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type TransferRow = {
    id: number;
    reason: string;
    status: string;
    review_note: string | null;
    created_at: string;
    student: { id: number; student_number: string; first_name: string | null; father_full_name: string | null; first_name_en: string | null; last_name_en: string | null } | null;
    from_school_class: { id: number; name_en: string; name_ar: string } | null;
    requested_school_class: { id: number; name_en: string; name_ar: string } | null;
    requester: { id: number; name: string; email: string | null } | null;
    reviewer: { id: number; name: string } | null;
};

type Props = {
    kpis: { total: number; pending: number; executed: number; rejected: number };
    requests: { data: TransferRow[]; total: number };
    filters: { status: string };
    can: { review: boolean };
};

export default function PortalTransferRequestsPage({ kpis, requests, filters, can }: Props) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: isAr ? 'طلبات نقل الفصول' : 'Class Transfer Requests', href: '/student-affairs/transfer-requests' },
    ]);

    const [reviewTarget, setReviewTarget] = useState<{ row: TransferRow; mode: 'approve' | 'reject' } | null>(null);
    const form = useForm({ review_note: '' });

    const submitDecision = (e: React.FormEvent) => {
        e.preventDefault();
        if (!reviewTarget) return;
        const url = `/student-affairs/transfer-requests/${reviewTarget.row.id}/${reviewTarget.mode}`;
        form.post(url, {
            preserveScroll: true,
            onSuccess: () => {
                setReviewTarget(null);
                form.reset();
            },
        });
    };

    const studentLabel = (s: TransferRow['student']) => {
        if (!s) return '—';
        const name = [s.first_name_en ?? s.first_name, s.last_name_en ?? s.father_full_name].filter(Boolean).join(' ');
        return `${name} (${s.student_number})`;
    };

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'طلبات نقل الفصول' : 'Class Transfer Requests'} />

            <div>
                <h1 className="text-2xl font-bold tracking-tight">
                    {isAr ? 'طلبات نقل الفصول (بوابة الطالب وولي الأمر)' : 'Portal Class Transfer Requests'}
                </h1>
                <p className="text-sm text-muted-foreground">
                    {isAr
                        ? 'مراجعة واعتماد طلبات النقل وتنفيذها عبر خدمة التسجيل مع الحفاظ على سجل التسجيلات التاريخي.'
                        : 'Review, approve, or reject transfer requests submitted via Student/Parent portals. Approval executes through EnrollmentService while preserving enrollment history.'}
                </p>
            </div>

            <div className="grid gap-4 sm:grid-cols-4">
                {[
                    { label: isAr ? 'الإجمالي' : 'Total Requests', val: kpis.total },
                    { label: isAr ? 'قيد المراجعة' : 'Pending Review', val: kpis.pending },
                    { label: isAr ? 'تم التنفيذ' : 'Executed', val: kpis.executed },
                    { label: isAr ? 'مرفوض' : 'Rejected', val: kpis.rejected },
                ].map((k) => (
                    <Card key={k.label} className="bg-white">
                        <CardContent className="pt-5">
                            <p className="text-xs font-medium text-muted-foreground">{k.label}</p>
                            <p className="mt-1.5 text-2xl font-bold">{k.val}</p>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Card className="bg-white">
                <CardHeader className="flex flex-row items-center justify-between pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <ArrowLeftRight className="h-4 w-4 text-primary" />
                        {isAr ? 'سجل الطلبات' : 'Transfer Queue'}
                    </CardTitle>
                    <Select
                        value={filters.status || 'all'}
                        onValueChange={(v) =>
                            router.get('/student-affairs/transfer-requests', v === 'all' ? {} : { status: v }, { preserveState: true })
                        }
                    >
                        <SelectTrigger className="w-44"><SelectValue /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{isAr ? 'الكل' : 'All Statuses'}</SelectItem>
                            <SelectItem value="pending">{isAr ? 'قيد المراجعة' : 'Pending'}</SelectItem>
                            <SelectItem value="executed">{isAr ? 'تم التنفيذ' : 'Executed'}</SelectItem>
                            <SelectItem value="rejected">{isAr ? 'مرفوض' : 'Rejected'}</SelectItem>
                        </SelectContent>
                    </Select>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                <TableHead>{isAr ? 'النقل' : 'Class Transfer'}</TableHead>
                                <TableHead>{isAr ? 'السبب' : 'Reason'}</TableHead>
                                <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                <TableHead className="text-end">{isAr ? 'القرار' : 'Action'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {requests.data.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={5} className="py-10 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد طلبات نقل حالياً.' : 'No transfer requests found.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                requests.data.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="font-medium">{studentLabel(row.student)}</TableCell>
                                        <TableCell className="text-sm">
                                            {row.from_school_class ? localized(row.from_school_class) : '—'} → {row.requested_school_class ? localized(row.requested_school_class) : '—'}
                                        </TableCell>
                                        <TableCell className="max-w-xs truncate text-sm text-muted-foreground">{row.reason}</TableCell>
                                        <TableCell>
                                            <Badge variant={row.status === 'executed' ? 'default' : row.status === 'rejected' ? 'destructive' : 'outline'}>
                                                {row.status}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="text-end">
                                            {can.review && row.status === 'pending' ? (
                                                <div className="flex justify-end gap-1.5">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="text-emerald-700"
                                                        onClick={() => setReviewTarget({ row, mode: 'approve' })}
                                                    >
                                                        <CheckCircle2 className="me-1 h-3.5 w-3.5" />
                                                        {isAr ? 'اعتماد وتنفيذ' : 'Approve & Execute'}
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="text-destructive"
                                                        onClick={() => setReviewTarget({ row, mode: 'reject' })}
                                                    >
                                                        <XCircle className="me-1 h-3.5 w-3.5" />
                                                        {isAr ? 'رفض' : 'Reject'}
                                                    </Button>
                                                </div>
                                            ) : (
                                                <span className="text-xs text-muted-foreground">{row.reviewer?.name ?? '—'}</span>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <Dialog open={reviewTarget !== null} onOpenChange={(o) => !o && setReviewTarget(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {reviewTarget?.mode === 'approve'
                                ? isAr ? 'اعتماد وتنفيذ النقل' : 'Approve & Execute Transfer'
                                : isAr ? 'رفض طلب النقل' : 'Reject Transfer Request'}
                        </DialogTitle>
                        <DialogDescription>
                            {reviewTarget ? studentLabel(reviewTarget.row.student) : ''}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitDecision} className="space-y-3">
                        <div className="space-y-1">
                            <Label>{isAr ? 'ملاحظات المراجعة / السبب' : 'Review Note / Reason'}</Label>
                            <Textarea
                                value={form.data.review_note}
                                onChange={(e) => form.setData('review_note', e.target.value)}
                                required={reviewTarget?.mode === 'reject'}
                            />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setReviewTarget(null)}>{isAr ? 'إلغاء' : 'Cancel'}</Button>
                            <Button type="submit" variant={reviewTarget?.mode === 'reject' ? 'destructive' : 'default'} disabled={form.processing}>
                                {reviewTarget?.mode === 'approve' ? (isAr ? 'تأكيد وتنفيذ' : 'Confirm & Execute') : (isAr ? 'تأكيد الرفض' : 'Confirm Rejection')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
