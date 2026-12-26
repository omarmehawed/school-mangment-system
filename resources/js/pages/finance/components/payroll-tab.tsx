import { router, useForm } from '@inertiajs/react';
import { Banknote, CheckCircle2, Edit, FileText, Play, Plus, Printer, Users } from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution } from '@/components/shared/audit-attribution';
import type { AuditActor } from '@/components/shared/audit-attribution';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type { BranchLookup } from '../types';

export type SalaryProfileRow = {
    staff_profile_id: number;
    employee_number?: string | null;
    name_en: string;
    name_ar: string;
    job_title_en?: string | null;
    job_title_ar?: string | null;
    staff_type?: string | null;
    has_profile: boolean;
    base_salary: string;
    housing_allowance: string;
    transport_allowance: string;
    other_allowances: string;
    social_insurance_deduction: string;
    tax_deduction: string;
    net_monthly: string;
    default_payment_method: string;
    bank_name?: string | null;
    bank_account_number?: string | null;
    updated_by?: AuditActor;
    updated_at?: string | null;
};

export type PayrollItemRow = {
    id: number;
    staff_profile_id: number;
    staff_name_en: string;
    staff_name_ar: string;
    role_type: string;
    base_salary: string;
    allowances_total: string;
    bonuses: string;
    deductions_total: string;
    absence_deduction: string;
    net_salary: string;
    payment_status: string;
    payment_method: string;
    payment_reference?: string | null;
    paid_at?: string | null;
};

export type PayrollRunRow = {
    id: number;
    branch_id: number;
    year: number;
    month: number;
    title: string;
    status: string;
    total_gross: string;
    total_allowances: string;
    total_deductions: string;
    total_net: string;
    currency_code: string;
    items: PayrollItemRow[];
};

