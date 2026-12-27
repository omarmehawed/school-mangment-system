import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Eye,
    Pencil,
    Plus,
    Search,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { PageHeader } from '@/components/shared/page-header';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type OtherFeeRow = {
    id: number;
    academic_year_id: number;
    academic_year_en: string;
    academic_year_ar: string;
    name_en: string;
    name_ar: string;
    amount: string;
    currency_code: string;
    obligation_type: 'mandatory' | 'optional';
    expires_at: string | null;
    is_expired: boolean;
    target_scope: 'all_grades' | 'specific_grades' | 'specific_students';
    target_ids: number[];
    target_grade_names_en: string[];
    target_grade_names_ar: string[];
    payment_gateway_id: number | null;
    gateway_name_en: string | null;
    gateway_name_ar: string | null;
    allowed_online_methods: 'card_only' | 'wallet_only' | 'both';
    notes: string | null;
    actor: AuditActor;
    updated_at: string | null;
};

type Props = {
    currencyCode: string;
    otherFees: LaravelPaginatorLike & {
        data: OtherFeeRow[];
    };
    onlineGateways: Array<{ id: number; code: string; name: string; driver: string; is_active: boolean }>;
    filters: {
        academic_year_id: string;
        obligation_type: string;
        grade_level_id: string;
        search: string;
    };
    lookups: {
        grade_levels: Array<{ id: number; name_en: string; name_ar: string }>;
        academic_years: Array<{ id: number; name_en: string; name_ar: string; is_current?: boolean }>;
        students: Array<{ id: number; student_number: string | null; name_en: string; name_ar: string }>;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function FinanceOtherFeesPage({
    currencyCode,
    otherFees,
    onlineGateways,
    filters,
    lookups,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'المصروفات الأخرى' : 'Other Fees', href: '/finance/other-fees' },
    ]);

    const defaultYearId = String(lookups.academic_years.find((y) => y.is_current)?.id ?? lookups.academic_years[0]?.id ?? '');
    const defaultGatewayId = String(onlineGateways[0]?.id ?? '');

    const [search, setSearch] = useState(filters.search);
    const [yearFilter, setYearFilter] = useState(filters.academic_year_id);
    const [obligationFilter, setObligationFilter] = useState(filters.obligation_type || 'all');
    const [gradeFilter, setGradeFilter] = useState(filters.grade_level_id);

    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingFee, setEditingFee] = useState<OtherFeeRow | null>(null);
    const [deletingFee, setDeletingFee] = useState<OtherFeeRow | null>(null);
    const [deletingBusy, setDeletingBusy] = useState(false);

    const form = useForm({
        academic_year_id: defaultYearId,
        name_en: '',
        name_ar: '',
        amount: '',
        obligation_type: 'mandatory' as 'mandatory' | 'optional',
        expires_at: '',
        target_scope: 'all_grades' as 'all_grades' | 'specific_grades' | 'specific_students',
        target_ids: [] as number[],
        payment_gateway_id: defaultGatewayId,
        allowed_online_methods: 'both' as 'card_only' | 'wallet_only' | 'both',
        notes: '',
    });

    const applyFilters = (next?: Partial<{ search: string; academic_year_id: string; obligation_type: string; grade_level_id: string }>) => {
        const params = {
            search: next?.search ?? search,
            academic_year_id: next?.academic_year_id ?? yearFilter,
            obligation_type: next?.obligation_type ?? obligationFilter,
            grade_level_id: next?.grade_level_id ?? gradeFilter,
        };
        router.get('/finance/other-fees', params, { preserveState: true, preserveScroll: true, replace: true });
    };

    const openCreate = () => {
        setEditingFee(null);
        form.setData({
            academic_year_id: defaultYearId,
            name_en: '',
            name_ar: '',
            amount: '',
            obligation_type: 'mandatory',
            expires_at: '',
            target_scope: 'all_grades',
            target_ids: [],
            payment_gateway_id: defaultGatewayId,
            allowed_online_methods: 'both',
            notes: '',
        });
        setDialogOpen(true);
    };

    const openEdit = (fee: OtherFeeRow) => {
        setEditingFee(fee);
        form.setData({
            academic_year_id: String(fee.academic_year_id),
            name_en: fee.name_en,
            name_ar: fee.name_ar,
            amount: fee.amount,
            obligation_type: fee.obligation_type,
            expires_at: fee.expires_at ?? '',
            target_scope: fee.target_scope,
            target_ids: fee.target_ids ?? [],
            payment_gateway_id: fee.payment_gateway_id ? String(fee.payment_gateway_id) : '',
            allowed_online_methods: fee.allowed_online_methods,
            notes: fee.notes ?? '',
        });
        setDialogOpen(true);
    };

    const submitForm = () => {
        if (editingFee) {
            form.patch(`/finance/other-fees/${editingFee.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogOpen(false);
                    setEditingFee(null);
                },
            });
        } else {
            form.post('/finance/other-fees', {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogOpen(false);
                    form.reset();
                },
            });
        }
    };

    const confirmDelete = () => {
        if (!deletingFee) return;
        setDeletingBusy(true);
        router.delete(`/finance/other-fees/${deletingFee.id}`, {
            preserveScroll: true,
            onFinish: () => {
                setDeletingBusy(false);
                setDeletingFee(null);
            },
        });
    };

    const toggleTargetId = (id: number) => {
        const current = form.data.target_ids;
        const next = current.includes(id) ? current.filter((x) => x !== id) : [...current, id];
        form.setData('target_ids', next);
    };

    const methodLabel = (m: string) => {
        if (m === 'card_only') return isAr ? 'بطاقة فقط' : 'Card Only';
        if (m === 'wallet_only') return isAr ? 'محفظة فقط' : 'Wallet Only';
        return isAr ? 'بطاقة + محفظة' : 'Card & Wallet';
    };

    const targetLabel = (fee: OtherFeeRow) => {
        if (fee.target_scope === 'all_grades') return isAr ? 'جميع الصفوف' : 'All Grades';
        if (fee.target_scope === 'specific_students') {
            return isAr ? `${fee.target_ids.length} طالب محدد` : `${fee.target_ids.length} Selected Students`;
        }
        const names = isAr ? fee.target_grade_names_ar : fee.target_grade_names_en;
        return names.length > 0 ? names.join('، ') : (isAr ? 'صفوف محددة' : 'Specific Grades');
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'المصروفات الأخرى' : 'Other Fees'} />

            <PageHeader
                title={isAr ? 'المصروفات والمدفوعات الأخرى' : 'Other Fees'}
                description={
                    isAr
                        ? 'إدارة جميع المصروفات الإجبارية والاختيارية لكل سنة دراسية ولكل صف مع متابعة التحصيل وتخصيص البوابة.'
                        : 'Manage mandatory and optional school fees per academic year and grade with collection tracking and per-fee gateway routing.'
                }
                actions={
                    <Button onClick={openCreate} data-test="add-other-fee-btn">
                        <Plus className="me-1.5 size-4" />
                        {isAr ? 'إضافة مصروف آخر' : 'Add Other Fee'}
                    </Button>
                }
            />

            {/* Filter Bar */}
            <Card className="bg-white">
                <CardContent className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div className="relative lg:col-span-2">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'ابحث باسم المصروف...' : 'Search by fee name...'}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                        />
                    </div>
                    <select
                        className={SELECT_CLASS}
                        value={yearFilter}
                        onChange={(e) => {
                            setYearFilter(e.target.value);
                            applyFilters({ academic_year_id: e.target.value });
                        }}
                    >
                        <option value="">{isAr ? 'كل السنوات الدراسية' : 'All Academic Years'}</option>
                        {lookups.academic_years.map((y) => (
                            <option key={y.id} value={String(y.id)}>{isAr ? y.name_ar : y.name_en}</option>
                        ))}
                    </select>
                    <select
                        className={SELECT_CLASS}
                        value={obligationFilter}
                        onChange={(e) => {
                            setObligationFilter(e.target.value);
                            applyFilters({ obligation_type: e.target.value });
                        }}
                    >
                        <option value="all">{isAr ? 'الكل (إجباري / اختياري)' : 'All Types'}</option>
                        <option value="mandatory">{isAr ? 'إجباري' : 'Mandatory'}</option>
                        <option value="optional">{isAr ? 'اختياري' : 'Optional'}</option>
                    </select>
                    <select
                        className={SELECT_CLASS}
                        value={gradeFilter}
                        onChange={(e) => {
                            setGradeFilter(e.target.value);
                            applyFilters({ grade_level_id: e.target.value });
                        }}
                    >
                        <option value="">{isAr ? 'كل الصفوف المستهدفة' : 'All Target Grades'}</option>
                        {lookups.grade_levels.map((g) => (
                            <option key={g.id} value={String(g.id)}>{isAr ? g.name_ar : g.name_en}</option>
                        ))}
                    </select>
                </CardContent>
            </Card>

            {/* Server-Side Paginated Table */}
            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'اسم المصروف' : 'Fee Name'}</TableHead>
                                    <TableHead>{isAr ? 'السنة الدراسية' : 'Academic Year'}</TableHead>
                                    <TableHead>{isAr ? 'الصفوف المستهدفة' : 'Target Scope / Grades'}</TableHead>
                                    <TableHead>{isAr ? 'النوع' : 'Type'}</TableHead>
                                    <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                    <TableHead>{isAr ? 'تاريخ الانتهاء' : 'Expiry'}</TableHead>
                                    <TableHead>{isAr ? 'البوابة والوسيلة' : 'Gateway & Method'}</TableHead>
                                    <TableHead>{isAr ? 'المسؤول' : 'Attribution'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {otherFees.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={9} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا توجد مصروفات أخرى مطابقة.' : 'No other fees found.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    otherFees.data.map((fee) => (
                                        <TableRow key={fee.id}>
                                            <TableCell className="font-medium">
                                                {isAr ? fee.name_ar : fee.name_en}
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                <Badge variant="outline">{isAr ? fee.academic_year_ar : fee.academic_year_en}</Badge>
                                            </TableCell>
                                            <TableCell className="max-w-[220px] text-xs text-muted-foreground">
                                                {targetLabel(fee)}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={fee.obligation_type === 'mandatory' ? 'default' : 'secondary'}>
                                                    {fee.obligation_type === 'mandatory'
                                                        ? (isAr ? 'إجباري' : 'Mandatory')
                                                        : (isAr ? 'اختياري' : 'Optional')}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="font-semibold" dir="ltr">
                                                {fee.amount} {fee.currency_code || currencyCode}
                                            </TableCell>
                                            <TableCell className="text-xs" dir="ltr">
                                                {fee.expires_at ? (
                                                    <span className={fee.is_expired ? 'text-rose-600 line-through' : ''}>
                                                        {fee.expires_at}
                                                    </span>
                                                ) : '—'}
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                <div>{fee.gateway_name_en || (isAr ? 'البوابة الافتراضية' : 'Default Gateway')}</div>
                                                <div className="text-[11px] text-muted-foreground">{methodLabel(fee.allowed_online_methods)}</div>
                                            </TableCell>
                                            <TableCell>
                                                <AuditAttribution actor={fee.actor} timestamp={fee.updated_at} />
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <div className="flex items-center justify-end gap-1">
                                                    <Button asChild size="icon" variant="ghost" title={isAr ? 'عرض التفاصيل' : 'View Details'}>
                                                        <Link href={`/finance/other-fees/${fee.id}`}>
                                                            <Eye className="size-4 text-primary" />
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        title={isAr ? 'تعديل' : 'Edit'}
                                                        onClick={() => openEdit(fee)}
                                                    >
                                                        <Pencil className="size-4 text-slate-700" />
                                                    </Button>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        title={isAr ? 'حذف' : 'Delete'}
                                                        onClick={() => setDeletingFee(fee)}
                                                    >
                                                        <Trash2 className="size-4 text-rose-600" />
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={otherFees} />
                    </div>
                </CardContent>
            </Card>

            {/* Create / Edit Modal */}
            <FormDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                title={
                    editingFee
                        ? (isAr ? 'تعديل مصروف آخر' : 'Edit Other Fee')
                        : (isAr ? 'إضافة مصروف آخر' : 'Add Other Fee')
                }
                submitLabel={editingFee ? (isAr ? 'حفظ التعديلات' : 'Save Changes') : (isAr ? 'إنشاء المصروف' : 'Create Fee')}
                processing={form.processing}
                onSubmit={submitForm}
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'الاسم بالعربية' : 'Arabic Name'}</Label>
                        <Input value={form.data.name_ar} onChange={(e) => form.setData('name_ar', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'الاسم بالإنجليزية' : 'English Name'}</Label>
                        <Input value={form.data.name_en} onChange={(e) => form.setData('name_en', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'السنة الدراسية' : 'Academic Year'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.academic_year_id}
                            onChange={(e) => form.setData('academic_year_id', e.target.value)}
                        >
                            {lookups.academic_years.map((y) => (
                                <option key={y.id} value={String(y.id)}>{isAr ? y.name_ar : y.name_en}</option>
                            ))}
                        </select>
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? `المبلغ (${currencyCode})` : `Amount (${currencyCode})`}</Label>
                        <Input type="number" step="0.01" min="0.01" value={form.data.amount} onChange={(e) => form.setData('amount', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'النوع' : 'Obligation Type'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.obligation_type}
                            onChange={(e) => form.setData('obligation_type', e.target.value as 'mandatory' | 'optional')}
                        >
                            <option value="mandatory">{isAr ? 'إجباري (يُضاف لمديونية الطالب)' : 'Mandatory (Added to Student Debt)'}</option>
                            <option value="optional">{isAr ? 'اختياري (متاح لولي الأمر حتى تاريخ محدد)' : 'Optional (Available to Parent Until Expiry)'}</option>
                        </select>
                    </div>
                    {form.data.obligation_type === 'optional' && (
                        <div className="space-y-1.5">
                            <Label>{isAr ? 'تاريخ انتهاء العرض' : 'Expiry Date'}</Label>
                            <Input type="date" value={form.data.expires_at} onChange={(e) => form.setData('expires_at', e.target.value)} />
                        </div>
                    )}
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'بوابة الدفع الإلكتروني (.env)' : 'Online Payment Gateway (.env)'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.payment_gateway_id}
                            onChange={(e) => form.setData('payment_gateway_id', e.target.value)}
                        >
                            <option value="">{isAr ? 'استخدام البوابة الافتراضية' : 'Use Default Gateway'}</option>
                            {onlineGateways.map((g) => (
                                <option key={g.id} value={String(g.id)}>{g.name}</option>
                            ))}
                        </select>
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'وسيلة الدفع المسموحة' : 'Allowed Online Method'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.allowed_online_methods}
                            onChange={(e) => form.setData('allowed_online_methods', e.target.value as 'card_only' | 'wallet_only' | 'both')}
                        >
                            <option value="both">{isAr ? 'كلاهما (بطاقة أو محفظة)' : 'Both (Card or Wallet)'}</option>
                            <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                            <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                        </select>
                    </div>
                    <div className="space-y-1.5 sm:col-span-2">
                        <Label>{isAr ? 'النطاق المستهدف' : 'Target Scope'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.target_scope}
                            onChange={(e) => {
                                form.setData('target_scope', e.target.value as 'all_grades' | 'specific_grades' | 'specific_students');
                                form.setData('target_ids', []);
                            }}
                        >
                            <option value="all_grades">{isAr ? 'جميع الصفوف الدراسية' : 'All Grades'}</option>
                            <option value="specific_grades">{isAr ? 'صفوف دراسية محددة' : 'Specific Grades'}</option>
                            <option value="specific_students">{isAr ? 'طلاب محددين' : 'Specific Students'}</option>
                        </select>
                    </div>
                    {form.data.target_scope === 'specific_grades' && (
                        <div className="space-y-2 sm:col-span-2">
                            <Label>{isAr ? 'اختر الصفوف المستهدفة' : 'Select Target Grades'}</Label>
                            <div className="grid max-h-40 grid-cols-2 gap-2 overflow-y-auto rounded-md border p-2">
                                {lookups.grade_levels.map((g) => (
                                    <label key={g.id} className="flex cursor-pointer items-center gap-2 text-xs">
                                        <input
                                            type="checkbox"
                                            checked={form.data.target_ids.includes(g.id)}
                                            onChange={() => toggleTargetId(g.id)}
                                        />
                                        <span>{isAr ? g.name_ar : g.name_en}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}
                    {form.data.target_scope === 'specific_students' && (
                        <div className="space-y-2 sm:col-span-2">
                            <Label>{isAr ? 'اختر الطلاب المستهدفين' : 'Select Target Students'}</Label>
                            <div className="grid max-h-40 grid-cols-1 gap-1.5 overflow-y-auto rounded-md border p-2 sm:grid-cols-2">
                                {lookups.students.map((st) => (
                                    <label key={st.id} className="flex cursor-pointer items-center gap-2 text-xs">
                                        <input
                                            type="checkbox"
                                            checked={form.data.target_ids.includes(st.id)}
                                            onChange={() => toggleTargetId(st.id)}
                                        />
                                        <span className="truncate">{isAr ? st.name_ar : st.name_en} ({st.student_number})</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </FormDialog>

            {/* Delete Confirmation */}
            <FormDialog
                open={deletingFee !== null}
                onOpenChange={(open) => !open && setDeletingFee(null)}
                title={isAr ? 'تأكيد حذف المصروف' : 'Confirm Delete Fee'}
                submitLabel={isAr ? 'حذف نهائي' : 'Delete'}
                processing={deletingBusy}
                onSubmit={confirmDelete}
            >
                <p className="text-sm text-muted-foreground">
                    {isAr
                        ? `هل أنت متأكد من حذف "${deletingFee?.name_ar}"؟ سيتم تسجيل عملية الحذف باسمك.`
                        : `Are you sure you want to delete "${deletingFee?.name_en}"? Deletion will be audited under your account.`}
                </p>
            </FormDialog>
        </div>
    );
}
