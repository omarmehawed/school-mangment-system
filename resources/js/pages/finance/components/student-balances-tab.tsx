import { Link, router, useForm } from '@inertiajs/react';
import { ExternalLink, FileText, Percent, Search, Wallet } from 'lucide-react';
import { useMemo, useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type { GradeLevelLookup } from '../types';

export type StudentBalanceRow = {
    id: number;
    account_id: number | null;
    student_number?: string | null;
    display_name_en?: string;
    display_name_ar?: string;
    avatar_url?: string | null;
    grade_level_id?: number | null;
    grade_label_en?: string;
    grade_label_ar?: string;
    total_fees: string;
    discounts: string;
    paid_amount: string;
    remaining_due: string;
    credit_balance: string;
    has_overdue: boolean;
    is_platform_suspended: boolean;
    platform_suspension_type?: string | null;
};

export type StudentBalancesPayload = {
    summary: {
        total_billed: string;
        total_collected: string;
        total_unpaid: string;
        total_credit: string;
    };
    rows: StudentBalanceRow[];
};

type Props = {
    data: StudentBalancesPayload;
    grades: GradeLevelLookup[];
    currencyCode: string;
};

type BalanceFilter = 'all' | 'unpaid' | 'overdue' | 'fully_paid' | 'credit';

export function StudentBalancesTab({ data, grades, currencyCode }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const [filter, setFilter] = useState<BalanceFilter>('all');
    const [gradeId, setGradeId] = useState<string>('all');
    const [search, setSearch] = useState('');
    const [discountStudent, setDiscountStudent] = useState<StudentBalanceRow | null>(null);
    const discountForm = useForm({
        discount_type: 'fixed' as 'fixed' | 'percentage',
        value: '',
        reason: '',
    });

    const filteredRows = useMemo(() => {
        const q = search.trim().toLowerCase();
        return data.rows.filter((r) => {
            const due = Number.parseFloat(r.remaining_due) || 0;
            const credit = Number.parseFloat(r.credit_balance) || 0;
            if (filter === 'unpaid' && due <= 0) return false;
            if (filter === 'overdue' && !r.has_overdue) return false;
            if (filter === 'fully_paid' && due > 0) return false;
            if (filter === 'credit' && credit <= 0) return false;
            if (gradeId !== 'all' && String(r.grade_level_id ?? '') !== gradeId) return false;
            if (q) {
                const text = `${r.display_name_en ?? ''} ${r.display_name_ar ?? ''} ${r.student_number ?? ''} ${r.grade_label_en ?? ''} ${r.grade_label_ar ?? ''}`.toLowerCase();
                if (!text.includes(q)) return false;
            }
            return true;
        });
    }, [data.rows, filter, gradeId, search]);

    const pills: Array<{ id: BalanceFilter; label: string }> = [
        { id: 'all', label: isAr ? 'جميع الطلاب' : 'All Students' },
        { id: 'unpaid', label: isAr ? 'عليهم فلوس (غير مسدد)' : 'Has Unpaid Balance' },
        { id: 'overdue', label: isAr ? 'متأخرين (أقساط متأخرة)' : 'Overdue Installments' },
        { id: 'fully_paid', label: isAr ? 'مسددين بالكامل' : 'Fully Paid' },
        { id: 'credit', label: isAr ? 'ليهم فلوس (رصيد دائن)' : 'Has Credit / Refundable' },
    ];

    return (
        <div className="space-y-5" data-test="student-balances-tab">
            {/* Top Summary KPIs */}
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent className="p-4">
                        <p className="text-xs text-muted-foreground">{isAr ? 'إجمالي المصروفات المفوترة' : 'Total Billed'}</p>
                        <p className="mt-1 text-2xl font-bold" dir="ltr">
                            {data.summary.total_billed} {currencyCode}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="p-4">
                        <p className="text-xs text-muted-foreground">{isAr ? 'إجمالي المحصّل' : 'Total Collected'}</p>
                        <p className="mt-1 text-2xl font-bold text-emerald-700" dir="ltr">
                            {data.summary.total_collected} {currencyCode}
                        </p>
                    </CardContent>
                </Card>
                <Card className="border-amber-200 bg-amber-50/40">
                    <CardContent className="p-4">
                        <p className="text-xs text-amber-900">{isAr ? 'إجمالي المتأخرات (عليهم فلوس)' : 'Total Unpaid (Debtors)'}</p>
                        <p className="mt-1 text-2xl font-bold text-amber-800" dir="ltr">
                            {data.summary.total_unpaid} {currencyCode}
                        </p>
                    </CardContent>
                </Card>
                <Card className="border-sky-200 bg-sky-50/40">
                    <CardContent className="p-4">
                        <p className="text-xs text-sky-900">{isAr ? 'إجمالي الأرصدة الدائنة (ليهم فلوس)' : 'Total Credit / Overpaid'}</p>
                        <p className="mt-1 text-2xl font-bold text-sky-800" dir="ltr">
                            {data.summary.total_credit} {currencyCode}
                        </p>
                    </CardContent>
                </Card>
            </div>

            {/* Filter Pills + Search + Grade */}
            <Card>
                <CardHeader className="space-y-3 pb-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <CardTitle className="text-base">
                            {isAr ? 'أرصدة وحسابات الطلاب' : 'Student Balances & Standing'}
                        </CardTitle>
                        <span className="text-xs text-muted-foreground">
                            {filteredRows.length} {isAr ? 'طالب' : 'students'}
                        </span>
                    </div>

                    <div className="flex flex-wrap gap-1.5">
                        {pills.map((pill) => (
                            <Button
                                key={pill.id}
                                size="sm"
                                variant={filter === pill.id ? 'default' : 'outline'}
                                onClick={() => setFilter(pill.id)}
                            >
                                {pill.label}
                            </Button>
                        ))}
                    </div>

                    <div className="grid gap-2 sm:grid-cols-3">
                        <div className="relative sm:col-span-2">
                            <Search className="pointer-events-none absolute top-2.5 start-2.5 size-4 text-muted-foreground" />
                            <Input
                                className="ps-8"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={isAr ? 'ابحث باسم الطالب أو الكود أو الصف...' : 'Search by student name, code, or grade...'}
                            />
                        </div>
                        <select
                            className="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                            value={gradeId}
                            onChange={(e) => setGradeId(e.target.value)}
                        >
                            <option value="all">{isAr ? 'جميع الصفوف الدراسية' : 'All Grade Levels'}</option>
                            {grades.map((g) => (
                                <option key={g.id} value={String(g.id)}>
                                    {isAr ? g.name_ar : g.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                </CardHeader>

                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                    <TableHead>{isAr ? 'الصف / الفصل' : 'Grade / Class'}</TableHead>
                                    <TableHead>{isAr ? 'الإجمالي' : 'Total Fees'}</TableHead>
                                    <TableHead>{isAr ? 'الخصم' : 'Discounts'}</TableHead>
                                    <TableHead>{isAr ? 'المدفوع' : 'Paid'}</TableHead>
                                    <TableHead>{isAr ? 'المتبقي (عليه)' : 'Remaining Due'}</TableHead>
                                    <TableHead>{isAr ? 'رصيد دائن (ليه)' : 'Credit'}</TableHead>
                                    <TableHead>{isAr ? 'حالة المنصة' : 'Platform'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredRows.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={9} className="py-8 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا يوجد طلاب مطابقون للتصفية.' : 'No students match this filter.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    filteredRows.map((row) => {
                                        const dueNum = Number.parseFloat(row.remaining_due) || 0;
                                        const creditNum = Number.parseFloat(row.credit_balance) || 0;
                                        return (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <div className="flex items-center gap-2.5">
                                                        <UserAvatar
                                                            src={row.avatar_url}
                                                            name={isAr ? row.display_name_ar || row.display_name_en : row.display_name_en || row.display_name_ar}
                                                            size="sm"
                                                        />
                                                        <div>
                                                            <div className="font-medium">
                                                                {isAr ? row.display_name_ar || row.display_name_en : row.display_name_en || row.display_name_ar}
                                                            </div>
                                                            {row.student_number && (
                                                                <div className="font-mono text-[11px] text-muted-foreground" dir="ltr">
                                                                    {row.student_number}
                                                                </div>
                                                            )}
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-xs">
                                                    {isAr ? row.grade_label_ar || row.grade_label_en || '—' : row.grade_label_en || row.grade_label_ar || '—'}
                                                </TableCell>
                                                <TableCell dir="ltr">{row.total_fees}</TableCell>
                                                <TableCell dir="ltr">{row.discounts}</TableCell>
                                                <TableCell className="font-medium text-emerald-700" dir="ltr">
                                                    {row.paid_amount}
                                                </TableCell>
                                                <TableCell dir="ltr">
                                                    <span className={dueNum > 0 ? 'font-bold text-amber-700' : 'text-muted-foreground'}>
                                                        {row.remaining_due}
                                                    </span>
                                                    {row.has_overdue && (
                                                        <Badge variant="destructive" className="ms-1.5 text-[10px]">
                                                            {isAr ? 'متأخر' : 'Overdue'}
                                                        </Badge>
                                                    )}
                                                </TableCell>
                                                <TableCell dir="ltr">
                                                    <span className={creditNum > 0 ? 'font-bold text-sky-700' : 'text-muted-foreground'}>
                                                        {row.credit_balance}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    {row.is_platform_suspended ? (
                                                        <Badge variant="destructive" className="text-[10px]">
                                                            {isAr ? 'موقوف' : 'Suspended'}
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="outline" className="text-[10px]">
                                                            {isAr ? 'نشط' : 'Active'}
                                                        </Badge>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <div className="flex flex-wrap justify-end gap-1">
                                                        {dueNum > 0 && (
                                                            <>
                                                                <Button
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() => {
                                                                        discountForm.reset();
                                                                        setDiscountStudent(row);
                                                                    }}
                                                                    data-test={`quick-discount-btn-${row.id}`}
                                                                >
                                                                    <Percent className="me-1 size-3.5" />
                                                                    {isAr ? 'خصم' : 'Discount'}
                                                                </Button>
                                                                <Button
                                                                    size="sm"
                                                                    variant="default"
                                                                    onClick={() => router.get('/finance', { tab: 'payments' }, { preserveState: true })}
                                                                >
                                                                    <Wallet className="me-1 size-3.5" />
                                                                    {isAr ? 'تحصيل' : 'Collect'}
                                                                </Button>
                                                            </>
                                                        )}
                                                        <Button size="sm" variant="outline" asChild>
                                                            <Link href={`/students/${row.id}`}>
                                                                <ExternalLink className="me-1 size-3.5" />
                                                                {isAr ? 'الملف' : 'Profile'}
                                                            </Link>
                                                        </Button>
                                                        {row.account_id && (
                                                            <Button size="sm" variant="outline" asChild>
                                                                <a
                                                                    href={`/finance/accounts/${row.account_id}/statement.pdf`}
                                                                    target="_blank"
                                                                    rel="noreferrer"
                                                                >
                                                                    <FileText className="me-1 size-3.5" />
                                                                    PDF
                                                                </a>
                                                            </Button>
                                                        )}
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            <FormDialog
                open={Boolean(discountStudent)}
                onOpenChange={(open) => {
                    if (!open) setDiscountStudent(null);
                }}
                title={isAr ? 'إضافة خصم على المصاريف الدراسية' : 'Apply Quick Tuition Discount'}
                processing={discountForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!discountStudent) return;
                    discountForm.post(`/finance/students/${discountStudent.id}/quick-discount`, {
                        preserveScroll: true,
                        onSuccess: () => setDiscountStudent(null),
                    });
                }}
            >
                <div className="space-y-3">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'نوع الخصم' : 'Discount Type'}</Label>
                            <select
                                className="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs"
                                value={discountForm.data.discount_type}
                                onChange={(e) => discountForm.setData('discount_type', e.target.value as 'fixed' | 'percentage')}
                            >
                                <option value="fixed">{isAr ? `مبلغ ثابت (${currencyCode})` : `Fixed Amount (${currencyCode})`}</option>
                                <option value="percentage">{isAr ? 'نسبة مئوية (%)' : 'Percentage (%)'}</option>
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'القيمة' : 'Value'}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0.01"
                                dir="ltr"
                                value={discountForm.data.value}
                                onChange={(e) => discountForm.setData('value', e.target.value)}
                                required
                            />
                        </div>
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'سبب الخصم (اختياري)' : 'Reason (Optional)'}</Label>
                        <Input
                            value={discountForm.data.reason}
                            onChange={(e) => discountForm.setData('reason', e.target.value)}
                            placeholder={isAr ? 'مثال: خصم تفوق أو أشقاء' : 'e.g. Sibling or merit discount'}
                        />
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
