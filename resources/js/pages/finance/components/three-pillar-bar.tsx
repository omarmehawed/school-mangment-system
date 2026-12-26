import { router, useForm } from '@inertiajs/react';
import { CalendarClock, Edit, GraduationCap, Plus, Receipt, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type { FinanceLookups } from '../types';
import type { PaymentGatewayRow } from './gateway-monitor-tab';

export type OtherFeeRow = {
    id: number;
    academic_year_id: number;
    name_en: string;
    name_ar: string;
    amount: string;
    currency_code: string;
    obligation_type: 'mandatory' | 'optional';
    expires_at: string | null;
    is_expired: boolean;
    target_scope: 'all_grades' | 'specific_grades' | 'specific_students';
    target_ids: number[];
    payment_gateway_id: number | null;
    gateway_name: string | null;
    allowed_online_methods: 'card_only' | 'wallet_only' | 'both';
    created_by: AuditActor;
    updated_by: AuditActor;
    updated_at: string | null;
};

type Props = {
    lookups: FinanceLookups;
    gateways: PaymentGatewayRow[];
    otherFees: OtherFeeRow[];
    currencyCode: string;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function ThreePillarFinanceSection({ lookups, gateways, otherFees, currencyCode }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const onlineGateways = gateways.filter((g) => g.provider_type === 'online');
    const defaultYearId = String(
        lookups.academic_years.find((y) => y.is_current)?.id ?? lookups.academic_years[0]?.id ?? '',
    );
    const grades = lookups.grade_levels ?? [];

    const [tuitionOpen, setTuitionOpen] = useState(false);
    const [installmentsOpen, setInstallmentsOpen] = useState(false);
    const [otherOpen, setOtherOpen] = useState(false);
    const [editingOther, setEditingOther] = useState<OtherFeeRow | null>(null);

    // Pillar 1: Tuition Fees Form
    const tuitionForm = useForm({
        academic_year_id: defaultYearId,
        target_scope: 'all_grades' as 'all_grades' | 'specific_grades' | 'specific_students',
        base_price: '',
        custom_amount: '',
        grade_prices: grades.map((g) => ({ grade_level_id: g.id, price: '' })),
        student_ids: [] as number[],
        payment_gateway_id: onlineGateways[0] ? String(onlineGateways[0].id) : '',
        allowed_online_methods: 'both' as 'card_only' | 'wallet_only' | 'both',
    });

    // Pillar 2: Flexible Installments Form
    const instForm = useForm({
        academic_year_id: defaultYearId,
        student_ids: [] as number[],
        name_en: 'Tuition Installment Plan',
        name_ar: 'خطة تقسيط المصروفات الدراسية',
        stages: [
            { label: 'Installment 1', amount: '', due_date: new Date().toISOString().slice(0, 10) },
            { label: 'Installment 2', amount: '', due_date: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10) },
            { label: 'Installment 3', amount: '', due_date: new Date(Date.now() + 60 * 86400000).toISOString().slice(0, 10) },
        ],
        payment_gateway_id: onlineGateways[0] ? String(onlineGateways[0].id) : '',
        allowed_online_methods: 'both' as 'card_only' | 'wallet_only' | 'both',
    });

    // Pillar 3: Other Fee Form
    const otherForm = useForm({
        academic_year_id: defaultYearId,
        name_en: '',
        name_ar: '',
        amount: '',
        obligation_type: 'mandatory' as 'mandatory' | 'optional',
        expires_at: '',
        target_scope: 'all_grades' as 'all_grades' | 'specific_grades' | 'specific_students',
        target_ids: [] as number[],
        payment_gateway_id: onlineGateways[0] ? String(onlineGateways[0].id) : '',
        allowed_online_methods: 'both' as 'card_only' | 'wallet_only' | 'both',
    });

    const openEditOther = (fee: OtherFeeRow) => {
        setEditingOther(fee);
        otherForm.setData({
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
        });
        setOtherOpen(true);
    };

    const stagesTotal = instForm.data.stages.reduce((s, st) => s + (Number.parseFloat(st.amount) || 0), 0);

    return (
        <div className="space-y-4">
            {/* 3 Side-by-Side Primary Action Buttons */}
            <div className="grid gap-3 sm:grid-cols-3" data-test="three-pillar-actions">
                <Button
                    type="button"
                    size="lg"
                    className="h-auto justify-start gap-3 py-3.5 text-start"
                    onClick={() => setTuitionOpen(true)}
                    data-test="pillar-tuition-btn"
                >
                    <GraduationCap className="size-5 shrink-0" />
                    <div className="min-w-0">
                        <div className="font-semibold">{isAr ? '1. تحديد المصاريف الدراسية' : '1. Set Tuition Fees'}</div>
                        <div className="text-[11px] font-normal opacity-85">
                            {isAr ? 'جميع الصفوف، صفوف محددة، أو طلاب محددين' : 'All grades, specific grades, or students'}
                        </div>
                    </div>
                </Button>

                <Button
                    type="button"
                    size="lg"
                    variant="outline"
                    className="h-auto justify-start gap-3 border-primary/30 bg-white py-3.5 text-start hover:bg-primary/5"
                    onClick={() => setInstallmentsOpen(true)}
                    data-test="pillar-installments-btn"
                >
                    <CalendarClock className="size-5 shrink-0 text-primary" />
                    <div className="min-w-0">
                        <div className="font-semibold">{isAr ? '2. إنشاء وتحديد الأقساط' : '2. Create / Manage Installments'}</div>
                        <div className="text-[11px] font-normal text-muted-foreground">
                            {isAr ? 'تقسيم مرن بمبالغ وتواريخ مخصصة' : 'Flexible N-stage amounts & due dates'}
                        </div>
                    </div>
                </Button>

                <Button
                    type="button"
                    size="lg"
                    variant="outline"
                    className="h-auto justify-start gap-3 border-primary/30 bg-white py-3.5 text-start hover:bg-primary/5"
                    onClick={() => {
                        setEditingOther(null);
                        otherForm.reset();
                        setOtherOpen(true);
                    }}
                    data-test="pillar-other-fees-btn"
                >
                    <Receipt className="size-5 shrink-0 text-primary" />
                    <div className="min-w-0">
                        <div className="font-semibold">{isAr ? '3. مصروفات ومدفوعات أخرى' : '3. Add Other Fee'}</div>
                        <div className="text-[11px] font-normal text-muted-foreground">
                            {isAr ? 'إجباري (أساسي) أو اختياري بتاريخ انتهاء' : 'Mandatory or Optional with expiry date'}
                        </div>
                    </div>
                </Button>
            </div>

            {/* Other Fees Management Table */}
            {otherFees.length > 0 && (
                <Card className="bg-white" data-test="other-fees-table-card">
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">
                            {isAr ? 'المصروفات والمدفوعات الأخرى' : 'Other Fees & Payments'} ({otherFees.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'اسم المصروف' : 'Fee Name'}</TableHead>
                                    <TableHead>{isAr ? 'النوع' : 'Obligation'}</TableHead>
                                    <TableHead>{isAr ? 'المبلغ' : 'Amount'}</TableHead>
                                    <TableHead>{isAr ? 'البوابة / السياسة' : 'Gateway / Policy'}</TableHead>
                                    <TableHead>{isAr ? 'التوثيق' : 'Audit'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {otherFees.map((f) => (
                                    <TableRow key={f.id}>
                                        <TableCell className="font-medium">
                                            <div>{isAr ? f.name_ar : f.name_en}</div>
                                            {f.expires_at && (
                                                <div className="text-[11px] text-muted-foreground">
                                                    {isAr ? 'ينتهي في:' : 'Expires:'} {f.expires_at}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant={f.obligation_type === 'mandatory' ? 'default' : 'secondary'}>
                                                {f.obligation_type === 'mandatory'
                                                    ? isAr
                                                        ? 'أساسي / إجباري'
                                                        : 'Mandatory'
                                                    : isAr
                                                      ? 'اختياري'
                                                      : 'Optional'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="font-mono font-semibold" dir="ltr">
                                            {f.amount} {f.currency_code}
                                        </TableCell>
                                        <TableCell className="text-xs">
                                            <div>{f.gateway_name ?? (isAr ? 'الافتراضية' : 'Default')}</div>
                                            <Badge variant="outline" className="mt-0.5 text-[10px]">
                                                {f.allowed_online_methods}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <AuditAttribution
                                                actor={f.updated_by ?? f.created_by}
                                                timestamp={f.updated_at}
                                                action={f.updated_by ? 'updated' : 'created'}
                                            />
                                        </TableCell>
                                        <TableCell className="text-end whitespace-nowrap">
                                            <div className="inline-flex items-center gap-1">
                                                <Button size="icon" variant="ghost" className="size-8" onClick={() => openEditOther(f)}>
                                                    <Edit className="size-3.5" />
                                                </Button>
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-8 text-rose-600"
                                                    onClick={() => router.delete(`/finance/pillars/other-fees/${f.id}`, { preserveScroll: true })}
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            )}

            {/* Pillar 1 Modal: Set Tuition Fees */}
            <FormDialog
                open={tuitionOpen}
                onOpenChange={setTuitionOpen}
                title={isAr ? 'تحديد المصاريف الدراسية' : 'Set Tuition Fees'}
                processing={tuitionForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    tuitionForm.post('/finance/pillars/tuition', {
                        preserveScroll: true,
                        onSuccess: () => setTuitionOpen(false),
                    });
                }}
            >
                <div className="space-y-4">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'العام الدراسي' : 'Academic Year'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={tuitionForm.data.academic_year_id}
                                onChange={(e) => tuitionForm.setData('academic_year_id', e.target.value)}
                            >
                                {lookups.academic_years.map((y) => (
                                    <option key={y.id} value={y.id}>
                                        {isAr ? y.name_ar : y.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'نطاق التطبيق' : 'Target Scope'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={tuitionForm.data.target_scope}
                                onChange={(e) =>
                                    tuitionForm.setData(
                                        'target_scope',
                                        e.target.value as 'all_grades' | 'specific_grades' | 'specific_students',
                                    )
                                }
                            >
                                <option value="all_grades">{isAr ? 'جميع الصفوف (+ استثناءات اختيارية)' : 'All Grades (+ Optional Exceptions)'}</option>
                                <option value="specific_grades">{isAr ? 'صفوف محددة' : 'Specific Grades'}</option>
                                <option value="specific_students">{isAr ? 'طلاب محددين' : 'Specific Students'}</option>
                            </select>
                        </div>
                    </div>

                    {tuitionForm.data.target_scope === 'all_grades' && (
                        <div>
                            <Label className="text-xs">
                                {isAr ? `السعر الأساسي لجميع الصفوف (${currencyCode})` : `Base Tuition for All Grades (${currencyCode})`}
                            </Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0"
                                dir="ltr"
                                value={tuitionForm.data.base_price}
                                onChange={(e) => tuitionForm.setData('base_price', e.target.value)}
                                required
                            />
                        </div>
                    )}

                    {tuitionForm.data.target_scope === 'specific_students' && (
                        <div className="space-y-2">
                            <Label className="text-xs">{isAr ? `مبلغ المصاريف (${currencyCode})` : `Tuition Amount (${currencyCode})`}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0"
                                dir="ltr"
                                value={tuitionForm.data.custom_amount}
                                onChange={(e) => tuitionForm.setData('custom_amount', e.target.value)}
                                required
                            />
                            <Label className="text-xs">{isAr ? 'اختر الطلاب' : 'Select Students'}</Label>
                            <div className="max-h-40 space-y-1 overflow-y-auto rounded-lg border p-2">
                                {lookups.students.map((s) => (
                                    <label key={s.id} className="flex items-center gap-2 text-xs">
                                        <input
                                            type="checkbox"
                                            checked={tuitionForm.data.student_ids.includes(s.id)}
                                            onChange={(e) => {
                                                const next = e.target.checked
                                                    ? [...tuitionForm.data.student_ids, s.id]
                                                    : tuitionForm.data.student_ids.filter((id) => id !== s.id);
                                                tuitionForm.setData('student_ids', next);
                                            }}
                                        />
                                        <span>{isAr ? s.display_name_ar || s.display_name_en : s.display_name_en || s.display_name_ar}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'بوابة الدفع (.env)' : 'Payment Gateway (.env)'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={tuitionForm.data.payment_gateway_id}
                                onChange={(e) => tuitionForm.setData('payment_gateway_id', e.target.value)}
                            >
                                <option value="">{isAr ? 'البوابة الافتراضية' : 'Default Gateway'}</option>
                                {onlineGateways.map((g) => (
                                    <option key={g.id} value={g.id}>
                                        {g.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'طريقة الدفع الأونلاين' : 'Allowed Online Method'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={tuitionForm.data.allowed_online_methods}
                                onChange={(e) =>
                                    tuitionForm.setData('allowed_online_methods', e.target.value as 'card_only' | 'wallet_only' | 'both')
                                }
                            >
                                <option value="both">{isAr ? 'كلاهما (بطاقة أو محفظة)' : 'Both (Card or Wallet)'}</option>
                                <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                                <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Pillar 2 Modal: Create / Manage Flexible Installments */}
            <FormDialog
                open={installmentsOpen}
                onOpenChange={setInstallmentsOpen}
                title={isAr ? 'إنشاء وتحديد الأقساط' : 'Create / Manage Installments'}
                processing={instForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    instForm.post('/finance/pillars/installments', {
                        preserveScroll: true,
                        onSuccess: () => setInstallmentsOpen(false),
                    });
                }}
            >
                <div className="space-y-4">
                    <div>
                        <Label className="text-xs">{isAr ? 'اختر الطلاب المشمولين بالتقسيط' : 'Select Students for Installments'}</Label>
                        <div className="mt-1 max-h-36 space-y-1 overflow-y-auto rounded-lg border p-2">
                            {lookups.students.map((s) => (
                                <label key={s.id} className="flex items-center gap-2 text-xs">
                                    <input
                                        type="checkbox"
                                        checked={instForm.data.student_ids.includes(s.id)}
                                        onChange={(e) => {
                                            const next = e.target.checked
                                                ? [...instForm.data.student_ids, s.id]
                                                : instForm.data.student_ids.filter((id) => id !== s.id);
                                            instForm.setData('student_ids', next);
                                        }}
                                    />
                                    <span>{isAr ? s.display_name_ar || s.display_name_en : s.display_name_en || s.display_name_ar}</span>
                                </label>
                            ))}
                        </div>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between">
                            <Label className="text-xs font-semibold">
                                {isAr ? 'مراحل الأقساط (المبلغ وتاريخ الاستحقاق)' : 'Installment Stages (Exact Amount & Due Date)'}
                            </Label>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                className="h-7 text-xs"
                                onClick={() =>
                                    instForm.setData('stages', [
                                        ...instForm.data.stages,
                                        {
                                            label: `Installment ${instForm.data.stages.length + 1}`,
                                            amount: '',
                                            due_date: new Date().toISOString().slice(0, 10),
                                        },
                                    ])
                                }
                            >
                                <Plus className="me-1 size-3" />
                                {isAr ? 'إضافة قسط' : 'Add Stage'}
                            </Button>
                        </div>

                        {instForm.data.stages.map((st, idx) => (
                            <div key={idx} className="grid grid-cols-3 gap-2">
                                <Input
                                    value={st.label}
                                    onChange={(e) => {
                                        const next = [...instForm.data.stages];
                                        next[idx] = { ...next[idx], label: e.target.value };
                                        instForm.setData('stages', next);
                                    }}
                                    placeholder={`#${idx + 1}`}
                                />
                                <Input
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    dir="ltr"
                                    placeholder={currencyCode}
                                    value={st.amount}
                                    onChange={(e) => {
                                        const next = [...instForm.data.stages];
                                        next[idx] = { ...next[idx], amount: e.target.value };
                                        instForm.setData('stages', next);
                                    }}
                                    required
                                />
                                <Input
                                    type="date"
                                    value={st.due_date}
                                    onChange={(e) => {
                                        const next = [...instForm.data.stages];
                                        next[idx] = { ...next[idx], due_date: e.target.value };
                                        instForm.setData('stages', next);
                                    }}
                                    required
                                />
                            </div>
                        ))}
                        <p className="text-end text-xs font-semibold text-primary" dir="ltr">
                            {isAr ? 'إجمالي الأقساط:' : 'Stages Total:'} {stagesTotal.toFixed(2)} {currencyCode}
                        </p>
                    </div>
                </div>
            </FormDialog>

            {/* Pillar 3 Modal: Add / Edit Other Fee */}
            <FormDialog
                open={otherOpen}
                onOpenChange={setOtherOpen}
                title={editingOther ? (isAr ? 'تعديل مصروف آخر' : 'Edit Other Fee') : isAr ? 'إضافة مصروفات أخرى' : 'Add Other Fee'}
                processing={otherForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (editingOther) {
                        otherForm.put(`/finance/pillars/other-fees/${editingOther.id}`, {
                            preserveScroll: true,
                            onSuccess: () => setOtherOpen(false),
                        });
                    } else {
                        otherForm.post('/finance/pillars/other-fees', {
                            preserveScroll: true,
                            onSuccess: () => setOtherOpen(false),
                        });
                    }
                }}
            >
                <div className="space-y-4">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'اسم المصروف (عربي)' : 'Fee Name (Arabic)'}</Label>
                            <Input
                                value={otherForm.data.name_ar}
                                onChange={(e) => otherForm.setData('name_ar', e.target.value)}
                                placeholder={isAr ? 'أدخل اسم المصروف...' : 'Enter Arabic name...'}
                            />
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'اسم المصروف (إنجليزي)' : 'Fee Name (English)'}</Label>
                            <Input
                                value={otherForm.data.name_en}
                                onChange={(e) => otherForm.setData('name_en', e.target.value)}
                                placeholder="Enter fee name..."
                            />
                        </div>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? `المبلغ (${currencyCode})` : `Amount (${currencyCode})`}</Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="1"
                                dir="ltr"
                                value={otherForm.data.amount}
                                onChange={(e) => otherForm.setData('amount', e.target.value)}
                                required
                            />
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'نوع الإلزام' : 'Obligation Type'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={otherForm.data.obligation_type}
                                onChange={(e) =>
                                    otherForm.setData('obligation_type', e.target.value as 'mandatory' | 'optional')
                                }
                            >
                                <option value="mandatory">{isAr ? 'أساسي / إجباري' : 'Mandatory (Required)'}</option>
                                <option value="optional">{isAr ? 'اختياري (بتاريخ انتهاء)' : 'Optional (With Expiry Date)'}</option>
                            </select>
                        </div>
                    </div>

                    {otherForm.data.obligation_type === 'optional' && (
                        <div>
                            <Label className="text-xs">{isAr ? 'تاريخ انتهاء العرض / الإتاحة' : 'Expiry Date (Required for Optional)'}</Label>
                            <Input
                                type="date"
                                value={otherForm.data.expires_at}
                                onChange={(e) => otherForm.setData('expires_at', e.target.value)}
                                required
                            />
                        </div>
                    )}

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label className="text-xs">{isAr ? 'بوابة الدفع (.env)' : 'Payment Gateway (.env)'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={otherForm.data.payment_gateway_id}
                                onChange={(e) => otherForm.setData('payment_gateway_id', e.target.value)}
                            >
                                <option value="">{isAr ? 'البوابة الافتراضية' : 'Default Gateway'}</option>
                                {onlineGateways.map((g) => (
                                    <option key={g.id} value={g.id}>
                                        {g.name_en}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label className="text-xs">{isAr ? 'طريقة الدفع الأونلاين' : 'Allowed Online Method'}</Label>
                            <select
                                className={SELECT_CLASS}
                                value={otherForm.data.allowed_online_methods}
                                onChange={(e) =>
                                    otherForm.setData('allowed_online_methods', e.target.value as 'card_only' | 'wallet_only' | 'both')
                                }
                            >
                                <option value="both">{isAr ? 'كلاهما (بطاقة أو محفظة)' : 'Both (Card or Wallet)'}</option>
                                <option value="card_only">{isAr ? 'بطاقة بنكية فقط' : 'Bank Card Only'}</option>
                                <option value="wallet_only">{isAr ? 'محفظة إلكترونية فقط' : 'Mobile Wallet Only'}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