type Props = {
    profiles: SalaryProfileRow[];
    runs: PayrollRunRow[];
    branches: BranchLookup[];
    currencyCode: string;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function PayrollTab({ profiles, runs, branches, currencyCode }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const [subView, setSubView] = useState<'runs' | 'profiles'>('runs');
    const [search, setSearch] = useState('');
    const [editProfile, setEditProfile] = useState<SalaryProfileRow | null>(null);
    const [adjustItemTarget, setAdjustItemTarget] = useState<PayrollItemRow | null>(null);
    const [genYear, setGenYear] = useState(String(new Date().getFullYear()));
    const [genMonth, setGenMonth] = useState(String(new Date().getMonth() + 1));
    const [genBranchId, setGenBranchId] = useState(String(branches[0]?.id ?? ''));
    const [activeRunId, setActiveRunId] = useState<number | null>(runs[0]?.id ?? null);

    const activeRun = runs.find((r) => r.id === activeRunId) ?? runs[0] ?? null;

    const profileForm = useForm({
        base_salary: '0',
        housing_allowance: '0',
        transport_allowance: '0',
        other_allowances: '0',
        social_insurance_deduction: '0',
        tax_deduction: '0',
        default_payment_method: 'cash',
        bank_name: '',
        bank_account_number: '',
    });

    const adjustForm = useForm({
        bonuses: '0',
        absence_deduction: '0',
        notes: '',
    });

    const openEditProfile = (row: SalaryProfileRow) => {
        setEditProfile(row);
        profileForm.setData({
            base_salary: row.base_salary,
            housing_allowance: row.housing_allowance,
            transport_allowance: row.transport_allowance,
            other_allowances: row.other_allowances,
            social_insurance_deduction: row.social_insurance_deduction,
            tax_deduction: row.tax_deduction,
            default_payment_method: row.default_payment_method || 'cash',
            bank_name: row.bank_name ?? '',
            bank_account_number: row.bank_account_number ?? '',
        });
    };

    const openAdjust = (item: PayrollItemRow) => {
        setAdjustItemTarget(item);
        adjustForm.setData({
            bonuses: item.bonuses,
            absence_deduction: item.absence_deduction,
            notes: '',
        });
    };

    const filteredProfiles = profiles.filter((p) => {
        const q = search.trim().toLowerCase();
        if (!q) return true;
        return `${p.name_en} ${p.name_ar} ${p.employee_number ?? ''} ${p.job_title_en ?? ''} ${p.job_title_ar ?? ''}`
            .toLowerCase()
            .includes(q);
    });

    return (
        <div className="space-y-5" data-test="payroll-tab">
            {/* Sub-View Switcher */}
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex gap-2">
                    <Button
                        size="sm"
                        variant={subView === 'runs' ? 'default' : 'outline'}
                        onClick={() => setSubView('runs')}
                    >
                        <Banknote className="me-1.5 size-4" />
                        {isAr ? 'كشوف المرتبات الشهرية' : 'Monthly Payroll Runs'}
                    </Button>
                    <Button
                        size="sm"
                        variant={subView === 'profiles' ? 'default' : 'outline'}
                        onClick={() => setSubView('profiles')}
                    >
                        <Users className="me-1.5 size-4" />
                        {isAr ? 'هياكل الرواتب' : 'Salary Profiles'}
                    </Button>
                </div>
            </div>

            {subView === 'profiles' ? (
                <Card>
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <CardTitle className="text-base">
                            {isAr ? 'هياكل رواتب المعلمين والموظفين' : 'Staff & Teacher Salary Profiles'}
                        </CardTitle>
                        <Input
                            className="sm:max-w-xs"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={isAr ? 'ابحث باسم الموظف أو المعلم...' : 'Search staff or teacher...'}
                        />
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{isAr ? 'الموظف / المعلم' : 'Staff / Teacher'}</TableHead>
                                        <TableHead>{isAr ? 'الوظيفة' : 'Role'}</TableHead>
                                        <TableHead>{isAr ? 'الأساسي' : 'Base Salary'}</TableHead>
                                        <TableHead>{isAr ? 'البدلات' : 'Allowances'}</TableHead>
                                        <TableHead>{isAr ? 'الاستقطاعات' : 'Deductions'}</TableHead>
                                        <TableHead>{isAr ? 'الصافي الشهري' : 'Net Monthly'}</TableHead>
                                        <TableHead className="text-end">{isAr ? 'تعديل' : 'Edit'}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {filteredProfiles.map((p) => {
                                        const allowSum = (
                                            Number(p.housing_allowance) +
                                            Number(p.transport_allowance) +
                                            Number(p.other_allowances)
                                        ).toFixed(2);
                                        const dedSum = (
                                            Number(p.social_insurance_deduction) + Number(p.tax_deduction)
                                        ).toFixed(2);
                                        return (
                                            <TableRow key={p.staff_profile_id}>
                                                <TableCell>
                                                    <div className="font-medium">{isAr ? p.name_ar : p.name_en}</div>
                                                    <AuditAttribution actor={p.updated_by} timestamp={p.updated_at} className="mt-0.5" />
                                                </TableCell>
                                                <TableCell className="text-xs">
                                                    {isAr ? p.job_title_ar || p.job_title_en || p.staff_type : p.job_title_en || p.job_title_ar || p.staff_type}
                                                </TableCell>
                                                <TableCell dir="ltr">{p.base_salary}</TableCell>
                                                <TableCell dir="ltr">{allowSum}</TableCell>
                                                <TableCell dir="ltr">{dedSum}</TableCell>
                                                <TableCell className="font-bold text-primary" dir="ltr">
                                                    {p.net_monthly} {currencyCode}
                                                </TableCell>
                                                <TableCell className="text-end">
                                                    <Button size="sm" variant="outline" onClick={() => openEditProfile(p)}>
                                                        <Edit className="me-1 size-3.5" />
                                                        {isAr ? 'تعديل الراتب' : 'Edit Salary'}
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-5">
                    {/* Generate Monthly Payroll Run Bar */}
                    <Card>
                        <CardContent className="flex flex-wrap items-end gap-3 p-4">
                            <div className="w-28">
                                <Label className="text-xs">{isAr ? 'السنة' : 'Year'}</Label>
                                <Input type="number" value={genYear} onChange={(e) => setGenYear(e.target.value)} />
                            </div>
                            <div className="w-28">
                                <Label className="text-xs">{isAr ? 'الشهر (1-12)' : 'Month (1-12)'}</Label>
                                <Input type="number" min="1" max="12" value={genMonth} onChange={(e) => setGenMonth(e.target.value)} />
                            </div>
                            {branches.length > 1 && (
                                <div className="w-48">
                                    <Label className="text-xs">{isAr ? 'الفرع' : 'Branch'}</Label>
                                    <select className={SELECT_CLASS} value={genBranchId} onChange={(e) => setGenBranchId(e.target.value)}>
                                        {branches.map((b) => (
                                            <option key={b.id} value={b.id}>
                                                {isAr ? b.name_ar : b.name_en}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}
                            <Button
                                size="sm"
                                onClick={() =>
                                    router.post(
                                        '/finance/payroll/runs/generate',
                                        {
                                            branch_id: genBranchId ? Number(genBranchId) : undefined,
                                            year: Number(genYear),
                                            month: Number(genMonth),
                                        },
                                        { preserveScroll: true },
                                    )
                                }
                                data-test="generate-payroll-run-btn"
                            >
                                <Play className="me-1.5 size-4" />
                                {isAr ? 'إنشاء / تحديث كشف المرتبات' : 'Generate Payroll Run'}
                            </Button>
                        </CardContent>
                    </Card>

                    {/* Existing Runs Selector */}
                    {runs.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            {runs.map((r) => (
                                <Button
                                    key={r.id}
                                    size="sm"
                                    variant={activeRun?.id === r.id ? 'default' : 'outline'}
                                    onClick={() => setActiveRunId(r.id)}
                                >
                                    {r.title}
                                    <Badge variant="secondary" className="ms-2 text-[10px]">
                                        {r.status}
                                    </Badge>
                                </Button>
                            ))}
                        </div>
                    )}

                    {/* Active Payroll Run Detail */}
                    {activeRun ? (
                        <Card>
                            <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        {activeRun.title}
                                        <Badge variant={activeRun.status === 'paid' ? 'default' : 'secondary'}>
                                            {activeRun.status}
                                        </Badge>
                                    </CardTitle>
                                    <p className="mt-1 text-xs text-muted-foreground" dir="ltr">
                                        {isAr ? 'صافي الكشف:' : 'Total Net:'} <strong>{activeRun.total_net} {activeRun.currency_code}</strong> · {activeRun.items.length} {isAr ? 'موظف' : 'staff'}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {activeRun.status === 'draft' && (
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            onClick={() =>
                                                router.post(`/finance/payroll/runs/${activeRun.id}/approve`, {}, { preserveScroll: true })
                                            }
                                            data-test="approve-payroll-run-btn"
                                        >
                                            <CheckCircle2 className="me-1.5 size-4" />
                                            {isAr ? 'اعتماد الكشف' : 'Approve Run'}
                                        </Button>
                                    )}
                                    {activeRun.status === 'approved' && (
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                router.post(`/finance/payroll/runs/${activeRun.id}/pay-all`, {}, { preserveScroll: true })
                                            }
                                            data-test="pay-all-payroll-btn"
                                        >
                                            <Banknote className="me-1.5 size-4" />
                                            {isAr ? 'صرف جميع المرتبات' : 'Pay All Salaries'}
                                        </Button>
                                    )}
                                    <Button size="sm" variant="outline" asChild>
                                        <a href={`/finance/payroll/runs/${activeRun.id}/summary.pdf`} target="_blank" rel="noreferrer">
                                            <Printer className="me-1.5 size-4" />
                                            {isAr ? 'طباعة كشف المرتبات PDF' : 'Print Payroll Sheet PDF'}
                                        </a>
                                    </Button>
                                </div>
                            </CardHeader>
                            <CardContent className="p-0">
                                <div className="overflow-x-auto">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{isAr ? 'الموظف / المعلم' : 'Staff / Teacher'}</TableHead>
                                                <TableHead>{isAr ? 'الأساسي' : 'Base'}</TableHead>
                                                <TableHead>{isAr ? 'بدلات' : 'Allowances'}</TableHead>
                                                <TableHead>{isAr ? 'مكافآت' : 'Bonuses'}</TableHead>
                                                <TableHead>{isAr ? 'خصومات / غياب' : 'Deductions'}</TableHead>
                                                <TableHead>{isAr ? 'الصافي' : 'Net Salary'}</TableHead>
                                                <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                                <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {activeRun.items.map((item) => (
                                                <TableRow key={item.id}>
                                                    <TableCell className="font-medium">
                                                        {isAr ? item.staff_name_ar : item.staff_name_en}
                                                    </TableCell>
                                                    <TableCell dir="ltr">{item.base_salary}</TableCell>
                                                    <TableCell dir="ltr">{item.allowances_total}</TableCell>
                                                    <TableCell className="text-emerald-700" dir="ltr">+{item.bonuses}</TableCell>
                                                    <TableCell className="text-destructive" dir="ltr">
                                                        -{(Number(item.deductions_total) + Number(item.absence_deduction)).toFixed(2)}
                                                    </TableCell>
                                                    <TableCell className="font-bold" dir="ltr">
                                                        {item.net_salary} {activeRun.currency_code}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant={item.payment_status === 'paid' ? 'default' : 'outline'}>
                                                            {item.payment_status}
                                                        </Badge>
                                                    </TableCell>
                                                    <TableCell className="text-end">
                                                        <div className="flex justify-end gap-1">
                                                            {activeRun.status === 'draft' && (
                                                                <Button size="sm" variant="outline" onClick={() => openAdjust(item)}>
                                                                    <Plus className="me-1 size-3.5" />
                                                                    {isAr ? 'مكافأة / خصم' : 'Bonus / Ded.'}
                                                                </Button>
                                                            )}
                                                            {activeRun.status !== 'draft' && item.payment_status !== 'paid' && (
                                                                <Button
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        router.post(`/finance/payroll/items/${item.id}/pay`, {}, { preserveScroll: true })
                                                                    }
                                                                >
                                                                    {isAr ? 'صرف' : 'Mark Paid'}
                                                                </Button>
                                                            )}
                                                            <Button size="sm" variant="outline" asChild>
                                                                <a href={`/finance/payroll/items/${item.id}/payslip.pdf`} target="_blank" rel="noreferrer">
                                                                    <FileText className="me-1 size-3.5" />
                                                                    {isAr ? 'قسيمة PDF' : 'Payslip PDF'}
                                                                </a>
                                                            </Button>
                                                        </div>
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                            </CardContent>
                        </Card>
                    ) : (
                        <Card>
                            <CardContent className="py-10 text-center text-sm text-muted-foreground">
                                {isAr ? 'لا توجد كشوف مرتبات بعد. اضغط "إنشاء كشف المرتبات" للبدء.' : 'No payroll runs yet. Click "Generate Payroll Run" above to start.'}
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}

            {/* Edit Salary Profile Modal */}
            <FormDialog
                open={editProfile !== null}
                onOpenChange={(o) => !o && setEditProfile(null)}
                title={
                    editProfile
                        ? isAr
                            ? `تعديل راتب: ${editProfile.name_ar}`
                            : `Edit Salary: ${editProfile.name_en}`
                        : ''
                }
                processing={profileForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!editProfile) return;
                    profileForm.post(`/finance/payroll/profiles/${editProfile.staff_profile_id}`, {
                        preserveScroll: true,
                        onSuccess: () => setEditProfile(null),
                    });
                }}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <div>
                        <Label className="text-xs">{isAr ? 'الراتب الأساسي' : 'Base Salary'}</Label>
                        <Input type="number" step="0.01" dir="ltr" value={profileForm.data.base_salary} onChange={(e) => profileForm.setData('base_salary', e.target.value)} required />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'بدل سكن' : 'Housing Allowance'}</Label>
                        <Input type="number" step="0.01" dir="ltr" value={profileForm.data.housing_allowance} onChange={(e) => profileForm.setData('housing_allowance', e.target.value)} />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'بدل انتقال' : 'Transport Allowance'}</Label>
                        <Input type="number" step="0.01" dir="ltr" value={profileForm.data.transport_allowance} onChange={(e) => profileForm.setData('transport_allowance', e.target.value)} />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'بدلات أخرى' : 'Other Allowances'}</Label>
                        <Input type="number" step="0.01" dir="ltr" value={profileForm.data.other_allowances} onChange={(e) => profileForm.setData('other_allowances', e.target.value)} />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'تأمينات اجتماعية' : 'Social Insurance'}</Label>
                        <Input type="number" step="0.01" dir="ltr" value={profileForm.data.social_insurance_deduction} onChange={(e) => profileForm.setData('social_insurance_deduction', e.target.value)} />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'ضرائب' : 'Tax Deduction'}</Label>
                        <Input type="number" step="0.01" dir="ltr" value={profileForm.data.tax_deduction} onChange={(e) => profileForm.setData('tax_deduction', e.target.value)} />
                    </div>
                    <div className="sm:col-span-2">
                        <Label className="text-xs">{isAr ? 'طريقة الصرف الافتراضية' : 'Default Payment Method'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={profileForm.data.default_payment_method}
                            onChange={(e) => profileForm.setData('default_payment_method', e.target.value)}
                        >
                            <option value="cash">{isAr ? 'نقدي (كاش)' : 'Cash'}</option>
                            <option value="bank_transfer">{isAr ? 'تحويل بنكي' : 'Bank Transfer'}</option>
                            <option value="cheque">{isAr ? 'شيك' : 'Cheque'}</option>
                        </select>
                    </div>
                </div>
            </FormDialog>

            {/* Adjust Bonus / Deduction Modal */}
            <FormDialog
                open={adjustItemTarget !== null}
                onOpenChange={(o) => !o && setAdjustItemTarget(null)}
                title={isAr ? 'تعديل المكافآت والخصومات' : 'Adjust Bonuses & Deductions'}
                processing={adjustForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!adjustItemTarget) return;
                    adjustForm.patch(`/finance/payroll/items/${adjustItemTarget.id}/adjust`, {
                        preserveScroll: true,
                        onSuccess: () => setAdjustItemTarget(null),
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label className="text-xs">{isAr ? 'مكافآت / إضافي' : 'Bonuses / Overtime'}</Label>
                        <Input type="number" step="0.01" min="0" dir="ltr" value={adjustForm.data.bonuses} onChange={(e) => adjustForm.setData('bonuses', e.target.value)} required />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'خصومات / غياب' : 'Absence / Other Deductions'}</Label>
                        <Input type="number" step="0.01" min="0" dir="ltr" value={adjustForm.data.absence_deduction} onChange={(e) => adjustForm.setData('absence_deduction', e.target.value)} required />
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'ملاحظات' : 'Notes'}</Label>
                        <Input value={adjustForm.data.notes} onChange={(e) => adjustForm.setData('notes', e.target.value)} />
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
