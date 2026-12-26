import { Head } from '@inertiajs/react';
import { Banknote, FileText } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';

type PayslipRow = {
    id: number;
    base_salary: string;
    allowances_total: string;
    bonuses: string;
    deductions_total: string;
    absence_deduction: string;
    net_salary: string;
    payment_method: string;
    paid_at: string | null;
    run?: { title: string; currency_code: string } | null;
};

type Props = {
    payslips: PayslipRow[];
    staffName: string;
};

export default function MyPayslipsPage({ payslips, staffName }: Props) {
    const { locale, formatDate } = useLocale();
    const isAr = locale === 'ar';

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'كشوف مرتبي' : 'My Payslips'} />

            <PageHeader
                title={isAr ? 'كشوف مرتبي' : 'My Payslips'}
                description={isAr ? `قسائم الرواتب الشهرية المصروفة لـ ${staffName}` : `Paid monthly salary slips for ${staffName}`}
            />

            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Banknote className="size-4 text-primary" />
                        {isAr ? 'سجل قسائم الراتب' : 'Payslip History'}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    {payslips.length === 0 ? (
                        <p className="p-6 text-center text-sm text-muted-foreground">
                            {isAr ? 'لا توجد قسائم راتب مصروفة بعد.' : 'No paid payslips available yet.'}
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{isAr ? 'الفترة' : 'Period'}</TableHead>
                                        <TableHead>{isAr ? 'الأساسي' : 'Base'}</TableHead>
                                        <TableHead>{isAr ? 'الصافي' : 'Net Salary'}</TableHead>
                                        <TableHead>{isAr ? 'تاريخ الصرف' : 'Paid Date'}</TableHead>
                                        <TableHead className="text-end">{isAr ? 'تحميل PDF' : 'Download'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {payslips.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell className="font-medium">{p.run?.title ?? `#${p.id}`}</TableCell>
                                            <TableCell dir="ltr">{p.base_salary}</TableCell>
                                            <TableCell className="font-bold text-primary" dir="ltr">
                                                {p.net_salary} {p.run?.currency_code ?? 'EGP'}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline">{p.paid_at ? formatDate(p.paid_at) : '—'}</Badge>
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <Button size="sm" variant="outline" asChild>
                                                    <a href={`/staff/my-payslips/${p.id}/pdf`} target="_blank" rel="noreferrer">
                                                        <FileText className="me-1 size-3.5" />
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
