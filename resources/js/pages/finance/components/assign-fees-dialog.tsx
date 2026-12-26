import { useForm } from '@inertiajs/react';
import { AlertCircle, Users, User } from 'lucide-react';
import { useEffect, useMemo } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FinanceLookups } from '../types';
import { StudentPicker } from './student-picker';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    lookups: FinanceLookups;
    defaultCurrency: string;
    isAr: boolean;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function AssignFeesDialog({ open, onOpenChange, lookups, defaultCurrency, isAr }: Props) {
    const gradeLevels = lookups.grade_levels ?? [];
    const schoolClasses = lookups.school_classes ?? [];
    const gradeMatrix = lookups.grade_fee_matrix ?? {};

    const defaultYearId = String(
        lookups.academic_years.find((y) => y.is_current)?.id ?? lookups.academic_years[0]?.id ?? '',
    );

    const form = useForm({
        scope: 'grade' as 'single' | 'grade',
        student_id: '',
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        school_class_id: '',
        academic_year_id: defaultYearId,
        billable_item_id: String(lookups.billable_items[0]?.id ?? ''),
        override_amount: '',
        due_date: '',
        discount_mode: 'none' as 'none' | 'rule' | 'custom',
        discount_id: String(lookups.discounts[0]?.id ?? ''),
        custom_discount_type: 'fixed' as 'fixed' | 'percentage',
        custom_discount_value: '',
        discount_reason: '',
        payment_plan: 'full' as 'full' | 'installments',
        installment_count: '3',
        first_due_date: new Date().toISOString().slice(0, 10),
        interval_days: '30',
        allowed_online_methods: '',
        notes: '',
    });

    // Resolve target grade level (either chosen grade or selected student's grade)
    const effectiveGradeId = useMemo(() => {
        if (form.data.scope === 'grade') {
            return form.data.grade_level_id;
        }
        const stu = lookups.students.find((s) => String(s.id) === form.data.student_id);
        return stu?.grade_level_id ? String(stu.grade_level_id) : '';
    }, [form.data.scope, form.data.grade_level_id, form.data.student_id, lookups.students]);

    // Auto-fill amount from Grade Fee Matrix whenever year, item, or target grade changes
    useEffect(() => {
        if (!open) return;
        const key = `${form.data.academic_year_id}:${form.data.billable_item_id}`;
        const matrixPrice = effectiveGradeId ? gradeMatrix[key]?.[effectiveGradeId] : undefined;
        if (matrixPrice && matrixPrice !== '') {
            form.setData('override_amount', matrixPrice);
        }
    }, [open, form.data.academic_year_id, form.data.billable_item_id, effectiveGradeId, gradeMatrix]);

    const filteredClasses = useMemo(
        () => schoolClasses.filter((c) => String(c.grade_level_id) === form.data.grade_level_id),
        [schoolClasses, form.data.grade_level_id],
    );

    // Live calculation of Net Payable Total & Guardrail #4 fixed discount cap check
    const baseAmount = Number.parseFloat(form.data.override_amount) || 0;
    const discountAmount = useMemo(() => {
        if (form.data.discount_mode === 'none' || baseAmount <= 0) return 0;
        if (form.data.discount_mode === 'rule') {
            const rule = lookups.discounts.find((d) => String(d.id) === form.data.discount_id);
            if (!rule) return 0;
            const val = Number.parseFloat(rule.value) || 0;
            const raw = rule.discount_type === 'percentage' ? (baseAmount * val) / 100 : val;
            return Math.min(raw, baseAmount);
        }
        const val = Number.parseFloat(form.data.custom_discount_value) || 0;
        if (form.data.custom_discount_type === 'percentage') {
            return Math.min((baseAmount * Math.min(val, 100)) / 100, baseAmount);
        }
        return val;
    }, [
        form.data.discount_mode,
        form.data.discount_id,
        form.data.custom_discount_type,
        form.data.custom_discount_value,
        baseAmount,
        lookups.discounts,
    ]);

    const fixedDiscountExceeds =
        form.data.discount_mode === 'custom' &&
        form.data.custom_discount_type === 'fixed' &&
        baseAmount > 0 &&
        discountAmount > baseAmount;

    const netPayable = Math.max(0, baseAmount - discountAmount);
    const installmentCount = Math.max(2, Number.parseInt(form.data.installment_count, 10) || 3);
    const approxPerInstallment = netPayable > 0 ? (netPayable / installmentCount).toFixed(2) : '0.00';

    return (
        <FormDialog
            open={open}
            onOpenChange={onOpenChange}
            title={isAr ? 'إسناد مصروفات وإصدار فاتورة' : 'Assign Fees & Generate Invoice'}
            processing={form.processing}
            isDirty={form.isDirty}
            onReset={() => form.reset()}
            onSubmit={(e) => {
                e.preventDefault();
                if (fixedDiscountExceeds) return;
                form.post('/finance/assign-fees', {
                    preserveScroll: true,
                    onSuccess: () => {
                        form.reset();
                        onOpenChange(false);
                    },
                });
            }}
        >
            <div className="space-y-4">
                {Object.keys(form.errors).length > 0 && (
                    <div className="rounded-md border border-destructive/30 bg-destructive/10 p-2.5 text-xs text-destructive">
                        {Object.values(form.errors).join(' ')}
                    </div>
                )}

                {/* 1. Target Scope Toggle */}
                <div>
                    <Label className="mb-1.5 block text-xs">
                        {isAr ? 'نطاق التطبيق' : 'Who are you billing?'}
                    </Label>
                    <div className="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            onClick={() => form.setData('scope', 'grade')}
                            className={`flex items-center justify-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition ${
                                form.data.scope === 'grade'
                                    ? 'border-primary bg-primary/10 text-primary'
                                    : 'border-border bg-background text-muted-foreground hover:bg-muted/40'
                            }`}
                        >
                            <Users className="size-4" />
                            {isAr ? 'صف دراسي كامل (جماعي)' : 'Whole Grade / Class (Bulk)'}
                        </button>
                        <button
                            type="button"
                            onClick={() => form.setData('scope', 'single')}
                            className={`flex items-center justify-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition ${
                                form.data.scope === 'single'
                                    ? 'border-primary bg-primary/10 text-primary'
                                    : 'border-border bg-background text-muted-foreground hover:bg-muted/40'
                            }`}
                        >
                            <User className="size-4" />
                            {isAr ? 'طالب واحد (مخصص)' : 'Single Student (Custom)'}
                        </button>
                    </div>
                </div>

                {/* Target Selector */}
                {form.data.scope === 'grade' ? (
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'الصف الدراسي' : 'Grade Level'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={form.data.grade_level_id}
                                onChange={(e) => {
                                    form.setData('grade_level_id', e.target.value);
                                    form.setData('school_class_id', '');
                                }}
                                required
                            >
                                <option value="">{isAr ? 'اختر الصف...' : 'Select grade...'}</option>
                                {gradeLevels.map((g) => (
                                    <option key={g.id} value={g.id}>
                                        {isAr ? g.name_ar : g.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'الفصل (اختياري — الكل إذا ترك فارغاً)' : 'Class (Optional — All if blank)'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={form.data.school_class_id}
                                onChange={(e) => form.setData('school_class_id', e.target.value)}
                            >
                                <option value="">{isAr ? 'جميع فصول الصف' : 'All classes in grade'}</option>
                                {filteredClasses.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {isAr ? c.name_ar : c.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                ) : (
                    <div>
                        <Label className="mb-1 block text-xs">{isAr ? 'الطالب' : 'Student'}</Label>
                        <StudentPicker
                            students={lookups.students}
                            value={form.data.student_id}
                            onChange={(id) => form.setData('student_id', id)}
                            isAr={isAr}
                            required
                        />
                    </div>
                )}

                {/* 2. Academic Year, Fee Item & Smart Amount */}
                <div className="grid gap-3 sm:grid-cols-3">
                    <div>
                        <Label className="text-xs">{isAr ? 'السنة الدراسية' : 'Academic Year'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.academic_year_id}
                            onChange={(e) => form.setData('academic_year_id', e.target.value)}
                            required
                        >
                            {lookups.academic_years.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label className="text-xs">{isAr ? 'بند المصروفات' : 'Fee Item'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.billable_item_id}
                            onChange={(e) => form.setData('billable_item_id', e.target.value)}
                            required
                        >
                            {lookups.billable_items.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {isAr ? item.name_ar : item.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label className="text-xs">
                            {isAr ? `المبلغ (${defaultCurrency})` : `Amount (${defaultCurrency})`}
                        </Label>
                        <Input
                            type="number"
                            step="0.01"
                            min="0.01"
                            dir="ltr"
                            placeholder={isAr ? 'يُجلب تلقائياً من جدول الأسعار' : 'Auto-filled from matrix'}
                            value={form.data.override_amount}
                            onChange={(e) => form.setData('override_amount', e.target.value)}
                        />
                    </div>
                </div>

                {/* 3. Optional Inline Discount */}
                <div className="space-y-2 rounded-lg border bg-muted/20 p-3">
                    <div className="flex items-center justify-between gap-2">
                        <Label className="text-xs font-semibold">
                            {isAr ? 'الخصم (اختياري)' : 'Discount (Optional)'}
                        </Label>
                        <div className="flex gap-1.5 text-xs">
                            {(['none', 'rule', 'custom'] as const).map((mode) => (
                                <button
                                    key={mode}
                                    type="button"
                                    onClick={() => form.setData('discount_mode', mode)}
                                    className={`rounded-md px-2 py-1 font-medium ${
                                        form.data.discount_mode === mode
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-background text-muted-foreground border'
                                    }`}
                                >
                                    {mode === 'none'
                                        ? isAr ? 'بدون' : 'None'
                                        : mode === 'rule'
                                          ? isAr ? 'قاعدة خصم' : 'Saved Rule'
                                          : isAr ? 'خصم مباشر' : 'Custom'}
                                </button>
                            ))}
                        </div>
                    </div>

                    {form.data.discount_mode === 'rule' && (
                        <select
                            className={SELECT_CLASS}
                            value={form.data.discount_id}
                            onChange={(e) => form.setData('discount_id', e.target.value)}
                        >
                            {lookups.discounts.length === 0 ? (
                                <option value="">{isAr ? 'لا توجد قواعد خصم' : 'No saved discount rules'}</option>
                            ) : (
                                lookups.discounts.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {isAr ? d.name_ar : d.name_en} ({d.value}
                                        {d.discount_type === 'percentage' ? '%' : ` ${defaultCurrency}`})
                                    </option>
                                ))
                            )}
                        </select>
                    )}

                    {form.data.discount_mode === 'custom' && (
                        <div className="grid gap-2 sm:grid-cols-3">
                            <select
                                className={SELECT_CLASS}
                                value={form.data.custom_discount_type}
                                onChange={(e) =>
                                    form.setData('custom_discount_type', e.target.value as 'fixed' | 'percentage')
                                }
                            >
                                <option value="fixed">{isAr ? `مبلغ ثابت (${defaultCurrency})` : `Fixed (${defaultCurrency})`}</option>
                                <option value="percentage">{isAr ? 'نسبة مئوية (%)' : 'Percentage (%)'}</option>
                            </select>
                            <Input
                                type="number"
                                step="0.01"
                                min="0"
                                dir="ltr"
                                placeholder="0.00"
                                value={form.data.custom_discount_value}
                                onChange={(e) => form.setData('custom_discount_value', e.target.value)}
                            />
                            <Input
                                placeholder={isAr ? 'السبب (مثال: خصم إخوة)' : 'Reason (e.g., Sibling)'}
                                value={form.data.discount_reason}
                                onChange={(e) => form.setData('discount_reason', e.target.value)}
                            />
                        </div>
                    )}

                    {fixedDiscountExceeds && (
                        <div className="flex items-center gap-1.5 text-xs text-destructive">
                            <AlertCircle className="size-3.5" />
                            {isAr
                                ? 'قيمة الخصم الثابت لا يمكن أن تتجاوز مبلغ المصروفات.'
                                : 'Fixed discount cannot exceed the fee amount.'}
                        </div>
                    )}
                </div>

                {/* 4. Payment Plan: Pay in Full vs Installments */}
                <div className="space-y-2 rounded-lg border bg-muted/20 p-3">
                    <div className="flex items-center justify-between gap-2">
                        <Label className="text-xs font-semibold">
                            {isAr ? 'طريقة السداد' : 'Payment Schedule'}
                        </Label>
                        <div className="flex gap-1.5 text-xs">
                            <button
                                type="button"
                                onClick={() => form.setData('payment_plan', 'full')}
                                className={`rounded-md px-2.5 py-1 font-medium ${
                                    form.data.payment_plan === 'full'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background text-muted-foreground border'
                                }`}
                            >
                                {isAr ? 'سداد كامل' : 'Pay in Full'}
                            </button>
                            <button
                                type="button"
                                onClick={() => form.setData('payment_plan', 'installments')}
                                className={`rounded-md px-2.5 py-1 font-medium ${
                                    form.data.payment_plan === 'installments'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background text-muted-foreground border'
                                }`}
                            >
                                {isAr ? 'تقسيط على دفعات' : 'Split into Installments'}
                            </button>
                        </div>
                    </div>

                    {form.data.payment_plan === 'installments' ? (
                        <div className="grid gap-2 sm:grid-cols-3">
                            <div>
                                <Label className="text-xs">{isAr ? 'عدد الأقساط' : 'Installments'}</Label>
                                <Input
                                    type="number"
                                    min="2"
                                    max="24"
                                    value={form.data.installment_count}
                                    onChange={(e) => form.setData('installment_count', e.target.value)}
                                />
                            </div>
                            <div>
                                <Label className="text-xs">{isAr ? 'تاريخ أول قسط' : 'First Due Date'}</Label>
                                <Input
                                    type="date"
                                    value={form.data.first_due_date}
                                    onChange={(e) => form.setData('first_due_date', e.target.value)}
                                />
                            </div>
                            <div>
                                <Label className="text-xs">{isAr ? 'الفاصل (أيام)' : 'Interval (Days)'}</Label>
                                <Input
                                    type="number"
                                    min="1"
                                    max="365"
                                    value={form.data.interval_days}
                                    onChange={(e) => form.setData('interval_days', e.target.value)}
                                />
                            </div>
                        </div>
                    ) : (
                        <div>
                            <Label className="text-xs">{isAr ? 'تاريخ الاستحقاق (اختياري)' : 'Due Date (Optional)'}</Label>
                            <Input
                                type="date"
                                value={form.data.due_date}
                                onChange={(e) => form.setData('due_date', e.target.value)}
                            />
                        </div>
                    )}
                </div>

                {/* Optional Online Payment Method Policy Override */}
                <div className="space-y-1.5 rounded-lg border bg-muted/20 p-3">
                    <Label className="text-xs font-medium">
                        {isAr ? 'طريقة الدفع الأونلاين لهذه الفاتورة (اختياري)' : 'Online Payment Method Policy (Optional Override)'}
                    </Label>
                    <select
                        className={SELECT_CLASS}
                        value={form.data.allowed_online_methods}
                        onChange={(e) => form.setData('allowed_online_methods', e.target.value)}
                    >
                        <option value="">{isAr ? 'الافتراضي حسب فئة المصروفات' : 'Inherit from Fee Category'}</option>
                        <option value="both">{isAr ? 'كلاهما — يختار ولي الأمر (بطاقة أو محفظة)' : 'Both — Parent Chooses (Card or Wallet)'}</option>
                        <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                        <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                    </select>
                </div>

                {/* Live Net Payable Summary */}
                {baseAmount > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-primary/25 bg-primary/5 px-3.5 py-2.5 text-sm">
                        <span className="font-medium text-muted-foreground">
                            {isAr ? 'صافي المستحق للفاتورة:' : 'Net Payable Total:'}
                        </span>
                        <div className="text-end">
                            <span className="text-lg font-extrabold text-primary" dir="ltr">
                                {netPayable.toFixed(2)} {defaultCurrency}
                            </span>
                            {form.data.payment_plan === 'installments' && (
                                <p className="text-xs text-muted-foreground" dir="ltr">
                                    {installmentCount} × ~{approxPerInstallment} {defaultCurrency}
                                </p>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </FormDialog>
    );
}
