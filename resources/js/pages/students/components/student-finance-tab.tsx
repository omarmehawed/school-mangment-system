import { FileText, Percent, Receipt, Wallet } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { StudentFinanceData } from './student-profile-types';

type Props = {
    financeData: StudentFinanceData;
    isAr: boolean;
};

export function StudentFinanceTab({ financeData, isAr }: Props) {
    const cur = financeData.currency_code || 'EGP';
    const acc = financeData.account;

    return (
        <div className="space-y-6">
            {/* Tuition Summary Card */}
            <Card className="border-primary/20 bg-primary/5">
                <CardHeader className="pb-2">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Wallet className="size-4 text-primary" />
                        {isAr ? 'ملخص الحساب المالي' : 'Tuition & Financial Summary'}
                    </CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 sm:grid-cols-4">
                    <div className="rounded-lg bg-background p-3 shadow-2xs">
                        <p className="text-xs text-muted-foreground">{isAr ? 'الرصيد المتبقي' : 'Balance Due'}</p>
                        <p className="mt-1 text-xl font-bold text-primary" dir="ltr">
                            {acc?.balance ?? '0.00'} {cur}
                        </p>
                    </div>
                    <div className="rounded-lg bg-background p-3 shadow-2xs">
                        <p className="text-xs text-muted-foreground">{isAr ? 'إجمالي المصروفات' : 'Total Billed'}</p>
                        <p className="mt-1 text-xl font-bold" dir="ltr">
                            {acc?.total_charged ?? '0.00'} {cur}
                        </p>
                    </div>
                    <div className="rounded-lg bg-background p-3 shadow-2xs">
                        <p className="text-xs text-muted-foreground">{isAr ? 'إجمالي المدفوع' : 'Total Paid'}</p>
                        <p className="mt-1 text-xl font-bold text-emerald-700" dir="ltr">
                            {acc?.total_paid ?? '0.00'} {cur}
                        </p>
                    </div>
                    <div className="rounded-lg bg-background p-3 shadow-2xs">
                        <p className="text-xs text-muted-foreground">{isAr ? 'إجمالي الخصومات' : 'Total Discounts'}</p>
                        <p className="mt-1 text-xl font-bold text-amber-700" dir="ltr">
                            {acc?.total_discounted ?? '0.00'} {cur}
                        </p>
                    </div>
                </CardContent>
            </Card>

            {/* Invoices Card */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <FileText className="size-4 text-muted-foreground" />
                        {isAr ? 'الفواتير' : 'Invoices'}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {financeData.invoices.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {isAr ? 'لا توجد فواتير مسجلة لهذا الطالب.' : 'No invoices recorded for this student.'}
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{isAr ? 'رقم الفاتورة' : 'Invoice #'}</TableHead>
                                        <TableHead>{isAr ? 'الإجمالي' : 'Total'}</TableHead>
                                        <TableHead>{isAr ? 'المتبقي' : 'Remaining'}</TableHead>
                                        <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                        <TableHead className="text-end">{isAr ? 'PDF' : 'PDF'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {financeData.invoices.map((inv) => (
                                        <TableRow key={inv.id}>
                                            <TableCell className="font-mono text-xs">{inv.invoice_number}</TableCell>
                                            <TableCell dir="ltr">
                                                {inv.total_amount} {inv.currency_code}
                                            </TableCell>
                                            <TableCell dir="ltr">
                                                {inv.outstanding_amount} {inv.currency_code}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={inv.status === 'paid' ? 'default' : 'secondary'}>
                                                    {inv.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <Button size="sm" variant="outline" asChild>
                                                    <a href={`/finance/invoices/${inv.id}/invoice.pdf`} target="_blank" rel="noreferrer">
                                                        PDF
                                                    </a>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Installment Plans & Applied Discounts */}
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{isAr ? 'خطط التقسيط' : 'Installment Plans'}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {financeData.installment_plans.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {isAr ? 'لا توجد خطط تقسيط.' : 'No installment plans.'}
                            </p>
                        ) : (
                            financeData.installment_plans.map((plan) => (
                                <div key={plan.id} className="rounded-lg border p-3 text-sm">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold">{isAr ? plan.name_ar : plan.name_en}</span>
                                        <Badge variant="outline">
                                            {plan.installment_count} {isAr ? 'أقساط' : 'installments'}
                                        </Badge>
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground" dir="ltr">
                                        {plan.total_planned_amount} {cur}
                                    </p>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Percent className="size-4 text-muted-foreground" />
                            {isAr ? 'الخصومات المطبقة' : 'Applied Discounts'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {financeData.discounts.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {isAr ? 'لا توجد خصومات مطبقة.' : 'No discounts applied.'}
                            </p>
                        ) : (
                            financeData.discounts.map((d) => (
                                <div key={d.id} className="flex items-center justify-between rounded-lg border p-2.5 text-sm">
                                    <div>
                                        <p className="font-medium">
                                            {isAr ? d.discount_name_ar_snapshot : d.discount_name_en_snapshot}
                                        </p>
                                        {d.reason && <p className="text-xs text-muted-foreground">{d.reason}</p>}
                                    </div>
                                    <Badge variant="secondary" dir="ltr">
                                        -{d.calculated_amount} {cur}
                                    </Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Payment History Card */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Receipt className="size-4 text-muted-foreground" />
                        {isAr ? 'سجل المدفوعات' : 'Payment History'}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {financeData.payments.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {isAr ? 'لا توجد مدفوعات مسجلة بعد.' : 'No payments recorded yet.'}
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{isAr ? 'المرجع' : 'Reference'}</TableHead>
                                        <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                        <TableHead>{isAr ? 'الوسيلة' : 'Method'}</TableHead>
                                        <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                        <TableHead className="text-end">{isAr ? 'الإيصال' : 'Receipt'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {financeData.payments.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell className="font-mono text-xs">{p.reference}</TableCell>
                                            <TableCell className="font-semibold" dir="ltr">
                                                {p.amount} {p.currency_code}
                                            </TableCell>
                                            <TableCell>
                                                {p.payment_method
                                                    ? isAr
                                                        ? p.payment_method.name_ar
                                                        : p.payment_method.name_en
                                                    : '—'}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={p.status === 'succeeded' ? 'default' : 'secondary'}>
                                                    {p.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <Button size="sm" variant="outline" asChild>
                                                    <a href={`/finance/payments/${p.id}/receipt.pdf`} target="_blank" rel="noreferrer">
                                                        PDF
                                                    </a>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
