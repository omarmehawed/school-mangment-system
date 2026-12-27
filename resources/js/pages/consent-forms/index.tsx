import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Eye,
    Lock,
    Pencil,
    Plus,
    Search,
    Send,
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

type ConsentRow = {
    id: number;
    branch_id: number | null;
    academic_year_id: number | null;
    academic_year_en: string | null;
    academic_year_ar: string | null;
    title_en: string;
    title_ar: string;
    body_en: string;
    body_ar: string;
    response_mode: 'approve_or_decline' | 'acknowledge_only';
    target_scope: 'all_school' | 'specific_grades' | 'specific_students';
    target_ids: number[];
    school_other_fee_id: number | null;
    other_fee_name_en: string | null;
    other_fee_name_ar: string | null;
    deadline_at: string | null;
    status: 'draft' | 'published' | 'closed';
    total_responses_count: number;
    signed_responses_count: number;
    declined_responses_count: number;
    pending_responses_count: number;
    actor: AuditActor;
    updated_at: string | null;
};

type Props = {
    forms: LaravelPaginatorLike & {
        data: ConsentRow[];
    };
    filters: { status: string; search: string };
    lookups: {
        branches: Array<{ id: number; name_en: string; name_ar: string }>;
        grade_levels: Array<{ id: number; name_en: string; name_ar: string }>;
        academic_years: Array<{ id: number; name_en: string; name_ar: string; is_current?: boolean }>;
        other_fees: Array<{ id: number; name_en: string; name_ar: string; amount: string; currency_code: string }>;
        students: Array<{ id: number; student_number: string | null; name_en: string; name_ar: string }>;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function ConsentFormsIndexPage({ forms, filters, lookups }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الإقرارات والتفويضات الرقمية' : 'Digital Consent Forms', href: '/consent-forms' },
    ]);

    const defaultYearId = String(lookups.academic_years.find((y) => y.is_current)?.id ?? lookups.academic_years[0]?.id ?? '');
    const [search, setSearch] = useState(filters.search);
    const [statusFilter, setStatusFilter] = useState(filters.status || 'all');
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<ConsentRow | null>(null);
    const [busyId, setBusyId] = useState<number | null>(null);

    const form = useForm({
        academic_year_id: defaultYearId,
        title_ar: '',
        title_en: '',
        body_ar: '',
        body_en: '',
        response_mode: 'approve_or_decline' as 'approve_or_decline' | 'acknowledge_only',
        target_scope: 'all_school' as 'all_school' | 'specific_grades' | 'specific_students',
        target_ids: [] as number[],
        school_other_fee_id: '',
        deadline_at: '',
        publish_now: true,
    });

    const applyFilters = (patch?: Partial<{ search: string; status: string }>) => {
        router.get(
            '/consent-forms',
            { search: patch?.search ?? search, status: patch?.status ?? statusFilter },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.setData({
            academic_year_id: defaultYearId,
            title_ar: '',
            title_en: '',
            body_ar: '',
            body_en: '',
            response_mode: 'approve_or_decline',
            target_scope: 'all_school',
            target_ids: [],
            school_other_fee_id: '',
            deadline_at: '',
            publish_now: true,
        });
        setDialogOpen(true);
    };

    const openEdit = (row: ConsentRow) => {
        setEditing(row);
        form.setData({
            academic_year_id: row.academic_year_id ? String(row.academic_year_id) : defaultYearId,
            title_ar: row.title_ar,
            title_en: row.title_en,
            body_ar: row.body_ar,
            body_en: row.body_en,
            response_mode: row.response_mode,
            target_scope: row.target_scope,
            target_ids: row.target_ids ?? [],
            school_other_fee_id: row.school_other_fee_id ? String(row.school_other_fee_id) : '',
            deadline_at: row.deadline_at ?? '',
            publish_now: false,
        });
        setDialogOpen(true);
    };

    const submit = () => {
        if (editing) {
            form.patch(`/consent-forms/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        } else {
            form.post('/consent-forms', {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            });
        }
    };

    const toggleId = (id: number) => {
        const list = form.data.target_ids;
        form.setData('target_ids', list.includes(id) ? list.filter((x) => x !== id) : [...list, id]);
    };

    const runAction = (id: number, method: 'post' | 'delete', url: string) => {
        setBusyId(id);
        router[method](url, {}, { preserveScroll: true, onFinish: () => setBusyId(null) });
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'الإقرارات والتفويضات الرقمية' : 'Digital Consent Forms'} />

            <PageHeader
                title={isAr ? 'الإقرارات والتفويضات الرقمية' : 'Digital Consent Forms & Authorizations'}
                description={
                    isAr
                        ? 'إنشاء ونشر الإقرارات المدرسية لأولياء الأمور بتوقيع إلكتروني حي ونسخ PDF موثّقة برمز QR.'
                        : 'Create and publish school consent forms for parents with live digital signatures and QR-verified PDFs.'
                }
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="me-1.5 size-4" />
                        {isAr ? 'إنشاء إقرار جديد' : 'New Consent Form'}
                    </Button>
                }
            />

            <Card className="bg-white">
                <CardContent className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-3">
                    <div className="relative sm:col-span-2">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث بعنوان الإقرار...' : 'Search consent forms...'}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                        />
                    </div>
                    <select
                        className={SELECT_CLASS}
                        value={statusFilter}
                        onChange={(e) => {
                            setStatusFilter(e.target.value);
                            applyFilters({ status: e.target.value });
                        }}
                    >
                        <option value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        <option value="published">{isAr ? 'منشور' : 'Published'}</option>
                        <option value="draft">{isAr ? 'مسودة' : 'Draft'}</option>
                        <option value="closed">{isAr ? 'مغلق' : 'Closed'}</option>
                    </select>
                </CardContent>
            </Card>

            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'عنوان الإقرار' : 'Title'}</TableHead>
                                    <TableHead>{isAr ? 'النمط' : 'Mode'}</TableHead>
                                    <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                    <TableHead>{isAr ? 'الموعد النهائي' : 'Deadline'}</TableHead>
                                    <TableHead>{isAr ? 'الاستجابات' : 'Responses'}</TableHead>
                                    <TableHead>{isAr ? 'بواسطة' : 'Attribution'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {forms.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={7} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا توجد إقرارات رقمية بعد.' : 'No digital consent forms yet.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    forms.data.map((row) => (
                                        <TableRow key={row.id}>
                                            <TableCell className="font-medium">
                                                <div>{isAr ? row.title_ar : row.title_en}</div>
                                                {row.other_fee_name_en && (
                                                    <div className="text-[11px] text-primary">
                                                        {isAr ? `مرتبط بمصروف: ${row.other_fee_name_ar}` : `Linked Fee: ${row.other_fee_name_en}`}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                {row.response_mode === 'acknowledge_only'
                                                    ? (isAr ? 'للعلم والتوقيع' : 'Acknowledge Only')
                                                    : (isAr ? 'موافق / غير موافق' : 'Approve / Decline')}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={row.status === 'published' ? 'default' : row.status === 'closed' ? 'secondary' : 'outline'}>
                                                    {row.status === 'published'
                                                        ? (isAr ? 'منشور' : 'Published')
                                                        : row.status === 'closed'
                                                          ? (isAr ? 'مغلق' : 'Closed')
                                                          : (isAr ? 'مسودة' : 'Draft')}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-xs" dir="ltr">{row.deadline_at ?? '—'}</TableCell>
                                            <TableCell className="text-xs" dir="ltr">
                                                <span className="font-semibold text-emerald-700">{row.signed_responses_count}</span>
                                                {' / '}
                                                <span>{row.total_responses_count}</span>
                                                {row.pending_responses_count > 0 && (
                                                    <span className="ms-1 text-amber-700">({row.pending_responses_count} {isAr ? 'معلق' : 'pending'})</span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <AuditAttribution actor={row.actor} timestamp={row.updated_at} />
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <div className="flex items-center justify-end gap-1">
                                                    <Button asChild size="icon" variant="ghost" title={isAr ? 'عرض المتابعة' : 'View Tracking'}>
                                                        <Link href={`/consent-forms/${row.id}`}>
                                                            <Eye className="size-4 text-primary" />
                                                        </Link>
                                                    </Button>
                                                    {row.status === 'draft' && (
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            disabled={busyId === row.id}
                                                            title={isAr ? 'نشر الآن' : 'Publish'}
                                                            onClick={() => runAction(row.id, 'post', `/consent-forms/${row.id}/publish`)}
                                                        >
                                                            <Send className="size-4 text-emerald-600" />
                                                        </Button>
                                                    )}
                                                    {row.status === 'published' && (
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            disabled={busyId === row.id}
                                                            title={isAr ? 'إغلاق' : 'Close'}
                                                            onClick={() => runAction(row.id, 'post', `/consent-forms/${row.id}/close`)}
                                                        >
                                                            <Lock className="size-4 text-amber-600" />
                                                        </Button>
                                                    )}
                                                    <Button size="icon" variant="ghost" onClick={() => openEdit(row)} title={isAr ? 'تعديل' : 'Edit'}>
                                                        <Pencil className="size-4" />
                                                    </Button>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        disabled={busyId === row.id}
                                                        onClick={() => runAction(row.id, 'delete', `/consent-forms/${row.id}`)}
                                                        title={isAr ? 'حذف' : 'Delete'}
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
                        <PaginationBar paginator={forms} />
                    </div>
                </CardContent>
            </Card>

            <FormDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                title={editing ? (isAr ? 'تعديل الإقرار الرقمي' : 'Edit Consent Form') : (isAr ? 'إنشاء إقرار رقمي جديد' : 'Create Digital Consent Form')}
                submitLabel={editing ? (isAr ? 'حفظ التعديلات' : 'Save Changes') : (isAr ? 'حفظ الإقرار' : 'Save Consent Form')}
                processing={form.processing}
                onSubmit={submit}
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'العنوان بالعربية' : 'Arabic Title'}</Label>
                        <Input value={form.data.title_ar} onChange={(e) => form.setData('title_ar', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'العنوان بالإنجليزية' : 'English Title'}</Label>
                        <Input value={form.data.title_en} onChange={(e) => form.setData('title_en', e.target.value)} />
                    </div>
                    <div className="space-y-1.5 sm:col-span-2">
                        <Label>{isAr ? 'نص وشروط الإقرار (عربي)' : 'Consent Terms (Arabic)'}</Label>
                        <textarea
                            rows={3}
                            className="w-full rounded-md border border-input bg-background p-2.5 text-sm"
                            value={form.data.body_ar}
                            onChange={(e) => form.setData('body_ar', e.target.value)}
                        />
                    </div>
                    <div className="space-y-1.5 sm:col-span-2">
                        <Label>{isAr ? 'نص وشروط الإقرار (إنجليزي)' : 'Consent Terms (English)'}</Label>
                        <textarea
                            rows={3}
                            className="w-full rounded-md border border-input bg-background p-2.5 text-sm"
                            value={form.data.body_en}
                            onChange={(e) => form.setData('body_en', e.target.value)}
                        />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'نوع الاستجابة' : 'Response Mode'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.response_mode}
                            onChange={(e) => form.setData('response_mode', e.target.value as 'approve_or_decline' | 'acknowledge_only')}
                        >
                            <option value="approve_or_decline">{isAr ? 'موافق / غير موافق' : 'Approve or Decline'}</option>
                            <option value="acknowledge_only">{isAr ? 'للعلم والتوقيع فقط' : 'Acknowledge & Sign Only'}</option>
                        </select>
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'الموعد النهائي' : 'Deadline'}</Label>
                        <Input type="date" value={form.data.deadline_at} onChange={(e) => form.setData('deadline_at', e.target.value)} />
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'النطاق المستهدف' : 'Target Scope'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.target_scope}
                            onChange={(e) => {
                                form.setData('target_scope', e.target.value as 'all_school' | 'specific_grades' | 'specific_students');
                                form.setData('target_ids', []);
                            }}
                        >
                            <option value="all_school">{isAr ? 'كل المدرسة' : 'All School'}</option>
                            <option value="specific_grades">{isAr ? 'صفوف محددة' : 'Specific Grades'}</option>
                            <option value="specific_students">{isAr ? 'طلاب محددين' : 'Specific Students'}</option>
                        </select>
                    </div>
                    <div className="space-y-1.5">
                        <Label>{isAr ? 'ربط بمصروف آخر (اختياري)' : 'Link to Other Fee (Optional)'}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={form.data.school_other_fee_id}
                            onChange={(e) => form.setData('school_other_fee_id', e.target.value)}
                        >
                            <option value="">{isAr ? 'بدون ربط بمصروف' : 'None'}</option>
                            {lookups.other_fees.map((f) => (
                                <option key={f.id} value={String(f.id)}>
                                    {isAr ? f.name_ar : f.name_en} ({f.amount} {f.currency_code})
                                </option>
                            ))}
                        </select>
                    </div>

                    {form.data.target_scope === 'specific_grades' && (
                        <div className="space-y-1.5 sm:col-span-2">
                            <Label>{isAr ? 'اختر الصفوف' : 'Select Grades'}</Label>
                            <div className="grid max-h-36 grid-cols-2 gap-2 overflow-y-auto rounded-md border p-2">
                                {lookups.grade_levels.map((g) => (
                                    <label key={g.id} className="flex cursor-pointer items-center gap-2 text-xs">
                                        <input type="checkbox" checked={form.data.target_ids.includes(g.id)} onChange={() => toggleId(g.id)} />
                                        <span>{isAr ? g.name_ar : g.name_en}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    {form.data.target_scope === 'specific_students' && (
                        <div className="space-y-1.5 sm:col-span-2">
                            <Label>{isAr ? 'اختر الطلاب' : 'Select Students'}</Label>
                            <div className="grid max-h-36 grid-cols-1 gap-1.5 overflow-y-auto rounded-md border p-2 sm:grid-cols-2">
                                {lookups.students.map((st) => (
                                    <label key={st.id} className="flex cursor-pointer items-center gap-2 text-xs">
                                        <input type="checkbox" checked={form.data.target_ids.includes(st.id)} onChange={() => toggleId(st.id)} />
                                        <span className="truncate">{isAr ? st.name_ar : st.name_en} ({st.student_number})</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    {!editing && (
                        <label className="flex cursor-pointer items-center gap-2 text-xs sm:col-span-2">
                            <input
                                type="checkbox"
                                checked={form.data.publish_now}
                                onChange={(e) => form.setData('publish_now', e.target.checked)}
                            />
                            <span>{isAr ? 'نشر الإقرار فوراً وإرسال إشعارات لأولياء الأمور' : 'Publish immediately and notify guardians'}</span>
                        </label>
                    )}
                </div>
            </FormDialog>
        </div>
    );
}
