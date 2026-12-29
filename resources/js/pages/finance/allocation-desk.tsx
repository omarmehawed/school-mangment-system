import { Head, router, useForm } from '@inertiajs/react';
import { ArrowRightLeft, Loader2 } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type OpenCharge = {
    id: number;
    charge_number: string;
    description_en: string;
    description_ar: string;
    remaining_amount: string;
    currency_code: string;
    invoice_id: number | null;
    invoice_number: string | null;
};

type PaymentRow = {
    id: number;
    reference: string;
    student_name_en: string;
    student_name_ar: string;
    student_number: string;
    amount: string;
    allocated_amount: string;
    unallocated_amount: string;
    currency_code: string;
    allocation_status: 'unallocated' | 'partially_allocated' | 'fully_allocated';
    open_charges: OpenCharge[];
};

type Props = {
    filters: { allocation_status: string; branch_id: number | null };
    payments: { data: PaymentRow[]; current_page: number; last_page: number; total: number };
};

export default function AllocationDeskPage({ filters, payments }: Props) {
    const { isRtl } = useLocale();
    const t = (en: string, ar: string) => (isRtl ? ar : en);

    useBreadcrumbs([
        { title: t('Finance', 'المالية'), href: '/finance' },
        { title: t('Payment Allocation Desk', 'مكتب تخصيص المدفوعات'), href: '/finance/workflows/allocations' },
    ]);

    const [activePayment, setActivePayment] = useState<PaymentRow | null>(null);
    const [selectedChargeId, setSelectedChargeId] = useState<number | ''>('');
    const [allocateAmount, setAllocateAmount] = useState<string>('');

    const form = useForm<{ allocations: { charge_id: number; invoice_id: number | null; amount: string }[] }>({
        allocations: [],
    });

    function openAllocate(row: PaymentRow) {
        setActivePayment(row);
        const first = row.open_charges[0];
        setSelectedChargeId(first?.id ?? '');
        if (first) {
            const suggested = Math.min(Number(row.unallocated_amount), Number(first.remaining_amount));
            setAllocateAmount(suggested.toFixed(2));
        } else {
            setAllocateAmount('');
        }
    }

    function submitAllocation(e: React.FormEvent) {
        e.preventDefault();
        if (!activePayment || !selectedChargeId) return;
        const charge = activePayment.open_charges.find((c) => c.id === Number(selectedChargeId));
        if (!charge) return;

        form.transform(() => ({
            allocations: [
                {
                    charge_id: charge.id,
                    invoice_id: charge.invoice_id,
                    amount: allocateAmount,
                },
            ],
        }));

        form.post(`/finance/workflows/allocations/${activePayment.id}`, {
            preserveScroll: true,
            onSuccess: () => setActivePayment(null),
        });
    }

    const tabs = [
        { key: 'unallocated', label: t('Unallocated', 'غير مخصص') },
        { key: 'partially_allocated', label: t('Partially Allocated', 'مخصص جزئياً') },
        { key: 'fully_allocated', label: t('Fully Allocated', 'مخصص بالكامل') },
    ];

    return (
        <div className="space-y-6 p-6">
            <Head title={t('Payment Allocation Desk', 'مكتب تخصيص المدفوعات')} />
            <PageHeader
                title={t('Payment Allocation Desk', 'مكتب تخصيص المدفوعات')}
                description={t(
                    'Link unallocated or partially allocated payments to the matching student invoices and charges.',
                    'اربط المدفوعات غير المخصصة أو المخصصة جزئياً بفواتير ورسوم نفس الطالب فقط.',
                )}
            />

            <div className="flex flex-wrap gap-2">
                {tabs.map((tab) => (
                    <Button
                        key={tab.key}
                        type="button"
                        variant={filters.allocation_status === tab.key ? 'default' : 'outline'}
                        onClick={() => router.get('/finance/workflows/allocations', { allocation_status: tab.key })}
                    >
                        {tab.label}
                    </Button>
                ))}
            </div>

            <Card>
                <CardContent className="pt-6">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('Reference', 'المرجع')}</TableHead>
                                <TableHead>{t('Student', 'الطالب')}</TableHead>
                                <TableHead>{t('Amount Paid', 'المدفوع')}</TableHead>
                                <TableHead>{t('Allocated', 'المخصص')}</TableHead>
                                <TableHead>{t('Unallocated', 'غير المخصص')}</TableHead>
                                <TableHead>{t('Status', 'الحالة')}</TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {payments.data.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={7} className="py-8 text-center text-muted-foreground">
                                        {t('No payments in this bucket.', 'لا توجد مدفوعات في هذا التصنيف.')}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                payments.data.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="font-mono text-xs">{row.reference}</TableCell>
                                        <TableCell>
                                            <div className="font-medium">{isRtl ? row.student_name_ar : row.student_name_en}</div>
                                            <div className="text-xs text-muted-foreground">{row.student_number}</div>
                                        </TableCell>
                                        <TableCell>
                                            {row.amount} {row.currency_code}
                                        </TableCell>
                                        <TableCell>{row.allocated_amount}</TableCell>
                                        <TableCell className="font-semibold">{row.unallocated_amount}</TableCell>
                                        <TableCell>
                                            <Badge variant={row.allocation_status === 'fully_allocated' ? 'default' : 'secondary'}>
                                                {row.allocation_status === 'unallocated'
                                                    ? t('Unallocated', 'غير مخصص')
                                                    : row.allocation_status === 'partially_allocated'
                                                      ? t('Partially Allocated', 'مخصص جزئياً')
                                                      : t('Fully Allocated', 'مخصص بالكامل')}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="text-end">
                                            {Number(row.unallocated_amount) > 0 && (
                                                <Button type="button" size="sm" variant="outline" onClick={() => openAllocate(row)}>
                                                    <ArrowRightLeft className="me-1 h-3.5 w-3.5" />
                                                    {t('Allocate', 'تخصيص')}
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {activePayment && (
                <Card className="border-primary/40">
                    <CardHeader>
                        <CardTitle className="text-base">
                            {t('Allocate Payment', 'تخصيص الدفعة')} {activePayment.reference} —{' '}
                            {isRtl ? activePayment.student_name_ar : activePayment.student_name_en} (
                            {t('Available:', 'المتاح:')} {activePayment.unallocated_amount} {activePayment.currency_code})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {activePayment.open_charges.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {t('This student has no open charges to allocate against.', 'لا توجد رسوم مفتوحة لهذا الطالب للتخصيص عليها.')}
                            </p>
                        ) : (
                            <form onSubmit={submitAllocation} className="grid gap-4 md:grid-cols-3">
                                <div>
                                    <Label>{t('Student Open Charge', 'رسوم الطالب المفتوحة')}</Label>
                                    <select
                                        className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={selectedChargeId}
                                        onChange={(e) => {
                                            const cid = Number(e.target.value);
                                            setSelectedChargeId(cid);
                                            const c = activePayment.open_charges.find((item) => item.id === cid);
                                            if (c) {
                                                setAllocateAmount(
                                                    Math.min(Number(activePayment.unallocated_amount), Number(c.remaining_amount)).toFixed(2),
                                                );
                                            }
                                        }}
                                    >
                                        {activePayment.open_charges.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.charge_number} — {isRtl ? c.description_ar : c.description_en} ({c.remaining_amount} {c.currency_code})
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label>{t('Amount to Allocate', 'المبلغ المخصص')}</Label>
                                    <Input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        max={activePayment.unallocated_amount}
                                        value={allocateAmount}
                                        onChange={(e) => setAllocateAmount(e.target.value)}
                                        required
                                    />
                                </div>
                                <div className="flex items-end gap-2">
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing && <Loader2 className="me-2 h-4 w-4 animate-spin" />}
                                        {t('Confirm Allocation', 'تأكيد التخصيص')}
                                    </Button>
                                    <Button type="button" variant="ghost" onClick={() => setActivePayment(null)}>
                                        {t('Cancel', 'إلغاء')}
                                    </Button>
                                </div>
                            </form>
                        )}
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
